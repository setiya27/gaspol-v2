<?php

namespace App\Enums;

enum ReadinessStatus: string
{
    case NotEvaluated = 'not_evaluated';
    case NotReady = 'not_ready';
    case NeedsImprovement = 'needs_improvement';
    case ReadyToApply = 'ready_to_apply';
    case ReportedToMbkm = 'reported_to_mbkm';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::NotEvaluated => 'Belum dievaluasi',
            self::NotReady => 'Belum siap',
            self::NeedsImprovement => 'Perlu perbaikan',
            self::ReadyToApply => 'Siap mengajukan (Internal)',
            self::ReportedToMbkm => 'Mahasiswa melaporkan sudah mengajukan di MBKM',
            self::Completed => 'Pendampingan GASPOL selesai',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::NotEvaluated => 'slate',
            self::NotReady => 'rose',
            self::NeedsImprovement => 'amber',
            self::ReadyToApply => 'emerald',
            self::ReportedToMbkm => 'violet',
            self::Completed => 'indigo',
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
