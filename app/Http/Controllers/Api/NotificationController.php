<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AlertLog;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return $this->success([
            'items' => $notifications->items(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    public function markRead(Request $request, string $notificationId)
    {
        $notification = $request->user()->notifications()->where('id', $notificationId)->first();

        if (! $notification) {
            return $this->error('Notification not found.', [], 404);
        }

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        return $this->success([
            'notification' => $notification,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ], 'Notification marked as read.');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return $this->success([
            'unread_count' => 0,
        ], 'All notifications marked as read.');
    }

    public function alertLogs(Request $request)
    {
        if (! $request->user()->can('manage-alerts')) {
            return $this->error('Forbidden.', [], 403);
        }

        $query = AlertLog::query()->with(['tenant', 'lease.unit']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }

        $logs = $query->latest('id')->paginate($request->integer('per_page', 20));

        return $this->paginated($logs);
    }
}
