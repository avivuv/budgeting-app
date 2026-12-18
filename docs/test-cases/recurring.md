# Test Case — Transaksi Berulang & Pengingat Tagihan

**Form**: jenis (`income`/`expense`) · nominal (bebas ketik `500rb`) · dompet · kategori · catatan · frekuensi (`daily`/`weekly`/`monthly`/`yearly`) · interval · tanggal dalam bulan (`day_of_month`) · tanggal mulai/berikutnya (`next_run_at`) · tanggal akhir (`end_at`, opsional) · buat otomatis (`auto_create`) · ingatkan H-berapa (`remind_days_before`).
**Logika**: penyesuaian akhir bulan `day_of_month` > jumlah hari bulan (BR-G01) · scheduler idempoten (BR-G02) · `auto_create = false` hanya pengingat sampai user menekan "Sudah dibayar" (BR-G03) · berhenti setelah `end_at` & dijeda saat dompet/kategori diarsipkan + pemilik diberi tahu (BR-G04) · hak akses sesuai peran/pemilik (BR-B09) · idempotensi & activity log (BR-B13, BR-B14).
**Kontrak**: [api-contracts/recurring.md](../api-contracts/recurring.md) · Test: `tests/Feature/Api/V1/RecurringRuleTest.php`, `tests/Feature/Recurring/ProcessRecurringRulesCommandTest.php`, `tests/Unit/RecurringScheduleCalculatorTest.php`

Data awal = keluarga golden, hari ini 31 Okt 2026.

## Positif

| ID     | Skenario (yang dilakukan user / scheduler)                                                     | Hasil yang diharapkan                                                                                    |
| ------ | ---------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| REC-01 | Ayah membuat pengeluaran berulang bulanan `500rb` (`auto_create: true`, `day_of_month: 31`)    | 201; tersimpan 500.000, `is_active: true`, terbaca di GET `/recurring`, tercatat di activity log         |
| REC-02 | Ibu (Member) membuat pengingat tagihan (`auto_create: false`, `remind_days_before: 3`)         | 201; `can_edit: true` untuk Ibu; saat Ayah lihat daftar juga terlihat dengan `can_edit: true`            |
| REC-03 | Ayah mengubah nominal & catatan aturan berulang                                                | 200; nilai baru terbaca; activity log mencatat perubahan                                                 |
| REC-04 | Ayah menjeda lalu mengaktifkan kembali aturan berulang                                         | 200; `is_active` berubah `false` → `true`                                                                |
| REC-05 | Ibu menekan "Sudah dibayar" (`POST /recurring/{id}/pay`) pada pengingat tagihan                | 200; transaksi `source: recurring` dibuat, saldo dompet berubah, `next_run_at` maju ke bulan berikutnya  |
| REC-06 | Request "Sudah dibayar" dikirim dua kali dengan `Idempotency-Key` sama                         | Hanya 1 transaksi tercipta, `next_run_at` hanya maju sekali (BR-B13)                                     |
| REC-07 | Ayah menghapus aturan berulang yang sudah punya transaksi                                      | 204; aturan hilang, transaksi lama tetap ada (`recurring_rule_id: null`)                                 |
| REC-08 | Scheduler memproses `auto_create = true` jatuh tempo hari ini, lalu dijalankan ulang hari sama | Hanya 1 transaksi dibuat untuk tanggal jatuh tempo tersebut (BR-G02); `next_run_at` maju                 |
| REC-09 | Scheduler memproses `day_of_month: 31` dari Jan ke Feb (non-kabisat & kabisat)                 | Jatuh tempo di 28 Feb (2026) / 29 Feb (2028), lalu kembali ke 31 Mar (BR-G01)                            |
| REC-10 | Scheduler memproses `auto_create = false` jatuh tempo atau masuk H-`remind_days_before`        | Tidak membuat transaksi; mengirim `RecurringReminderNotification` sekali untuk tanggal tersebut (BR-G03) |
| REC-11 | Scheduler memproses rule yang melewati `end_at`                                                | Rule dinonaktifkan (`is_active: false`), tidak membuat transaksi baru (BR-G04)                           |
| REC-12 | Scheduler memproses rule yang dompet atau kategorinya diarsipkan                               | Rule dijeda (`is_active: false`, `paused_reason` terisi), pemilik mendapat notifikasi (BR-G04)           |

## Negatif

| ID     | Skenario                                                                           | Hasil yang diharapkan                       |
| ------ | ---------------------------------------------------------------------------------- | ------------------------------------------- |
| REC-21 | Nominal 0/negatif/teks invalid, `end_at < next_run_at`, jenis kategori tidak cocok | 422 field terkait; tidak ada data tersimpan |
| REC-22 | Membuat aturan memakai dompet atau kategori yang sudah diarsipkan                  | 422 (BR-G04)                                |
| REC-23 | Mengaktifkan kembali aturan yang dompet/kategorinya sudah diarsipkan               | 422 (BR-G04)                                |
| REC-24 | Menekan "Sudah dibayar" pada aturan yang sedang dijeda                             | 422                                         |
| REC-25 | Viewer membuat/mengubah/membayar/menghapus; Member mengubah/menghapus milik Ayah   | 403; data tidak berubah (BR-B09)            |
| REC-26 | Token hanya punya ability `read` melakukan POST/PUT/PATCH/DELETE                   | 403                                         |
| REC-27 | Mengakses atau memakai dompet/kategori/aturan milik keluarga lain                  | 404 (BR-I06)                                |
