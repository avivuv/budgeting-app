# Mengaktifkan dan menguji Telegram

Implementasi Fase 6: `app/Services/Telegram`, `app/Clients/Telegram`, jobs antrean, API pengaturan, dan halaman `/settings/telegram`. Kontrak: [Telegram API](api-contracts/telegram.md). Skenario: [TG-01…22](test-cases/telegram.md).

## Konfigurasi

Buat dua bot melalui [BotFather](https://core.telegram.org/bots/features#botfather): development dan production. Aktifkan join group dan privacy mode. Isi `.env` (username tanpa `@`):

```dotenv
TELEGRAM_BOT_TOKEN=token-dari-botfather
TELEGRAM_BOT_USERNAME=NamaBotDevBot
TELEGRAM_WEBHOOK_SECRET=secret-acak-panjang
TELEGRAM_QUEUE=telegram
DB_QUEUE_RETRY_AFTER=120
```

Gunakan secret acak minimal 32 karakter, hanya huruf, angka, `_` atau `-`. Token tidak diisi lewat browser. Jalankan dengan PHP 8.4:

```bash
php artisan migrate
php artisan config:clear
php artisan queue:work --queue=telegram,default --timeout=90
```

Worker wajib aktif untuk memproses update, membaca struk, dan mengirim balasan. Polling hanya menerima dan mengantrekan update. Scheduler menjalankan `telegram:cleanup` setiap jam. Test otomatis memakai HTTP fake dan kredensial E2E terpisah.

## Mode penerimaan

Development tanpa tunnel:

```bash
php artisan telegram:delete-webhook
php artisan telegram:poll
# Satu batch untuk diagnosa:
php artisan telegram:poll --once
```

Webhook melalui tunnel HTTPS:

```bash
ngrok http --host-header=budgeting-app.test 80
php artisan telegram:set-webhook https://alamat-tunnel.ngrok-free.app/telegram/webhook
```

URL tanpa path otomatis diberi `/telegram/webhook`. `TELEGRAM_WEBHOOK_URL` dapat menyimpan URL lengkap. Pasang ulang setelah tunnel berganti. Polling menolak berjalan jika webhook aktif; tidak menghapus webhook atau update tertunda diam-diam. Sesuaikan `APP_URL` agar link review struk/laporan dapat dibuka dari telepon.

## Smoke test dengan bot development

1. Buka **Pengaturan → Telegram**, buat kode pribadi, buka tautan/QR, tekan Start. Kembali ke web lalu **Periksa status koneksi**.
2. Tambahkan bot ke grup. Sebagai Owner/Admin yang sudah terhubung, buat kode grup lalu kirim `/hubungkan kode` di grup.
3. Kirim `bensin 50rb`, pilih kategori/dompet bila perlu, tekan Simpan dua kali. Pastikan satu transaksi muncul di web, pencatat dan sumber Telegram benar.
4. Reply preview: `ubah 45rb`, `dompet bca`, `kategori transportasi`, `tanggal kemarin`, `catatan bensin motor`. Cocokkan di web. Ubah catatan di web lalu nominal melalui bot; catatan harus tetap dipertahankan.
5. Coba `/saldo`, `/hariini`, `/minggu`, `/bulan`, `/budget`, `/terakhir`, `/undo`, `/laporan 2026-12`, `/keluarga`, `/bantuan`. Default keluarga private terpisah dari web; saldo grup mengikuti pengaturan.
6. Di grup gunakan `/c`, mention, atau reply ke bot; obrolan biasa diabaikan. Anggota lain tidak boleh menekan konfirmasi draft pengirim. Viewer tidak boleh menulis.
7. Kirim foto/dokumen gambar atau PDF (maksimal 10 MB, PDF maksimal 3 halaman); grup memakai caption `/struk`/mention. Hasil AI selalu draft, termasuk saat auto-save teks aktif. Koreksi lewat reply/link web, lalu Simpan atau Pecah. Cocokkan jumlah transaksi dan total di web.
8. Picu notifikasi budget/tagihan/ringkasan pada keluarga uji. Periksa tujuan private/grup, lalu coba unlink/suspend/keluar keluarga sebelum delivery; pesan yang sudah tidak berhak harus dibatalkan.

## Retensi dan retry

Update masuk terenkripsi, unik bot/update_id. Efek bisnis dan penandaan selesai memakai transaksi + row lock; balasan lewat outbox setelah commit. Gangguan jaringan setelah Telegram menerima balasan dapat menghasilkan balasan duplikat, tetapi tidak menggandakan transaksi.

HTTP 429 mengikuti `retry_after`; gangguan sementara dicoba ulang; penolakan permanen dihentikan. Chat yang memblokir bot dinonaktifkan. Notifikasi grup dideduplikasi selama outbox disimpan. Update selesai dibuang setelah 24 jam, outbox selesai setelah 30 hari, kode expired dibuang, dan draft pending/cancelled yang expired lebih dari sehari dibuang. Mapping transaksi tersimpan dipertahankan untuk koreksi reply dan ikut purge keluarga. Struk mengikuti BR-H10.

## Validasi yang memerlukan pemilik akun

- Pembuatan dua bot, token/secret, dan smoke test nyata di atas.
- Uji pakai keluarga 1–2 minggu dan pencatatan masukan.
- Uji akurasi Gemini dengan API key sendiri dan foto struk nyata. Pada environment uji, isi `RECEIPT_PARSER=gemini` dan `GEMINI_API_KEY`. Catat merchant, tanggal, total, item, dan koreksi yang dibutuhkan. Tidak ada skor akurasi yang diklaim dari parser fake.
