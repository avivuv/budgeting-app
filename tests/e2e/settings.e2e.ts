import { dbOne } from './support/db';
import { DEMO } from './support/env';
import { expect, test } from './support/fixtures';
import { settled } from './support/settle';
import { signIn } from './support/sign-in';
import { totp } from './support/totp';

/*
 * Profile, security and API tokens in the SPA (docs/test-cases/settings.md):
 * the demo member changes her own account like a person would, and every
 * change is undone before the flow ends (the other specs use these accounts).
 */
test.use({
    allowedConsoleErrors: {
        patterns: [/status of 401/, /status of 403/, /status of 422/],
    },
});

const ibuId = () =>
    Number(
        dbOne('select id from users where email = ?', [DEMO.member.email])?.id,
    );

test('[SET-01] the member renames herself and picks the dark theme', async ({
    page,
}) => {
    await signIn(page, DEMO.member);

    await page.getByTestId('user-menu').click();
    await page.getByRole('menuitem', { name: 'Pengaturan' }).click();
    await expect(page).toHaveURL(/\/settings\/profile$/);

    await page.getByLabel('Nama').fill('Ibu Ani');
    await page.getByRole('button', { name: 'Simpan' }).click();
    await expect(page.getByText('Profil disimpan.')).toBeVisible();

    await page.getByRole('radio', { name: 'Gelap' }).click();
    await expect(page.locator('html')).toHaveClass(/dark/);
    await expect
        .poll(() =>
            dbOne('select name, appearance from users where id = ?', [ibuId()]),
        )
        .toEqual({ name: 'Ibu Ani', appearance: 'dark' });

    // Read back after a full reload: the values come from the account.
    await page.reload();
    await expect(page.getByLabel('Nama')).toHaveValue('Ibu Ani');
    await expect(page.getByRole('radio', { name: 'Gelap' })).toHaveAttribute(
        'aria-checked',
        'true',
    );

    // Undo.
    await page.getByLabel('Nama').fill('Ibu Demo');
    await page.getByRole('button', { name: 'Simpan' }).click();
    await expect(page.getByText('Profil disimpan.')).toBeVisible();
    await page.getByRole('radio', { name: 'Ikuti perangkat' }).click();
    await expect
        .poll(() =>
            dbOne('select appearance from users where id = ?', [ibuId()]),
        )
        .toEqual({ appearance: 'system' });
});

test('[SET-22] a wrong current password changes nothing; [SET-03/04] two-factor on and off', async ({
    page,
}) => {
    await signIn(page, DEMO.member);
    await page.goto('/settings/security');
    await expect(page.getByTestId('two-factor-status')).toHaveText(
        'Belum aktif',
    );

    // SET-22: the password stays.
    const hashBefore = dbOne('select password from users where id = ?', [
        ibuId(),
    ])?.password;
    await page.getByLabel('Password sekarang').fill('salah-sekali');
    await page
        .getByLabel('Password baru', { exact: true })
        .fill('rahasia-baru-1');
    await page.getByLabel('Ulangi password baru').fill('rahasia-baru-1');
    await page.getByRole('button', { name: 'Simpan password' }).click();
    await expect(page.getByText('Password salah.')).toBeVisible();
    expect(
        dbOne('select password from users where id = ?', [ibuId()])?.password,
    ).toBe(hashBefore);

    // SET-03: QR + key, then the code from the "authenticator app".
    await settled(page);
    await page.getByRole('button', { name: 'Aktifkan' }).click();
    await page
        .getByLabel('Password', { exact: true })
        .fill(DEMO.member.password);
    await page.getByRole('button', { name: 'Lanjutkan' }).click();
    await expect(
        page.getByTestId('two-factor-qr').locator('svg'),
    ).toBeVisible();
    const key = (await page.getByTestId('two-factor-key').textContent()) ?? '';
    await page.getByLabel('Kode 6 digit').fill(totp(key.trim()));
    await page.getByRole('button', { name: 'Aktifkan' }).click();

    await expect(page.getByTestId('recovery-codes').locator('li')).toHaveCount(
        8,
    );
    await page.getByRole('button', { name: 'Selesai' }).click();
    await expect(page.getByTestId('two-factor-status')).toContainText('Aktif');
    expect(
        dbOne('select two_factor_confirmed_at from users where id = ?', [
            ibuId(),
        ])?.two_factor_confirmed_at,
    ).not.toBeNull();

    // SET-04: off again (with the password).
    await page.getByRole('button', { name: 'Matikan' }).click();
    await page
        .getByLabel('Password', { exact: true })
        .fill(DEMO.member.password);
    await page.getByRole('button', { name: 'Lanjutkan' }).click();
    await expect(
        page.getByText('Autentikasi dua faktor dimatikan.'),
    ).toBeVisible();
    await expect(page.getByTestId('two-factor-status')).toHaveText(
        'Belum aktif',
    );
    expect(
        dbOne('select two_factor_secret from users where id = ?', [ibuId()])
            ?.two_factor_secret,
    ).toBeNull();
});

test('[SET-06] a read-only token reads, cannot write, and stops working once revoked', async ({
    page,
    request,
}) => {
    await signIn(page, DEMO.member);
    await page.goto('/settings/api-tokens');

    await page.getByLabel('Nama token').fill('Spreadsheet');
    await page.getByRole('button', { name: 'Buat token' }).click();
    const plain =
        (await page.getByTestId('new-token-value').textContent())?.trim() ?? '';
    expect(plain).toMatch(/^\d+\|/);
    const row = page
        .getByTestId('token-row')
        .filter({ hasText: 'Spreadsheet' });
    await expect(row).toContainText('Baca saja');

    const auth = {
        Authorization: `Bearer ${plain}`,
        Accept: 'application/json',
    };
    expect(
        (await request.get('/api/v1/wallets', { headers: auth })).status(),
    ).toBe(200);
    expect(
        (
            await request.patch('/api/v1/me', {
                headers: auth,
                data: { name: 'Lewat token' },
            })
        ).status(),
    ).toBe(403);

    await row.getByRole('button', { name: 'Cabut token Spreadsheet' }).click();
    await page.getByRole('button', { name: 'Cabut', exact: true }).click();
    await expect(page.getByText('Token "Spreadsheet" dicabut.')).toBeVisible();
    await expect(row).toHaveCount(0);
    expect(
        (await request.get('/api/v1/wallets', { headers: auth })).status(),
    ).toBe(401);
});

test('[SET-25] the owner of a family with members cannot delete the account', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/settings/profile');

    await page.getByTestId('delete-account').click();
    await page
        .getByLabel('Password', { exact: true })
        .fill(DEMO.owner.password);
    await page.getByRole('button', { name: 'Hapus akun saya' }).click();

    await expect(
        page.getByText('Pemilik tidak bisa keluar dari keluarga.', {
            exact: false,
        }),
    ).toBeVisible();
    expect(
        dbOne('select count(*) as n from users where email = ?', [
            DEMO.owner.email,
        ])?.n,
    ).toBe(1);
});

test('links from the migration (/app/...) still open the page', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/app/settings/security');

    await expect(page).toHaveURL(/:\d+\/settings\/security$/);
    await expect(page.getByText('Ganti password')).toBeVisible();
});
