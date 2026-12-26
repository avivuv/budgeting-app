/*
 * Environment of the E2E server and setup commands. Real environment
 * variables win over .env in Laravel, so this never touches the
 * development or test databases.
 */
export const E2E_PORT = 8124;

export const php = process.env.PHP ?? 'php';

export const e2eEnv: Record<string, string> = {
    APP_ENV: 'local',
    APP_DEBUG: 'true',
    APP_URL: `http://127.0.0.1:${E2E_PORT}`,
    DB_DATABASE: 'budgeting_app_e2e',
    ACTIVITY_DB_DATABASE: 'budgeting_app_log_e2e',
    CACHE_STORE: 'database',
    SESSION_DRIVER: 'database',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array',
    TELESCOPE_ENABLED: 'false',
    RECEIPT_PARSER: 'fake',
    UPLOADS_DISK: 'local',
    // Specs sign in one after another; the production default (5) would block
    // the sixth (AUTH-23 covers the real limit).
    LOGIN_ATTEMPTS_PER_MINUTE: '100',
    // Same for the API: back-to-back SPA specs as one user pass 60 requests
    // a minute (ERR-07 covers the real limit).
    API_REQUESTS_PER_MINUTE: '1000',
    // The SPA is served by the E2E server itself (not the .env domains).
    SANCTUM_STATEFUL_DOMAINS: `127.0.0.1:${E2E_PORT}`,
    // On Windows "artisan serve" answers one request at a time; with Xdebug
    // loaded each takes ~0.6s and the ten dashboard widgets miss the 5s
    // assertions. The E2E server never needs a debugger.
    XDEBUG_MODE: 'off',
    TELEGRAM_BOT_TOKEN: '123456:e2e-fake-token',
    TELEGRAM_BOT_USERNAME: 'BudgetTestBot',
    TELEGRAM_WEBHOOK_SECRET: 'e2e-test-secret',
};

export const DEMO = {
    owner: { email: 'demo@budgeting.test', password: 'password' },
    member: { email: 'ibu@budgeting.test', password: 'password' },
};
