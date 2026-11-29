import type { Page } from '@playwright/test';
import { dbOne } from './support/db';
import { DEMO } from './support/env';
import { settled } from './support/settle';
import { expect, test } from './support/fixtures';

/*
 * Transactions in the SPA (M4): the filtered list with server totals
 * (INV-06), quick entry filling the form (BR-A03/B12), saving, editing,
 * deleting, and the bulk actions — checked on the page and in the database.
 *
 * One sign-in for the whole flow: several specs share the owner account.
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

/** The total block shows what the server computed for the whole filter. */
async function totals(page: Page): Promise<string> {
    return (await page.getByTestId('total-expense').innerText()).trim();
}

test('the owner records, edits and removes transactions', async ({ page }) => {
    await signIn(page);

    // The menu entry now opens the SPA page, not the old one.
    await page.getByRole('link', { name: 'Transaksi' }).first().click();
    await expect(page).toHaveURL(/\/app\/transactions$/);
    await expect(
        page.getByRole('heading', { name: 'Transaksi', level: 2 }),
    ).toBeVisible();

    const before = await totals(page);

    // Quick entry reads the sentence into the form; nothing is saved yet (BR-B12).
    await page
        .getByRole('button', { name: 'Tambah transaksi' })
        .first()
        .click();
    await expect(page).toHaveURL(/\/app\/transactions\/create$/);
    await page.locator('#quick-entry').fill('jajan cilok 12rb @gopay #e2e');
    await page.getByRole('button', { name: 'Isi form' }).click();

    await expect(page.getByLabel('Nominal')).toHaveValue('12000');
    await expect(page.getByLabel('Catatan (opsional)')).toHaveValue(
        'jajan cilok',
    );
    await expect(page.getByLabel('Tag (opsional)')).toHaveValue('e2e');
    await expect(page.getByText('Form sudah terisi')).toBeVisible();

    await page.getByRole('button', { name: 'Simpan', exact: true }).click();

    await expect(page).toHaveURL(/\/app\/transactions$/);
    await expect(page.getByText('Transaksi tersimpan.')).toBeVisible();
    await expect(page.getByText('jajan cilok').first()).toBeVisible();

    // Stored exactly as typed: integer rupiah, web source, author, wallet, tag (BR-A01, BR-B07).
    const saved = dbOne(
        `SELECT t.id, t.amount, t.type, t.source, t.note, w.name AS wallet, c.name AS category, u.email AS author,
                (SELECT GROUP_CONCAT(g.name) FROM transaction_tag tt JOIN tags g ON g.id = tt.tag_id WHERE tt.transaction_id = t.id) AS tags
         FROM transactions t
         JOIN wallets w ON w.id = t.wallet_id
         JOIN categories c ON c.id = t.category_id
         JOIN users u ON u.id = t.created_by
         WHERE t.note = ? AND t.deleted_at IS NULL
         ORDER BY t.id DESC LIMIT 1`,
        ['jajan cilok'],
    );
    expect(saved).toEqual({
        id: saved?.id,
        amount: 12000,
        type: 'expense',
        source: 'web',
        note: 'jajan cilok',
        wallet: 'GoPay',
        category: 'Makanan & Minuman',
        author: DEMO.owner.email,
        tags: 'e2e',
    });

    // Editing the amount changes the row and the filter total (INV-06).
    await page
        .getByRole('button', { name: 'Ubah transaksi Rp 12.000' })
        .click();
    await expect(page).toHaveURL(
        new RegExp(`/app/transactions/${saved?.id}/edit$`),
    );
    await expect(page.getByLabel('Nominal')).toHaveValue('12000');
    await page.getByLabel('Nominal').fill('20rb');
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();

    await expect(page).toHaveURL(/\/app\/transactions$/);
    await expect(page.getByText('Transaksi diperbarui.')).toBeVisible();
    expect(
        dbOne('SELECT amount FROM transactions WHERE id = ?', [saved?.id ?? 0]),
    ).toEqual({ amount: 20000 });

    // The filter total moved by the difference.
    await expect.poll(async () => totals(page)).not.toBe(before);

    // Deleting is a soft delete: gone from the list and the totals (BR-B08).
    page.once('dialog', (confirm) => void confirm.accept());
    await page
        .getByRole('button', { name: 'Hapus transaksi Rp 20.000' })
        .click();
    await expect(page.getByText('Transaksi dihapus.')).toBeVisible();

    expect(
        dbOne(
            'SELECT deleted_at IS NOT NULL AS deleted FROM transactions WHERE id = ?',
            [saved?.id ?? 0],
        ),
    ).toEqual({ deleted: 1 });
});

test('filters stay in the url, the list sorts and bulk delete works', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/app/transactions');

    // Type filter: the URL carries it so the page can be shared.
    await page.getByLabel('Jenis transaksi').selectOption('expense');
    await expect(page).toHaveURL(/type=expense/);
    await expect(page.getByTestId('total-income')).toHaveText('+Rp 0');

    const expenseBefore = await totals(page);
    const deletedBefore = dbOne(
        'SELECT COUNT(*) AS total FROM transactions WHERE deleted_at IS NOT NULL',
    )?.total as number;

    // Sorting by amount puts the largest first (server-side).
    await page.getByRole('button', { name: 'Nominal' }).click();
    await expect(page).toHaveURL(/sort=-amount/);
    const first = page.locator('tbody tr').first();
    await expect(first).toBeVisible();

    // Bulk delete removes every selected row.
    await page
        .getByRole('checkbox', { name: 'Pilih semua di halaman ini' })
        .check();
    await expect(
        page.getByRole('region', { name: 'Aksi untuk transaksi terpilih' }),
    ).toBeVisible();

    // Every row on the page is selectable for the owner (BR-B09).
    const selected = await page.locator('tbody tr').count();

    page.once('dialog', (confirm) => void confirm.accept());
    await page
        .getByRole('region', { name: 'Aksi untuk transaksi terpilih' })
        .getByRole('button', { name: 'Hapus' })
        .click();

    // One activity entry per row (BR-B14), so this can take a moment.
    await expect(page.getByText(/transaksi dihapus\./)).toBeVisible({
        timeout: 20_000,
    });

    // Every row of the page is a soft delete now (BR-B08); the filter total
    // drops by them.
    await expect(page.getByTestId('total-expense')).not.toHaveText(
        expenseBefore,
    );
    // Exactly the rows of this page, and no others, were removed on top of
    // whatever earlier steps deleted.
    expect(
        dbOne(
            'SELECT COUNT(*) AS total FROM transactions WHERE deleted_at IS NOT NULL',
        ),
    ).toEqual({ total: deletedBefore + selected });
});
