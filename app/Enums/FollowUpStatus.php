<?php

namespace App\Enums;

enum FollowUpStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case NeedsRevision = 'needs_revision';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Mulai',
            self::InProgress => 'Dalam Proses',
            self::Completed => 'Selesai',
            self::NeedsRevision => 'Perlu Revisi',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'slate',
            self::InProgress => 'sky',
            self::Completed => 'emerald',
            self::NeedsRevision => 'amber',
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
