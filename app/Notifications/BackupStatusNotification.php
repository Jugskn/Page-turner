<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BackupStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public bool $success,
        public string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->success ? 'Backup Completed' : 'Backup Failed';

        return (new MailMessage)
            ->subject($subject)
            ->line($this->message);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'success' => $this->success,
        ];
    }
}
