<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DueDateReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly array $payload,
        private readonly string $channel = 'database'
    ) {
    }

    public function via(object $notifiable): array
    {
        return [$this->channel === 'in_app' ? 'database' : $this->channel];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rent Due Reminder')
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->payload['message'])
            ->line('Lease #'.$this->payload['lease_id'])
            ->line('Due date: '.$this->payload['due_date'])
            ->line('Thank you.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->payload['type'],
            'lease_id' => $this->payload['lease_id'],
            'tenant_id' => $this->payload['tenant_id'],
            'due_date' => $this->payload['due_date'],
            'balance' => $this->payload['balance'],
            'message' => $this->payload['message'],
        ];
    }
}
