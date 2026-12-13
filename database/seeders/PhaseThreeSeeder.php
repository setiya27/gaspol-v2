<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Database\Seeder;

class PhaseThreeSeeder extends Seeder
{
    public function run(): void
    {
        $primaryLecturerUser = User::query()->where('email', 'dosen.ti@gaspol.unimma.ac.id')->first();

        if ($primaryLecturerUser) {
            Lecturer::query()->firstOrCreate(
                ['user_id' => $primaryLecturerUser->id],
                [
                    'nidn' => '0615048501',
                    'nip' => '198504152012011001',
                    'academic_title' => 'Lektor Kepala',
                    'expertise' => 'Kecerdasan Buatan & Computer Vision',
                    'max_supervisees' => 10,
                    'phone' => $primaryLecturerUser->phone,
                    'is_active' => true,
                ],
            );
        }

        $secondLecturerUser = User::query()->firstOrCreate(
            ['email' => 'dosen2.ti@gaspol.unimma.ac.id'],
            [
                'name' => 'Rina Kartika, M.T.',
                'phone' => '081200000007',
                'password' => 'Gaspol123!',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $secondLecturerUser->syncRoles([UserRole::DosenPembimbing->value]);

        Lecturer::query()->firstOrCreate(
            ['user_id' => $secondLecturerUser->id],
            [
                'nidn' => '0622089002',
                'nip' => '199008222016022001',
                'academic_title' => 'Lektor',
                'expertise' => 'Rekayasa Perangkat Lunak & Keamanan Siber',
                'max_supervisees' => 8,
                'phone' => $secondLecturerUser->phone,
                'is_active' => true,
            ],
        );
    }
}
