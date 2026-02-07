<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use Carbon\Carbon;

class DashboardService
{
    public function getSummary(int $upcomingDays = 7): array
    {
        $today = Carbon::today();
        $upcomingUntil = $today->copy()->addDays($upcomingDays);

        $overdueInvoices = Invoice::query()
            ->with(['tenant', 'unit', 'lease'])
            ->withSum('payments', 'amount')
            ->where('status', '!=', 'paid')
            ->whereDate('due_date', '<', $today)
            ->orderBy('due_date')
            ->get();

        $overdueByLease = $overdueInvoices
            ->groupBy('lease_id')
            ->map(function ($invoices) {
                $first = $invoices->first();

                return [
                    'lease_id' => $first->lease_id,
                    'tenant' => [
                        'id' => $first->tenant?->id,
                        'name' => $first->tenant?->name,
                    ],
                    'unit' => [
                        'id' => $first->unit?->id,
                        'label' => trim(($first->unit?->building ?? '').' '.($first->unit?->unit_number ?? '')),
                    ],
                    'overdue_count' => $invoices->count(),
                    'overdue_amount' => round((float) $invoices->sum('amount') - (float) $invoices->sum('payments_sum_amount'), 2),
                    'oldest_due_date' => $invoices->min('due_date'),
                ];
            })
            ->values();

        $upcomingInvoices = Invoice::query()
            ->with(['tenant', 'unit', 'lease'])
            ->where('status', '!=', 'paid')
            ->whereBetween('due_date', [$today->toDateString(), $upcomingUntil->toDateString()])
            ->orderBy('due_date')
            ->get()
            ->map(function (Invoice $invoice) {
                return [
                    'invoice_id' => $invoice->id,
                    'lease_id' => $invoice->lease_id,
                    'tenant' => [
                        'id' => $invoice->tenant?->id,
                        'name' => $invoice->tenant?->name,
                    ],
                    'unit' => [
                        'id' => $invoice->unit?->id,
                        'label' => trim(($invoice->unit?->building ?? '').' '.($invoice->unit?->unit_number ?? '')),
                    ],
                    'amount' => (float) $invoice->amount,
                    'due_date' => $invoice->due_date?->toDateString(),
                    'status' => $invoice->status,
                ];
            });

        $totalCollectedThisMonth = (float) Payment::query()
            ->whereBetween('paid_at', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()])
            ->sum('amount');

        $maintenancePending = MaintenanceRequest::query()
            ->with(['tenant', 'unit'])
            ->whereIn('status', ['pending', 'in_progress'])
            ->latest()
            ->limit(10)
            ->get();

        return [
            'cards' => [
                'active_leases' => Lease::query()->where('status', 'active')->count(),
                'overdue_tenants' => $overdueByLease->count(),
                'upcoming_dues' => $upcomingInvoices->count(),
                'collected_this_month' => round($totalCollectedThisMonth, 2),
                'pending_maintenance' => $maintenancePending->count(),
            ],
            'overdue' => $overdueByLease,
            'upcoming' => $upcomingInvoices,
            'maintenance_pending' => $maintenancePending,
        ];
    }
}
