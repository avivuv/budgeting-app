import { dbOne } from './support/db';
import { expect, test } from './support/fixtures';
import { signIn } from './support/sign-in';

test.use({ allowedConsoleErrors: { patterns: [/status of 401/] } });

test('[ADM-08] super admin searches, changes quota and suspends then restores a family on a phone viewport', async ({
    page,
}) => {
    await signIn(page, {
        email: 'admin-e2e@budgeting.test',
        password: 'password',
    });
    await expect(
        page.getByRole('link', { name: 'Super Admin', exact: true }),
    ).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/admin/families');
    const family = dbOne(
        'SELECT id, name FROM families WHERE id = (SELECT current_family_id FROM users WHERE email = ?)',
        ['admin-e2e@budgeting.test'],
    );
    expect(family).toBeDefined();
    const name = String(family?.name);
    await page.getByLabel('Cari keluarga').fill(name);
    await page.getByRole('button', { name: 'Cari', exact: true }).click();
    const row = page.getByTestId('admin-family-row').filter({ hasText: name });
    await expect(row).toBeVisible();
    await row.getByRole('button', { name: `Kelola ${name}` }).click();
    await page.getByLabel('Kuota scan bulanan').fill('75');
    await page.getByLabel('Tangguhkan keluarga').check();
    await page.getByRole('button', { name: 'Simpan pengaturan' }).click();
    await expect(row).toContainText('Kuota 75 scan/bulan');
    await expect(row).toContainText('Ditangguhkan');
    expect(
        dbOne(
            'SELECT receipt_quota_monthly, suspended_at FROM families WHERE id = ?',
            [Number(family?.id)],
        ),
    ).toMatchObject({
        receipt_quota_monthly: 75,
        suspended_at: expect.any(String),
    });
    await page.reload();
    await expect(row).toBeVisible();
    await row.getByRole('button', { name: `Kelola ${name}` }).click();
    await page.getByLabel('Tangguhkan keluarga').uncheck();
    await page.getByRole('button', { name: 'Simpan pengaturan' }).click();
    await expect(row).toContainText('Aktif');
    expect(
        dbOne('SELECT suspended_at FROM families WHERE id = ?', [
            Number(family?.id),
        ]),
    ).toEqual({ suspended_at: null });
});

test('[ADM-08] ordinary members cannot open the admin page or see its menu', async ({
    page,
}) => {
    await signIn(page);
    await expect(
        page.getByRole('link', { name: 'Super Admin', exact: true }),
    ).toHaveCount(0);
    await page.goto('/admin/families');
    await expect(page).toHaveURL(/:\d+\/$/);
    await expect(
        page.getByRole('heading', { name: 'Super Admin', exact: true }),
    ).toHaveCount(0);
});
