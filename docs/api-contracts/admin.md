# Super Admin

Skenario: [admin](../test-cases/admin.md). Semua endpoint di `/api/v1/admin`, wajib login dan `is_super_admin`; tidak membutuhkan keanggotaan atau keluarga aktif. Header `X-Family-Id` tidak memengaruhi akses admin. Token wajib memiliki ability `read` untuk GET dan `write` untuk PATCH. User biasa menerima 403, tamu 401.

## GET /admin/families

Filter opsional: `search` (nama/slug, maksimal 100 karakter), `status` (`active` / `suspended`), `page` (integer positif). Pagination 20 keluarga per halaman, urut ID terbaru. Keluarga soft-deleted tidak ditampilkan.

Response 200: `{ data: AdminFamily[], links, meta }` (pagination Laravel).

`AdminFamily`: `id`, `name`, `slug`, `members_count`, `receipt_quota_monthly` (integer), `suspended_at` (ISO/null), `created_at` (ISO/null).

## PATCH /admin/families/{id}

Body: satu atau kedua field `receipt_quota_monthly` (integer 0–1000000) dan `suspended` (boolean). Nol menonaktifkan scan baru. Perubahan kuota tidak mereset pemakaian bulan berjalan. Suspend/aktifkan ulang menetapkan keadaan yang diminta sehingga retry tidak membalik status. Semua perubahan dicatat dengan aktor di activity log keluarga (BR-B14).

Response 200: `{ data: AdminFamily }`. Payload kosong atau field tidak valid → 422. ID tidak ada/soft-deleted → 404. Field lain (termasuk `is_super_admin`, nama, settings) tidak diubah. Suspend menolak baca/tulis anggota lewat API (BR-I05); panel admin tetap bisa diakses.

`GET /me` menambahkan boolean `is_super_admin` untuk navigasi SPA. Panel tersedia di `/admin/families`; user tanpa hak dialihkan dari halaman tersebut.
