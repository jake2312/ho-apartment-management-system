<?php

namespace App\Jobs;

use App\Models\AlertLog;
use App\Models\User;
use App\Notifications\DueDateReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDueAlertNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly int $userId,
        private readonly int $leaseId,
        private readonly ?int $tenantId,
        private readonly string $type,
        private readonly string $message,
        private readonly string $channel,
        private readonly string $dueDate,
        private readonly float $balance
    ) {
    }

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if (! $user) {
            AlertLog::create([
                'lease_id' => $this->leaseId,
                'tenant_id' => $this->tenantId,
                'type' => $this->type,
                'channel' => $this->channel,
                'message' => $this->message,
                'status' => 'failed',
                'sent_at' => now(),
                'error' => 'Recipient user not found.',
            ]);

            return;
        }

        try {
            $user->notify(new DueDateReminderNotification([
                'type' => $this->type,
                'lease_id' => $this->leaseId,
                'tenant_id' => $this->tenantId,
                'due_date' => $this->dueDate,
                'balance' => $this->balance,
                'message' => $this->message,
            ], $this->channel));

            AlertLog::create([
                'lease_id' => $this->leaseId,
                'tenant_id' => $this->tenantId,
                'type' => $this->type,
                'channel' => $this->channel,
                'message' => $this->message,
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            AlertLog::create([
                'lease_id' => $this->leaseId,
                'tenant_id' => $this->tenantId,
                'type' => $this->type,
                'channel' => $this->channel,
                'message' => $this->message,
                'status' => 'failed',
                'sent_at' => now(),
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
