# Telegram

Implementasi Fase 6 memakai Telegram Bot API resmi: https://core.telegram.org/bots/api. Skenario: [telegram](../test-cases/telegram.md). Semua API pengaturan berada di `/api/v1/telegram` dan memakai Sanctum serta ability `read` / `write` sesuai metode.

## Pengaturan akun dan keluarga

- `GET /telegram`: profil koneksi akun (`linked`, `telegram_user_id`, `notifications_enabled`, `default_family_id`), `bot_username`, `configured`, `can_manage`, `groups` (id/chat_id/title/is_active untuk keluarga aktif), `auto_save`, `group_show_balance`. Boleh tanpa keluarga aktif. Tidak mengembalikan token bot atau kode linking lama.
- `POST /telegram/link`: `{purpose: private|group}` → 201 `{data: {code, expires_at, url, qr_svg}}`. Kode acak 32 karakter, hash disimpan, berlaku 15 menit dan satu kali pakai. Private untuk akun sendiri; group wajib keluarga aktif dan Owner/Admin. Kode group terikat pembuat dan keluarga. `url` deep link private atau null untuk group; `qr_svg` dibuat lokal dari URL, tanpa layanan QR eksternal.
- `DELETE /telegram/link`: putus akun sendiri, batalkan semua kode akun dan draft yang masih pending. Riwayat transaksi tetap ada.
- `PATCH /telegram`: `{notifications_enabled?: boolean, auto_save?: boolean, group_show_balance?: boolean}`. Preferensi akun bebas diubah pemilik; kedua preferensi keluarga hanya Owner/Admin. `auto_save` hanya transaksi teks lengkap, tidak pernah struk.
- `DELETE /telegram/groups/{id}`: hapus binding grup di keluarga aktif, Owner/Admin saja. ID keluarga lain → 404.

Token tidak diatur melalui API. Jika token/username bot belum dikonfigurasi, status tetap dapat dibaca, pembuatan link menerima 503. Koneksi pengguna tidak pernah memindahkan keluarga aktif web.

## Webhook dan polling

`POST /telegram/webhook` di luar sesi/CSRF, header `X-Telegram-Bot-Api-Secret-Token` wajib cocok secara constant-time dengan secret non-kosong. Token/secret belum dikonfigurasi → 503; salah/hilang → 403. JSON wajib mempunyai `update_id` integer non-negatif; body maksimal 256 KiB. Response 200 `{ok:true}` sesudah update tersimpan dan pekerjaan antrean dijadwalkan.

`telegram:poll --once` untuk satu batch / `telegram:poll` untuk long polling. Offset disimpan per bot hanya setelah ingress berhasil. Polling menolak jalan jika `getWebhookInfo.url` masih terisi; tidak menghapus webhook diam-diam. `telegram:set-webhook {url?}` memerlukan HTTPS dan secret. `telegram:delete-webhook` tersedia untuk perpindahan mode secara eksplisit.

Update disimpan terenkripsi, unik per bot dan update_id; job mengunci row dan menandai selesai dalam transaksi yang sama dengan perubahan keuangan. Update duplikat boleh menjadwalkan ulang job yang belum selesai tetapi tidak mengulang efek bisnis. Respons keluar masuk outbox, dikirim sesudah commit. Update selesai dibersihkan setelah 24 jam. Draft pending berumur 10 menit; mapping pesan transaksi tersimpan dipertahankan untuk koreksi reply sampai data keluarganya dihapus. Pengiriman HTTP yang putus setelah Telegram menerima pesan dapat menghasilkan pesan balasan duplikat, tetapi tidak menggandakan transaksi.

## Perilaku bot

`/start kode` hanya private; `/hubungkan kode` hanya grup. Akun/grup yang sudah terikat pihak lain ditolak. Grup hanya merespons perintah yang ditujukan ke bot ini, mention tepat username bot, atau reply ke pesan bot; pesan bot/anonymous sender dan obrolan biasa diabaikan. Pengirim wajib terhubung, masih anggota, keluarga tidak suspended/deleted, dan bukan Viewer untuk menulis. Callback selalu memeriksa kembali pengirim, chat, keluarga, hak akses, serta masa berlaku draft.

Transaksi: parser yang sama dengan web, beberapa baris → beberapa preview. Tombol Simpan/Batal, pilihan kategori/dompet/tanggal; koreksi reply mengikuti BR-J10. `/undo` hanya transaksi terbaru milik pengirim dalam 24 jam di keluarga Telegram aktif. `/keluarga` hanya mengubah default private. `/saldo` grup menolak bila `group_show_balance=false`.

Struk: foto atau dokumen gambar/PDF, grup perlu caption `/struk`/mention. Validasi ukuran sebelum download serta sesudah download, MIME/kuota/duplikat lewat ReceiptService. Hasil AI selalu draft; bot memberi link review web dan tombol Simpan/Pecah/Batal setelah siap. Kategori/dompet/total/tanggal dapat dikoreksi lewat reply sebelum simpan. File download hanya dari endpoint Telegram tetap, path file divalidasi dan ukuran dibatasi, file temporer dihapus.

Notifikasi budget, recurring dan ringkasan menambah TelegramChannel. Pengiriman memeriksa ulang status link, keanggotaan, suspend dan preferensi saat job dikirim; notifikasi grup dideduplikasi lintas penerima. Pesan dikirim tanpa parse_mode sehingga input pengguna tidak menjadi markup. Antrean Telegram memiliki batas global dan per chat, serta menangani retry_after 429.
