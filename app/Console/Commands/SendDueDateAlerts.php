<?php

namespace App\Console\Commands;

use App\Jobs\SendDueAlertNotificationJob;
use App\Models\Lease;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDueDateAlerts extends Command
{
    protected $signature = 'alerts:send-due-date';

    protected $description = 'Send due date reminders for active leases';

    public function handle(): int
    {
        $today = Carbon::today();
        $startOfMonth = $today->copy()->startOfMonth();

        $staffAndAdmins = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF])
            ->get();

        $leases = Lease::query()
            ->with(['tenant.user', 'unit'])
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->get();

        $dispatchCount = 0;

        foreach ($leases as $lease) {
            $dueDate = $lease->dueDateForMonth($startOfMonth);
            $daysUntilDue = $today->diffInDays($dueDate, false);
            $balance = round($lease->outstandingBalance(), 2);

            $currentInvoice = $lease->invoices()
                ->whereDate('period_start', $startOfMonth)
                ->first();

            $alertType = null;
            if ($daysUntilDue === (int) $lease->alert_days_before) {
                if (! $currentInvoice || $currentInvoice->status !== 'paid') {
                    $alertType = 'before_due';
                }
            }

            if ($daysUntilDue === 0 && (bool) $lease->alert_on_due) {
                if (! $currentInvoice || $currentInvoice->status !== 'paid') {
                    $alertType = 'on_due';
                }
            }

            if ($daysUntilDue < 0 && abs($daysUntilDue) === (int) $lease->alert_days_overdue && $balance > 0) {
                $alertType = 'overdue';
            }

            if (! $alertType) {
                continue;
            }

            $tenantName = $lease->tenant?->name ?? 'Tenant';
            $unitLabel = trim(($lease->unit?->building ?? '').' '.($lease->unit?->unit_number ?? ''));
            $message = match ($alertType) {
                'before_due' => "Reminder: {$tenantName} ({$unitLabel}) rent is due on {$dueDate->toDateString()}.",
                'on_due' => "Due today: {$tenantName} ({$unitLabel}) rent is due today ({$dueDate->toDateString()}).",
                'overdue' => "Overdue: {$tenantName} ({$unitLabel}) has outstanding balance of {$balance}.",
                default => 'Rent due reminder.',
            };

            $recipients = $staffAndAdmins->concat([$lease->tenant?->user])->filter()->unique('id');

            foreach ($recipients as $recipient) {
                SendDueAlertNotificationJob::dispatch(
                    $recipient->id,
                    $lease->id,
                    $lease->tenant_id,
                    $alertType,
                    $message,
                    'in_app',
                    $dueDate->toDateString(),
                    $balance
                );
                $dispatchCount++;

                if (config('alerts.enable_email') && $recipient->email) {
                    SendDueAlertNotificationJob::dispatch(
                        $recipient->id,
                        $lease->id,
                        $lease->tenant_id,
                        $alertType,
                        $message,
                        'mail',
                        $dueDate->toDateString(),
                        $balance
                    );
                    $dispatchCount++;
                }
            }
        }

        $this->info("Dispatched {$dispatchCount} due-date alert jobs.");

        return self::SUCCESS;
    }
}
