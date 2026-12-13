<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GaspolActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly string $category = 'info',
        private readonly ?string $actionUrl = null,
        private readonly bool $sendEmail = false,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->sendEmail ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("[GASPOL UNIMMA] {$this->title}")
            ->greeting('Assalamualaikum,')
            ->line($this->message);

        if ($this->actionUrl) {
            $mail->action('Buka Sistem GASPOL', $this->actionUrl);
        }

        return $mail->line('Sistem Informasi GASPOL — Teknik Informatika S1 UNIMMA.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'category' => $this->category,
            'action_url' => $this->actionUrl,
        ];
    }
}
