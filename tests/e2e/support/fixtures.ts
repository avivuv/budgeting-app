import { expect, test as base } from '@playwright/test';

/*
 * Every E2E test fails on uncaught page errors or console errors, so a
 * broken component cannot hide behind a passing assertion.
 *
 * A spec may allow specific, expected messages with
 *   test.use({ allowedConsoleErrors: { patterns: [/status of 401/] } });
 * e.g. a visitor's first GET /me answers 401 by design before sign-in.
 * (The option wraps the list in an object: a bare array would be read as a
 * fixture dependency list by Playwright.)
 */
export const test = base.extend<{
    consoleErrors: string[];
    allowedConsoleErrors: { patterns: RegExp[] };
}>({
    allowedConsoleErrors: [{ patterns: [] }, { option: true }],

    consoleErrors: [
        async ({ page, allowedConsoleErrors }, use) => {
            const errors: string[] = [];
            const allowed = (message: string) =>
                allowedConsoleErrors.patterns.some((pattern) =>
                    pattern.test(message),
                );

            page.on('pageerror', (error) => errors.push(error.message));
            page.on('console', (message) => {
                if (message.type() === 'error' && !allowed(message.text())) {
                    errors.push(message.text());
                }
            });

            await use(errors);

            expect(errors, 'browser errors').toEqual([]);
        },
        { auto: true },
    ],
});

export { expect };
