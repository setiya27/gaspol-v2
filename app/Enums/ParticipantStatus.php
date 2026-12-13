<?php

namespace App\Enums;

enum ParticipantStatus: string
{
    case Active = 'active';
    case Mentoring = 'mentoring';
    case ReadyForRecognition = 'ready_for_recognition';
    case MbkmReported = 'mbkm_reported';
    case Completed = 'completed';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Peserta Aktif',
            self::Mentoring => 'Dalam Pendampingan',
            self::ReadyForRecognition => 'Siap Mengajukan Rekognisi (Internal)',
            self::MbkmReported => 'Melaporkan Pengajuan di MBKM',
            self::Completed => 'Pendampingan GASPOL Selesai',
            self::Withdrawn => 'Mengundurkan Diri',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Active => 'sky',
            self::Mentoring => 'indigo',
            self::ReadyForRecognition => 'emerald',
            self::MbkmReported => 'violet',
            self::Completed => 'emerald',
            self::Withdrawn => 'rose',
        };
    }

    /**
     * @return list<array{value: string, label: string, badge_color: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'badge_color' => $status->badgeColor(),
            ],
            self::cases(),
        );
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
