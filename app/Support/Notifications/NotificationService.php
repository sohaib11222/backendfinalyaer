<?php

namespace App\Support\Notifications;

use App\Models\Notification;

class NotificationService
{
    public static function create(
        int $userId,
        string $title,
        string $content,
        ?string $type = null,
        array $data = []
    ): Notification {
        return Notification::query()->create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'is_read' => false,
            'data' => $data ?: null,
        ]);
    }
}
