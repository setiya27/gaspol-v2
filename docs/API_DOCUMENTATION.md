# Dokumentasi Endpoint & Kontrak HTTP/Inertia — Sistem Informasi GASPOL

Seluruh endpoint terproteksi menggunakan autentikasi sesi Laravel, CSRF token, middleware `auth` & `active`, RBAC `permission:*`, serta Policies Anti-IDOR.

---

## 1. Autentikasi, Dashboard & Profil *(Fase 1)*

| Method | URI | Route Name | Guard / Permission | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET/POST` | `/login` | `login`, `login.store` | `guest` | Halaman login & autentikasi (throttle 5x, audit `auth.login`). |
| `POST` | `/logout` | `logout` | `auth, active` | Hapus sesi & audit `auth.logout`. |
| `GET` | `/dashboard` | `dashboard` | `auth, active` | Dashboard adaptif berbasis peran + ApexCharts live MySQL. |
| `GET/PUT` | `/profil`, `/profil/kata-sandi` | `profile.*` | `auth, active` | Perbarui profil akun & kata sandi. |

---

## 2. Administrasi Sistem *(Fase 1)*

| Method | URI | Route Name | Permission | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET/POST/PUT/PATCH/DELETE` | `/admin/pengguna[/{user}][/toggle-active]` | `admin.users.*` | `users.manage` | CRUD pengguna, toggle status aktif, proteksi akun sendiri. |
| `GET` | `/admin/peran` | `admin.roles.index` | `roles.view` | Matriks 6 peran RBAC & jumlah akun aktual. |
| `GET` | `/admin/audit-log` | `admin.audit-logs.index` | `audit_logs.view` | Log aktivitas terfilter + inspeksi payload lama/baru. |

---

## 3. Periode GASPOL, Pengumuman & Manajemen Peserta *(Fase 2)*

### 3.1 Periode GASPOL (`periods.*`)

| Method | URI | Route Name | Permission | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/periode` | `periods.index` | `periods.view` | Daftar periode terpaginasi (filter `search`, `status`, `archived`). |
| `POST` | `/periode` | `periods.store` | `periods.manage` | Buat periode baru + audit `period.created`. |
| `PUT` | `/periode/{period}` | `periods.update` | `periods.manage` | Perbarui jadwal, kuota, prasyarat, dan status periode. |
| `PATCH` | `/periode/{period}/status` | `periods.status` | `periods.manage` | Ubah status periode (`draft`/`open`/`ongoing`/`closed`). |
| `PATCH` | `/periode/{period}/arsip` | `periods.archive` | `periods.manage` | Arsipkan / pulihkan periode GASPOL (`FR-022`). |

### 3.2 Pengumuman Program (`announcements.*`)

| Method | URI | Route Name | Permission | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/pengumuman` | `announcements.index` | `announcements.view` | Daftar pengumuman tersaring berdasarkan periode & target peran. |
| `POST/PUT/DELETE` | `/pengumuman[/{announcement}]` | `announcements.store/update/destroy` | `announcements.manage` | Kelola pengumuman program (sematkan, target peran, masa tayang). |

### 3.3 Profil Akademik Mahasiswa (`student.profile.*`)

| Method | URI | Route Name | Guard | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET/PUT` | `/mahasiswa/profil` | `student.profile.edit/update` | `role:mahasiswa` | Kelola NIM, program studi, angkatan, semester, kelas, IPK, kontak. |

### 3.4 Pendaftaran Internal & Seleksi (`registrations.*`)

| Method | URI | Route Name | Permission / Policy | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/pendaftaran` | `registrations.index` | `registrations.view` | Mahasiswa melihat miliknya sendiri; Admin/Kaprodi melihat seluruh pendaftar. |
| `POST` | `/pendaftaran` | `registrations.store` | `registrations.create` | Kirim pendaftaran pada periode `open` + validasi prasyarat + upload dokumen awal privat (`gaspol_private`). |
| `POST` | `/pendaftaran/{registration}/revisi` | `registrations.update` | `RegistrationPolicy::update` | Mahasiswa memperbarui pendaftaran saat `submitted`/`revision_needed` + unggah versi dokumen berikutnya. |
| `PATCH` | `/pendaftaran/{registration}/periksa` | `registrations.review` | `RegistrationPolicy::review` | Admin Prodi memeriksa kelengkapan (`under_review`/`revision_needed`) + catatan. |
| `PATCH` | `/pendaftaran/{registration}/tetapkan` | `registrations.decide` | `RegistrationPolicy::approve` | Kaprodi/Admin menetapkan `accepted` (otomatis membuat `participants`) atau `rejected`. |

### 3.5 Peserta GASPOL & Unduhan Dokumen Privat (`participants.*`, `documents.*`)

| Method | URI | Route Name | Permission / Policy | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/peserta` | `participants.index` | `participants.view` | Daftar peserta terfilter (periode, status, angkatan, pencarian). |
| `GET` | `/peserta/{participant}` | `participants.show` | `ParticipantPolicy::view` | Detail peserta, riwayat keikutsertaan multi-periode, dokumen privat, banner MBKM. |
| `PATCH` | `/peserta/{participant}/status` | `participants.status` | `ParticipantPolicy::updateStatus` | Perbarui status internal peserta (`active` s.d. `withdrawn`). |
| `GET` | `/dokumen/{documentVersion}/unduh` | `documents.download` | `DocumentVersionPolicy::download` | Stream berkas dari `storage/app/private/gaspol` dengan `X-Content-Type-Options: nosniff` + audit log. |


---

## 4. Manajemen Pembimbing & Pendampingan Akademik *(Fase 3)*

### 4.1 Master Dosen & Penetapan Pembimbing (`lecturers.*`, `supervisors.*`)

| Method | URI | Route Name | Permission | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/dosen` | `lecturers.index` | `lecturers.view` | Daftar dosen pembimbing, beban bimbingan aktif vs kuota, dan jumlah logbook. |
| `POST/PUT` | `/dosen[/{lecturer}]` | `lecturers.store/update` | `lecturers.manage` | Tambah/ubah data dosen pembimbing & kuota maksimal. |
| `POST` | `/peserta/{participant}/pembimbing` | `supervisors.assign` | `supervisors.assign` | Tetapkan pembimbing utama/pendamping (validasi kuota, auto-ubah status peserta ke `mentoring`). |
| `PUT` | `/peserta/{participant}/pembimbing/ganti` | `supervisors.replace` | `supervisors.assign` | Ganti pembimbing dengan **wajib alasan** (`change_reason` min. 10 karakter) & arsip riwayat penugasan lama. |

### 4.2 Jadwal Konsultasi & Logbook Bimbingan (`consultations.*`, `supervision-logs.*`)

| Method | URI | Route Name | Permission / Policy | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/konsultasi` | `consultations.index` | `consultations.view` | Jadwal konsultasi tersaring sesuai peran (Mahasiswa: sendiri; Dosen: bimbingan sendiri; Admin/Kaprodi: semua). |
| `POST` | `/konsultasi` | `consultations.store` | `consultations.manage` | Mahasiswa/Dosen mengajukan jadwal konsultasi pada pembimbing/bimbingan aktif. |
| `PATCH` | `/konsultasi/{consultation}/respon` | `consultations.respond` | `ConsultationPolicy::respond` | Dosen menyetujui, menjadwalkan ulang (wajib alasan), menyelesaikan, atau membatalkan jadwal. |
| `GET` | `/bimbingan/logbook` | `supervision-logs.index` | `supervision_logs.view` | Logbook catatan bimbingan kronologis beserta lampiran versi naskah privat/tautan. |
| `POST/PUT` | `/bimbingan/logbook[/{supervisionLog}]` | `supervision-logs.store/update` | `supervision_logs.manage` + Policy | Dosen mencatat & memperbarui hasil konsultasi, arahan revisi, dan target penyelesaian. |
| `POST` | `/bimbingan/logbook/{supervisionLog}/tindak-lanjut` | `supervision-logs.follow-up` | `SupervisionLogPolicy::respond` | Mahasiswa melaporkan tindak lanjut revisi & mengunggah versi naskah privat (`gaspol_private`) atau tautan eksternal. |


---

## 5. Monitoring Publikasi & Master Status *(Fase 4)*

| Method | URI | Route Name | Permission / Policy | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `PUT` | `/peserta/{participant}/profil-riset` | `research-profiles.upsert` | Pemilik / Admin | Simpan atau perbarui profil riset & target rencana karya peserta. |
| `GET` | `/publikasi` | `publications.index` | `publications.view` | Daftar multi-karya publikasi tersaring (peran, periode, status), timeline riwayat, bukti privat, & indikator peserta tertinggal (>14 hari). |
| `POST` | `/publikasi` | `publications.store` | `publications.manage` | Catat karya ilmiah baru + riwayat status awal + bukti privat/tautan opsional. |
| `PUT` | `/publikasi/{publication}` | `publications.update` | `PublicationPolicy::update` | Perbarui metadata artikel, jurnal, klaim indeksasi, kepengarangan, & nilai kemiripan. |
| `POST` | `/publikasi/{publication}/status` | `publications.status` | `PublicationPolicy::updateStatus` | Ubah status publikasi + wajib buat baris `publication_status_histories` + auto-isi tanggal submit/accept/publish + unggah bukti privat/tautan. |
| `POST` | `/publikasi/{publication}/dokumen` | `publications.documents.store` | `PublicationPolicy::uploadDocument` | Tambah versi dokumen / bukti progres publikasi ke `gaspol_private` atau tautan eksternal. |
| `GET/POST/PUT` | `/admin/status-publikasi[/{publicationStatus}]` | `admin.publication-statuses.*` | `periods.manage` | Kelola master status publikasi (default 13 status PRD). |


---

## 6. Pemeriksaan Kesiapan Rekognisi Internal *(Fase 5)*

| Method | URI | Route Name | Permission / Policy | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/kesiapan` | `readiness.index` | `readiness.view` | Daftar checklist kesiapan internal, progress bar butir wajib, disclaimer non-resmi, dan tautan `https://mbkm.unimma.ac.id/`. |
| `POST` | `/kesiapan/{participant}/inisialisasi` | `readiness.initialize` | `ParticipantPolicy::view` (non-Pimpinan) | Buat snapshot checklist peserta dari versi template pedoman aktif. |
| `POST` | `/kesiapan/item/{readinessItem}/bukti` | `readiness.item.evidence` | `ReadinessChecklistPolicy::uploadEvidence` | Unggah bukti kelengkapan privat (`gaspol_private`) atau tautan eksternal per butir checklist. |
| `PATCH` | `/kesiapan/{readinessChecklist}/evaluasi` | `readiness.evaluate` | `ReadinessChecklistPolicy::evaluate` | Evaluasi butir oleh Pembimbing/Admin; validasi semua butir wajib terpenuhi sebelum status `ready_to_apply`; auto-sinkron status peserta. |
| `PATCH` | `/kesiapan/{readinessChecklist}/lapor-mbkm` | `readiness.report-mbkm` | `ReadinessChecklistPolicy::reportMbkm` | Catat informasi monitoring internal bahwa mahasiswa telah mengajukan formal melalui MBKM UNIMMA. |
| `GET/POST/PATCH` | `/admin/template-kesiapan[/{tpl}/toggle]` | `admin.readiness-templates.*` | `readiness.templates.manage` | Kelola versi template checklist sesuai pedoman Universitas yang berlaku. |


---

## 7. Dashboard Analitik, Notifikasi & Ekspor Laporan *(Fase 6)*

| Method | URI | Route Name | Permission / Guard | Deskripsi |
| :---: | :--- | :--- | :--- | :--- |
| `GET` | `/dashboard` | `dashboard` | `auth, active` | Dashboard analitik adaptif peran dengan filter (`period_id`, `angkatan`, `kelas`, `lecturer_id`, `participant_status`) + 3 grafik ApexCharts live MySQL. |
| `GET` | `/notifikasi` | `notifications.index` | `auth, active` | Pusat notifikasi in-app terpaginasi. |
| `PATCH` | `/notifikasi/{id}/baca` & `/notifikasi/baca-semua` | `notifications.read`, `notifications.read-all` | `auth, active` | Tandai notifikasi sebagai sudah dibaca. |
| `GET` | `/laporan` | `reports.index` | `reports.view` | Pratinjau 10 laporan minimum PRD tersaring (Dosen: bimbingan sendiri; Admin/Kaprodi/Pimpinan: penuh). |
| `GET` | `/laporan/ekspor/pdf` | `reports.export.pdf` | `reports.export` | Unduh laporan PDF resmi Prodi (A4 landscape via `barryvdh/laravel-dompdf`) + audit log. |
| `GET` | `/laporan/ekspor/excel` | `reports.export.excel` | `reports.export` | Unduh laporan `.xlsx` (via `maatwebsite/excel` v4) + audit log. |
| `PATCH` | `/admin/mahasiswa/{student}/kelulusan` | `admin.students.graduation` | `periods.manage` | Input terbatas status kelulusan tepat waktu untuk Laporan #10 (tidak mengubah data SIAKAD). |
