<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreTenantRequest;
use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Tenant::class);

        $query = Tenant::query()
            ->with(['activeLease.unit'])
            ->withCount('maintenanceRequests');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($subQuery) use ($term) {
                $subQuery
                    ->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('address', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('unit_id')) {
            $query->whereHas('leases', function ($leaseQuery) use ($request) {
                $leaseQuery
                    ->where('unit_id', $request->integer('unit_id'))
                    ->where('status', 'active');
            });
        }

        if ($request->user()->isTenant()) {
            $query->where('user_id', $request->user()->id);
        }

        $tenants = $query
            ->latest('id')
            ->paginate($request->integer('per_page', 10));

        return $this->paginated($tenants);
    }

    public function store(StoreTenantRequest $request)
    {
        $this->authorize('create', Tenant::class);

        $payload = $request->validated();

        if ($request->hasFile('id_document')) {
            $payload['id_document_path'] = $request->file('id_document')->store('tenants/id-documents', 'public');
        }

        if ($request->hasFile('contract_document')) {
            $payload['contract_document_path'] = $request->file('contract_document')->store('tenants/contracts', 'public');
        }

        $tenant = Tenant::create($payload);

        return $this->success([
            'tenant' => $tenant->load(['activeLease.unit']),
        ], 'Tenant created successfully.', 201);
    }

    public function show(Tenant $tenant)
    {
        $this->authorize('view', $tenant);

        $tenant->load([
            'activeLease.unit',
            'leases.unit',
            'maintenanceRequests.unit',
        ]);

        $rentHistory = $tenant->invoices()
            ->with(['lease.unit', 'unit'])
            ->withSum('payments', 'amount')
            ->orderByDesc('period_start')
            ->get()
            ->map(fn ($invoice) => [
                'id' => $invoice->id,
                'period_start' => $invoice->period_start?->toDateString(),
                'period_end' => $invoice->period_end?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'amount' => (float) $invoice->amount,
                'paid_amount' => (float) ($invoice->payments_sum_amount ?? 0),
                'balance' => round((float) $invoice->amount - (float) ($invoice->payments_sum_amount ?? 0), 2),
                'status' => $invoice->status,
                'unit' => $invoice->unit?->building.' '.$invoice->unit?->unit_number,
            ]);

        $totalCharges = (float) $tenant->invoices()->sum('amount');
        $totalPayments = (float) $tenant->payments()->sum('amount');

        return $this->success([
            'tenant' => $tenant,
            'rent_history' => $rentHistory,
            'maintenance_requests' => $tenant->maintenanceRequests,
            'summary' => [
                'total_charges' => round($totalCharges, 2),
                'total_payments' => round($totalPayments, 2),
                'balance' => round($totalCharges - $totalPayments, 2),
            ],
        ]);
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant)
    {
        $this->authorize('update', $tenant);

        $payload = $request->validated();

        if ($request->hasFile('id_document')) {
            if ($tenant->id_document_path) {
                Storage::disk('public')->delete($tenant->id_document_path);
            }
            $payload['id_document_path'] = $request->file('id_document')->store('tenants/id-documents', 'public');
        }

        if ($request->hasFile('contract_document')) {
            if ($tenant->contract_document_path) {
                Storage::disk('public')->delete($tenant->contract_document_path);
            }
            $payload['contract_document_path'] = $request->file('contract_document')->store('tenants/contracts', 'public');
        }

        $tenant->update($payload);

        return $this->success([
            'tenant' => $tenant->fresh(['activeLease.unit']),
        ], 'Tenant updated successfully.');
    }

    public function destroy(Tenant $tenant)
    {
        $this->authorize('delete', $tenant);

        $hasActiveLease = $tenant->leases()->where('status', 'active')->exists();

        if ($hasActiveLease) {
            return $this->error('Tenant has an active lease and cannot be deleted.', [], 422);
        }

        if ($tenant->id_document_path) {
            Storage::disk('public')->delete($tenant->id_document_path);
        }

        if ($tenant->contract_document_path) {
            Storage::disk('public')->delete($tenant->contract_document_path);
        }

        $tenant->delete();

        return $this->success(null, 'Tenant deleted successfully.');
    }
}
