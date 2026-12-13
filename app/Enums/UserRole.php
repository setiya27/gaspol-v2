<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case AdminProdi = 'admin_prodi';
    case Kaprodi = 'kaprodi';
    case DosenPembimbing = 'dosen_pembimbing';
    case Mahasiswa = 'mahasiswa';
    case PimpinanFakultas = 'pimpinan_fakultas';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminProdi => 'Admin GASPOL / Prodi',
            self::Kaprodi => 'Kaprodi',
            self::DosenPembimbing => 'Dosen Pembimbing',
            self::Mahasiswa => 'Mahasiswa',
            self::PimpinanFakultas => 'Pimpinan Fakultas',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Mengelola konfigurasi aplikasi, akun pengguna, peran, dan hak akses sistem.',
            self::AdminProdi => 'Mengelola periode program, pendaftar, peserta, pembimbing, jadwal, dan data operasional.',
            self::Kaprodi => 'Mengawasi seleksi, penetapan peserta, pembimbingan, dan capaian program.',
            self::DosenPembimbing => 'Mendampingi mahasiswa bimbingan, mengelola jadwal, dan mencatat progres karya ilmiah.',
            self::Mahasiswa => 'Mengikuti program GASPOL, mendaftar, mencatat progres artikel, bimbingan, dan checklist kesiapan.',
            self::PimpinanFakultas => 'Memantau pelaksanaan, dashboard analitik, dan laporan capaian program.',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::SuperAdmin => 'rose',
            self::AdminProdi => 'indigo',
            self::Kaprodi => 'violet',
            self::DosenPembimbing => 'sky',
            self::Mahasiswa => 'emerald',
            self::PimpinanFakultas => 'amber',
        };
    }

    /**
     * @return array<int, array{value: string, label: string, description: string, badge_color: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
                'badge_color' => $role->badgeColor(),
            ],
            self::cases(),
        );
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
