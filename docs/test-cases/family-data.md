# Test Case — Export Data & Hapus Keluarga

**Aksi**: tombol "Unduh semua data (ZIP)" dan "Hapus keluarga" (konfirmasi password) untuk Owner (BR-I08).
**Logika**: hanya Owner yang boleh mengunduh seluruh data (ZIP berisi `family.json`, `transactions.csv`, dan file struk) serta menghapus keluarga (soft delete 30 hari) · anggota yang `current_family_id`-nya di keluarga terhapus dipindahkan ke keluarga lain atau `null` · keluarga lain → 404 (BR-I06) · aktivitas tercatat di activity log (BR-B14).
**Kontrak**: [api-contracts/family-data.md](../api-contracts/family-data.md) · Test: `tests/Feature/Api/V1/FamilyDataTest.php`

Data awal = keluarga golden (Ayah owner, Ibu member).

## Positif

| ID     | Skenario (yang dilakukan user)                                           | Hasil yang diharapkan                                                                                                                                               |
| ------ | ------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| FDT-01 | Owner mengunduh export data keluarga (`GET /family/export`)              | 200 `application/zip`; ZIP valid berisi `family.json` (data keluarga & transaksi), `transactions.csv`, & file struk; tercatat di activity log                       |
| FDT-02 | Owner menghapus keluarga dengan password benar (`DELETE /families/{id}`) | 200; keluarga ter-soft-delete (`deleted_at` terisi); `current_family_id` anggota pindah atau `null`; `/me` tidak lagi memuat keluarga itu; tercatat di activity log |

## Negatif

| ID     | Skenario                                                                | Hasil yang diharapkan                                  |
| ------ | ----------------------------------------------------------------------- | ------------------------------------------------------ |
| FDT-21 | Admin, Member, atau Viewer mengunduh export (`GET /family/export`)      | 403 (BR-I08)                                           |
| FDT-22 | Admin, Member, atau Viewer menghapus keluarga (`DELETE /families/{id}`) | 403; keluarga tetap aktif (`deleted_at` null) (BR-I08) |
| FDT-23 | Owner menghapus keluarga dengan password salah                          | 422 `password`; keluarga tetap aktif                   |
| FDT-24 | Token `write` tanpa `read` export / token `read` menghapus keluarga     | 403                                                    |
| FDT-25 | User menghapus keluarga yang bukan miliknya                             | 404 (BR-I06)                                           |
