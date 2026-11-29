import type { Page } from '@playwright/test';
import { dbOne } from './support/db';
import { DEMO } from './support/env';
import { settled } from './support/settle';
import { expect, test } from './support/fixtures';

/*
 * Budgets in the SPA (M4, docs/test-cases/budgets.md): a budget typed as
 * "10rb" on a category already over it (BUD-01, BR-F01…F05), changing its
 * amount instead of adding a second one (BUD-03), copying to the next period
 * (BUD-06/09, BR-F07/F08) and deleting (BUD-08) — checked on the page and in
 * the database.
 *
 * One sign-in for the whole flow: login is throttled per email and minute.
 */
test.use({
    allowedConsoleErrors: { patterns: [/status of 401/, /status of 422/] },
});

async function signIn(page: Page): Promise<void> {
    await page.goto('/app/login');
    await page.getByLabel('Email').fill(DEMO.owner.email);
    await page
        .getByLabel('Password', { exact: true })
        .fill(DEMO.owner.password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await expect(page).toHaveURL(/\/app\/$/);
    await settled(page);
}

function storedBudget(category: string) {
    return dbOne(
        `SELECT b.id, b.amount, DATE_FORMAT(b.period, '%Y-%m') AS period,
                b.alert_80_sent_at IS NOT NULL AS alert80,
                b.alert_100_sent_at IS NOT NULL AS alert100
         FROM budgets b JOIN categories c ON c.id = b.category_id
         WHERE c.name = ? ORDER BY b.period`,
        [category],
    ) as
        | {
              id: number;
              amount: number;
              period: string;
              alert80: number;
              alert100: number;
          }
        | undefined;
}

test('the owner plans, changes, copies and deletes budgets', async ({
    page,
}) => {
    await signIn(page);

    // The menu entry now opens the SPA page, not the old one.
    await page.getByRole('link', { name: 'Budget', exact: true }).click();
    await expect(page).toHaveURL(/\/app\/budgets$/);
    await expect(
        page.getByRole('heading', { name: 'Budget', level: 2 }),
    ).toBeVisible();

    // BUD-01: typed amount parsed by the server, already spent → "Lewat".
    await page.getByRole('button', { name: 'Tambah', exact: true }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('#budget-category').click();
    await page.keyboard.type('Belanja Harian');
    await page.keyboard.press('Enter');
    await dialog.getByLabel('Nominal budget').fill('10rb');
    await dialog.getByRole('button', { name: 'Simpan' }).click();

    await expect(page.getByText('Budget disimpan.')).toBeVisible();
    await expect(dialog).toBeHidden();
    await expect(
        page.getByRole('progressbar', { name: /Belanja Harian: Lewat/ }),
    ).toBeVisible();

    // Integer rupiah, both alert flags set once (BR-A03, BR-F05).
    const created = storedBudget('Belanja Harian');
    expect(created).toMatchObject({ amount: 10000, alert80: 1, alert100: 1 });
    expect(
        dbOne(
            "SELECT COUNT(*) AS total FROM notifications WHERE JSON_EXTRACT(data, '$.threshold') = 100",
        ),
    ).toEqual({ total: 2 });

    // The alert reaches the bell; its link (/budgets) opens this SPA page.
    await expect(
        page.getByRole('link', { name: /Notifikasi, \d+ belum dibaca/ }),
    ).toBeVisible();
    expect(
        dbOne(
            "SELECT JSON_UNQUOTE(JSON_EXTRACT(data, '$.url')) AS url FROM notifications ORDER BY created_at DESC LIMIT 1",
        ),
    ).toEqual({ url: `/budgets?period=${created?.period}` });
    await page.goto(`/budgets?period=${created?.period}`);
    await expect(page).toHaveURL(/\/app\/budgets\?period=/);
    await expect(
        page.getByRole('progressbar', { name: /Belanja Harian/ }),
    ).toBeVisible();

    // BUD-03: changing the amount keeps one budget per category (BR-F01).
    await page
        .getByRole('button', { name: 'Ubah budget Belanja Harian' })
        .click();
    await expect(dialog.getByLabel('Nominal budget')).toHaveValue('10000');
    await dialog.getByLabel('Nominal budget').fill('50jt'); // well above a month of demo spending, any day
    await dialog.getByRole('button', { name: 'Simpan' }).click();
    await expect(dialog).toBeHidden();
    await expect(
        page.getByRole('progressbar', { name: /Belanja Harian: Aman/ }),
    ).toBeVisible();
    expect(
        dbOne(
            `SELECT COUNT(*) AS total, MAX(b.amount) AS amount FROM budgets b
             JOIN categories c ON c.id = b.category_id WHERE c.name = ?`,
            ['Belanja Harian'],
        ),
    ).toEqual({ total: 1, amount: 50000000 });

    // Negative: an amount of zero is refused, nothing changes (BR-A02).
    await page
        .getByRole('button', { name: 'Ubah budget Belanja Harian' })
        .click();
    await dialog.getByLabel('Nominal budget').fill('0');
    await dialog.getByRole('button', { name: 'Simpan' }).click();
    await expect(dialog.getByText(/minimal 1/)).toBeVisible();
    await dialog.getByRole('button', { name: 'Batal' }).click();
    expect(storedBudget('Belanja Harian')?.amount).toBe(50000000);

    // The dashboard reads the same budget.
    await page.goto('/app/');
    await settled(page);
    await expect(
        page.getByRole('progressbar', { name: /Belanja Harian/ }),
    ).toBeVisible();
    await page.goto('/app/budgets');

    // BUD-06/09: the next period starts empty and copies last period's.
    await page.getByRole('button', { name: 'Periode berikutnya' }).click();
    await expect(page).toHaveURL(/period=\d{4}-\d{2}/);
    await expect(page.getByTestId('budget-empty')).toBeVisible();
    // BR-F08: no further than one period ahead.
    await expect(
        page.getByRole('button', { name: 'Periode berikutnya' }),
    ).toBeDisabled();

    await page.getByRole('button', { name: 'Salin periode lalu' }).click();
    await expect(
        page.getByText(/budget disalin dari periode lalu/),
    ).toBeVisible();
    await expect(
        page.getByRole('progressbar', { name: /Belanja Harian/ }),
    ).toBeVisible();

    // Copying again adds nothing.
    await page.getByRole('button', { name: 'Salin periode lalu' }).click();
    await expect(
        page.getByText('Tidak ada budget baru untuk disalin.'),
    ).toBeVisible();
    expect(
        dbOne(
            `SELECT COUNT(*) AS total FROM budgets b
             JOIN categories c ON c.id = b.category_id WHERE c.name = ?`,
            ['Belanja Harian'],
        ),
    ).toEqual({ total: 2 });

    // BUD-08: deleting removes only this period's budget.
    page.once('dialog', (confirm) => void confirm.accept());
    await page
        .getByRole('button', { name: 'Hapus budget Belanja Harian' })
        .click();
    await expect(page.getByText('Budget dihapus.')).toBeVisible();
    await expect(page.getByTestId('budget-empty')).toBeVisible();
    expect(
        dbOne(
            `SELECT COUNT(*) AS total FROM budgets b
             JOIN categories c ON c.id = b.category_id WHERE c.name = ?`,
            ['Belanja Harian'],
        ),
    ).toEqual({ total: 1 });

    // Negative: a period too far ahead shows the server message (BR-F08).
    await page.goto('/app/budgets?period=2099-01');
    await expect(page.getByTestId('budget-error')).toContainText(
        'satu periode ke depan',
    );
});
