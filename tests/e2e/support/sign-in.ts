import type { Page } from '@playwright/test';
import { expect } from '@playwright/test';
import { DEMO } from './env';
import { settled } from './settle';

/*
 * Signs in through the SPA login page and waits for the home page to load.
 * SPA specs start signed out (no stored session), so the first GET /me
 * answers 401: specs allow it with
 *   test.use({ allowedConsoleErrors: { patterns: [/status of 401/] } }).
 * Login is throttled per email and minute: one sign-in per flow.
 */
export async function signIn(
    page: Page,
    account: { email: string; password: string } = DEMO.owner,
): Promise<void> {
    await page.context().clearCookies();
    await page.goto('/app/login');
    await page.getByLabel('Email').fill(account.email);
    await page.getByLabel('Password', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await expect(page).toHaveURL(/\/app\/$/);
    await settled(page);
}
