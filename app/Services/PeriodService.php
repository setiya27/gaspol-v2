<?php

namespace App\Services;

use App\Enums\PeriodStatus;
use App\Models\GaspolPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PeriodService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): GaspolPeriod
    {
        return DB::transaction(function () use ($data, $actor): GaspolPeriod {
            $period = GaspolPeriod::query()->create([
                ...$data,
                'code' => strtoupper(trim((string) $data['code'])),
                'created_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                action: 'period.created',
                module: 'periods',
                auditable: $period,
                newValues: [
                    'code' => $period->code,
                    'name' => $period->name,
                    'status' => $period->status->value,
                ],
                description: "Periode GASPOL {$period->name} ({$period->code}) dibuat.",
                actor: $actor,
            );

            return $period;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(GaspolPeriod $period, array $data, User $actor): GaspolPeriod
    {
        return DB::transaction(function () use ($period, $data, $actor): GaspolPeriod {
            $oldValues = [
                'code' => $period->code,
                'name' => $period->name,
                'status' => $period->status->value,
                'quota' => $period->quota,
            ];

            $period->update([
                ...$data,
                'code' => strtoupper(trim((string) $data['code'])),
            ]);

            $this->auditLogService->record(
                action: 'period.updated',
                module: 'periods',
                auditable: $period,
                oldValues: $oldValues,
                newValues: [
                    'code' => $period->code,
                    'name' => $period->name,
                    'status' => $period->status->value,
                    'quota' => $period->quota,
                ],
                description: "Periode GASPOL {$period->name} ({$period->code}) diperbarui.",
                actor: $actor,
            );

            return $period->fresh();
        });
    }

    public function changeStatus(GaspolPeriod $period, PeriodStatus $newStatus, User $actor): GaspolPeriod
    {
        return DB::transaction(function () use ($period, $newStatus, $actor): GaspolPeriod {
            $oldStatus = $period->status->value;
            $period->update(['status' => $newStatus]);

            $this->auditLogService->record(
                action: 'period.status_changed',
                module: 'periods',
                auditable: $period,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $newStatus->value],
                description: "Status periode {$period->code} diubah dari {$oldStatus} menjadi {$newStatus->value}.",
                actor: $actor,
            );

            return $period;
        });
    }

    public function toggleArchive(GaspolPeriod $period, User $actor): GaspolPeriod
    {
        return DB::transaction(function () use ($period, $actor): GaspolPeriod {
            $nextArchived = ! $period->is_archived;

            $period->update([
                'is_archived' => $nextArchived,
                'archived_at' => $nextArchived ? now() : null,
                'status' => $nextArchived ? PeriodStatus::Closed : $period->status,
            ]);

            $label = $nextArchived ? 'diarsipkan' : 'dipulihkan dari arsip';

            $this->auditLogService->record(
                action: $nextArchived ? 'period.archived' : 'period.unarchived',
                module: 'periods',
                auditable: $period,
                oldValues: ['is_archived' => ! $nextArchived],
                newValues: ['is_archived' => $nextArchived],
                description: "Periode GASPOL {$period->name} ({$period->code}) {$label}.",
                actor: $actor,
            );

            return $period;
        });
    }
}
