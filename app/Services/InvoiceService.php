<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Lease;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class InvoiceService
{
    /**
     * @param  array<int>|null  $leaseIds
     * @return Collection<int, Invoice>
     */
    public function generateMonthlyInvoices(Carbon $month, ?array $leaseIds = null): Collection
    {
        $periodStart = $month->copy()->startOfMonth();
        $periodEnd = $month->copy()->endOfMonth();

        $leaseQuery = Lease::query()
            ->with(['tenant', 'unit'])
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $periodEnd)
            ->where(function ($query) use ($periodStart) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $periodStart);
            });

        if ($leaseIds !== null && $leaseIds !== []) {
            $leaseQuery->whereIn('id', $leaseIds);
        }

        $invoices = collect();

        $leaseQuery->get()->each(function (Lease $lease) use ($periodStart, $periodEnd, $invoices): void {
            $invoice = Invoice::firstOrCreate(
                [
                    'lease_id' => $lease->id,
                    'period_start' => $periodStart->toDateString(),
                ],
                [
                    'tenant_id' => $lease->tenant_id,
                    'unit_id' => $lease->unit_id,
                    'period_end' => $periodEnd->toDateString(),
                    'due_date' => $lease->dueDateForMonth($periodStart)->toDateString(),
                    'amount' => $lease->rent_amount,
                    'status' => 'unpaid',
                    'generated_at' => now(),
                ]
            );

            $this->updateInvoiceStatus($invoice);
            $invoices->push($invoice->fresh(['tenant', 'unit', 'lease']));
        });

        return $invoices;
    }

    public function updateInvoiceStatus(Invoice $invoice): Invoice
    {
        $paidAmount = (float) $invoice->payments()->sum('amount');
        $invoiceAmount = (float) $invoice->amount;

        if ($paidAmount >= $invoiceAmount && $invoiceAmount > 0) {
            $invoice->status = 'paid';
            $invoice->paid_at = $invoice->paid_at ?? now();
        } elseif ($paidAmount > 0) {
            $invoice->status = 'partial';
            $invoice->paid_at = null;
        } elseif ($invoice->due_date->isPast()) {
            $invoice->status = 'overdue';
            $invoice->paid_at = null;
        } else {
            $invoice->status = 'unpaid';
            $invoice->paid_at = null;
        }

        $invoice->save();

        return $invoice;
    }

    public function recalculateLeaseInvoices(Lease $lease): void
    {
        $lease->invoices()->get()->each(fn (Invoice $invoice) => $this->updateInvoiceStatus($invoice));
    }
}
