<?php

namespace App\Console\Commands;

use App\Models\Participant;
use App\Notifications\GaspolActivityNotification;
use Illuminate\Console\Command;

class SendInactivityRemindersCommand extends Command
{
    protected $signature = 'gaspol:send-inactivity-reminders {--days=14 : Jumlah hari tanpa pembaruan progres}';

    protected $description = 'Mengirim notifikasi pengingat kepada peserta GASPOL yang belum memperbarui progres dalam periode tertentu.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $participants = Participant::query()
            ->with(['student.user', 'period:id,name'])
            ->whereNotIn('status', ['completed', 'withdrawn'])
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('last_progress_at')->orWhere('last_progress_at', '<', $cutoff);
            })
            ->get();

        $sent = 0;
        foreach ($participants as $participant) {
            $user = $participant->student?->user;
            if (! $user) {
                continue;
            }

            $user->notify(new GaspolActivityNotification(
                title: 'Pengingat Pembaruan Progres GASPOL',
                message: "Anda belum memperbarui progres bimbingan atau publikasi pada {$participant->period?->name} selama lebih dari {$days} hari. Silakan perbarui logbook atau progres artikel Anda.",
                category: 'reminder',
                actionUrl: route('publications.index'),
            ));
            $sent++;
        }

        $this->info("Pengingat berhasil dikirim ke {$sent} peserta.");

        return self::SUCCESS;
    }
}
