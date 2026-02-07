<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Unit\StoreUnitRequest;
use App\Http\Requests\Unit\UpdateUnitRequest;
use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Unit::class);

        $query = Unit::query()->with(['activeLease.tenant']);

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($subQuery) use ($term) {
                $subQuery
                    ->where('building', 'like', $term)
                    ->orWhere('floor', 'like', $term)
                    ->orWhere('unit_number', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('building')) {
            $query->where('building', $request->string('building'));
        }

        if ($request->user()->isTenant() && $request->user()->tenant) {
            $tenantId = $request->user()->tenant->id;
            $query->whereHas('leases', function ($leaseQuery) use ($tenantId) {
                $leaseQuery->where('tenant_id', $tenantId);
            });
        }

        $units = $query
            ->orderBy('building')
            ->orderBy('unit_number')
            ->paginate($request->integer('per_page', 10));

        return $this->paginated($units);
    }

    public function store(StoreUnitRequest $request)
    {
        $this->authorize('create', Unit::class);

        $unit = Unit::create($request->validated());

        return $this->success([
            'unit' => $unit,
        ], 'Unit created successfully.', 201);
    }

    public function show(Unit $unit)
    {
        $this->authorize('view', $unit);

        $unit->load([
            'leases.tenant',
            'activeLease.tenant',
            'maintenanceRequests',
        ]);

        return $this->success([
            'unit' => $unit,
        ]);
    }

    public function update(UpdateUnitRequest $request, Unit $unit)
    {
        $this->authorize('update', $unit);

        $unit->update($request->validated());

        return $this->success([
            'unit' => $unit->fresh(['activeLease.tenant']),
        ], 'Unit updated successfully.');
    }

    public function destroy(Unit $unit)
    {
        $this->authorize('delete', $unit);

        if ($unit->leases()->exists()) {
            return $this->error('Unit has lease history and cannot be deleted.', [], 422);
        }

        $unit->delete();

        return $this->success(null, 'Unit deleted successfully.');
    }
}
