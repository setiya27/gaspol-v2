<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Complete GASPOL RBAC matrix aligned with PRD Section 5 & Fase 0 Design.
     *
     * @var array<string, list<string>>
     */
    private const ROLE_PERMISSIONS = [
        'super_admin' => [
            'dashboard.view',
            'users.manage',
            'roles.view',
            'audit_logs.view',
            'periods.view',
            'periods.manage',
            'announcements.view',
            'announcements.manage',
            'registrations.view',
            'registrations.review',
            'participants.view',
            'participants.approve',
            'lecturers.view',
            'lecturers.manage',
            'supervisors.assign',
            'consultations.view',
            'consultations.manage',
            'supervision_logs.view',
            'supervision_logs.manage',
            'publications.view',
            'publications.manage',
            'readiness.view',
            'readiness.evaluate',
            'readiness.templates.manage',
            'reports.view',
            'reports.export',
        ],
        'admin_prodi' => [
            'dashboard.view',
            'audit_logs.view',
            'periods.view',
            'periods.manage',
            'announcements.view',
            'announcements.manage',
            'registrations.view',
            'registrations.review',
            'participants.view',
            'participants.approve',
            'lecturers.view',
            'lecturers.manage',
            'supervisors.assign',
            'consultations.view',
            'supervision_logs.view',
            'publications.view',
            'publications.manage',
            'readiness.view',
            'readiness.evaluate',
            'readiness.templates.manage',
            'reports.view',
            'reports.export',
        ],
        'kaprodi' => [
            'dashboard.view',
            'audit_logs.view',
            'periods.view',
            'announcements.view',
            'registrations.view',
            'registrations.review',
            'participants.view',
            'participants.approve',
            'lecturers.view',
            'consultations.view',
            'supervision_logs.view',
            'publications.view',
            'readiness.view',
            'reports.view',
            'reports.export',
        ],
        'dosen_pembimbing' => [
            'dashboard.view',
            'periods.view',
            'announcements.view',
            'participants.view',
            'lecturers.view',
            'consultations.view',
            'consultations.manage',
            'supervision_logs.view',
            'supervision_logs.manage',
            'publications.view',
            'readiness.view',
            'readiness.evaluate',
            'reports.view',
            'reports.export',
        ],
        'mahasiswa' => [
            'dashboard.view',
            'periods.view',
            'announcements.view',
            'registrations.view',
            'registrations.create',
            'participants.view',
            'consultations.view',
            'consultations.manage',
            'supervision_logs.view',
            'publications.view',
            'publications.manage',
            'readiness.view',
        ],
        'pimpinan_fakultas' => [
            'dashboard.view',
            'periods.view',
            'announcements.view',
            'participants.view',
            'lecturers.view',
            'publications.view',
            'readiness.view',
            'reports.view',
            'reports.export',
        ],
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $allPermissions = collect(self::ROLE_PERMISSIONS)->flatten()->unique()->values();

        foreach ($allPermissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach (UserRole::cases() as $roleEnum) {
            $role = Role::findOrCreate($roleEnum->value, 'web');
            $role->syncPermissions(self::ROLE_PERMISSIONS[$roleEnum->value] ?? []);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
