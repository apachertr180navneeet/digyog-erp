<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Notify
{
    public static function user(?int $userId, string $category, string $title, ?string $message = null, ?string $linkUrl = null): void
    {
        if (!$userId) {
            return;
        }

        DB::table('app_notifications')->insert([
            'user_id' => $userId,
            'category' => $category,
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl,
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function admins(string $category, string $title, ?string $message = null, ?string $linkUrl = null, ?int $exceptUserId = null): void
    {
        $adminIds = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->where('roles.slug', 'admin')
            ->where('users.is_active', true)
            ->pluck('users.id');

        foreach ($adminIds as $aid) {
            if ($exceptUserId && (int) $aid === $exceptUserId) {
                continue;
            }
            self::user((int) $aid, $category, $title, $message, $linkUrl);
        }
    }
}
