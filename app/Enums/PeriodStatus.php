<?php

namespace App\Enums;

enum PeriodStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Ongoing = 'ongoing';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Open => 'Pendaftaran Dibuka',
            self::Ongoing => 'Sedang Berjalan',
            self::Closed => 'Selesai / Ditutup',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Open => 'emerald',
            self::Ongoing => 'indigo',
            self::Closed => 'amber',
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
