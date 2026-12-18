# Test Case — Ringkasan Mingguan & Bulanan Terjadwal

**Pengaturan**: toggle ringkasan mingguan (`weekly_summary_enabled`) · toggle ringkasan bulanan (`monthly_summary_enabled`).
**Logika**: ringkasan mingguan dikirim tiap Senin untuk minggu lalu (Senin–Minggu) · ringkasan bulanan dikirim pada hari pertama periode keluarga (`period_start_day`, BR-D01) untuk periode sebelumnya · nominal memakai `ReportService` (BR-B08, BR-B11) · pengiriman idempoten per periode · hanya Owner/Admin yang dapat mengubah pengaturan (BR-B09).
**Kontrak**: [api-contracts/summaries.md](../api-contracts/summaries.md) · Test: `tests/Feature/Report/ScheduledSummaryTest.php`

Data awal = keluarga golden (`period_start_day = 1`), hari ini Senin 2 Nov 2026.

## Positif

| ID     | Skenario (yang dilakukan user / scheduler)                                     | Hasil yang diharapkan                                                                                         |
| ------ | ------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------- |
| SUM-01 | Owner membaca & mengubah preferensi ringkasan (`PATCH /family/settings`)       | 200; tersimpan di `families.settings`, terbaca ulang di `GET /family/settings`                                |
| SUM-02 | Scheduler `summaries:send` berjalan pada hari Senin (`2026-11-02`)             | Mengirim `ScheduledSummaryNotification` mingguan ke anggota keluarga dengan total minggu lalu (26 Okt–1 Nov)  |
| SUM-03 | Scheduler `summaries:send` berjalan pada hari awal periode (`2026-11-01`)      | Mengirim `ScheduledSummaryNotification` bulanan berisi pemasukan 8jt, pengeluaran 2.287.500 (golden Okt 2026) |
| SUM-04 | Scheduler dijalankan dua kali pada hari yang sama                              | Notifikasi untuk periode yang sama hanya terkirim sekali                                                      |
| SUM-05 | Keluarga menonaktifkan ringkasan mingguan lalu scheduler dijalankan hari Senin | Tidak ada notifikasi mingguan yang dikirim                                                                    |

## Negatif

| ID     | Skenario                                                          | Hasil yang diharapkan                  |
| ------ | ----------------------------------------------------------------- | -------------------------------------- |
| SUM-21 | Member atau Viewer mengubah pengaturan (`PATCH /family/settings`) | 403; pengaturan tidak berubah (BR-B09) |
| SUM-22 | Token `read` mengubah pengaturan                                  | 403                                    |
| SUM-23 | Scheduler dijalankan pada hari bukan Senin & bukan awal periode   | Tidak ada ringkasan yang dikirim       |
