<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\GenerateMonthlyInvoicesRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::query()
            ->with(['tenant', 'unit', 'lease'])
            ->withSum('payments', 'amount');

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->integer('tenant_id'));
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->integer('unit_id'));
        }

        if ($request->filled('lease_id')) {
            $query->where('lease_id', $request->integer('lease_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('month')) {
            $month = Carbon::createFromFormat('Y-m', $request->string('month')->toString())->startOfMonth();
            $query->whereBetween('period_start', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('due_date', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('due_date', '<=', $request->date('date_to'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($subQuery) use ($term) {
                $subQuery
                    ->whereHas('tenant', fn ($tenantQuery) => $tenantQuery->where('name', 'like', $term))
                    ->orWhereHas('unit', fn ($unitQuery) => $unitQuery->where('unit_number', 'like', $term)->orWhere('building', 'like', $term));
            });
        }

        if ($request->user()->isTenant() && $request->user()->tenant) {
            $query->where('tenant_id', $request->user()->tenant->id);
        }

        $invoices = $query->orderByDesc('due_date')->paginate($request->integer('per_page', 10));

        $invoices->getCollection()->transform(function (Invoice $invoice) {
            $paidAmount = (float) ($invoice->payments_sum_amount ?? 0);
            $invoice->setAttribute('paid_amount', round($paidAmount, 2));
            $invoice->setAttribute('balance', round((float) $invoice->amount - $paidAmount, 2));

            return $invoice;
        });

        return $this->paginated($invoices);
    }

    public function store(Request $request, InvoiceService $invoiceService)
    {
        $this->authorize('create', Invoice::class);

        $validator = Validator::make($request->all(), [
            'lease_id' => ['required', 'integer', 'exists:leases,id'],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'due_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:unpaid,partial,paid,overdue'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed.', $validator->errors()->toArray(), 422);
        }

        $invoice = Invoice::create([
            ...$validator->validated(),
            'generated_at' => now(),
            'status' => $validator->validated()['status'] ?? 'unpaid',
        ]);

        $invoiceService->updateInvoiceStatus($invoice);

        return $this->success([
            'invoice' => $invoice->fresh(['tenant', 'unit', 'lease']),
        ], 'Invoice created successfully.', 201);
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load(['tenant', 'unit', 'lease', 'payments.recordedBy']);

        return $this->success([
            'invoice' => $invoice,
            'summary' => [
                'paid_amount' => round($invoice->paidAmount(), 2),
                'balance' => round($invoice->balance(), 2),
            ],
        ]);
    }

    public function update(Request $request, Invoice $invoice, InvoiceService $invoiceService)
    {
        $this->authorize('update', $invoice);

        $validator = Validator::make($request->all(), [
            'due_date' => ['nullable', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:unpaid,partial,paid,overdue'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed.', $validator->errors()->toArray(), 422);
        }

        $invoice->update($validator->validated());
        $invoiceService->updateInvoiceStatus($invoice);

        return $this->success([
            'invoice' => $invoice->fresh(['tenant', 'unit', 'lease']),
        ], 'Invoice updated successfully.');
    }

    public function destroy(Invoice $invoice)
    {
        $this->authorize('delete', $invoice);

        if ($invoice->payments()->exists()) {
            return $this->error('Invoice has payments and cannot be deleted.', [], 422);
        }

        $invoice->delete();

        return $this->success(null, 'Invoice deleted successfully.');
    }

    public function generateMonthly(GenerateMonthlyInvoicesRequest $request, InvoiceService $invoiceService)
    {
        $this->authorize('create', Invoice::class);

        $validated = $request->validated();
        $month = isset($validated['month'])
            ? Carbon::createFromFormat('Y-m', $validated['month'])->startOfMonth()
            : Carbon::now()->startOfMonth();

        $invoices = $invoiceService->generateMonthlyInvoices($month, $validated['lease_ids'] ?? null);

        return $this->success([
            'count' => $invoices->count(),
            'invoices' => $invoices,
            'month' => $month->format('Y-m'),
        ], 'Monthly invoices generated.');
    }

    public function markPaid(Request $request, Invoice $invoice)
    {
        $this->authorize('update', $invoice);

        $validator = Validator::make($request->all(), [
            'paid_at' => ['nullable', 'date'],
            'force' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed.', $validator->errors()->toArray(), 422);
        }

        $force = (bool) ($validator->validated()['force'] ?? false);

        if (! $force && $invoice->balance() > 0) {
            return $this->error('Invoice still has balance. Record payment first or pass force=true.', [], 422);
        }

        $invoice->update([
            'status' => 'paid',
            'paid_at' => $validator->validated()['paid_at'] ?? now(),
        ]);

        return $this->success([
            'invoice' => $invoice->fresh(['tenant', 'unit', 'lease', 'payments']),
        ], 'Invoice marked as paid.');
    }
}
