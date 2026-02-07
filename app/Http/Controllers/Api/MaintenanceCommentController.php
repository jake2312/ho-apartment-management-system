<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\StoreMaintenanceCommentRequest;
use App\Models\MaintenanceComment;
use App\Models\MaintenanceRequest;
use Illuminate\Http\Request;

class MaintenanceCommentController extends Controller
{
    public function index(MaintenanceRequest $maintenanceRequest)
    {
        $this->authorize('view', $maintenanceRequest);

        return $this->success([
            'comments' => $maintenanceRequest->comments()->with('user')->latest()->get(),
        ]);
    }

    public function store(StoreMaintenanceCommentRequest $request, MaintenanceRequest $maintenanceRequest)
    {
        $this->authorize('view', $maintenanceRequest);

        $payload = $request->validated();

        $comment = MaintenanceComment::create([
            'maintenance_request_id' => $maintenanceRequest->id,
            'user_id' => $request->user()->id,
            'activity_type' => $payload['activity_type'] ?? 'comment',
            'old_status' => $payload['old_status'] ?? null,
            'new_status' => $payload['new_status'] ?? null,
            'comment' => $payload['comment'],
        ]);

        return $this->success([
            'comment' => $comment->load('user'),
        ], 'Comment added.', 201);
    }
}
