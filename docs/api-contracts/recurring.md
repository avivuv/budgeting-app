# API Contract — Transaksi Berulang & Pengingat Tagihan

Skenario test: [test-cases/recurring.md](../test-cases/recurring.md) · Rule: BR-G01…G04, BR-A02/A03, BR-B09, BR-B13, BR-B14 · Konvensi umum: [README](README.md)

| Method | Path                     | Fungsi                           | Peran                      | Ability | Status  |
| ------ | ------------------------ | -------------------------------- | -------------------------- | ------- | ------- |
| GET    | `/recurring`             | daftar aturan transaksi berulang | semua anggota              | `read`  | ✅ baru |
| POST   | `/recurring`             | buat aturan berulang             | Owner, Admin, Member       | `write` | ✅ baru |
| PUT    | `/recurring/{id}`        | ubah aturan berulang             | Owner, Admin, atau pembuat | `write` | ✅ baru |
| PATCH  | `/recurring/{id}/toggle` | jeda / aktifkan aturan           | Owner, Admin, atau pembuat | `write` | ✅ baru |
| POST   | `/recurring/{id}/pay`    | konfirmasi "Sudah dibayar"       | Owner, Admin, atau pembuat | `write` | ✅ baru |
| DELETE | `/recurring/{id}`        | hapus aturan berulang            | Owner, Admin, atau pembuat | `write` | ✅ baru |

## Objek `RecurringRule`

| Field                                  | Tipe                         | Keterangan                                                                                |
| -------------------------------------- | ---------------------------- | ----------------------------------------------------------------------------------------- |
| `id`                                   | integer                      |                                                                                           |
| `type`, `type_label`                   | string, string               | `income` ("Pemasukan") · `expense` ("Pengeluaran")                                        |
| `amount`, `amount_formatted`           | integer, string              | > 0 (BR-A02)                                                                              |
| `wallet_id`, `wallet_name`             | integer, string              | dompet terkait                                                                            |
| `category_id`, `category_name`         | integer, string              | kategori sesuai `type`                                                                    |
| `note`                                 | string \| null               | catatan transaksi (maks 255)                                                              |
| `frequency`, `frequency_label`         | string, string               | `daily` ("Harian") · `weekly` ("Mingguan") · `monthly` ("Bulanan") · `yearly` ("Tahunan") |
| `interval`                             | integer                      | kelipatan frekuensi (≥ 1)                                                                 |
| `day_of_month`                         | integer \| null              | 1–31 untuk `monthly`/`yearly` (BR-G01)                                                    |
| `next_run_at`, `next_run_at_formatted` | date, string                 | tanggal jatuh tempo berikutnya (`YYYY-MM-DD`, `"31 Okt 2026"`)                            |
| `end_at`, `end_at_formatted`           | date \| null, string \| null | batas akhir aturan (BR-G04)                                                               |
| `auto_create`                          | boolean                      | `true` = buat otomatis; `false` = hanya pengingat (BR-G03)                                |
| `remind_days_before`                   | integer                      | 0–30 hari sebelum jatuh tempo                                                             |
| `is_active`                            | boolean                      | `false` bila dijeda user, melewati `end_at`, atau dompet/kategori arsip                   |
| `paused_reason`                        | string \| null               | alasan jeda otomatis (mis. dompet/kategori diarsipkan)                                    |
| `is_due`                               | boolean                      | `true` bila `is_active` dan `next_run_at <= hari ini`                                     |
| `can_edit`                             | boolean                      | boleh ubah/jeda/bayar/hapus sesuai BR-B09                                                 |
| `created_by`, `creator_name`           | integer, string              | pembuat aturan                                                                            |

---

### GET `/recurring`

**Response `200`** — `{ "data": RecurringRule[], "meta": { "can_create": true, "frequencies": [{ "value": "daily", "label": "Harian" }, ...] } }`. Urut: aktif & jatuh tempo terdekat di atas, lalu yang dijeda.

---

### POST `/recurring` — buat · PUT `/recurring/{id}` — ubah

| Field                | Tipe              | Wajib | Aturan                                                                | Contoh               |
| -------------------- | ----------------- | ----- | --------------------------------------------------------------------- | -------------------- |
| `type`               | enum              | ya    | `income` · `expense`                                                  | `"expense"`          |
| `amount`             | integer \| string | ya    | > 0, ≤ 999.999.999.999; teks diparse (BR-A03)                         | `"500rb"`            |
| `wallet_id`          | integer           | ya    | dompet keluarga sendiri dan aktif (tidak diarsipkan)                  | `1`                  |
| `category_id`        | integer           | ya    | kategori keluarga sendiri, aktif, dan `type` cocok                    | `3`                  |
| `note`               | string            | tidak | maks 255                                                              | `"Tagihan Internet"` |
| `frequency`          | enum              | ya    | `daily` · `weekly` · `monthly` · `yearly`                             | `"monthly"`          |
| `interval`           | integer           | tidak | default `1`, min `1`, max `365`                                       | `1`                  |
| `day_of_month`       | integer           | tidak | 1–31; otomatis mengikuti `next_run_at` bila `monthly`/`yearly` kosong | `31`                 |
| `next_run_at`        | date              | ya    | `YYYY-MM-DD`                                                          | `"2026-11-01"`       |
| `end_at`             | date              | tidak | `YYYY-MM-DD`, harus `>= next_run_at`                                  | `"2027-11-01"`       |
| `auto_create`        | boolean           | tidak | default `true`                                                        | `false`              |
| `remind_days_before` | integer           | tidak | default `0`, 0–30                                                     | `3`                  |

**Response** `201` (buat) / `200` (ubah) — `{ "data": RecurringRule }`.

| Status | Field         | Pesan                                                                                            | Rule   |
| ------ | ------------- | ------------------------------------------------------------------------------------------------ | ------ |
| 422    | `amount`      | Nominal wajib diisi. / Nominal minimal 1.                                                        | BR-A02 |
| 422    | `wallet_id`   | Dompet yang diarsipkan tidak bisa dipakai untuk aturan berulang.                                 | BR-G04 |
| 422    | `category_id` | Kategori yang diarsipkan tidak bisa dipakai untuk aturan berulang. / Jenis kategori tidak cocok. | BR-G04 |
| 422    | `end_at`      | Tanggal berakhir harus sama atau setelah tanggal mulai berikutnya.                               |        |
| 404    | —             | dompet / kategori / aturan milik keluarga lain                                                   | BR-I06 |
| 403    | —             | Viewer / Member mengubah milik orang lain / token tanpa `write`                                  | BR-B09 |

---

### PATCH `/recurring/{id}/toggle` — jeda / aktifkan

Mengubah `is_active` menjadi kebalikannya (atau sesuai body opsional `{ "is_active": boolean }`).

**Response `200`** — `{ "message": "Aturan berulang dijeda.", "data": RecurringRule }` (atau `"Aturan berulang diaktifkan."`).

| Status | Field     | Pesan                                                                        | Rule   |
| ------ | --------- | ---------------------------------------------------------------------------- | ------ |
| 422    | `general` | Tidak bisa mengaktifkan aturan karena dompet atau kategori sudah diarsipkan. | BR-G04 |
| 403    | —         | Viewer / Member mengubah milik orang lain / token tanpa `write`              | BR-B09 |
| 404    | —         | aturan milik keluarga lain                                                   | BR-I06 |

---

### POST `/recurring/{id}/pay` — konfirmasi "Sudah dibayar" (BR-G03)

Membuat transaksi dengan `source = "recurring"` dan `recurring_rule_id = id` untuk `next_run_at` saat ini, lalu memajukan `next_run_at` ke jadwal berikutnya (atau menonaktifkan bila melewati `end_at`). Header `Idempotency-Key` disarankan; request ganda tidak membuat dua transaksi (BR-B13, BR-G02).

**Response `200`** — `{ "message": "Transaksi berulang dicatat.", "data": { "rule": RecurringRule, "transaction_id": 123 } }`.

| Status | Field     | Pesan                                                                   | Rule   |
| ------ | --------- | ----------------------------------------------------------------------- | ------ |
| 422    | `general` | Aturan berulang sedang dijeda. / Dompet atau kategori sudah diarsipkan. | BR-G04 |
| 403    | —         | Viewer / Member mengonfirmasi milik orang lain / token tanpa `write`    | BR-B09 |
| 404    | —         | aturan milik keluarga lain                                              | BR-I06 |

---

### DELETE `/recurring/{id}`

**Response `204`**. Transaksi yang sudah terlanjur dibuat tetap tersimpan (`recurring_rule_id` menjadi `null`). Tercatat di activity log.
