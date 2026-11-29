/// <reference types="node" />
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative, sep } from 'node:path';
import { describe, expect, it } from 'vite-plus/test';

/*
 * Import boundaries from docs/15-frontend-architecture.md §9:
 * - shared code (components, composables, layouts, lib, types, pages) never imports a feature module;
 */

const root = join(process.cwd(), 'resources', 'js');

function files(dir: string): string[] {
    return readdirSync(dir).flatMap((entry) => {
        const path = join(dir, entry);

        if (statSync(path).isDirectory()) {
            return entry === '__tests__' ? [] : files(path);
        }

        return /\.(ts|vue)$/.test(entry) ? [path] : [];
    });
}

function imports(path: string): string[] {
    const source = readFileSync(path, 'utf8');

    return [...source.matchAll(/from\s+['"]([^'"]+)['"]/g)].map((m) => m[1]);
}

const rel = (path: string) => relative(root, path).split(sep).join('/');

describe('frontend module boundaries', () => {
    it('keeps shared code independent of feature modules', () => {
        const shared = [
            'components',
            'composables',
            'layouts',
            'lib',
            'types',
            'pages',
        ];
        const violations = shared
            .flatMap((dir) => files(join(root, dir)))
            .flatMap((file) =>
                imports(file)
                    .filter((spec) => spec.startsWith('@/modules'))
                    .map((spec) => `${rel(file)} -> ${spec}`),
            );

        expect(violations).toEqual([]);
    });

    // The feature modules all moved to the SPA (M4): frontend/src has its
    // own boundary test for them.
});
