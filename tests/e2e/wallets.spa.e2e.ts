import type { Page } from '@playwright/test';
import { DEMO } from './support/env';
import { dbOne } from './support/db';
import { settled } from './support/settle';
import { expect, test } from './support/fixtures';

/*
 * Wallets in the SPA (M4): the list with balances computed by the server
 * (BR-C01/C02), creating a wallet from a free-form amount (BR-A03), the
 * refusal to delete a wallet that already has transactions (BR-C05) and
 * archiving instead — checked on the page and in the database.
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

test('the owner sees, adds and archives wallets', async ({ page }) => {
    await signIn(page);

    // The menu entry now opens the SPA page, not the old one.
    await page.getByRole('link', { name: 'Dompet' }).click();
    await expect(page).toHaveURL(/\/app\/wallets$/);
    await expect(
        page.getByRole('heading', { name: 'Dompet', level: 2 }),
    ).toBeVisible();

    const bca = dbOne('SELECT id FROM wallets WHERE name = ?', ['BCA']) as
        | { id: number }
        | undefined;
    expect(bca).toBeDefined();
    await expect(page.getByTestId(`wallet-name-${bca?.id}`)).toHaveText('BCA');

    // Money is formatted by the server and never summed in the browser.
    await expect(page.getByTestId('total-balance')).toContainText('Rp');

    // A wallet with transactions cannot be deleted (BR-C05): it stays.
    const used = dbOne(
        `SELECT w.id, w.name FROM wallets w
         JOIN transactions t ON t.wallet_id = w.id
         ORDER BY w.id LIMIT 1`,
    ) as { id: number; name: string } | undefined;
    expect(used).toBeDefined();

    page.once('dialog', (confirm) => void confirm.accept());
    await page
        .getByRole('button', { name: `Aksi dompet ${used?.name}` })
        .click();
    await page.getByRole('menuitem', { name: 'Hapus' }).click();

    await expect(
        page.getByText('Dompet sudah memiliki transaksi', { exact: false }),
    ).toBeVisible();
    expect(
        dbOne('SELECT COUNT(*) AS total FROM wallets WHERE id = ?', [
            used?.id ?? 0,
        ]),
    ).toEqual({ total: 1 });

    // A new wallet keeps the chosen type and the parsed opening balance.
    await page.getByRole('button', { name: 'Tambah dompet' }).click();
    const dialog = page.getByRole('dialog');
    await dialog.getByLabel('Nama').fill('Mandiri E2E');
    await dialog.getByLabel('Jenis').selectOption({ label: 'Bank' });
    await dialog.getByLabel('Saldo awal').fill('1,5jt');
    await dialog.getByRole('button', { name: 'Simpan' }).click();

    await expect(dialog).toBeHidden();
    await expect(page.getByText('Mandiri E2E')).toBeVisible();
    expect(
        dbOne(
            'SELECT type, initial_balance FROM wallets WHERE name = ? ORDER BY id DESC LIMIT 1',
            ['Mandiri E2E'],
        ),
    ).toEqual({ type: 'bank', initial_balance: 1500000 });

    // Archiving keeps the wallet and drops it from the active total (BR-C02).
    await page
        .getByRole('button', { name: `Aksi dompet ${used?.name}` })
        .click();
    await page.getByRole('menuitem', { name: 'Arsipkan' }).click();

    await expect(page.getByText('Dompet diarsipkan.')).toBeVisible();
    await expect(
        page
            .getByRole('region', { name: 'Diarsipkan' })
            .getByText(used?.name ?? ''),
    ).toBeVisible();
    expect(
        dbOne('SELECT is_archived FROM wallets WHERE id = ?', [used?.id ?? 0]),
    ).toEqual({ is_archived: 1 });
});
