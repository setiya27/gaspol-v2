<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case RevisionNeeded = 'revision_needed';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Dikirim',
            self::UnderReview => 'Sedang Diperiksa',
            self::RevisionNeeded => 'Perlu Perbaikan',
            self::Accepted => 'Diterima',
            self::Rejected => 'Tidak Diterima',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Submitted => 'sky',
            self::UnderReview => 'indigo',
            self::RevisionNeeded => 'amber',
            self::Accepted => 'emerald',
            self::Rejected => 'rose',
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
