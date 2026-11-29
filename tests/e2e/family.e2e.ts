import { dbOne } from './support/db';
import { expect, test } from './support/fixtures';
import { signIn } from './support/sign-in';

/*
 * Family members in the SPA (docs/test-cases/family.md): the owner sees the
 * members, invites with a role, the invitation link explains why it cannot
 * be used by someone else, and the owner revokes it. Joining itself is
 * covered by the API test FAM-03 (needs a second verified account).
 */

const EMAIL = 'tamu-e2e@budgeting.test';

// 401: first GET /me before signing in; 404: the revoked/unknown invitation.
test.use({
    allowedConsoleErrors: { patterns: [/status of 401/, /status of 404/] },
});

test('invite with a role, open the link as someone else, then revoke', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/members');

    await expect(page.getByTestId('member-row').first()).toBeVisible();
    await expect(
        page.getByTestId('member-row').filter({ hasText: '(kamu)' }),
    ).toContainText('Pemilik');

    await page.getByLabel('Email').fill(EMAIL);
    await page.locator('#invite-role').selectOption('viewer');
    await page.getByRole('button', { name: 'Kirim undangan' }).click();

    await expect(page.getByText('Menunggu konfirmasi')).toBeVisible();
    await expect(page.getByText(EMAIL, { exact: true })).toBeVisible();

    const invitation = dbOne(
        'SELECT role, token, accepted_at FROM invitations WHERE email = ?',
        [EMAIL],
    );
    expect(invitation).toMatchObject({ role: 'viewer', accepted_at: null });

    // The owner is signed in, not the invited email (BR-I02).
    await page.goto(`/invitations/${String(invitation?.token)}`);
    await expect(page.getByTestId('invitation-summary')).toContainText(
        'Hanya lihat',
    );
    await expect(
        page.getByText('Undangan ini untuk alamat email lain.', {
            exact: false,
        }),
    ).toBeVisible();
    await expect(
        page.getByRole('button', { name: 'Terima undangan' }),
    ).toHaveCount(0);

    await page.goto('/members');
    await page
        .getByRole('button', { name: `Batalkan undangan ${EMAIL}` })
        .click();
    await expect(page.getByText('Undangan dibatalkan.')).toBeVisible();
    expect(
        dbOne('SELECT COUNT(*) AS n FROM invitations WHERE email = ?', [EMAIL]),
    ).toEqual({ n: 0 });

    // A revoked link is gone.
    await page.goto(`/invitations/${String(invitation?.token)}`);
    await expect(page.getByText('Undangan tidak ditemukan.')).toBeVisible();
});

test('an invitation link from an email sent during the migration (/app/...) still opens', async ({
    page,
}) => {
    await signIn(page);
    await page.goto('/app/invitations/sudah-tidak-ada');
    await expect(page).toHaveURL(/:\d+\/invitations\/sudah-tidak-ada$/);
    await expect(page.getByText('Undangan tidak ditemukan.')).toBeVisible();
});
