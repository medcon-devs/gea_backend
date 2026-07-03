<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    /**
     * Send notification to one user.
     */
    public function sendToUser(int $userId, string $titleHtml, string $contentHtml): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'title' => $titleHtml,
            'content' => $contentHtml,
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    /**
     * Send notification to many users.
     * Accepts array<int> or Collection<int>.
     */
    public function sendToUsers(array|Collection $userIds, string $titleHtml, string $contentHtml): int
    {
        $ids = collect($userIds)->unique()->values();
        if ($ids->isEmpty()) return 0;

        $now = now();

        $rows = $ids->map(fn ($id) => [
            'user_id' => (int) $id,
            'title' => $titleHtml,
            'content' => $contentHtml,
            'is_read' => false,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        // bulk insert (fast)
        Notification::insert($rows);

        return $ids->count();
    }

    /**
     * Send notification to all users (chunked).
     * Use when you want broadcast.
     */
    public function sendToAllUsers(string $titleHtml, string $contentHtml, int $chunkSize = 1000): int
    {
        $total = 0;

        User::query()->select('id')->orderBy('id')->chunkById($chunkSize, function ($users) use (&$total, $titleHtml, $contentHtml) {
            $count = $this->sendToUsers($users->pluck('id'), $titleHtml, $contentHtml);
            $total += $count;
        });

        return $total;
    }
}
