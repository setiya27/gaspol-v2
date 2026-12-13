<?php

namespace Database\Seeders;

use App\Models\PublicationStatus;
use Illuminate\Database\Seeder;

class PublicationStatusSeeder extends Seeder
{
    /**
     * 13 default publication statuses defined in PRD Section 6.5.
     *
     * @var list<array{code: string, name: string, sort_order: int, color_badge: string, is_terminal: bool}>
     */
    private const DEFAULT_STATUSES = [
        ['code' => 'not_started', 'name' => 'Belum dimulai', 'sort_order' => 1, 'color_badge' => 'slate', 'is_terminal' => false],
        ['code' => 'drafting', 'name' => 'Penyusunan naskah', 'sort_order' => 2, 'color_badge' => 'sky', 'is_terminal' => false],
        ['code' => 'internal_review', 'name' => 'Review internal pembimbing', 'sort_order' => 3, 'color_badge' => 'indigo', 'is_terminal' => false],
        ['code' => 'internal_revision', 'name' => 'Revisi internal', 'sort_order' => 4, 'color_badge' => 'amber', 'is_terminal' => false],
        ['code' => 'ready_to_submit', 'name' => 'Siap submit', 'sort_order' => 5, 'color_badge' => 'violet', 'is_terminal' => false],
        ['code' => 'submitted', 'name' => 'Submitted', 'sort_order' => 6, 'color_badge' => 'indigo', 'is_terminal' => false],
        ['code' => 'under_review', 'name' => 'Under Review', 'sort_order' => 7, 'color_badge' => 'sky', 'is_terminal' => false],
        ['code' => 'revision_requested', 'name' => 'Revision Requested', 'sort_order' => 8, 'color_badge' => 'amber', 'is_terminal' => false],
        ['code' => 'resubmitted', 'name' => 'Resubmitted', 'sort_order' => 9, 'color_badge' => 'violet', 'is_terminal' => false],
        ['code' => 'accepted', 'name' => 'Accepted', 'sort_order' => 10, 'color_badge' => 'emerald', 'is_terminal' => false],
        ['code' => 'published', 'name' => 'Published', 'sort_order' => 11, 'color_badge' => 'emerald', 'is_terminal' => true],
        ['code' => 'rejected', 'name' => 'Rejected', 'sort_order' => 12, 'color_badge' => 'rose', 'is_terminal' => true],
        ['code' => 'withdrawn', 'name' => 'Withdrawn', 'sort_order' => 13, 'color_badge' => 'rose', 'is_terminal' => true],
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_STATUSES as $status) {
            PublicationStatus::query()->firstOrCreate(
                ['code' => $status['code']],
                [
                    'name' => $status['name'],
                    'sort_order' => $status['sort_order'],
                    'color_badge' => $status['color_badge'],
                    'is_terminal' => $status['is_terminal'],
                    'is_active' => true,
                ],
            );
        }
    }
}
