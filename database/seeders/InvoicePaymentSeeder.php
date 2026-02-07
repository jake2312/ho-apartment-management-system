<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceComment;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class InvoicePaymentSeeder extends Seeder
{
    public function run(): void
    {
        $invoiceService = app(InvoiceService::class);

        $today = Carbon::today();
        $currentMonth = $today->copy()->startOfMonth();
        $lastMonth = $today->copy()->subMonth()->startOfMonth();

        $admin = User::query()->where('email', 'admin@hoapartment.test')->first();
        $staff = User::query()->where('email', 'staff@hoapartment.test')->first();

        $juanLease = Lease::query()->with(['tenant', 'unit'])->whereHas('tenant', fn ($q) => $q->where('email', 'juan.tenant@example.com'))->where('status', 'active')->firstOrFail();
        $mariaLease = Lease::query()->with(['tenant', 'unit'])->whereHas('tenant', fn ($q) => $q->where('email', 'maria.santos@example.com'))->where('status', 'active')->firstOrFail();

        $juanPrevInvoice = Invoice::updateOrCreate(
            [
                'lease_id' => $juanLease->id,
                'period_start' => $lastMonth->toDateString(),
            ],
            [
                'tenant_id' => $juanLease->tenant_id,
                'unit_id' => $juanLease->unit_id,
                'period_end' => $lastMonth->copy()->endOfMonth()->toDateString(),
                'due_date' => $juanLease->dueDateForMonth($lastMonth)->toDateString(),
                'amount' => $juanLease->rent_amount,
                'status' => 'unpaid',
                'generated_at' => now(),
            ]
        );

        $juanCurrentInvoice = Invoice::updateOrCreate(
            [
                'lease_id' => $juanLease->id,
                'period_start' => $currentMonth->toDateString(),
            ],
            [
                'tenant_id' => $juanLease->tenant_id,
                'unit_id' => $juanLease->unit_id,
                'period_end' => $currentMonth->copy()->endOfMonth()->toDateString(),
                'due_date' => $juanLease->dueDateForMonth($currentMonth)->toDateString(),
                'amount' => $juanLease->rent_amount,
                'status' => 'unpaid',
                'generated_at' => now(),
            ]
        );

        $mariaPrevInvoice = Invoice::updateOrCreate(
            [
                'lease_id' => $mariaLease->id,
                'period_start' => $lastMonth->toDateString(),
            ],
            [
                'tenant_id' => $mariaLease->tenant_id,
                'unit_id' => $mariaLease->unit_id,
                'period_end' => $lastMonth->copy()->endOfMonth()->toDateString(),
                'due_date' => $mariaLease->dueDateForMonth($lastMonth)->toDateString(),
                'amount' => $mariaLease->rent_amount,
                'status' => 'unpaid',
                'generated_at' => now(),
            ]
        );

        $mariaCurrentInvoice = Invoice::updateOrCreate(
            [
                'lease_id' => $mariaLease->id,
                'period_start' => $currentMonth->toDateString(),
            ],
            [
                'tenant_id' => $mariaLease->tenant_id,
                'unit_id' => $mariaLease->unit_id,
                'period_end' => $currentMonth->copy()->endOfMonth()->toDateString(),
                'due_date' => $mariaLease->dueDateForMonth($currentMonth)->toDateString(),
                'amount' => $mariaLease->rent_amount,
                'status' => 'unpaid',
                'generated_at' => now(),
            ]
        );

        Payment::updateOrCreate(
            [
                'invoice_id' => $juanPrevInvoice->id,
                'reference_number' => 'GCASH-1001',
            ],
            [
                'lease_id' => $juanLease->id,
                'tenant_id' => $juanLease->tenant_id,
                'amount' => $juanLease->rent_amount,
                'paid_at' => $lastMonth->copy()->day(min($juanLease->due_day, $lastMonth->daysInMonth))->subDay()->toDateTimeString(),
                'method' => 'gcash',
                'notes' => 'Last month full payment.',
                'recorded_by' => $admin?->id,
            ]
        );

        Payment::updateOrCreate(
            [
                'invoice_id' => $juanCurrentInvoice->id,
                'reference_number' => 'CASH-2001',
            ],
            [
                'lease_id' => $juanLease->id,
                'tenant_id' => $juanLease->tenant_id,
                'amount' => 5000,
                'paid_at' => $today->copy()->subDays(1)->toDateTimeString(),
                'method' => 'cash',
                'notes' => 'Partial payment for current month.',
                'recorded_by' => $admin?->id,
            ]
        );

        $invoiceService->updateInvoiceStatus($juanPrevInvoice->fresh());
        $invoiceService->updateInvoiceStatus($juanCurrentInvoice->fresh());
        $invoiceService->updateInvoiceStatus($mariaPrevInvoice->fresh());
        $invoiceService->updateInvoiceStatus($mariaCurrentInvoice->fresh());

        $requestOne = MaintenanceRequest::updateOrCreate(
            [
                'tenant_id' => $juanLease->tenant_id,
                'category' => 'Plumbing',
                'description' => 'Kitchen sink is leaking under the cabinet.',
            ],
            [
                'lease_id' => $juanLease->id,
                'unit_id' => $juanLease->unit_id,
                'priority' => 'high',
                'status' => 'pending',
                'preferred_schedule' => $today->copy()->addDay()->setTime(10, 0)->toDateTimeString(),
                'created_by' => $juanLease->tenant->user_id,
            ]
        );

        MaintenanceComment::updateOrCreate(
            [
                'maintenance_request_id' => $requestOne->id,
                'comment' => 'Tenant reported leak issue.',
            ],
            [
                'user_id' => $juanLease->tenant->user_id,
                'activity_type' => 'comment',
            ]
        );

        $requestTwo = MaintenanceRequest::updateOrCreate(
            [
                'tenant_id' => $mariaLease->tenant_id,
                'category' => 'Electrical',
                'description' => 'Bedroom light flickers every night.',
            ],
            [
                'lease_id' => $mariaLease->id,
                'unit_id' => $mariaLease->unit_id,
                'priority' => 'medium',
                'status' => 'in_progress',
                'assigned_to' => 'Ramon Electrician',
                'preferred_schedule' => $today->copy()->addDays(2)->setTime(14, 0)->toDateTimeString(),
                'created_by' => $admin?->id,
            ]
        );

        MaintenanceComment::updateOrCreate(
            [
                'maintenance_request_id' => $requestTwo->id,
                'comment' => 'Assigned to Ramon Electrician for inspection.',
            ],
            [
                'user_id' => $staff?->id,
                'activity_type' => 'assignment',
            ]
        );
    }
}
