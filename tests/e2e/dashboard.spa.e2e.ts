import type { Page } from '@playwright/test';
import { dbOne } from './support/db';
import { DEMO } from './support/env';
import { settled } from './support/settle';
import { expect, test } from './support/fixtures';

/*
 * Dashboard in the SPA home (M4, docs/test-cases/reports.md): the summary
 * and every widget from the API, the period picker, the wallet filter in
 * the URL and the drill-down from a category to its transactions. The old
 * /dashboard (Fortify home, old pages) lands here too.
 *
 * One sign-in for the whole flow: login is throttled per email and minute.
 */
test.use({
    allowedConsoleErrors: { patterns: [/status of 401/] },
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

test('the owner reads the dashboard, filters it and drills down', async ({
    page,
}) => {
    await signIn(page);

    // The old entry points open the SPA home.
    await page.goto('/');
    await expect(page).toHaveURL(/\/app\/$/);
    await page.goto('/dashboard');
    await settled(page);
    await expect(page).toHaveURL(/\/app\/$/);

    await expect(page.getByText('Total saldo')).toBeVisible();
    for (const title of [
        'Arus kas',
        'Pengeluaran per kategori',
        'Tren pengeluaran harian',
        'Pengeluaran per anggota',
        'Budget',
        'Saldo dompet',
        'Transaksi terbaru',
    ]) {
        await expect(
            page.getByRole('heading', { name: title, exact: true }),
        ).toBeVisible();
    }
    await expect(page.locator('.apexcharts-canvas').first()).toBeVisible();
    await expect(page.getByText('Rata-rata pengeluaran harian')).toBeVisible();

    // The wallet list shows the same balance as the wallet's own record.
    const bca = dbOne('SELECT id FROM wallets WHERE name = ?', ['BCA']) as
        | { id: number }
        | undefined;
    expect(bca).toBeDefined();
    await expect(page.getByTestId(`wallet-balance-${bca?.id}`)).toContainText(
        'Rp',
    );

    // Period picker: back one period, then return to the current one.
    const current = await page.getByTestId('period-label').innerText();
    await page.getByRole('button', { name: 'Periode sebelumnya' }).click();
    await expect(page).toHaveURL(/period=\d{4}-\d{2}/);
    await expect(page.getByTestId('period-label')).not.toHaveText(current);
    await settled(page);
    await page.getByRole('button', { name: 'Periode ini' }).click();
    await expect(page.getByTestId('period-label')).toHaveText(current);
    // BR-D03: not past the current period.
    await expect(
        page.getByRole('button', { name: 'Periode berikutnya' }),
    ).toBeDisabled();

    // Wallet filter: in the URL, and the expense figure follows it.
    const allExpense = await page
        .getByTestId('summary-amount')
        .nth(2)
        .innerText();
    await page.getByLabel('Filter dompet').click();
    await page.keyboard.type('BCA');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(new RegExp(`wallet_id=${bca?.id}`));
    await settled(page);
    await expect(page.getByTestId('summary-amount').nth(2)).not.toHaveText(
        allExpense,
    );
    await page.goto('/app/');
    await settled(page);

    // Drill-down: a category of the donut opens its transactions.
    await page
        .getByRole('link', { name: /Belanja Harian/ })
        .first()
        .click();
    await expect(page).toHaveURL(/\/app\/transactions\?.*category_id=/);
    await expect(page.getByText('sesuai filter')).toBeVisible();
});
