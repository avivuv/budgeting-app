import { defineConfig } from 'vite-plus';

/*
 * Root tooling: format & lint of the Playwright E2E suite (tests/e2e) and
 * the repo's config and docs. The web SPA (frontend/) has its own config,
 * type check and tests (docs/15-frontend-architecture.md).
 */
export default defineConfig({
    lint: {
        ignorePatterns: [
            // Generated / copied files of the web SPA (frontend/ is a workspace package).
            'frontend/src/core/api/schema.d.ts',
            'frontend/src/core/components/ui/**',
            'vendor/**',
            'node_modules/**',
            'public/**',
            'storage/**',
            'bootstrap/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            'frontend/src/core/api/schema.d.ts',
            'frontend/src/core/components/ui/**',
            'vendor/**',
            'public/**',
            'storage/**',
            '.github/**',
            'composer.json',
            'resources/views/**',
        ],
    },
});
