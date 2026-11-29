import type { Page } from '@playwright/test';
import { dbOne } from './support/db';
import { DEMO } from './support/env';
import { settled } from './support/settle';
import { expect, test } from './support/fixtures';

/*
 * Notifications in the SPA (M4, docs/test-cases/notifications.md): a budget
 * set below what is already spent sends the alert to every member (BR-F05).
 * Ayah taps it in the list: read for him only and the budget page of that
 * period opens (NOT-02). Ibu marks all as read (NOT-03). Checked on the page
 * and in the database; the budget is deleted at the end.
 */
test.use({
    allowedConsoleErrors: { patterns: [/status of 401/] },
});

const CATEGORY = 'Makanan & Minuman';

async function signIn(
    page: Page,
    account: { email: string; password: string },
): Promise<void> {
    await page.context().clearCookies();
    await page.goto('/app/login');
    await page.getByLabel('Email').fill(account.email);
    await page.getByLabel('Password', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await expect(page).toHaveURL(/\/app\/$/);
    await settled(page);
}

function unreadOf(email: string): number {
    return Number(
        dbOne(
            `SELECT COUNT(*) AS total FROM notifications n
             JOIN users u ON u.id = n.notifiable_id
             WHERE u.email = ? AND n.read_at IS NULL`,
            [email],
        )?.total,
    );
}

test('a budget alert reaches the bell, opens its budget and is read', async ({
    page,
}) => {
    await signIn(page, DEMO.owner);

    // A budget of 1rb on a category with spending this period: alert sent.
    await page.goto('/app/budgets');
    await page.getByRole('button', { name: 'Tambah', exact: true }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('#budget-category').click();
    await page.keyboard.type(CATEGORY);
    await page.keyboard.press('Enter');
    await dialog.getByLabel('Nominal budget').fill('1rb');
    await dialog.getByRole('button', { name: 'Simpan' }).click();
    await expect(page.getByText('Budget disimpan.')).toBeVisible();

    const ownerBefore = unreadOf(DEMO.owner.email);
    const memberBefore = unreadOf(DEMO.member.email);
    expect(ownerBefore).toBeGreaterThan(0);
    expect(memberBefore).toBeGreaterThan(0);

    // The bell opens the SPA list (not the old Inertia page).
    await page
        .getByRole('link', { name: /Notifikasi, \d+ belum dibaca/ })
        .click();
    await expect(page).toHaveURL(/\/app\/notifications$/);
    await expect(
        page.getByRole('heading', { name: 'Notifikasi', level: 2 }),
    ).toBeVisible();

    // NOT-02: tapping marks it read (for Ayah only) and opens its period.
    await page
        .getByRole('button', { name: new RegExp(`Budget ${CATEGORY}`) })
        .first()
        .click();
    await expect(page).toHaveURL(/\/app\/budgets\?period=\d{4}-\d{2}$/);
    await expect(
        page.getByRole('progressbar', { name: new RegExp(CATEGORY) }),
    ).toBeVisible();
    expect(unreadOf(DEMO.owner.email)).toBe(ownerBefore - 1);
    expect(unreadOf(DEMO.member.email)).toBe(memberBefore);

    // NOT-03: Ibu marks everything read; the bell loses its count.
    await signIn(page, DEMO.member);
    await page
        .getByRole('link', { name: /Notifikasi, \d+ belum dibaca/ })
        .click();
    await page.getByRole('button', { name: 'Tandai semua dibaca' }).click();
    await expect(
        page.getByText('Semua notifikasi ditandai dibaca.'),
    ).toBeVisible();
    await expect(
        page.getByRole('button', { name: 'Tandai semua dibaca' }),
    ).toBeHidden();
    await expect(
        page.getByRole('link', { name: 'Notifikasi', exact: true }),
    ).toBeVisible();
    expect(unreadOf(DEMO.member.email)).toBe(0);

    // Leave the demo family as it was for the other specs.
    await signIn(page, DEMO.owner);
    await page.goto('/app/budgets');
    page.once('dialog', (confirm) => void confirm.accept());
    await page
        .getByRole('button', { name: `Hapus budget ${CATEGORY}` })
        .click();
    await expect(page.getByText('Budget dihapus.')).toBeVisible();
});
