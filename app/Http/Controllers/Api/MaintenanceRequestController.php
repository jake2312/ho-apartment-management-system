<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\StoreMaintenanceRequestRequest;
use App\Http\Requests\Maintenance\UpdateMaintenanceRequestRequest;
use App\Models\MaintenanceComment;
use App\Models\MaintenanceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaintenanceRequestController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', MaintenanceRequest::class);

        $query = MaintenanceRequest::query()->with([
            'tenant',
            'unit',
            'lease',
            'comments.user',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->integer('tenant_id'));
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->integer('unit_id'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($subQuery) use ($term) {
                $subQuery
                    ->where('category', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('assigned_to', 'like', $term);
            });
        }

        if ($request->user()->isTenant()) {
            $tenantId = $request->user()->tenant?->id;
            $query->where('tenant_id', $tenantId ?: 0);
        }

        $items = $query->latest('id')->paginate($request->integer('per_page', 10));

        return $this->paginated($items);
    }

    public function store(StoreMaintenanceRequestRequest $request)
    {
        $this->authorize('create', MaintenanceRequest::class);

        $payload = $request->validated();

        if ($request->user()->isTenant()) {
            $tenantId = $request->user()->tenant?->id;
            if (! $tenantId) {
                return $this->error('Tenant account is not linked to a tenant record.', [], 422);
            }
            $payload['tenant_id'] = $tenantId;
            $payload['status'] = 'pending';
        }

        $payload['created_by'] = $request->user()->id;
        $payload['images'] = $this->storeImages($request);

        $item = MaintenanceRequest::create($payload);

        MaintenanceComment::create([
            'maintenance_request_id' => $item->id,
            'user_id' => $request->user()->id,
            'activity_type' => 'comment',
            'comment' => 'Maintenance request created.',
        ]);

        return $this->success([
            'maintenance_request' => $item->load(['tenant', 'unit', 'lease', 'comments.user']),
        ], 'Maintenance request created.', 201);
    }

    public function show(MaintenanceRequest $maintenanceRequest)
    {
        $this->authorize('view', $maintenanceRequest);

        return $this->success([
            'maintenance_request' => $maintenanceRequest->load([
                'tenant',
                'unit',
                'lease',
                'comments.user',
            ]),
        ]);
    }

    public function update(UpdateMaintenanceRequestRequest $request, MaintenanceRequest $maintenanceRequest)
    {
        $this->authorize('update', $maintenanceRequest);

        $payload = $request->validated();

        if ($request->user()->isTenant()) {
            unset($payload['status'], $payload['assigned_to']);
        }

        $existingImages = $maintenanceRequest->images ?? [];
        $newImages = $this->storeImages($request);
        if ($newImages !== []) {
            $payload['images'] = [...$existingImages, ...$newImages];
        }

        $oldStatus = $maintenanceRequest->status;
        $oldAssigned = $maintenanceRequest->assigned_to;

        DB::transaction(function () use ($maintenanceRequest, $payload, $oldStatus, $oldAssigned, $request) {
            $maintenanceRequest->update($payload);

            if (array_key_exists('status', $payload) && $oldStatus !== $maintenanceRequest->status) {
                $maintenanceRequest->update([
                    'resolved_at' => in_array($maintenanceRequest->status, ['completed', 'cancelled'], true)
                        ? now()
                        : null,
                ]);

                MaintenanceComment::create([
                    'maintenance_request_id' => $maintenanceRequest->id,
                    'user_id' => $request->user()->id,
                    'activity_type' => 'status_update',
                    'old_status' => $oldStatus,
                    'new_status' => $maintenanceRequest->status,
                    'comment' => "Status changed from {$oldStatus} to {$maintenanceRequest->status}.",
                ]);
            }

            if (array_key_exists('assigned_to', $payload) && $oldAssigned !== $maintenanceRequest->assigned_to) {
                $assignee = $maintenanceRequest->assigned_to ?: 'unassigned';
                MaintenanceComment::create([
                    'maintenance_request_id' => $maintenanceRequest->id,
                    'user_id' => $request->user()->id,
                    'activity_type' => 'assignment',
                    'comment' => "Assigned to {$assignee}.",
                ]);
            }
        });

        return $this->success([
            'maintenance_request' => $maintenanceRequest->fresh([
                'tenant',
                'unit',
                'lease',
                'comments.user',
            ]),
        ], 'Maintenance request updated.');
    }

    public function destroy(MaintenanceRequest $maintenanceRequest)
    {
        $this->authorize('delete', $maintenanceRequest);

        $maintenanceRequest->delete();

        return $this->success(null, 'Maintenance request deleted.');
    }

    private function storeImages(Request $request): array
    {
        if (! $request->hasFile('images')) {
            return [];
        }

        $storedPaths = [];
        foreach ($request->file('images') as $image) {
            $storedPaths[] = $image->store('maintenance/images', 'public');
        }

        return $storedPaths;
    }
}
