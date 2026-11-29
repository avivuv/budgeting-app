import { fileURLToPath, URL } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vite-plus';

/*
 * Web SPA (docs/15-frontend-architecture.md). Pages live at the site root
 * (Laravel answers every page path with the shell, SpaController); the built
 * files go to public/spa/ and are served from /spa/. In development Vite
 * proxies the API, Sanctum and the few Fortify session endpoints the SPA
 * calls to the Laragon site, so the session cookie stays on one origin.
 */
const backend = process.env.BACKEND_URL ?? 'http://budgeting-app.test';

export default defineConfig(({ command }) => ({
    // Built files are served from /spa/; the dev server serves the pages at /.
    base: command === 'build' ? '/spa/' : '/',
    plugins: [tailwindcss(), vue()],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./src', import.meta.url)),
        },
    },
    server: {
        port: 5173,
        proxy: {
            '/api': { target: backend, changeOrigin: true },
            '/sanctum': { target: backend, changeOrigin: true },
            '/user/passkeys': { target: backend, changeOrigin: true },
            '/user/confirm-password': { target: backend, changeOrigin: true },
        },
    },
    build: {
        outDir: '../public/spa',
        emptyOutDir: true,
    },
    test: {
        environment: 'happy-dom',
        include: ['src/**/*.test.ts'],
    },
    lint: {
        ignorePatterns: [
            'node_modules/**',
            'src/core/components/ui/**',
            'src/core/api/schema.d.ts',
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
            'src/core/components/ui/**',
            'src/core/api/schema.d.ts',
            'openapi.json',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'src/assets/app.css',
        },
    },
}));
