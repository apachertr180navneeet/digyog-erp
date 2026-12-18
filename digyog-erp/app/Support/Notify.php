<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

class Notify
{
    public static function vapidKeys(): array
    {
        $pub = DB::table('settings')->where('key', 'vapid_public_key')->value('value');
        $priv = DB::table('settings')->where('key', 'vapid_private_key')->value('value');

        if (!$pub || !$priv) {
            $keys = VAPID::createVapidKeys();
            $pub = $keys['publicKey'];
            $priv = $keys['privateKey'];
            $now = now();

            DB::table('settings')->updateOrInsert(
                ['key' => 'vapid_public_key'],
                ['value' => $pub, 'group' => 'push', 'created_at' => $now, 'updated_at' => $now]
            );
            DB::table('settings')->updateOrInsert(
                ['key' => 'vapid_private_key'],
                ['value' => $priv, 'group' => 'push', 'created_at' => $now, 'updated_at' => $now]
            );
        }

        return ['publicKey' => $pub, 'privateKey' => $priv];
    }

    public static function user(?int $userId, string $category, string $title, ?string $message = null, ?string $linkUrl = null): void
    {
        if (!$userId) {
            return;
        }

        // Never notify the sender themselves for chat messages/groups
        if (auth()->check() && (int) auth()->id() === $userId && in_array($category, ['Chat Message', 'Group Chat', 'Chat Group'], true)) {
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

        self::sendWebPush($userId, $title, $message ?? $category, $linkUrl ?? '/notifications');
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

    private static function sendWebPush(int $userId, string $title, string $body, string $url): void
    {
        try {
            $subs = DB::table('push_subscriptions')->where('user_id', $userId)->get();
            if ($subs->isEmpty()) {
                return;
            }

            $keys = self::vapidKeys();
            $auth = [
                'VAPID' => [
                    'subject' => 'mailto:admin@digiyog.com',
                    'publicKey' => $keys['publicKey'],
                    'privateKey' => $keys['privateKey'],
                ],
            ];

            $webPush = new WebPush($auth);
            $payload = json_encode([
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'icon' => '/assets/images/logo.webp',
            ]);

            foreach ($subs as $sub) {
                $subscription = Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->p256dh,
                    'authToken' => $sub->auth,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]);
                $webPush->queueNotification($subscription, $payload);
            }

            foreach ($webPush->flush() as $report) {
                if (!$report->isSuccess() && $report->isSubscriptionExpired()) {
                    $hash = hash('sha256', $report->getEndpoint());
                    DB::table('push_subscriptions')->where('endpoint_hash', $hash)->delete();
                }
            }
        } catch (\Throwable $e) {
            // Never block ERP workflow if push delivery fails
        }
    }
}
