<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $query = Payment::query()->with(['tenant', 'lease.unit', 'invoice', 'recordedBy']);

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->integer('tenant_id'));
        }

        if ($request->filled('lease_id')) {
            $query->where('lease_id', $request->integer('lease_id'));
        }

        if ($request->filled('invoice_id')) {
            $query->where('invoice_id', $request->integer('invoice_id'));
        }

        if ($request->filled('method')) {
            $query->where('method', $request->string('method'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('paid_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('paid_at', '<=', $request->date('date_to'));
        }

        if ($request->user()->isTenant() && $request->user()->tenant) {
            $query->where('tenant_id', $request->user()->tenant->id);
        }

        $payments = $query->latest('paid_at')->paginate($request->integer('per_page', 10));

        return $this->paginated($payments);
    }

    public function store(StorePaymentRequest $request, InvoiceService $invoiceService)
    {
        $this->authorize('create', Payment::class);

        $payload = $request->validated();

        $invoice = null;
        if (! empty($payload['invoice_id'])) {
            $invoice = Invoice::query()->findOrFail($payload['invoice_id']);
            if ((int) $invoice->lease_id !== (int) $payload['lease_id'] || (int) $invoice->tenant_id !== (int) $payload['tenant_id']) {
                return $this->error('Invoice does not belong to selected lease/tenant.', [], 422);
            }
        } else {
            $invoice = Invoice::query()
                ->where('lease_id', $payload['lease_id'])
                ->where('tenant_id', $payload['tenant_id'])
                ->where('status', '!=', 'paid')
                ->orderBy('due_date')
                ->first();

            if ($invoice) {
                $payload['invoice_id'] = $invoice->id;
            }
        }

        if ($request->hasFile('proof')) {
            $payload['proof_path'] = $request->file('proof')->store('payments/proofs', 'public');
        }

        $payload['recorded_by'] = $request->user()->id;

        $payment = DB::transaction(function () use ($payload, $invoiceService) {
            $payment = Payment::create($payload);

            if ($payment->invoice) {
                $invoiceService->updateInvoiceStatus($payment->invoice);
            }

            $invoiceService->recalculateLeaseInvoices($payment->lease);

            return $payment;
        });

        return $this->success([
            'payment' => $payment->load(['tenant', 'lease.unit', 'invoice', 'recordedBy']),
            'lease_summary' => $this->leaseSummary($payment->lease),
        ], 'Payment recorded successfully.', 201);
    }

    public function destroy(Payment $payment, InvoiceService $invoiceService)
    {
        $this->authorize('delete', $payment);

        $lease = $payment->lease;
        $invoice = $payment->invoice;

        DB::transaction(function () use ($payment) {
            if ($payment->proof_path) {
                Storage::disk('public')->delete($payment->proof_path);
            }

            $payment->delete();
        });

        if ($invoice) {
            $invoiceService->updateInvoiceStatus($invoice->fresh());
        }

        if ($lease) {
            $invoiceService->recalculateLeaseInvoices($lease->fresh());
        }

        return $this->success([
            'lease_summary' => $lease ? $this->leaseSummary($lease->fresh()) : null,
        ], 'Payment deleted successfully.');
    }

    private function leaseSummary(Lease $lease): array
    {
        $charges = (float) $lease->invoices()->sum('amount');
        $payments = (float) $lease->payments()->sum('amount');

        return [
            'lease_id' => $lease->id,
            'total_charges' => round($charges, 2),
            'total_payments' => round($payments, 2),
            'balance' => round($charges - $payments, 2),
        ];
    }
}
