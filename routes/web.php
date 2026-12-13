<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PublicationStatusController;
use App\Http\Controllers\Admin\ReadinessTemplateController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\ReadinessChecklistController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResearchProfileController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Controllers\SupervisionLogController;
use App\Http\Controllers\SupervisorAssignmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Authorized private storage document download
    Route::get('/dokumen/{documentVersion}/unduh', [DocumentController::class, 'download'])
        ->name('documents.download');

    // Fase 2 — Periode GASPOL
    Route::middleware('permission:periods.view')->group(function (): void {
        Route::get('/periode', [PeriodController::class, 'index'])->name('periods.index');
    });
    Route::middleware('permission:periods.manage')->group(function (): void {
        Route::post('/periode', [PeriodController::class, 'store'])->name('periods.store');
        Route::put('/periode/{period}', [PeriodController::class, 'update'])->name('periods.update');
        Route::patch('/periode/{period}/status', [PeriodController::class, 'updateStatus'])->name('periods.status');
        Route::patch('/periode/{period}/arsip', [PeriodController::class, 'toggleArchive'])->name('periods.archive');
    });

    // Fase 2 — Pengumuman Program
    Route::middleware('permission:announcements.view')->group(function (): void {
        Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
    });
    Route::middleware('permission:announcements.manage')->group(function (): void {
        Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('/pengumuman/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/pengumuman/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    // Fase 2 — Profil Akademik Mahasiswa
    Route::middleware('role:mahasiswa')->group(function (): void {
        Route::get('/mahasiswa/profil', [StudentProfileController::class, 'edit'])->name('student.profile.edit');
        Route::put('/mahasiswa/profil', [StudentProfileController::class, 'update'])->name('student.profile.update');
    });

    // Fase 2 — Pendaftaran Internal & Seleksi
    Route::middleware('permission:registrations.view')->group(function (): void {
        Route::get('/pendaftaran', [RegistrationController::class, 'index'])->name('registrations.index');
    });
    Route::middleware('permission:registrations.create')->group(function (): void {
        Route::post('/pendaftaran', [RegistrationController::class, 'store'])->name('registrations.store');
        Route::post('/pendaftaran/{registration}/revisi', [RegistrationController::class, 'update'])->name('registrations.update');
    });
    Route::middleware('permission:registrations.review')->group(function (): void {
        Route::patch('/pendaftaran/{registration}/periksa', [RegistrationController::class, 'review'])->name('registrations.review');
    });
    Route::middleware('permission:participants.approve')->group(function (): void {
        Route::patch('/pendaftaran/{registration}/tetapkan', [RegistrationController::class, 'decide'])->name('registrations.decide');
    });

    // Fase 2 & 3 — Peserta GASPOL & Penetapan Pembimbing
    Route::middleware('permission:participants.view')->group(function (): void {
        Route::get('/peserta', [ParticipantController::class, 'index'])->name('participants.index');
        Route::get('/peserta/{participant}', [ParticipantController::class, 'show'])->name('participants.show');
    });
    Route::patch('/peserta/{participant}/status', [ParticipantController::class, 'updateStatus'])
        ->name('participants.status');

    Route::middleware('permission:supervisors.assign')->group(function (): void {
        Route::post('/peserta/{participant}/pembimbing', [SupervisorAssignmentController::class, 'assign'])->name('supervisors.assign');
        Route::put('/peserta/{participant}/pembimbing/ganti', [SupervisorAssignmentController::class, 'replace'])->name('supervisors.replace');
    });

    // Fase 3 — Master Dosen Pembimbing
    Route::middleware('permission:lecturers.view')->group(function (): void {
        Route::get('/dosen', [LecturerController::class, 'index'])->name('lecturers.index');
    });
    Route::middleware('permission:lecturers.manage')->group(function (): void {
        Route::post('/dosen', [LecturerController::class, 'store'])->name('lecturers.store');
        Route::put('/dosen/{lecturer}', [LecturerController::class, 'update'])->name('lecturers.update');
    });

    // Fase 3 — Jadwal Konsultasi & Logbook Bimbingan
    Route::middleware('permission:consultations.view')->group(function (): void {
        Route::get('/konsultasi', [ConsultationController::class, 'index'])->name('consultations.index');
    });
    Route::middleware('permission:consultations.manage')->group(function (): void {
        Route::post('/konsultasi', [ConsultationController::class, 'store'])->name('consultations.store');
        Route::patch('/konsultasi/{consultation}/respon', [ConsultationController::class, 'respond'])->name('consultations.respond');
    });

    Route::middleware('permission:supervision_logs.view')->group(function (): void {
        Route::get('/bimbingan/logbook', [SupervisionLogController::class, 'index'])->name('supervision-logs.index');
    });
    Route::middleware('permission:supervision_logs.manage')->group(function (): void {
        Route::post('/bimbingan/logbook', [SupervisionLogController::class, 'store'])->name('supervision-logs.store');
        Route::put('/bimbingan/logbook/{supervisionLog}', [SupervisionLogController::class, 'update'])->name('supervision-logs.update');
    });
    Route::post('/bimbingan/logbook/{supervisionLog}/tindak-lanjut', [SupervisionLogController::class, 'submitFollowUp'])
        ->name('supervision-logs.follow-up');

    // Fase 4 — Profil Riset & Monitoring Publikasi
    Route::put('/peserta/{participant}/profil-riset', [ResearchProfileController::class, 'upsert'])
        ->name('research-profiles.upsert');

    Route::middleware('permission:publications.view')->group(function (): void {
        Route::get('/publikasi', [PublicationController::class, 'index'])->name('publications.index');
    });
    Route::middleware('permission:publications.manage')->group(function (): void {
        Route::post('/publikasi', [PublicationController::class, 'store'])->name('publications.store');
    });
    Route::put('/publikasi/{publication}', [PublicationController::class, 'update'])->name('publications.update');
    Route::post('/publikasi/{publication}/status', [PublicationController::class, 'updateStatus'])->name('publications.status');
    Route::post('/publikasi/{publication}/dokumen', [PublicationController::class, 'uploadDocument'])->name('publications.documents.store');

    // Fase 5 — Pemeriksaan Kesiapan Rekognisi Internal
    Route::middleware('permission:readiness.view')->group(function (): void {
        Route::get('/kesiapan', [ReadinessChecklistController::class, 'index'])->name('readiness.index');
        Route::post('/kesiapan/{participant}/inisialisasi', [ReadinessChecklistController::class, 'initialize'])->name('readiness.initialize');
        Route::post('/kesiapan/item/{readinessItem}/bukti', [ReadinessChecklistController::class, 'uploadItemEvidence'])->name('readiness.item.evidence');
        Route::patch('/kesiapan/{readinessChecklist}/lapor-mbkm', [ReadinessChecklistController::class, 'reportMbkm'])->name('readiness.report-mbkm');
    });
    Route::middleware('permission:readiness.evaluate')->group(function (): void {
        Route::patch('/kesiapan/{readinessChecklist}/evaluasi', [ReadinessChecklistController::class, 'evaluate'])->name('readiness.evaluate');
    });

    // Fase 6 — Notifikasi In-App
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifikasi/{notificationId}/baca', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Fase 6 — Laporan & Ekspor PDF / Excel
    Route::middleware('permission:reports.view')->group(function (): void {
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    });
    Route::middleware('permission:reports.export')->group(function (): void {
        Route::get('/laporan/ekspor/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('/laporan/ekspor/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    });

    // Fase 1, 4, 5 & 6 — Administrasi & Keamanan
    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::middleware('permission:periods.manage')->group(function (): void {
            Route::patch('/mahasiswa/{student}/kelulusan', [ReportController::class, 'updateGraduation'])->name('students.graduation');
        });
        Route::middleware('permission:readiness.templates.manage')->group(function (): void {
            Route::get('/template-kesiapan', [ReadinessTemplateController::class, 'index'])->name('readiness-templates.index');
            Route::post('/template-kesiapan', [ReadinessTemplateController::class, 'store'])->name('readiness-templates.store');
            Route::patch('/template-kesiapan/{readinessTemplate}/toggle', [ReadinessTemplateController::class, 'toggleActive'])->name('readiness-templates.toggle');
        });
        Route::middleware('permission:periods.manage')->group(function (): void {
            Route::get('/status-publikasi', [PublicationStatusController::class, 'index'])->name('publication-statuses.index');
            Route::post('/status-publikasi', [PublicationStatusController::class, 'store'])->name('publication-statuses.store');
            Route::put('/status-publikasi/{publicationStatus}', [PublicationStatusController::class, 'update'])->name('publication-statuses.update');
        });
        Route::middleware('permission:users.manage')->group(function (): void {
            Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
            Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
            Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('/pengguna/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
            Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });

        Route::middleware('permission:roles.view')->group(function (): void {
            Route::get('/peran', [RoleController::class, 'index'])->name('roles.index');
        });

        Route::middleware('permission:audit_logs.view')->group(function (): void {
            Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
    });
});
