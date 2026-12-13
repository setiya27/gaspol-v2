<?php

namespace Database\Seeders;

use App\Enums\PeriodStatus;
use App\Models\Announcement;
use App\Models\GaspolPeriod;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class PhaseTwoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin.ti@gaspol.unimma.ac.id')->first();
        $studentUser = User::query()->where('email', 'mahasiswa.ti@gaspol.unimma.ac.id')->first();

        if ($studentUser) {
            Student::query()->firstOrCreate(
                ['user_id' => $studentUser->id],
                [
                    'nim' => '2205040001',
                    'program_studi' => 'Teknik Informatika S1',
                    'angkatan' => 2022,
                    'semester' => 7,
                    'kelas' => 'TI-7A',
                    'institution_email' => $studentUser->email,
                    'phone' => $studentUser->phone,
                    'gpa' => 3.72,
                ],
            );
        }

        $period = GaspolPeriod::query()->firstOrCreate(
            ['code' => 'GASPOL-2026-GJL'],
            [
                'name' => 'GASPOL Batch Ganjil 2026/2027',
                'academic_year' => '2026/2027',
                'semester_type' => 'ganjil',
                'registration_open_at' => now()->subDays(5),
                'registration_close_at' => now()->addDays(30),
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonths(5)->toDateString(),
                'quota' => 50,
                'min_semester' => 5,
                'min_gpa' => 3.00,
                'status' => PeriodStatus::Open,
                'is_archived' => false,
                'description' => 'Periode pendaftaran internal Program GASPOL Teknik Informatika S1 UNIMMA untuk akselerasi publikasi ilmiah mahasiswa.',
                'created_by' => $admin?->id,
            ],
        );

        Announcement::query()->firstOrCreate(
            ['title' => 'Pembukaan Pendaftaran Internal GASPOL Batch Ganjil 2026/2027'],
            [
                'period_id' => $period->id,
                'content' => 'Program Studi Teknik Informatika S1 membuka pendaftaran internal GASPOL Batch Ganjil 2026/2027. Mahasiswa semester minimal 5 dengan IPK >= 3.00 dapat melengkapi profil akademik dan mengajukan rencana publikasi melalui menu Pendaftaran Internal. Pengajuan formal penyetaraan tetap dilakukan melalui portal MBKM UNIMMA setelah dinyatakan siap secara internal.',
                'target_roles' => [],
                'is_pinned' => true,
                'published_at' => now()->subDay(),
                'expires_at' => now()->addDays(45),
                'created_by' => $admin?->id,
            ],
        );
    }
}
