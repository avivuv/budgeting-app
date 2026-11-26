import { dbOne } from './support/db';
import { expect, test } from './support/fixtures';

test('an invitation is sent with the selected role', async ({ page }) => {
    await page.goto('/members');

    await page.locator('#invite-email').fill('tamu-e2e@budgeting.test');
    await page.locator('#invite-role').selectOption({ index: 0 });
    const role = await page.locator('#invite-role').inputValue();
    await page
        .getByRole('button', { name: /Undang|Kirim/ })
        .first()
        .click();

    await expect(
        page.getByText('tamu-e2e@budgeting.test').first(),
    ).toBeVisible();
    expect(
        dbOne('SELECT role FROM invitations WHERE email = ?', [
            'tamu-e2e@budgeting.test',
        ]),
    ).toEqual({ role });
});
