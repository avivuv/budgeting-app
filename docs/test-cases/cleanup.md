# Cleanup Fase 5

Penghapusan permanen juga membersihkan notifikasi web milik keluarga tersebut; notifikasi keluarga lain pada akun yang sama tetap tersimpan (CLN-01).

`families:purge` dijadwalkan setiap hari 03:00, satu server dan tanpa overlap. Menjalankan command di database aplikasi menghapus data permanen; test hanya menggunakan database test dan fake storage.

| ID     | Skenario                                                                                                                              | Hasil                                                                                                                           |
| ------ | ------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| CLN-01 | Keluarga soft-deleted tepat 30 hari atau lebih, memiliki transaksi, subkategori, recurring, struk/item/file, anggota, kuota, activity | Semua data keluarga dan file dihapus; akun global dan keluarga lain tetap ada (BR-I08)                                          |
| CLN-02 | Keluarga aktif/suspended atau baru dihapus kurang dari 30 hari                                                                        | Tidak berubah                                                                                                                   |
| CLN-03 | Jalankan purge berulang, file sudah hilang                                                                                            | Tetap berhasil tanpa data ganda atau menghapus keluarga lain                                                                    |
| CLN-04 | Storage gagal menghapus file                                                                                                          | Command gagal; metadata keluarga/struk tetap ada agar bisa retry                                                                |
| CLN-05 | Cleanup struk milik keluarga suspended / soft-deleted                                                                                 | Draft expired dan file ditolak/kedaluwarsa/gagal yang berumur lebih dari 7 hari dibersihkan; struk confirmed tetap ada (BR-H10) |
