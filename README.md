# Sistem Informasi GASPOL

**Gerakan Akselerasi Studi dan Publikasi untuk Optimalisasi Kelulusan**  
Program Studi Teknik Informatika S1 — Fakultas Teknik  
Universitas Muhammadiyah Magelang (UNIMMA)

---

## Ringkasan Produk

Sistem Informasi GASPOL adalah aplikasi web internal Program Studi Teknik Informatika S1 UNIMMA untuk mengelola persiapan, pendaftaran internal, penetapan peserta, penetapan dosen pembimbing, pendampingan/logbook akademik, monitoring progres publikasi ilmiah, evaluasi kesiapan rekognisi internal, serta dashboard analitik dan laporan capaian program.

> **Batas Ruang Lingkup Penting:**  
> GASPOL **tidak menggantikan dan tidak menduplikasi** Sistem MBKM UNIMMA. Seluruh pengajuan formal rekognisi/penyetaraan, verifikasi Komite Universitas, persetujuan, dan penerbitan SK tetap dilakukan melalui portal resmi Universitas: **https://mbkm.unimma.ac.id/** sesuai acuan *Pedoman Penyetaraan Akademik terhadap Prestasi dan Kegiatan Luar Biasa Mahasiswa UNIMMA 2025* (`Form/Unimma/STD/04.01-03.01`).

---

## Fitur Utama (Fase 1–7 Lengkap & Teruji)

- **Autentikasi & RBAC 6 Peran:** Super Admin, Admin GASPOL/Prodi, Kaprodi, Dosen Pembimbing, Mahasiswa, dan Pimpinan Fakultas (`spatie/laravel-permission` v8.6 + Laravel Policies Anti-IDOR + HTTP Security Headers + Audit Trail).
- **Periode, Pengumuman & Manajemen Peserta:** CRUD periode/batch (termasuk syarat opsional & arsip periode), pengumuman per peran, profil akademik mahasiswa, pendaftaran internal dengan unggah berkas privat, pemeriksaan Admin Prodi, dan penetapan peserta oleh Kaprodi.
- **Manajemen Dosen Pembimbing & Pendampingan Akademik:** Master dosen & kuota, penetapan & pergantian pembimbing (wajib alasan + riwayat), daftar mahasiswa bimbingan per dosen, penjadwalan konsultasi, logbook bimbingan kronologis, serta tindak lanjut & unggah versi naskah privat.
- **Monitoring Publikasi:** Profil riset, multi-karya per peserta, 13 status publikasi PRD (configurable oleh Admin), timeline riwayat status kronologis, bukti progres privat/tautan, serta deteksi peserta tertinggal (>14 hari).
- **Pemeriksaan Kesiapan Rekognisi Internal:** Template checklist terversi (`Form/Unimma/STD/04.01-03.01`), snapshot per peserta, unggah bukti privat, evaluasi pembimbing/admin, disclaimer eksplisit non-resmi, tautan langsung MBKM UNIMMA, dan pencatatan monitoring pelaporan MBKM.
- **Dashboard Analitik, Notifikasi & 10 Laporan (PDF & Excel):** Dashboard multi-grafik ApexCharts dengan 5 filter operasional, pusat notifikasi in-app + command `gaspol:send-inactivity-reminders`, serta 10 laporan minimum PRD dengan ekspor PDF (`barryvdh/laravel-dompdf`) dan Excel `.xlsx` (`maatwebsite/excel` v4).
- **Otomasi Backup & Pemulihan Teruji:** `scripts/backup.sh` dan `scripts/restore.sh` (MySQL + `storage/app/private/gaspol` + checksum SHA-256).

---

## Technology Stack

- **Backend:** Laravel 13 (`v13.46.0`), PHP 8.5 (`8.5.4`)
- **Frontend:** Vue 3 (`3.5.47`) + Inertia.js (`v3.8` / `@inertiajs/vue3 v3.11`) + Vite 8
- **Styling:** Tailwind CSS v4 (`@tailwindcss/vite`)
- **Database:** MySQL (kompatibel penuh MySQL 5.7+ & 8.0+)
- **Charts & Alerts:** ApexCharts (`vue3-apexcharts`) & SweetAlert2
- **Storage & Export:** Private storage (`storage/app/private/gaspol`), DomPDF v3.1, Maatwebsite Excel v4.0

---

## Instalasi & Operasional Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

### Pengujian & Backup Lokal

```bash
# Jalankan seluruh 38 pengujian otomatis pada MySQL testing
php artisan test

# Cek standar kode PHP
./vendor/bin/pint --test

# Jalankan pengingat inaktivitas peserta (>14 hari)
php artisan gaspol:send-inactivity-reminders --days=14

# Backup & restore MySQL + Private Storage
./scripts/backup.sh
./scripts/restore.sh <path_backup_dir>
```

### Akun Awal Seeder (Kata Sandi: `Gaspol123!`)

| Peran | Email |
| :--- | :--- |
| Super Admin | `superadmin@gaspol.unimma.ac.id` |
| Admin GASPOL / Prodi | `admin.ti@gaspol.unimma.ac.id` |
| Kaprodi | `kaprodi.ti@gaspol.unimma.ac.id` |
| Dosen Pembimbing | `dosen.ti@gaspol.unimma.ac.id` & `dosen2.ti@gaspol.unimma.ac.id` |
| Mahasiswa | `mahasiswa.ti@gaspol.unimma.ac.id` |
| Pimpinan Fakultas | `fakultas.ft@gaspol.unimma.ac.id` |

---

## Dokumentasi Proyek

- [Arsitektur Sistem](docs/ARCHITECTURE.md)
- [Skema & Rancangan Database](docs/DATABASE.md)
- [Dokumentasi Endpoint & Kontrak HTTP/Inertia](docs/API_DOCUMENTATION.md)
- [Progres Pengembangan Bertahap](docs/DEVELOPMENT_PROGRESS.md)
- [Strategi & Hasil Pengujian (QA & 15 Acceptance Criteria)](docs/TESTING.md)
- [Panduan Deployment & Backup/Restore](docs/DEPLOYMENT.md)
# gaspol-v2
