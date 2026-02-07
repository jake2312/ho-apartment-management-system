<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lease\StoreLeaseRequest;
use App\Http\Requests\Lease\UpdateLeaseRequest;
use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LeaseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Lease::class);

        $query = Lease::query()
            ->with(['tenant', 'unit'])
            ->withSum('invoices', 'amount')
            ->withSum('payments', 'amount');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->integer('tenant_id'));
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->integer('unit_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('start_date', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('start_date', '<=', $request->date('date_to'));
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

        $leases = $query
            ->latest('id')
            ->paginate($request->integer('per_page', 10));

        $leases->getCollection()->transform(function (Lease $lease) {
            $charges = (float) ($lease->invoices_sum_amount ?? 0);
            $payments = (float) ($lease->payments_sum_amount ?? 0);
            $lease->setAttribute('balance', round($charges - $payments, 2));

            return $lease;
        });

        return $this->paginated($leases);
    }

    public function store(StoreLeaseRequest $request)
    {
        $this->authorize('create', Lease::class);

        $payload = $request->validated();

        $activeUnitLease = Lease::query()
            ->where('unit_id', $payload['unit_id'])
            ->where('status', 'active')
            ->exists();

        if ($activeUnitLease) {
            return $this->error('Selected unit already has an active lease.', [], 422);
        }

        $activeTenantLease = Lease::query()
            ->where('tenant_id', $payload['tenant_id'])
            ->where('status', 'active')
            ->exists();

        if ($activeTenantLease) {
            return $this->error('Tenant already has an active lease.', [], 422);
        }

        if (! isset($payload['end_date']) && ! empty($payload['contract_months'])) {
            $payload['end_date'] = Carbon::parse($payload['start_date'])->addMonthsNoOverflow((int) $payload['contract_months'])->subDay()->toDateString();
        }

        $lease = DB::transaction(function () use ($payload) {
            $lease = Lease::create($payload);

            Unit::query()->whereKey($lease->unit_id)->update(['status' => 'occupied']);
            Tenant::query()->whereKey($lease->tenant_id)->update(['status' => 'active']);

            return $lease;
        });

        return $this->success([
            'lease' => $lease->load(['tenant', 'unit']),
        ], 'Lease created successfully.', 201);
    }

    public function show(Lease $lease)
    {
        $this->authorize('view', $lease);

        $lease->load([
            'tenant',
            'unit',
            'invoices.payments',
            'payments',
            'maintenanceRequests',
        ]);

        $totalCharges = (float) $lease->invoices->sum('amount');
        $totalPayments = (float) $lease->payments->sum('amount');

        return $this->success([
            'lease' => $lease,
            'summary' => [
                'total_charges' => round($totalCharges, 2),
                'total_payments' => round($totalPayments, 2),
                'balance' => round($totalCharges - $totalPayments, 2),
            ],
        ]);
    }

    public function update(UpdateLeaseRequest $request, Lease $lease)
    {
        $this->authorize('update', $lease);

        $payload = $request->validated();

        if (! isset($payload['end_date']) && ! empty($payload['contract_months']) && isset($payload['start_date'])) {
            $payload['end_date'] = Carbon::parse($payload['start_date'])->addMonthsNoOverflow((int) $payload['contract_months'])->subDay()->toDateString();
        }

        if (isset($payload['unit_id']) && (int) $payload['unit_id'] !== (int) $lease->unit_id) {
            $newUnitHasActiveLease = Lease::query()
                ->where('unit_id', $payload['unit_id'])
                ->where('status', 'active')
                ->exists();

            if ($newUnitHasActiveLease) {
                return $this->error('Selected unit already has an active lease.', [], 422);
            }
        }

        DB::transaction(function () use ($lease, $payload, $request) {
            $oldUnitId = $lease->unit_id;

            $lease->update($payload);

            if (isset($payload['status']) && $payload['status'] === 'ended') {
                $this->endLease($lease, $payload['ended_at'] ?? now()->toDateString(), $request->user()->id);
            }

            if ($oldUnitId !== $lease->unit_id) {
                Unit::query()->whereKey($oldUnitId)->update(['status' => 'vacant']);
                Unit::query()->whereKey($lease->unit_id)->update(['status' => 'occupied']);
            }

            if ($lease->status === 'active') {
                Unit::query()->whereKey($lease->unit_id)->update(['status' => 'occupied']);
                Tenant::query()->whereKey($lease->tenant_id)->update(['status' => 'active']);
            }
        });

        return $this->success([
            'lease' => $lease->fresh(['tenant', 'unit']),
        ], 'Lease updated successfully.');
    }

    public function destroy(Lease $lease)
    {
        $this->authorize('delete', $lease);

        if ($lease->invoices()->exists() || $lease->payments()->exists()) {
            return $this->error('Lease has financial records and cannot be deleted.', [], 422);
        }

        DB::transaction(function () use ($lease) {
            Unit::query()->whereKey($lease->unit_id)->update(['status' => 'vacant']);
            $lease->delete();
        });

        return $this->success(null, 'Lease deleted successfully.');
    }

    public function moveOut(Request $request, Lease $lease)
    {
        $this->authorize('update', $lease);

        $validator = Validator::make($request->all(), [
            'move_out_date' => ['required', 'date'],
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed.', $validator->errors()->toArray(), 422);
        }

        $moveOutDate = $validator->validated()['move_out_date'];

        DB::transaction(function () use ($lease, $moveOutDate, $request) {
            $this->endLease($lease, $moveOutDate, $request->user()->id);
        });

        return $this->success([
            'lease' => $lease->fresh(['tenant', 'unit']),
        ], 'Lease ended and tenant moved out successfully.');
    }

    private function endLease(Lease $lease, string $moveOutDate, int $endedBy): void
    {
        $lease->update([
            'status' => 'ended',
            'end_date' => $moveOutDate,
            'ended_at' => $moveOutDate,
            'ended_by' => $endedBy,
        ]);

        Unit::query()->whereKey($lease->unit_id)->update(['status' => 'vacant']);

        $tenantHasOtherActiveLease = Lease::query()
            ->where('tenant_id', $lease->tenant_id)
            ->where('status', 'active')
            ->where('id', '!=', $lease->id)
            ->exists();

        if (! $tenantHasOtherActiveLease) {
            Tenant::query()->whereKey($lease->tenant_id)->update(['status' => 'moved_out']);
        }
    }
}
