<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\NotificationService;


class NotificationController extends Controller
{   
    public function __construct(private readonly NotificationService $notifications) {}
    /**
     * GET /api/doctor/notifications/unread-count
     */
    public function unreadCount()
    {
        try {
            $user = Auth::user();

            $count = Notification::query()
                ->where('user_id', $user->id)
                ->where('is_read', false)
                ->count();

            return ApiResponse::success([
                'unread_count' => $count,
            ], 'Unread count fetched');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/doctor/notifications
     * Optional: ?per_page=20
     */
    public function getnotifys(Request $request)
    {
        try {
            $user = Auth::user();
            $perPage = (int) $request->get('per_page', 20);
            $perPage = max(1, min($perPage, 50));

            $p = Notification::query()
                ->select(['id','title','content','is_read','read_at','created_at'])
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->paginate($perPage);

            return ApiResponse::success($p, 'Notifications fetched');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/doctor/notifications/{id}/read
     */
    public function markAsRead(int $id)
    {
        try {
            $user = Auth::user();

            $n = Notification::where('user_id', $user->id)->find($id);
            if (! $n) return ApiResponse::error('Notification not found', 404);

            if (! $n->is_read) {
                $n->is_read = true;
                $n->read_at = now();
                $n->save();
            }

            return ApiResponse::success($n, 'Notification marked as read');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/doctor/notifications/read-all
     */
    public function markAllAsRead()
    {
        try {
            $user = Auth::user();

            Notification::query()
                ->where('user_id', $user->id)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);

            return ApiResponse::success(null, 'All notifications marked as read');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    public function send(Request $request)
    {
        try {
            $data = $request->validate([
                'title' => ['required', 'string'],
                'content' => ['required', 'string'],

                'user_id' => ['nullable', 'integer', 'exists:users,id'],
                'user_ids' => ['nullable', 'array'],
                'user_ids.*' => ['integer', 'exists:users,id'],

                'send_to_all' => ['nullable', 'boolean'],
            ]);

            $title = $data['title'];
            $content = $data['content'];

            $sent = 0;

            if (!empty($data['send_to_all'])) {
                $sent = $this->notifications->sendToAllUsers($title, $content);
            } elseif (!empty($data['user_id'])) {
                $this->notifications->sendToUser((int)$data['user_id'], $title, $content);
                $sent = 1;
            } elseif (!empty($data['user_ids'])) {
                $sent = $this->notifications->sendToUsers($data['user_ids'], $title, $content);
            } else {
                return ApiResponse::error('Provide user_id OR user_ids OR send_to_all', 422);
            }

            return ApiResponse::success([
                'sent' => $sent,
            ], 'Notification sent');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }
}
