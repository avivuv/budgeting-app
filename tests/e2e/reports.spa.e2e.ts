import { dbOne } from './support/db';
import { expect, test } from './support/fixtures';
import { signIn } from './support/sign-in';

/*
 * Reports in the SPA (M4, docs/test-cases/reports.md): every report opens,
 * the filter lives in the URL, the totals match the stored transactions
 * (INV-03) and the downloads carry the same filter.
 */
test.use({ allowedConsoleErrors: { patterns: [/status of 401/] } });

function rupiah(amount: number): string {
    return `Rp ${amount.toLocaleString('id-ID')}`;
}

/** Expense of the demo family over a range, straight from the database. */
function storedExpense(from: string, to: string): number {
    const row = dbOne(
        `SELECT COALESCE(SUM(t.amount), 0) AS total FROM transactions t
         JOIN families f ON f.id = t.family_id
         WHERE f.name = 'Keluarga Demo' AND t.type = 'expense'
           AND t.deleted_at IS NULL AND t.date BETWEEN ? AND ?`,
        [from, to],
    );

    return Number(row?.total ?? 0);
}

test('every report opens from the menu, with the totals of the stored transactions', async ({
    page,
}) => {
    await signIn(page);

    await page.getByRole('link', { name: 'Laporan' }).first().click();
    await expect(page).toHaveURL(/\/app\/reports$/);
    await expect(
        page.getByRole('table', { name: 'Arus kas per periode' }),
    ).toBeVisible();

    // [REP-10] No range → the current period, which is also the first
    // quick range; [INV-03] its expense is the stored one.
    const totals = await page.getByTestId('report-totals').textContent();
    await page.getByRole('button', { name: 'Periode ini' }).click();
    await expect(page).toHaveURL(/from=.*&to=/);
    const url = new URL(page.url());
    const expense = storedExpense(
        url.searchParams.get('from') ?? '',
        url.searchParams.get('to') ?? '',
    );
    await expect(page.getByTestId('report-totals')).toHaveText(totals ?? '');
    await expect(page.getByTestId('report-totals')).toContainText(
        `−${rupiah(expense)}`,
    );

    const tabs = page.getByRole('navigation', { name: 'Jenis laporan' });
    for (const name of [
        'Kategori',
        'Anggota',
        'Dompet',
        'Budget',
        'Tahunan',
        'Merchant',
        'Tag',
        'Arus kas',
    ]) {
        await tabs.getByRole('button', { name, exact: true }).click();
        await expect(
            tabs.getByRole('button', { name, exact: true }),
        ).toHaveAttribute('aria-current', 'page');
    }
    await expect(page).toHaveURL(/tab=cashflow/);
});

test('[REP-08] a quick range moves the URL and the category totals follow it', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/app/reports?tab=categories');

    await page.getByRole('button', { name: 'Periode lalu' }).click();
    await expect(page).toHaveURL(
        /tab=categories&from=(\d{4}-\d{2}-\d{2})&to=(\d{4}-\d{2}-\d{2})/,
    );
    const url = new URL(page.url());
    const from = url.searchParams.get('from') ?? '';
    const to = url.searchParams.get('to') ?? '';
    await expect(
        page.getByRole('button', { name: 'Periode lalu' }),
    ).toHaveClass(/bg-primary/);

    await expect(page.getByTestId('report-totals')).toContainText(
        `−${rupiah(storedExpense(from, to))}`,
    );
    await expect(
        page.getByRole('table', { name: 'Total per kategori' }),
    ).toBeVisible();

    // The income split keeps the range.
    await page.getByLabel('Jenis kategori').selectOption('income');
    await expect(page).toHaveURL(
        new RegExp(`from=${from}&to=${to}&type=income`),
    );

    // A bookmarked link opens the same report (old /reports links too).
    await page.goto(`/reports?tab=categories&from=${from}&to=${to}`);
    await expect(page).toHaveURL(/\/app\/reports\?/);
    await expect(page.getByTestId('report-totals')).toContainText(
        `−${rupiah(storedExpense(from, to))}`,
    );
});

test('[REP-11] [REP-12] downloads Excel and PDF of the report on screen', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/app/reports?tab=wallets');
    await expect(
        page.getByRole('table', { name: 'Mutasi per dompet' }),
    ).toBeVisible();

    const [excel] = await Promise.all([
        page.waitForEvent('download'),
        page.getByTestId('export-xlsx').click(),
    ]);
    expect(excel.suggestedFilename()).toMatch(/^laporan-dompet-.*\.xlsx$/);

    const [pdf] = await Promise.all([
        page.waitForEvent('download'),
        page.getByTestId('export-pdf').click(),
    ]);
    expect(pdf.suggestedFilename()).toMatch(/^laporan-dompet-.*\.pdf$/);
});
