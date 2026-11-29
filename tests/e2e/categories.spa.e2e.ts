import type { Page } from '@playwright/test';
import { dbOne } from './support/db';
import { DEMO } from './support/env';
import { settled } from './support/settle';
import { expect, test } from './support/fixtures';

/*
 * Categories in the SPA (M4): the two-level tree (BR-E01), a new category
 * with comma-separated keywords (BR-E05), renaming, the "in use" refusal
 * (BR-E03) and merging a category into another one — checked on the page and
 * in the database.
 *
 * One sign-in for the whole flow: login is throttled per email and minute.
 */
test.use({
    allowedConsoleErrors: { patterns: [/status of 401/, /status of 422/] },
});

async function signIn(page: Page): Promise<void> {
    await page.goto('/app/login');
    await page.getByLabel('Email').fill(DEMO.owner.email);
    await page
        .getByLabel('Password', { exact: true })
        .fill(DEMO.owner.password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await expect(page).toHaveURL(/\/app\/$/);
    await settled(page);
}

test('the owner manages the category tree', async ({ page }) => {
    await signIn(page);

    // The menu entry now opens the SPA page, not the old one.
    await page.getByRole('link', { name: 'Kategori' }).click();
    await expect(page).toHaveURL(/\/app\/categories$/);
    await expect(
        page.getByRole('heading', { name: 'Kategori', level: 2 }),
    ).toBeVisible();

    // Both groups come from the server, one card each.
    await expect(
        page.getByRole('button', { name: 'Tambah kategori pengeluaran' }),
    ).toBeVisible();
    await expect(
        page.getByRole('button', { name: 'Tambah kategori pemasukan' }),
    ).toBeVisible();

    // A new category keeps its type and its keywords (BR-E05).
    await page
        .getByRole('button', { name: 'Tambah kategori pengeluaran' })
        .click();
    const dialog = page.getByRole('dialog');
    await dialog.getByLabel('Nama').fill('Parkir E2E');
    await dialog.getByLabel('Kata kunci').fill('parkir, tol');
    await dialog.getByRole('button', { name: 'Simpan' }).click();

    await expect(dialog).toBeHidden();
    const created = dbOne(
        'SELECT id, type, keywords FROM categories WHERE name = ? ORDER BY id DESC LIMIT 1',
        ['Parkir E2E'],
    ) as { id: number; type: string; keywords: string } | undefined;
    expect(created).toBeDefined();
    expect(created?.type).toBe('expense');
    expect(JSON.parse(created?.keywords ?? '[]')).toEqual(['parkir', 'tol']);

    // The edit dialog opens filled in, so it saves without retyping anything.
    await page
        .getByRole('button', { name: 'Aksi kategori Parkir E2E' })
        .click();
    await page.getByRole('menuitem', { name: 'Ubah' }).click();
    await expect(dialog.getByLabel('Nama')).toHaveValue('Parkir E2E');
    await dialog.getByRole('button', { name: 'Simpan' }).click();
    await expect(dialog).toBeHidden();
    expect(
        dbOne('SELECT name, type FROM categories WHERE id = ?', [
            created?.id ?? 0,
        ]),
    ).toEqual({ name: 'Parkir E2E', type: 'expense' });

    // Archiving keeps the category but marks it (dark text, badge).
    await page
        .getByRole('button', { name: 'Aksi kategori Parkir E2E' })
        .click();
    await page.getByRole('menuitem', { name: 'Arsipkan' }).click();
    await expect(page.getByText('Kategori diarsipkan.')).toBeVisible();
    expect(
        dbOne('SELECT is_archived FROM categories WHERE id = ?', [
            created?.id ?? 0,
        ]),
    ).toEqual({ is_archived: 1 });

    // A sub-category is created under its parent (BR-E01) and shown indented.
    await page
        .getByRole('button', { name: 'Tambah kategori pengeluaran' })
        .click();
    await dialog.getByLabel('Nama').fill('Motor E2E');
    await dialog.getByLabel('Induk (opsional)').click();
    await page.keyboard.type('Transportasi');
    await page.keyboard.press('Enter');
    await dialog.getByRole('button', { name: 'Simpan' }).click();
    await expect(dialog).toBeHidden();

    const parent = dbOne('SELECT id FROM categories WHERE name = ?', [
        'Transportasi',
    ]) as { id: number } | undefined;
    expect(
        dbOne('SELECT parent_id FROM categories WHERE name = ?', ['Motor E2E']),
    ).toEqual({ parent_id: parent?.id });

    // A category already used by transactions cannot be deleted (BR-E03).
    const used = dbOne(
        `SELECT c.id, c.name FROM categories c
         JOIN transactions t ON t.category_id = c.id
         WHERE c.type = 'expense'
         ORDER BY c.id LIMIT 1`,
    ) as { id: number; name: string } | undefined;
    expect(used).toBeDefined();

    page.once('dialog', (confirm) => void confirm.accept());
    await page
        .getByRole('button', { name: `Aksi kategori ${used?.name}` })
        .click();
    await page.getByRole('menuitem', { name: 'Hapus' }).click();

    await expect(
        page.getByText('Kategori sudah dipakai transaksi'),
    ).toBeVisible();
    expect(
        dbOne('SELECT COUNT(*) AS total FROM categories WHERE id = ?', [
            used?.id ?? 0,
        ]),
    ).toEqual({ total: 1 });

    // Merging moves the transactions and deletes the source (BR-E03).
    const merged = dbOne(
        'SELECT id FROM categories WHERE name = ? ORDER BY id DESC LIMIT 1',
        ['Motor E2E'],
    ) as { id: number } | undefined;
    const target = dbOne('SELECT id FROM categories WHERE name = ?', [
        'Transportasi',
    ]) as { id: number } | undefined;

    await page
        .getByRole('button', { name: 'Aksi sub-kategori Motor E2E' })
        .click();
    await page.getByRole('menuitem', { name: 'Gabungkan' }).click();
    const merge = page.getByRole('dialog');
    await merge.getByLabel('Kategori tujuan').click();
    await page.keyboard.type('Transportasi');
    await page.keyboard.press('Enter');
    await merge.getByRole('button', { name: 'Gabungkan' }).click();

    await expect(merge).toBeHidden();
    await expect(page.getByText('Motor E2E')).toHaveCount(0);
    expect(
        dbOne('SELECT COUNT(*) AS total FROM categories WHERE id = ?', [
            merged?.id ?? 0,
        ]),
    ).toEqual({ total: 0 });
    expect(target).toBeDefined();
});
