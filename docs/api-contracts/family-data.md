# API Contract — Export Data & Hapus Keluarga

Skenario test: [test-cases/family-data.md](../test-cases/family-data.md) · Rule: BR-I06, BR-I08, BR-B09, BR-B14 · Konvensi umum: [README](README.md)

| Method | Path                 | Fungsi                               | Peran | Ability | Status  |
| ------ | -------------------- | ------------------------------------ | ----- | ------- | ------- |
| GET    | `/family/export`     | unduh seluruh data keluarga (ZIP)    | Owner | `read`  | ✅ baru |
| DELETE | `/families/{family}` | hapus keluarga (soft delete 30 hari) | Owner | `write` | ✅ baru |

`DELETE /families/{family}` bekerja pada keluarga mana pun yang dimiliki user (tidak harus keluarga aktif), sama seperti `switch` dan `leave`.

---

### GET `/family/export`

Mengunduh arsip ZIP berisi seluruh data keluarga aktif (BR-I08):

- `family.json` — metadata keluarga, anggota, dompet, kategori, tag, budget, tujuan tabungan + setoran, transaksi berulang, transaksi, dan struk + item.
- `transactions.csv` — seluruh transaksi keluarga dalam format CSV (UTF-8 BOM).
- `receipts/<id>-<nama-file>` — file struk asli dari storage bila masih tersedia.

**Response `200`** — `Content-Type: application/zip`, `Content-Disposition: attachment; filename="data-<slug>-<YYYY-MM-DD>.zip"`.

| Status | Pesan                                    | Rule   |
| ------ | ---------------------------------------- | ------ |
| 403    | Admin, Member, Viewer, atau tanpa `read` | BR-I08 |

---

### DELETE `/families/{family}`

| Field      | Tipe   | Wajib | Aturan            |
| ---------- | ------ | ----- | ----------------- |
| `password` | string | ya    | password saat ini |

**Response `200`** — `{ "message": "Keluarga dihapus. Data akan dihapus permanen setelah 30 hari.", "data": Me }`.

Keluarga di-soft-delete (`deleted_at` terisi). Anggota yang `current_family_id`-nya menunjuk ke keluarga ini dipindahkan ke keluarga lain miliknya (atau `null`).

| Status | Field      | Pesan                                     | Rule   |
| ------ | ---------- | ----------------------------------------- | ------ |
| 403    | —          | Admin, Member, Viewer, atau tanpa `write` | BR-I08 |
| 404    | —          | bukan anggota keluarga ini                | BR-I06 |
| 422    | `password` | Password salah. / Password wajib diisi.   |        |
