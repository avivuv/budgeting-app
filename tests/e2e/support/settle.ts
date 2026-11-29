import type { Page } from '@playwright/test';

/*
 * The SPA home loads the summary and then each dashboard widget as its own
 * request. `php artisan serve` on Windows answers one request at a time
 * (PHP_CLI_SERVER_WORKERS is not supported there), so a click right after
 * landing would wait behind those requests for the next page's code. Specs
 * wait here first; a real server (php-fpm) answers them in parallel.
 */
export async function settled(page: Page): Promise<void> {
    await page.waitForLoadState('networkidle');
}
