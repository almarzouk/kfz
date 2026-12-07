<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

final class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = DatabaseNotification::query()
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', $user::class)
            ->orderByDesc('created_at');

        if ($request->boolean('unread_only', false)) {
            $query->whereNull('read_at');
        }

        $notifications = $query->limit(50)->get()->map(fn (DatabaseNotification $n): array => [
            'id' => $n->id,
            'type' => $n->type,
            'data' => $n->data,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
        ]);

        $unreadCount = DatabaseNotification::query()
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', $user::class)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'data' => $notifications,
            'meta' => ['unread_count' => $unreadCount],
        ]);
    }

    public function markRead(string $notificationId, Request $request): JsonResponse
    {
        $user = $request->user();
        $notification = DatabaseNotification::query()
            ->whereKey($notificationId)
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', $user::class)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json(['data' => ['id' => $notification->id, 'read_at' => $notification->read_at?->toIso8601String()]]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();

        DatabaseNotification::query()
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', $user::class)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['data' => ['marked' => true]]);
    }
}
