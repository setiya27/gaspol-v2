<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class InitialUserSeeder extends Seeder
{
    /**
     * Initial accounts per GASPOL role for local verification & onboarding.
     *
     * @var list<array{name: string, email: string, phone: string, role: UserRole}>
     */
    private const DEFAULT_USERS = [
        [
            'name' => 'Super Admin GASPOL',
            'email' => 'superadmin@gaspol.unimma.ac.id',
            'phone' => '081200000001',
            'role' => UserRole::SuperAdmin,
        ],
        [
            'name' => 'Admin Prodi Teknik Informatika',
            'email' => 'admin.ti@gaspol.unimma.ac.id',
            'phone' => '081200000002',
            'role' => UserRole::AdminProdi,
        ],
        [
            'name' => 'Kaprodi Teknik Informatika S1',
            'email' => 'kaprodi.ti@gaspol.unimma.ac.id',
            'phone' => '081200000003',
            'role' => UserRole::Kaprodi,
        ],
        [
            'name' => 'Dr. Budi Santoso, M.Kom.',
            'email' => 'dosen.ti@gaspol.unimma.ac.id',
            'phone' => '081200000004',
            'role' => UserRole::DosenPembimbing,
        ],
        [
            'name' => 'Andi Pratama',
            'email' => 'mahasiswa.ti@gaspol.unimma.ac.id',
            'phone' => '081200000005',
            'role' => UserRole::Mahasiswa,
        ],
        [
            'name' => 'Pimpinan Fakultas Teknik',
            'email' => 'fakultas.ft@gaspol.unimma.ac.id',
            'phone' => '081200000006',
            'role' => UserRole::PimpinanFakultas,
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_USERS as $entry) {
            $user = User::query()->firstOrCreate(
                ['email' => $entry['email']],
                [
                    'name' => $entry['name'],
                    'phone' => $entry['phone'],
                    'password' => 'Gaspol123!',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$entry['role']->value]);
        }
    }
}
