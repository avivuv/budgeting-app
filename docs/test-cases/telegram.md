# Telegram — skenario Fase 6

Seluruh test memakai database test, queue sync/fake dan HTTP fake; tidak menghubungi bot atau pengguna asli.

| ID    | Skenario                                                                                                | Hasil                                                                                                     |
| ----- | ------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| TG-01 | Buat kode private, redeem, ulang redeem / kode lewat 15 menit                                           | Link akun benar, kode sekali pakai dan kedaluwarsa ditolak (BR-J01)                                       |
| TG-02 | Hubungkan Telegram ID yang sudah milik akun lain; kode grup oleh pihak lain                             | Ditolak tanpa menimpa binding (BR-J02)                                                                    |
| TG-03 | Owner/Admin hubungkan grup; Member/Viewer / kode keluarga lain / grup sudah terikat                     | Hanya pembuat kode berizin dapat menghubungkan satu keluarga (BR-J03)                                     |
| TG-04 | Webhook secret benar/salah/kosong, payload invalid; queue dispatch                                      | 200/403/503/422 dan tidak ada efek untuk payload ditolak                                                  |
| TG-05 | Update yang sama diulang dan job diulang                                                                | Satu draft/satu transaksi saja; gagal sementara dapat dicoba ulang (BR-J08, BR-B13)                       |
| TG-06 | Input beberapa baris lalu simpan; callback diulang; auto_save on/off                                    | Nominal/sumber/pencatat benar, tidak menggandakan transaksi (BR-B12)                                      |
| TG-07 | Orang lain menekan tombol, chat lain, draft expired, Viewer, anggota keluar, keluarga suspended/deleted | Ditolak, tidak ada transaksi/perubahan (BR-J04, BR-J05, BR-I05, BR-I06)                                   |
| TG-08 | Grup menerima obrolan biasa, bot lain, /c@botlain, mention tepat, reply ke bot                          | Hanya pesan yang ditujukan ke bot diproses (BR-J06)                                                       |
| TG-09 | /saldo di grup dengan setting false/true dan private                                                    | Grup mengikuti izin tampil saldo; angka sama dengan WalletService (BR-J07)                                |
| TG-10 | /keluarga mengubah default pribadi, web berpindah keluarga                                              | Dua konteks tetap terpisah; keluarga bukan anggota/suspended ditolak (BR-J09)                             |
| TG-11 | /undo setelah transaksi user lain, transaksi tua >24 jam, keluarga lain, Viewer                         | Hanya transaksi terakhir milik pengirim ≤24 jam yang dihapus (BR-B10)                                     |
| TG-12 | Reply ubah nominal/kategori/dompet/tanggal/catatan/hapus, sebelum dan sesudah simpan                    | Perubahan lewat service, hak akses dan validasi sama seperti web, audit tercatat (BR-J10, BR-B09, BR-B14) |
| TG-13 | Upload foto/dokumen, hasil parse, koreksi, simpan/pecah dua kali                                        | Draft AI tidak auto-save; satu hasil konfirmasi, sumber receipt dan actor benar (BR-H07, BR-H08)          |
| TG-14 | File terlalu besar, MIME palsu, path download tidak valid, kuota habis, AI gagal                        | Tidak membuat transaksi; validasi dan refund mengikuti ReceiptService                                     |
| TG-15 | /hariini /minggu /bulan /budget /terakhir /laporan                                                      | Total dan PDF konsisten dengan service web, terisolasi per keluarga                                       |
| TG-16 | Notifikasi ke pengguna/grup; berulang per anggota; unlink/keluar/suspend sebelum delivery               | Deduplikasi grup, tujuan yang sudah tidak berhak tidak dikirimi data                                      |
| TG-17 | HTTP 429/5xx, rate limit global/perchat, pengiriman ulang job                                           | Retry terkontrol; state keuangan tidak diulang                                                            |
| TG-18 | Polling + webhook aktif, offset setelah batch, set/delete webhook                                       | Mode tidak saling menimpa diam-diam; offset hanya maju sesudah persist                                    |
| TG-19 | API pengaturan tanpa login/ability/hak admin, unlink, hapus grup tenant lain                            | 401/403/404; unlink membatalkan kode dan pending draft                                                    |
| TG-20 | Bot dikeluarkan/diblokir lewat my_chat_member                                                           | Binding dinonaktifkan; tidak mengirim notifikasi ke chat tidak aktif                                      |
| TG-21 | Cleanup update dan draft expired; purge keluarga dengan data Telegram                                   | Masa simpan dipatuhi, data tenant lain tetap ada                                                          |
| TG-22 | Browser membuka Pengaturan Telegram, membuat kode/QR dan mengubah preferensi                            | UI memakai API, tidak ada token rahasia di browser                                                        |
