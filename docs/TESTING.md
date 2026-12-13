# Dokumentasi Pengujian (QA, Security & 15 Acceptance Criteria PRD)

---

## 1. Lingkungan & Hasil Eksekusi Akhir

- **PHPUnit (`php artisan test` pada MySQL `gaspol_v2_testing`):** `38 passed, 377 assertions, 0 failed` (`12.31s`)
- **Laravel Pint (`./vendor/bin/pint --test`):** `passed` (100% sesuai standar kode Laravel/PSR-12)
- **Vite Production Build (`npm run build`):** `built in 1.11s, 0 errors`
- **Live Backup & Restore Drill (`scripts/backup.sh` & `scripts/restore.sh`):** `PASSED` (SHA-256 valid; `gaspol_v2` vs `gaspol_v2_restore_test` cocok 100% pada `users=7`, `roles=6`, `publication_statuses=13`, `readiness_template_items=6`, dan file uji private storage pulih utuh).

---

## 2. Daftar Test Suite Terverifikasi

| Suite | File | Cakupan Utama | Status |
| :--- | :--- | :--- | :---: |
| Routing Dasar | `tests/Feature/ExampleTest.php` | Redirect guest `/` → `/login`. | ✅ Lulus |
| Autentikasi & Sesi | `tests/Feature/Auth/AuthenticationTest.php` | Login, throttle, blokir akun nonaktif, middleware `active`, logout & audit log. | ✅ Lulus |
| User Mgmt & RBAC | `tests/Feature/Admin/UserManagementTest.php` | CRUD pengguna Super Admin, blokir `403` peran lain, proteksi diri sendiri. | ✅ Lulus |
| Matriks RBAC & Audit | `tests/Feature/Admin/RbacAndAuditTest.php` | 6 peran, izin audit log, penyensoran `[REDACTED]` password, profil & sandi. | ✅ Lulus |
| Inertia Live Props | `tests/Feature/InertiaPagesTest.php` | Komponen Vue Inertia & agregasi MySQL live per peran. | ✅ Lulus |
| Periode & Pengumuman | `tests/Feature/Phase2/PeriodAndAnnouncementTest.php` | CRUD & arsip periode, CRUD pengumuman, pembatasan akses non-manajer. | ✅ Lulus |
| Pendaftaran & Private Storage | `tests/Feature/Phase2/RegistrationAndParticipantTest.php` | Pendaftaran + PDF privat, prasyarat semester/IPK, anti-duplikasi, revisi v2, seleksi Kaprodi, Anti-IDOR. | ✅ Lulus |
| Pembimbing & Logbook | `tests/Feature/Phase3/SupervisionFlowTest.php` | Master dosen, kuota, ganti pembimbing wajib alasan, konsultasi, logbook, naskah privat, isolasi dosen (`403`). | ✅ Lulus |
| Publikasi & Riwayat | `tests/Feature/Phase4/PublicationFlowTest.php` | 13 status PRD + konfigurasi admin, multi-artikel, riwayat status kronologis, bukti privat, Anti-IDOR. | ✅ Lulus |
| Kesiapan Rekognisi | `tests/Feature/Phase5/ReadinessFlowTest.php` | Pedoman `Form/Unimma/STD/04.01-03.01`, template terversi, bukti privat, blokir `Siap mengajukan` bila tak lengkap, lapor MBKM, Anti-IDOR. | ✅ Lulus |
| Dashboard, Notif & Laporan | `tests/Feature/Phase6/DashboardReportNotificationTest.php` | 5 filter dashboard, pengingat inaktivitas, 10 laporan PRD, ekspor PDF & Excel `.xlsx` aktual, RBAC laporan. | ✅ Lulus |
| Security & E2E UAT | `tests/Feature/Phase7/SecurityAndAcceptanceTest.php` | Security headers, penolakan unggah `.php`, blokir guest 17 rute, alur E2E 15 Acceptance Criteria PRD. | ✅ Lulus |

---

## 3. Verifikasi 15 Acceptance Criteria PRD (Bab 19)

| No | Kriteria Penerimaan PRD | Bukti Verifikasi | Status |
| :---: | :--- | :--- | :---: |
| 1 | Admin dapat membuat periode GASPOL dan membuka/menutup pendaftaran | `PeriodAndAnnouncementTest`, `Periods/Index.vue` | ✅ Terpenuhi |
| 2 | Mahasiswa dapat mendaftar dan memantau status pendaftarannya | `RegistrationAndParticipantTest`, `Registrations/Index.vue` | ✅ Terpenuhi |
| 3 | Admin/Kaprodi dapat menetapkan peserta sesuai hak akses | `RegistrationAndParticipantTest`, `SecurityAndAcceptanceTest` | ✅ Terpenuhi |
| 4 | Admin dapat menetapkan dosen pembimbing | `SupervisionFlowTest`, `Participants/Show.vue` | ✅ Terpenuhi |
| 5 | Dosen dapat melihat mahasiswa bimbingannya | `SupervisionFlowTest`, `ParticipantController` | ✅ Terpenuhi |
| 6 | Mahasiswa dapat mencatat progres publikasi dan mengunggah dokumen progres | `PublicationFlowTest`, `Publications/Index.vue` | ✅ Terpenuhi |
| 7 | Dosen dapat mencatat bimbingan dan tindak lanjut | `SupervisionFlowTest`, `Supervision/Logs/Index.vue` | ✅ Terpenuhi |
| 8 | Sistem menyimpan riwayat perubahan status publikasi | `PublicationFlowTest` (`publication_status_histories`) | ✅ Terpenuhi |
| 9 | Sistem menyediakan checklist kesiapan rekognisi mengacu pedoman Universitas | `ReadinessFlowTest` (`Form/Unimma/STD/04.01-03.01`) | ✅ Terpenuhi |
| 10 | Sistem menampilkan tautan ke MBKM UNIMMA | `MbkmDisclaimerBanner`, `Readiness/Index.vue`, `AppLayout.vue` | ✅ Terpenuhi |
| 11 | Sistem tidak menyediakan atau menduplikasi pengajuan formal rekognisi | Audit rute (`routes/web.php`) & `SecurityAndAcceptanceTest` | ✅ Terpenuhi |
| 12 | Dashboard menampilkan data sesuai data transaksi MySQL | `DashboardReportNotificationTest`, `DashboardAnalyticsService` | ✅ Terpenuhi |
| 13 | Hak akses dan privasi data telah diuji | Uji RBAC, Anti-IDOR lintas mahasiswa/dosen, & private storage pada Fase 1–7 | ✅ Terpenuhi |
| 14 | Laporan rekap peserta dan progres dapat dihasilkan | 10 laporan PRD + ekspor PDF & Excel (`DashboardReportNotificationTest`) | ✅ Terpenuhi |
| 15 | Backup dan pemulihan data telah diuji | Live drill `./scripts/backup.sh` + `./scripts/restore.sh` (checksum & row-count match 100%) | ✅ Terpenuhi |
