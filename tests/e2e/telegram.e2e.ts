import { expect, test } from './support/fixtures';
import { signIn } from './support/sign-in';
import { dbOne } from './support/db';

test.use({ allowedConsoleErrors: { patterns: [/status of 401/] } });

test('[TG-22] creates a private link and local QR and saves Telegram family preferences', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/settings/telegram');
    await page
        .getByRole('button', { name: 'Hubungkan akun Telegram', exact: true })
        .click();
    const card = page.getByTestId('telegram-link-code');
    await expect(
        card.getByRole('link', { name: 'Buka bot Telegram' }),
    ).toHaveAttribute(
        'href',
        /^https:\/\/t\.me\/BudgetTestBot\?start=[A-Za-z0-9]{32}$/,
    );
    await expect(
        card.getByRole('img', { name: 'QR untuk menghubungkan Telegram' }),
    ).toBeVisible();
    await page.getByLabel('Tampilkan saldo lewat /saldo di grup').check();
    await page
        .getByRole('button', { name: 'Simpan pengaturan keluarga' })
        .click();
    await expect(page.getByText('Pengaturan Telegram disimpan.')).toBeVisible();
    const settings = dbOne(
        'SELECT settings FROM families WHERE id = (SELECT current_family_id FROM users WHERE email = ?)',
        ['demo@budgeting.test'],
    );
    expect(JSON.parse(String(settings?.settings))).toMatchObject({
        group_show_balance: true,
    });
    await page.reload();
    await expect(
        page.getByLabel('Tampilkan saldo lewat /saldo di grup'),
    ).toBeChecked();
    await expect(
        page.getByRole('button', { name: 'Buat kode grup' }),
    ).toBeDisabled();
});
