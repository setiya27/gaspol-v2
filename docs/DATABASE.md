# Dokumentasi Database — Sistem Informasi GASPOL

**Engine:** MySQL (`utf8mb4_unicode_ci`, kompatibel penuh MySQL 5.7+ dan 8.0+)  
**Catatan Kompatibilitas MySQL 5.7:** `Schema::defaultStringLength(191)` diaktifkan pada `AppServiceProvider::boot()` dan kolom unik komposit menggunakan batas panjang indeks aman (`<= 767 bytes`).

---

## 1. Tabel Aktif — Fase 1 (Sudah Dimigrasi)

- **`users`**: `id`, `name`, `email` (UNIQUE), `phone`, `password`, `is_active` (INDEX), `last_login_at`, `last_login_ip`, `email_verified_at`, timestamps.
- **`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`**: Skema Spatie Permission v8 (`name(125)`, `guard_name(64)`, `model_type(160)`).
- **`audit_logs`**: `id`, `user_id` (FK NULL), `action(64)`, `module(64)`, `auditable_type(160)`, `auditable_id`, `old_values` (JSON), `new_values` (JSON), `ip_address(45)`, `user_agent`, `description`, `created_at` (INDEX).
- **`notifications`**, **`sessions`**, **`cache`**, **`jobs`**: Tabel standar Laravel 13.

---

## 2. Tabel Aktif — Fase 2 (Sudah Dimigrasi)

### 2.1 `students`
Profil akademik mahasiswa Program Studi Teknik Informatika S1.
- `id` PK, `user_id` FK UNIQUE (`users.id`), `nim(30)` UNIQUE, `program_studi(100)`, `angkatan` SMALLINT (INDEX), `semester` TINYINT, `kelas(30)` NULL (INDEX), `institution_email(191)` NULL, `phone(30)` NULL, `gpa` DECIMAL(3,2) NULL, `graduation_status(30)` NULL, `graduated_at` DATE NULL, `is_on_time_graduation` BOOLEAN NULL, timestamps.

### 2.2 `gaspol_periods`
Periode / batch pelaksanaan GASPOL beserta status buka/tutup & pengarsipan (`FR-003`, `FR-022`).
- `id` PK, `code(40)` UNIQUE, `name(150)`, `academic_year(20)`, `semester_type(16)` (`ganjil`/`genap`), `registration_open_at` DATETIME, `registration_close_at` DATETIME, `start_date` DATE, `end_date` DATE, `quota` UNSIGNED INT NULL, `min_semester` TINYINT NULL, `min_gpa` DECIMAL(3,2) NULL, `status(30)` INDEX (`draft`/`open`/`ongoing`/`closed`), `is_archived` BOOLEAN INDEX, `archived_at` TIMESTAMP NULL, `description` TEXT NULL, `created_by` FK NULL (`users.id`), timestamps.

### 2.3 `announcements`
Pengumuman internal program per periode dan target peran.
- `id` PK, `period_id` FK NULL (`gaspol_periods.id`), `title(191)`, `content` TEXT, `target_roles` JSON NULL, `is_pinned` BOOLEAN, `published_at` TIMESTAMP NULL INDEX, `expires_at` TIMESTAMP NULL, `created_by` FK NULL (`users.id`), timestamps.

### 2.4 `registrations`
Pendaftaran internal mahasiswa pada periode GASPOL (`FR-004`, `FR-005`, `FR-006`).
- `id` PK, `period_id` FK, `student_id` FK, `registration_code(40)` UNIQUE, `research_topic(191)`, `publication_plan` TEXT, `target_venue(191)` NULL, `status(30)` INDEX (`submitted`/`under_review`/`revision_needed`/`accepted`/`rejected`), `admin_notes` TEXT NULL, `reviewed_by` FK NULL, `reviewed_at` TIMESTAMP NULL, `approved_by` FK NULL, `approved_at` TIMESTAMP NULL, timestamps.
- **Unique Constraint:** `registrations_period_student_unique(period_id, student_id)`.

### 2.5 `participants`
Data peserta resmi internal GASPOL yang telah ditetapkan diterima (`FR-006`).
- `id` PK, `period_id` FK, `registration_id` FK UNIQUE, `student_id` FK, `status(30)` INDEX (`active`/`mentoring`/`ready_for_recognition`/`mbkm_reported`/`completed`/`withdrawn`), `enrolled_at` TIMESTAMP, `completed_at` TIMESTAMP NULL, `mbkm_reported_at` TIMESTAMP NULL, `mbkm_report_note` TEXT NULL, `last_progress_at` TIMESTAMP NULL INDEX, timestamps.
- **Unique Constraint:** `participants_period_student_unique(period_id, student_id)`.

### 2.6 `document_versions`
Repositori metadata versi dokumen privat (`storage/app/private/gaspol`) dan tautan dokumen eksternal (polymorphic).
- `id` PK, `participant_id` FK NULL, `documentable_type(160)`, `documentable_id`, `version_number` UNSIGNED INT, `category(40)` INDEX, `title(191)`, `original_filename(191)` NULL, `stored_path(255)` NULL, `mime_type(100)` NULL, `file_size` BIGINT UNSIGNED NULL, `external_url(500)` NULL, `notes` TEXT NULL, `uploaded_by` FK NULL, `is_latest` BOOLEAN, timestamps.
- **Index:** `doc_versions_documentable_index(documentable_type, documentable_id)`.

---

## 3. Tabel Aktif — Fase 3 (Sudah Dimigrasi)

### 3.1 `lecturers`
Data master dosen pembimbing internal Prodi (`FR-007`).
- `id` PK, `user_id` FK UNIQUE (`users.id`), `nidn(30)` UNIQUE, `nip(30)` NULL, `academic_title(80)` NULL, `expertise(191)` NULL, `max_supervisees` UNSIGNED SMALLINT DEFAULT 10, `phone(30)` NULL, `is_active` BOOLEAN INDEX, timestamps.

### 3.2 `supervisor_assignments`
Penetapan & riwayat perubahan dosen pembimbing per peserta (`FR-008`, Aturan Bisnis #5).
- `id` PK, `participant_id` FK, `lecturer_id` FK, `role_type(20)` (`primary`/`co_supervisor`), `is_active` BOOLEAN, `assigned_by` FK NULL, `assigned_at` TIMESTAMP, `ended_at` TIMESTAMP NULL, `change_reason` TEXT NULL, timestamps.
- **Indexes:** `sup_assign_participant_active_idx(participant_id, is_active)`, `sup_assign_lecturer_active_idx(lecturer_id, is_active)`.

### 3.3 `consultations`
Jadwal & usulan konsultasi bimbingan (`FR-011`).
- `id` PK, `participant_id` FK, `lecturer_id` FK, `proposed_by` FK NULL, `scheduled_at` DATETIME INDEX, `mode(20)` (`offline`/`online`), `location_or_link(255)`, `topic(191)`, `status(30)` INDEX (`requested`/`approved`/`rescheduled`/`completed`/`cancelled`), `reschedule_reason` TEXT NULL, `lecturer_notes` TEXT NULL, timestamps.

### 3.4 `supervision_logs`
Logbook & catatan hasil bimbingan kronologis (`FR-012`, `FR-013`, `FR-014`).
- `id` PK, `participant_id` FK, `lecturer_id` FK, `consultation_id` FK NULL, `consultation_date` DATE INDEX, `media_or_location(191)`, `topic(191)`, `supervisor_notes` TEXT, `action_items` TEXT, `target_completion_date` DATE NULL, `follow_up_status(30)` INDEX (`pending`/`in_progress`/`completed`/`needs_revision`), `student_follow_up_note` TEXT NULL, `created_by` FK NULL, timestamps.

---

## 4. Tabel Aktif — Fase 4 (Sudah Dimigrasi)

### 4.1 `research_profiles`
Profil topik & target rencana karya ilmiah per peserta.
- `id` PK, `participant_id` FK UNIQUE, `research_topic(191)`, `research_field(120)` NULL, `abstract_summary` TEXT NULL, `target_output_type(60)`, `target_submission_date` DATE NULL, `target_acceptance_date` DATE NULL, timestamps.

### 4.2 `publication_statuses`
Master status publikasi yang dapat disesuaikan admin (ter-seed 13 status PRD dari *Belum dimulai* hingga *Withdrawn*).
- `id` PK, `code(40)` UNIQUE, `name(80)`, `sort_order` TINYINT INDEX, `color_badge(20)`, `is_terminal` BOOLEAN, `is_active` BOOLEAN INDEX, timestamps.

### 4.3 `publications`
Data karya ilmiah / artikel mahasiswa (`1:N` multi-karya per peserta, `FR-010`, `FR-015`).
- `id` PK, `participant_id` FK, `research_profile_id` FK NULL, `title(191)`, `output_category(60)`, `venue_name(191)`, `venue_type(40)`, `publisher(150)` NULL, `venue_url(500)` NULL, `claimed_indexation(80)` NULL *(klaim peserta, bukan verifikasi otomatis)*, `authorship_role(30)`, `co_authors` TEXT NULL, `similarity_percentage` DECIMAL(5,2) NULL, `target_date` DATE NULL, `submitted_at` DATE NULL, `accepted_at` DATE NULL, `published_at` DATE NULL, `article_url(500)` NULL, `publication_status_id` FK, `notes` TEXT NULL, timestamps.
- **Index:** `pub_participant_status_idx(participant_id, publication_status_id)`.

### 4.4 `publication_status_histories`
Riwayat kronologis setiap perubahan status publikasi (Aturan Bisnis #6).
- `id` PK, `publication_id` FK, `from_status_id` FK NULL, `to_status_id` FK, `changed_by` FK NULL, `notes` TEXT NULL, `document_version_id` FK NULL, `changed_at` TIMESTAMP INDEX.

---

## 5. Tabel Aktif — Fase 5 (Sudah Dimigrasi — Seluruh 22 Entitas ERD Lengkap!)

### 5.1 `readiness_templates` & `readiness_template_items`
Template checklist kesiapan rekognisi terversi mengacu pedoman Universitas (`Form/Unimma/STD/04.01-03.01` v2025.1).
- `readiness_templates`: `id` PK, `code(40)` UNIQUE, `name(150)`, `policy_reference(80)`, `version(20)`, `category(80)`, `description` TEXT NULL, `is_active` BOOLEAN INDEX, `created_by` FK NULL, timestamps.
- `readiness_template_items`: `id` PK, `template_id` FK, `code(30)`, `label(191)`, `description` TEXT NULL, `is_required` BOOLEAN, `sort_order` TINYINT, timestamps. **UNIQUE(`template_id`, `code`)**.

### 5.2 `readiness_checklists` & `readiness_items`
Evaluasi kesiapan internal peserta (bukan pengajuan formal Universitas) dengan snapshot butir pedoman agar riwayat tetap utuh saat pedoman berubah.
- `readiness_checklists`: `id` PK, `participant_id` FK, `publication_id` FK NULL, `template_id` FK, `status(30)` INDEX (6 status PRD), `recommendation_notes` TEXT NULL, `evaluated_by` FK NULL, `evaluated_at` TIMESTAMP NULL, `mbkm_reported_at` TIMESTAMP NULL, `mbkm_notes` TEXT NULL, timestamps.
- `readiness_items`: `id` PK, `readiness_checklist_id` FK, `template_item_id` FK NULL, `item_code_snapshot(30)`, `item_label_snapshot(191)`, `item_description_snapshot` TEXT NULL, `is_required_snapshot` BOOLEAN, `sort_order` TINYINT, `is_fulfilled` BOOLEAN, `student_evidence_note` TEXT NULL, `document_version_id` FK NULL, `reviewer_note` TEXT NULL, `verified_by` FK NULL, `verified_at` TIMESTAMP NULL, timestamps.
