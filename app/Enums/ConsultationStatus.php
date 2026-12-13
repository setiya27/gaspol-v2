<?php

namespace App\Enums;

enum ConsultationStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rescheduled = 'rescheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rescheduled => 'Dijadwalkan Ulang',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Requested => 'sky',
            self::Approved => 'emerald',
            self::Rescheduled => 'amber',
            self::Completed => 'indigo',
            self::Cancelled => 'rose',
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
