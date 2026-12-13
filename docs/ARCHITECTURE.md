# Arsitektur Sistem — Sistem Informasi GASPOL

Dokumen ini menjelaskan arsitektur teknis, pemisahan tanggung jawab (*separation of concerns*), keamanan, serta strategi penyimpanan berkas Sistem Informasi GASPOL.

---

## 1. Gambaran Umum Arsitektur

GASPOL dibangun sebagai aplikasi web full-stack modern berbasis **Laravel 13 + Inertia.js v3 + Vue 3 + Tailwind CSS v4** dengan database **MySQL** dan penyimpanan berkas privat (`storage/app/private/gaspol`).

```mermaid
flowchart TB
    Browser["Browser (Desktop / Tablet / Smartphone)\nVue 3 + Inertia.js v3 + Tailwind CSS v4 + ApexCharts + SweetAlert2"]
    MW["Middleware Layer\nAuth · EnsureUserIsActive · Spatie RBAC · CSRF · HandleInertiaRequests"]
    Ctrl["Thin Controllers + FormRequest Validation"]
    Svc["Domain Services\n(AuditLogService, UserManagementService, modul Fase 2–6)"]
    DB[("MySQL Database\n(utf8mb4_unicode_ci)")]
    Priv["Private Storage Disk\n(storage/app/private/gaspol)"]
    Ext["Portal MBKM UNIMMA\nhttps://mbkm.unimma.ac.id/\n(Tautan Eksternal Saja)"]

    Browser -->|"HTTPS / Inertia XHR"| MW
    MW --> Ctrl
    Ctrl --> Svc
    Svc --> DB
    Svc --> Priv
    Browser -.->|"Pengajuan Formal di Universitas"| Ext
```

---

## 2. Prinsip Arsitektur & Separation of Concerns

| Lapisan | Lokasi | Tanggung Jawab |
| :--- | :--- | :--- |
| **Enums** | `app/Enums/` | Konstanta status & peran terketik kuat (`UserRole`, dan enum modul Fase 2–6). |
| **Models** | `app/Models/` | Representasi entitas Eloquent, relasi, casts, dan helper domain ringan. |
| **Form Requests** | `app/Http/Requests/` | Otorisasi request & validasi input sisi server beserta pesan Bahasa Indonesia. |
| **Controllers** | `app/Http/Controllers/` | Menerima HTTP request, mendelegasikan proses bisnis ke Service, dan mengembalikan Inertia response / redirect. |
| **Services** | `app/Services/` | Orkestrasi transaksi database (`DB::transaction`), aturan bisnis, notifikasi, dan pencatatan Audit Trail (`AuditLogService`, `UserManagementService`, `DocumentStorageService`, `PeriodService`, `RegistrationService`, `LecturerService`, `SupervisorAssignmentService`, `SupervisionService`, `PublicationService`, `ReadinessService`, `DashboardAnalyticsService`, `ReportService`). |
| **Policies & Middleware** | `app/Policies/`, `app/Http/Middleware/` | RBAC per fitur, `EnsureUserIsActive`, `SecurityHeadersMiddleware`, dan perlindungan Anti-IDOR (`RegistrationPolicy`, `ParticipantPolicy`, `DocumentVersionPolicy`, `ConsultationPolicy`, `SupervisionLogPolicy`, `PublicationPolicy`, `ReadinessChecklistPolicy`). |
| **Frontend Layout & Pages** | `resources/js/Layouts/`, `resources/js/Pages/`, `resources/js/Components/` | Antarmuka Vue 3 modular, responsif, dan terstandar aksesibilitas. |

---

## 3. Role-Based Access Control (RBAC)

Sistem menggunakan `spatie/laravel-permission` v8.6 dipadukan dengan `Gate::before` untuk `super_admin` serta Laravel Policies untuk isolasi data lintas pengguna.

Enam peran resmi PRD:
1. `super_admin` — Super Admin
2. `admin_prodi` — Admin GASPOL / Prodi
3. `kaprodi` — Kaprodi
4. `dosen_pembimbing` — Dosen Pembimbing
5. `mahasiswa` — Mahasiswa
6. `pimpinan_fakultas` — Pimpinan Fakultas

Setiap rute terproteksi menjalankan middleware `['auth', 'active']` untuk memastikan akun yang dinonaktifkan segera diakhiri sesinya.

---

## 4. Keamanan Private Storage

- Disk khusus `gaspol_private` dikonfigurasi di `config/filesystems.php` dengan root `storage/app/private/gaspol`, `'serve' => false`, dan `'visibility' => 'private'`.
- Dokumen mahasiswa **tidak pernah** disimpan di `public/storage`.
- Validasi MIME, ekstensi, dan batas ukuran (`config/gaspol.php`) diterapkan di sisi server.
- Pengunduhan berkas dilayani secara eksklusif melalui `GET /dokumen/{documentVersion}/unduh` (`DocumentController`) yang memeriksa `DocumentVersionPolicy`, menambahkan header `X-Content-Type-Options: nosniff`, dan mencatat akses pada `audit_logs`.
- Otomasi backup & restore MySQL + `storage/app/private/gaspol` tersedia pada `scripts/backup.sh` dan `scripts/restore.sh` (teruji dengan verifikasi SHA-256).

---

## 5. Audit Trail

`App\Services\AuditLogService` mencatat aktivitas kritis (login, logout, perubahan profil/kata sandi, CRUD pengguna, dan perubahan status domain pada fase lanjutan) ke tabel `audit_logs`, lengkap dengan aktor, alamat IP, User-Agent, snapshot nilai lama/baru, serta penyensoran otomatis field sensitif (`password`, `remember_token`).
