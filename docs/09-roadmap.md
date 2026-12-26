# 09 — Roadmap

Status: ⬜ belum · 🟨 berjalan · ✅ selesai

Setiap fase dianggap selesai hanya jika memenuhi _Definition of Done_ di [12-testing-strategy.md](12-testing-strategy.md#8-definition-of-done-per-fitur) (unit + API/integration test, BR tercakup, invariant lulus).

**Strategi:**

- **API-first.** Backend hanya REST API; web SPA dan Android (nanti) adalah klien. Fase 1–4 dibangun dengan Inertia dan dipindahkan di **Fase M** sebelum fitur baru ([18-api-first-migration.md](18-api-first-migration.md)).
- **Bot Telegram terakhir.** Semua logika ada di Service, jadi saat bot dibuat, ia tinggal memanggil Service yang sudah teruji.
- **MVP = Fase 1 + 2.** Setelah MVP selesai, aplikasi dipakai keluarga sendiri selama 1–2 minggu. Masukan dari pemakaian itu dipakai untuk menyesuaikan fase berikutnya sebelum lanjut.

## Fase 0 — Dokumentasi & Repo

- ✅ Dokumen product, arsitektur, tenancy, schema, bot, struk, laporan, standar, business rules, testing, API, UI, struktur project
- ✅ CLAUDE.md
- ✅ Push ke GitHub
- ✅ Review desain & perbaikan (tenant resolver, idempotensi, kartu kredit, activity log, backup, export data)

## Fase 1 — Fondasi & Multi-Tenant `MVP` ✅ selesai 31 Okt 2026

- ✅ Laravel 13 + Vue starter kit (Inertia 3 + TS + shadcn-vue + Fortify: 2FA, passkeys); fitur di `modules/<fitur>/`, folder shared starter kit = core
- ✅ Tooling: Pest 5, Larastan, Pint, Vite+ (format + lint), Vitest (`vp test`), Telescope (dev), `typescript-transformer`, Wayfinder, Sanctum, Mailpit (lokal)
- ✅ Base repository, `RepositoryServiceProvider`, `DomainException`/`BusinessRuleException` + rendering Web/API
- ✅ `TenantContext`, `BelongsToFamily`, `FamilyScope` (fail closed), `SetCurrentFamily` (+ `X-Family-Id`), tenant resolver undangan (BR-I07)
- ✅ Migration: families, family_user, invitations, wallets, categories, tags, transactions, users.appearance, activity_log (DB `budgeting_app_log`, retensi 30 hari)
- ✅ Onboarding: buat keluarga + dompet & kategori default
- ✅ Role & Policy (BR-B09), switch keluarga, undangan via email, kelola peran & anggota (BR-I01..I04)
- ✅ CRUD dompet (termasuk kartu kredit, BR-C06; peringatan saldo minus BR-C03), kategori (+ keywords, arsip, gabung), transaksi (+ transfer, tag)
- ✅ Activity log (BR-B14) + riwayat perubahan di halaman edit transaksi
- ✅ `AmountParser`, `MoneyFormatter`, `Percentage`, `PeriodResolver`
- ✅ Tema putih–biru + toggle terang/gelap/sistem tersimpan di akun; pilihan master data bisa dicari (`SearchableSelect`)
- ✅ REST API v1 (Sanctum, abilities `read`/`write`) wallets, categories, transactions + `Idempotency-Key` (BR-B13), halaman Token API
- ✅ Testing: golden dataset, isolasi tenant, matriks role, API, arch test, `BusinessRuleCoverageTest` (BR fase berikutnya tercatat sebagai _pending_), Vitest batas modul — 284 test Pest + 6 Vitest
- ✅ GitHub Actions CI (PHP 8.4, MySQL, pnpm, semua gate)
- ✅ Backup harian (`spatie/laravel-backup`) kedua database + file upload, terjadwal 02:00

## Fase 2 — Dashboard & Daftar Transaksi `MVP` 🟨 fitur selesai 2 Nov 2026, menunggu uji pakai

- ✅ Layout: sidebar (desktop), bottom nav + FAB "+" (HP), tombol "+" melayang (desktop); tema putih–biru & dark mode dari Fase 1
- ✅ `DashboardService` + cache per widget (5 menit, invalidasi lewat event transaksi/dompet/kategori — BR-C04); ringkasan + Δ% vs periode lalu, arus kas 6 periode, donut kategori (sub-kategori digabung ke induk, BR-E04), tren harian kumulatif, per anggota, saldo dompet, transaksi terbaru, insight; filter periode/dompet/anggota; deferred props
- ✅ Daftar transaksi: filter lengkap di query string (web & API sama), total & subtotal harian dari server (INV-06), tabel + urut + aksi massal (desktop), kartu per tanggal + infinite scroll (HP)
- ✅ Input cepat: "Ketik cepat" di form → `POST /transactions/parse` (+ `/api/v1/transactions/parse`); `TransactionTextParser` + `TransactionParser` siap dipakai bot
- ✅ PWA: manifest, ikon, service worker (aset saja), halaman offline
- ✅ `DemoSeeder` untuk data contoh lokal
- ⬜ 🎯 **Uji pakai oleh keluarga sendiri 1–2 minggu → catat masukan**

## Fase 3 — Budget & Laporan ✅ selesai 2 Nov 2026

- ✅ Budget per kategori (periode = bulan label) + salin periode lalu (BR-F01…F07); halaman Budget, kartu & insight di dashboard
- ✅ `CheckBudgetThresholds` + notifikasi 80%/100% sekali per periode, reset bila turun (channel database + email); lonceng & halaman notifikasi
- ✅ `ReportService` + halaman laporan: arus kas (saldo awal–akhir), kategori (+ sub, vs periode lalu), anggota, dompet (mutasi), budget, tahunan (heatmap), merchant, tag
- ✅ Export Excel (Ringkasan, laporan, Transaksi, Kategori, Budget) & PDF dari tabel yang sama — langsung diunduh (export latar belakang/`GenerateReportJob` belum perlu untuk ukuran data keluarga)
- ✅ API `/summary`, `/reports/{laporan}`, `GET/PUT /budgets`
- ✅ Tujuan tabungan (BR-K01…K04): dari saldo dompet atau setoran manual, setoran per bulan sampai tenggat
- ✅ Consistency test INV-01 … INV-13 lulus (INV-09 struk menyusul di Fase 4), dijaga `InvariantCoverageTest`
- ✅ E2E Playwright (`pnpm run test:e2e`) + API round-trip test

## Fase 4 — Deteksi Struk (Web & API) ✅ selesai 3 Nov 2026

- ✅ Migration receipts, receipt_items, usage_logs
- ✅ `ReceiptParserInterface`, `FakeReceiptParser` (default), `GeminiReceiptParser` (+ fallback model), test kontrak parser dengan `Http::fake()` — tinggal isi `GEMINI_API_KEY` & `RECEIPT_PARSER=gemini`
- ✅ `ReceiptService` (validasi tipe/ukuran/halaman PDF, kuota bulanan, resize ke JPEG 1600px, sha256, peringatan duplikat, konfirmasi idempoten dengan lock), `ProcessReceiptJob` (retry 3×, rate limit, kuota dikembalikan bila gagal sistem)
- ✅ Dukungan struk, bukti transfer, screenshot e-wallet, invoice PDF (BR-H11); HEIC disimpan apa adanya (tanpa resize)
- ✅ Halaman Scan struk (kamera HP / pilih file / drag & drop) → form review dengan polling → Simpan atau "Pecah per item" (BR-H08/H09, BR-H02), route gambar terproteksi
- ✅ API `POST/GET/PATCH/DELETE /receipts`, `POST /receipts/{id}/confirm`
- ✅ `receipts:expire` tiap jam: draft kedaluwarsa 24 jam, file dihapus setelah 7 hari (BR-H10)
- ✅ INV-09 & BR-H01…H11 dites (unit, feature, API round-trip, E2E)
- ⬜ 🎯 Coba dengan struk asli setelah API key Gemini tersedia → catat akurasi

## Fase M — Migrasi API-first ✅ 3–30 Nov 2026

Detail & alasan: [18-api-first-migration.md](18-api-first-migration.md). Web Inertia lama tetap jalan sampai pengganti SPA-nya siap; sejak M5 tidak ada lagi.

- ✅ **M0 Dokumen** — keputusan arsitektur, semua dokumen diperbarui ke API-first, format test case per fitur ([test-cases](test-cases/README.md)), `composer test:api` (trace input/output)
- ✅ **M1 Fondasi API** — Sanctum stateful (cookie SPA), `/api/v1/auth/*` (login + 2FA + passkey, register, reset password, verifikasi email, token Android) di atas aksi Fortify, `/me` tanpa keluarga, error JSON Indonesia + `rule` + `code: no_family`, `lang/id`, OpenAPI (Scramble `/docs/api`), test skenario AUTH-01…33 & ERR-01…06 ([kontrak](api-contracts/auth.md), [skenario](test-cases/auth.md))
- ✅ **M2 API lengkap + test skenario per fitur** — selesai 4 Nov 2026 (API contract + dokumen skenario per fitur, test API lama dirombak; 751 test hijau)
    - ✅ Dompet ([kontrak](api-contracts/wallets.md), [skenario](test-cases/wallets.md)) — endpoint arsip, saldo awal minus `-2jt`, `total_balance_formatted`, `WalletTest` WAL-01…20 menggantikan `WalletApiTest`
    - ✅ Kategori ([kontrak](api-contracts/categories.md), [skenario](test-cases/categories.md)) — endpoint kelola/arsip/gabung/hapus, BR-E06 baru, gabung mencatat activity log per transaksi & memindah/menjumlah budget, tujuan arsip ditolak; `CategoryTest` CAT-01…22
    - ✅ Transaksi ([kontrak](api-contracts/transactions.md), [skenario](test-cases/transactions.md)) — aksi massal, riwayat, daftar tag, `meta.daily`, peringatan saldo minus saat ubah, `source` web/api, pratinjau ketik cepat snake_case; `TransactionTest` TRX-01…34 menggantikan `TransactionApiTest`
    - ✅ Budget ([kontrak](api-contracts/budgets.md), [skenario](test-cases/budgets.md)) — salin & hapus via API, response snake_case `data`+`meta` (periode, total, kategori tersedia, `can_manage`), error per baris `budgets.N.*`, BR-F08 (maks satu periode ke depan → 422) & BR-F09 (kategori arsip) baru; `BudgetTest` BUD-01…29
    - ✅ Ringkasan, Dashboard, Laporan & Export ([kontrak](api-contracts/reports.md), [skenario](test-cases/reports.md)) — `GET /dashboard/{widget}` (9 widget), export Excel/PDF via API, semua key snake_case, periode yang belum dimulai → 422; `ReportTest` REP-01…27 menggantikan `ReportApiTest`
    - ✅ Tabungan ([kontrak](api-contracts/savings.md), [skenario](test-cases/savings.md)) — CRUD + setor/ambil via API (idempoten), aturan form dipakai bersama web lewat trait; `SavingGoalTest` SAV-01…27
    - ✅ Scan Struk ([kontrak](api-contracts/receipts.md), [skenario](test-cases/receipts.md)) — daftar struk + kuota, gambar struk via API, `receipt_date` konsisten dengan PATCH, label status & pesan; `ReceiptTest` RCP-01…29 menggantikan `ReceiptApiTest`
    - ✅ Keluarga, Anggota & Undangan ([kontrak](api-contracts/family.md), [skenario](test-cases/family.md)) — pindah/keluar keluarga, anggota (peran, keluarkan), undangan (kirim, batal, lihat & terima via token) via API; `FamilyTest` FAM-01…28. Pengaturan keluarga (PATCH) menyusul Fase 5
    - ✅ Onboarding ([kontrak](api-contracts/onboarding.md), [skenario](test-cases/onboarding.md)) — `POST /families` (keluarga + dompet & kategori bawaan, jadi aktif), idempoten per user (key tidak berubah saat keluarga aktif berganti); `OnboardingTest` ONB-01…23
    - ✅ Notifikasi ([kontrak](api-contracts/notifications.md), [skenario](test-cases/notifications.md)) — `GET /notifications` (+ `unread_count`, `kind`/`subject` agar klien tahu layar tujuan, waktu ISO) & tandai dibaca; id milik user lain → 404; `NotificationTest` NOT-01…23
    - ✅ Profil, Keamanan & Token ([kontrak](api-contracts/settings.md), [skenario](test-cases/settings.md)) — profil (nama/email/tampilan), ganti password, hapus akun, 2FA (pasang/konfirmasi/matikan/kode cadangan), daftar & hapus passkey, token API — aksi sensitif minta password; perbaikan: hapus akun tidak lagi "hidup kembali" saat logout, Owner dengan anggota lain ditolak (BR-I01); `SettingsTest` SET-01…27
- ✅ **M3 Kerangka SPA** — selesai 5 Nov 2026: `frontend/` (pnpm workspace, Vite+, Vue Router, Pinia, TanStack Query, tipe dari OpenAPI), client API (CSRF, `X-Family-Id`, `Idempotency-Key`, reaksi 401/409/403/429), halaman masuk/daftar/2FA/lupa & reset password/verifikasi email, onboarding, layout (sidebar, bottom nav, tombol +, ganti keluarga, tema, lonceng), beranda ringkasan periode, PWA; dilayani di `/app` (build di `public/spa`), menu yang belum pindah membuka halaman lama; Vitest 26 + E2E `spa` 5 hijau
    - `GET /me` menambah `role_label`, `can.write/manage` per keluarga dan `unread_notifications`
    - Catatan untuk M4: payload laporan/dashboard (`SnakeCase`) belum bertipe di OpenAPI — beri tipe saat modulnya dipindah (dashboard ✅ 29 Nov 2026, laporan ✅ 30 Nov 2026)
- ✅ **M4 Pindah halaman per fitur** — selesai 30 Nov 2026: halaman SPA + E2E → hapus halaman, controller, route & test Inertia-nya. Sisa Inertia hanya halaman auth Fortify & komponen shell lama yang tak terpakai (dibersihkan di M5)
    - ✅ Dompet — selesai 26 Nov 2026: `modules/wallets` (daftar + saldo server, form tambah/ubah, arsip, hapus dengan BR-C05, pilihan jenis dari `meta.wallet_types`), E2E `wallets.spa.e2e.ts`; halaman & route web Dompet dihapus (sidebar lama & dashboard lama menuju `/app/wallets`)
    - ✅ Kategori — selesai 26 Nov 2026: `modules/categories` (pohon dua tingkat BR-E01, tambah/ubah/arsip, gabung BR-E03, hapus dengan penolakan bila dipakai, kata kunci BR-E05, `SearchableSelect` dipindah ke `core/components/form`), E2E `categories.spa.e2e.ts`; halaman & route web Kategori dihapus. Batas login bisa dikonfigurasi (`LOGIN_ATTEMPTS_PER_MINUTE`, dinaikkan hanya di environment E2E)
    - ✅ Transaksi — selesai 26 Nov 2026: `modules/transactions` (daftar tabel + halaman HP per tanggal dengan muat-otomatis, filter di URL, total & subtotal harian dari server INV-06, aksi massal, form tambah/ubah dengan ketik cepat BR-B12, riwayat BR-B14, `can_edit` dari backend BR-B09); `meta.totals`/`meta.daily` kini punya versi terformat; E2E `transactions.spa.e2e.ts`; halaman & route web Transaksi dihapus, halaman lama lain menuju `/app/transactions` dan struk kembali ke SPA lewat `Inertia::location` dengan pesan toast
    - ✅ Budget — selesai 29 Nov 2026: `modules/budgets` (periode di URL dengan batas satu periode ke depan BR-F08, realisasi/sisa/status/jatah harian & total dari server BR-F02…F06, atur budget dengan kategori `SearchableSelect` + nominal ketik bebas BR-A03, salin periode lalu BR-F07, hapus; aksi hanya bila `meta.can_manage`); `data` bertipe `BudgetResource[]` di OpenAPI; E2E `budgets.spa.e2e.ts`; halaman & route web Budget dihapus, `/budgets` (tautan notifikasi & email, BUD-13) mengalihkan ke SPA sampai M5
    - ✅ Dashboard — selesai 29 Nov 2026: Beranda SPA (`modules/dashboard`) memuat saldo & kartu ringkasan, insight, arus kas, donat kategori, tren harian, per anggota, budget, tujuan tabungan, saldo dompet & transaksi terbaru — tiap widget satu request `GET /dashboard/{widget}` yang kini bertipe di OpenAPI; filter periode/dompet/anggota di URL, drill-down ke Transaksi; ApexCharts lewat `core/components/charts/BaseChart`; E2E `dashboard.spa.e2e.ts`; halaman Inertia Dashboard dihapus, `/dashboard` (home Fortify & halaman lama) membuka Beranda SPA lewat `Inertia::location`
    - ✅ Tabungan — selesai 29 Nov 2026: `modules/savings` (tujuan baru/ubah dengan dompet & tenggat, setor/ambil, hapus dengan konfirmasi, pesan BR-K02 di samping kolom), E2E `savings.spa.e2e.ts`; halaman, controller, request & test web Tabungan dihapus (sidebar lama menuju `/app/savings`)
    - ✅ Scan Struk — selesai 29 Nov 2026: `modules/receipts` — `/app/receipts` (unggah foto/PDF, kuota, daftar terakhir) dan `/app/receipts/{id}` (menunggu hasil baca otomatis, koreksi item & kategori, simpan total / pecah per item lalu ke daftar transaksi, batal); gambar struk lewat `/api/v1/receipts/{id}/image` dengan sesi; `ReceiptFlowTest` kini lewat API; halaman, controller & request web dihapus (sidebar lama menuju `/app/receipts`, form transaksi menautkan Scan struk); E2E `receipts.spa.e2e.ts`
    - ✅ Keluarga — selesai 29 Nov 2026: `modules/family` — `/app/members` (daftar anggota, ubah peran, keluarkan, keluar dari keluarga, undang dengan peran, batalkan undangan) dan `/app/invitations/{token}` (lihat & terima undangan, alasan bila tidak bisa); link di email undangan kini ke SPA; `/onboarding` & `/invitations/{token}` lama mengalihkan ke SPA lewat `Inertia::location` (sidebar lama menuju `/app/members`); controller & request web Onboarding/Anggota/Undangan dan test web-nya dihapus (dicakup test API FAM/ONB, ganti keluarga di `SwitchFamilyTest`); E2E `family.spa.e2e.ts` menggantikan `settings.e2e.ts`
    - ✅ Notifikasi — selesai 29 Nov 2026: `modules/notifications` — `/app/notifications` (daftar dari semua keluarga, ketuk = tandai dibaca lalu buka budget periode itu di keluarga asalnya — ganti keluarga aktif bila perlu, tandai semua dibaca; jumlah di lonceng dari `GET /me`); `data` bertipe `NotificationResource[]` di OpenAPI; E2E `notifications.spa.e2e.ts`; halaman, controller & route web Notifikasi dihapus (lonceng lama menuju `/app/notifications`)
    - ✅ Profil & Keamanan — selesai 30 Nov 2026: `modules/settings` — `/app/settings/profile` (nama, email dengan verifikasi ulang, tampilan terang/gelap/ikuti perangkat yang tersimpan di akun, hapus akun dengan password & penolakan BR-I01), `/app/settings/security` (ganti password, 2FA: password → QR + kunci → kode → kode cadangan, buat ulang kode, matikan; passkey: daftar, tambah lewat WebAuthn browser, hapus dengan password) dan `/app/settings/api-tokens` (buat baca saja / baca & tulis, token tampil sekali, cabut); token & passkey bertipe `ApiTokenResource`/`PasskeyResource` di OpenAPI, payload 2FA bertipe; E2E `settings.spa.e2e.ts`; halaman, controller, request & test web Profil/Keamanan/Token dihapus (dicakup SET-xx), `/settings/*` lama mengalihkan ke SPA, `PATCH /settings/appearance` tetap untuk tombol tema halaman Laporan sampai M5
    - ✅ Laporan — selesai 30 Nov 2026: `modules/reports` — `/app/reports` dengan 8 laporan (arus kas + grafik, kategori + donat & sub-kategori, anggota, dompet, budget memakai `BudgetProgress`, tahunan heatmap, merchant, tag), filter di URL (laporan, rentang cepat dari `meta.presets`, tanggal, tahun, jenis kategori), total dari server, unduh Excel/PDF lewat `GET /reports/{report}/export` dengan filter yang sama; `GET /reports/{report}` kini bertipe di OpenAPI (resource per bentuk baris, baris budget = objek `Budget`, `meta.tabs`/`meta.presets` baru, REP-15), `BudgetTotalsResource` dipakai bersama `GET /budgets`; E2E `reports.spa.e2e.ts` menggantikan `reports.e2e.ts`; halaman, controller, request & test web Laporan dihapus (dicakup REP-xx), `/reports` lama mengalihkan ke SPA dengan filter yang sama; sisa modul lama `resources/js/modules` ikut dihapus
- ✅ **M5 Bersih-bersih** — selesai 30 Nov 2026: SPA pindah dari `/app` ke `/` (`Route::fallback` → `SpaController`, path `api/*` tetap 404 JSON; PWA `manifest`/`sw.js`/`offline.html` dari build SPA di root; tautan lama `/app/...` dialihkan 301 ke path yang sama); Fortify headless (`views: false`, home `/`, link reset password ke halaman SPA `/reset-password/{token}`, link verifikasi email → `/?verified=1`); paket `inertiajs/inertia-laravel`, `laravel/wayfinder`, `spatie/laravel-typescript-transformer` + atribut `#[TypeScript]` dihapus, begitu juga `resources/js`, `resources/css`, Blade `app.blade.php`, middleware Inertia/tampilan, controller web Ganti keluarga & Tampilan dan test web Fortify lama (dicakup test API AUTH/SET); arch test baru: tidak ada Inertia/Wayfinder di `app/`, satu-satunya controller web = `SpaController`; `package.json` root kini hanya Playwright + format/lint (`pnpm run dev/build` meneruskan ke `frontend/`); spec E2E tanpa akhiran `.spa`, semua login sendiri (project `setup` dihapus), spec HP ikut; CI tanpa build Vite lama; docs 10/12/15/17/18 & kontrak diperbarui
- 🎯 Setelah M2: API lengkap → aplikasi Android bisa mulai dikerjakan

## Fase 5 — Otomasi, Data & Super Admin ✅ 26 Des 2026

- ✅ Transaksi berulang + pengingat tagihan (BR-G01…G04): `recurring_rules`, `RecurringScheduleCalculator`, `RecurringRuleService`, `RecurringSchedulerService` (`recurring:process` harian 06:00), API `/api/v1/recurring` (+ konfirmasi "Sudah dibayar" idempoten, jeda otomatis saat dompet/kategori arsip), dan SPA `modules/recurring`
- ✅ Ringkasan mingguan/bulanan terjadwal (email/web): `ScheduledSummaryService` (`summaries:send` harian 07:00, mingguan tiap Senin, bulanan tiap awal periode BR-D01, idempoten per periode), `ScheduledSummaryNotification` (database + email), API `GET/PATCH /api/v1/family/settings`, preferensi di halaman Anggota & link laporan dari notifikasi (`ScheduledSummaryTest` SUM-01…23)
- ✅ Export seluruh data keluarga & hapus keluarga/akun (BR-I08): `FamilyExportService` (`GET /api/v1/family/export` ZIP berisi `family.json`, `transactions.csv`, dan file struk), `FamilyService::deleteFamily` (`DELETE /api/v1/families/{family}` soft delete 30 hari dengan konfirmasi password & pindah keluarga aktif anggota), activity log, serta kartu Data & keluarga di SPA `Members.vue` (`FamilyDataTest` FDT-01…25)
- ✅ Panel Super Admin: SPA `/admin/families` (pencarian, filter status, pagination, kuota scan, suspend/aktif), API `GET/PATCH /api/v1/admin/families`, middleware global tanpa keluarga aktif, ability token, audit aktor; kontrak & skenario ADM-01…08, API test dan E2E desktop/ukuran layar HP.
- ✅ Cleanup terjadwal: `families:purge` harian 03:00 (satu server, tanpa overlap), keluarga soft-deleted ≥30 hari beserta data relasional, notifikasi web, activity, dan file struk dihapus tanpa menghapus akun global; metadata dipertahankan saat penghapusan file gagal. `receipts:expire` juga mencakup keluarga suspended/soft-deleted. Skenario CLN-01…05.

## Fase 6 — Telegram Bot

Implementasi lokal selesai dan diuji dengan HTTP fake. Aktivasi bot asli dan uji pemakaian tetap memerlukan pemilik akun; lihat [Telegram Operations](19-telegram-operations.md).

- ⬜ Buat 2 bot (dev & production), konfigurasi `@BotFather`
- ✅ Webhook + polling, `VerifyTelegramSecret`, dedupe bot/update_id → `ProcessTelegramUpdateJob` (BR-J08), envelope terenkripsi, row lock dan outbox sesudah commit; command set/delete webhook dan cleanup retensi.
- ✅ Linking akun pribadi (deep link + QR lokal) & grup (`/hubungkan`), API dan SPA Pengaturan Telegram, kode hash 15 menit sekali pakai, `telegram_default_family_id` terpisah dari web (BR-J09).
- ✅ Resolusi `TelegramContextService`: pengirim terhubung, binding grup, keanggotaan, keluarga aktif, penolakan suspend dan izin tulis; context/aktor audit dipulihkan sesudah tiap job.
- ✅ Input teks (parser Fase 2), multi-baris, preview, pilihan kategori/dompet/tanggal, auto-save teks lengkap, konfirmasi idempoten dan tombol hapus.
- ✅ Koreksi reply sebelum/sesudah simpan (BR-J10), melalui service dan policy yang sama, mempertahankan field yang lebih baru dari web.
- ✅ Struk/foto/dokumen via `ReceiptService`, unduh terbatas dari Telegram, preview sesudah AI siap, koreksi lewat reply/web, konfirmasi total/pecah idempoten; struk tidak pernah auto-save.
- ✅ Perintah `/c`, `/saldo`, `/hariini`, `/minggu`, `/bulan`, `/budget`, `/terakhir`, `/undo`, `/laporan`, `/keluarga`, `/bantuan`; PDF lewat service export, undo milik pengirim ≤24 jam.
- ✅ Perilaku grup (mention/reply/`/c`, tombol hanya untuk pengirim), pembatasan saldo grup, dan penonaktifan binding saat bot dikeluarkan/diblokir.
- ✅ `TelegramChannel` untuk budget, recurring, ringkasan; dedupe notifikasi grup, pemeriksaan ulang hak penerima saat delivery, rate limit global/per-chat, retry_after dan penghentian penolakan permanen.
- ⬜ Smoke test dengan bot dev asli, token dan secret milik pengguna; checklist di dokumen operasi.

## Nanti

- Aplikasi Android native (Kotlin) memakai REST API + client dari OpenAPI; push notification (FCM)
- Deploy (hosting diputuskan kemudian), Pulse/Sentry di production
- Input suara (voice note → teks)
- Paket berlangganan berbasis kuota
- `ClaudeReceiptParser` bila Gemini kurang akurat
