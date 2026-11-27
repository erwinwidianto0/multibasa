<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Order;
use App\Models\User;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Schema;

final class NotificationService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function notifyAdmins(
        string $category,
        string $tone,
        string $title,
        ?string $description = null,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $meta = [],
    ): void {
        try {
            if (! AppNotification::ensureTableExists()) {
                return;
            }

            $adminIds = User::query()->where('is_admin', true)->pluck('id');
            if ($adminIds->isEmpty()) {
                return;
            }

            $now = now();
            $encodedMeta = $meta !== [] ? json_encode($meta, JSON_UNESCAPED_SLASHES) : null;
            $rows = [];

            foreach ($adminIds as $adminId) {
                $rows[] = [
                    'user_id' => (int) $adminId,
                    'audience' => AppNotification::AUDIENCE_ADMIN,
                    'category' => mb_substr($category, 0, 32),
                    'tone' => $this->normalizeTone($tone),
                    'title' => mb_substr(trim($title), 0, 160),
                    'description' => $description !== null ? trim($description) : null,
                    'action_url' => $actionUrl !== null ? mb_substr($actionUrl, 0, 255) : null,
                    'action_label' => $actionLabel !== null ? mb_substr($actionLabel, 0, 60) : null,
                    'meta' => is_string($encodedMeta) ? $encodedMeta : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            AppNotification::query()->insert($rows);
        } catch (\Throwable) {
            // Non-blocking notification persistence.
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function notifyUser(
        ?User $user,
        string $category,
        string $tone,
        string $title,
        ?string $description = null,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $meta = [],
    ): void {
        if ($user === null) {
            return;
        }

        try {
            if (! AppNotification::ensureTableExists()) {
                return;
            }

            AppNotification::query()->create([
                'user_id' => $user->id,
                'audience' => AppNotification::AUDIENCE_CUSTOMER,
                'category' => mb_substr($category, 0, 32),
                'tone' => $this->normalizeTone($tone),
                'title' => mb_substr(trim($title), 0, 160),
                'description' => $description !== null ? trim($description) : null,
                'action_url' => $actionUrl !== null ? mb_substr($actionUrl, 0, 255) : null,
                'action_label' => $actionLabel !== null ? mb_substr($actionLabel, 0, 60) : null,
                'meta' => $meta !== [] ? $meta : null,
            ]);
        } catch (\Throwable) {
            // Non-blocking notification persistence.
        }
    }

    /**
     * @return array<string, array{count: int, tone: string}>
     */
    public function getAdminSidebarBadges(User $admin): array
    {
        $orderCount = 0;
        $orderTone = 'neutral';
        $failedWebhooks = 0;
        $unreadUsers = 0;
        $unreadMessages = 0;

        try {
            if (Schema::hasTable('orders')) {
                $awaiting = Order::query()
                    ->where('status', Order::STATUS_AWAITING_VERIFICATION)
                    ->count();
                $pending = Order::query()
                    ->where('status', Order::STATUS_PENDING)
                    ->count();

                $orderCount = $awaiting + $pending;
                $orderTone = $awaiting > 0 ? 'warning' : 'neutral';
            }

            if (Schema::hasTable('webhook_logs')) {
                $failedWebhooks = WebhookLog::query()
                    ->where('created_at', '>=', now()->subDay())
                    ->where(function ($q): void {
                        $q->where('signature_valid', false)->orWhereNotNull('error');
                    })
                    ->count();
            }

            if (Schema::hasTable('contact_messages')) {
                $unreadMessages = \App\Models\ContactMessage::query()
                    ->where('status', \App\Models\ContactMessage::STATUS_UNREAD)
                    ->count();
            }

            if (AppNotification::ensureTableExists()) {
                $unreadUsers = AppNotification::query()
                    ->activeFor((int) $admin->id, AppNotification::AUDIENCE_ADMIN)
                    ->where('category', 'user')
                    ->whereNull('read_at')
                    ->count();
            }
        } catch (\Throwable) {
            // Safe zero fallback.
        }

        return [
            'admin.orders' => ['count' => $orderCount, 'tone' => $orderTone],
            'admin.messages' => ['count' => $unreadMessages, 'tone' => $unreadMessages > 0 ? 'accent' : 'neutral'],
            'admin.webhooks' => ['count' => $failedWebhooks, 'tone' => 'warning'],
            'admin.users' => ['count' => $unreadUsers, 'tone' => 'neutral'],
        ];
    }

    /**
     * @return array<string, array{count: int, tone: string}>
     */
    public function getPortalSidebarBadges(User $user): array
    {
        $pendingOrders = 0;
        $orderTone = 'neutral';
        $unreadLicenses = 0;

        try {
            if (Schema::hasTable('orders')) {
                $email = strtolower((string) $user->email);
                $userOrders = Order::query()->where(function ($q) use ($user, $email): void {
                    $q->where('user_id', $user->id)
                        ->orWhereRaw('LOWER(customer_email) = ?', [$email]);
                });

                $rejectedCount = (clone $userOrders)
                    ->where('status', Order::STATUS_REJECTED)
                    ->count();

                $pendingOrders = (clone $userOrders)
                    ->whereIn('status', [
                        Order::STATUS_PENDING,
                        Order::STATUS_AWAITING_VERIFICATION,
                        Order::STATUS_REJECTED,
                    ])
                    ->count();

                $orderTone = $rejectedCount > 0 ? 'warning' : 'neutral';
            }

            if (AppNotification::ensureTableExists()) {
                $unreadLicenses = AppNotification::query()
                    ->activeFor((int) $user->id, AppNotification::AUDIENCE_CUSTOMER)
                    ->whereIn('category', ['license', 'release'])
                    ->whereNull('read_at')
                    ->count();
            }
        } catch (\Throwable) {
            // Safe zero fallback.
        }

        return [
            'portal.orders' => ['count' => $pendingOrders, 'tone' => $orderTone],
            'portal.licenses' => ['count' => $unreadLicenses, 'tone' => 'accent'],
            'portal.security' => ['count' => $user->hasVerifiedEmail() ? 0 : 1, 'tone' => 'warning'],
        ];
    }

    /**
     * @return array{
     *     audience: string,
     *     unread_count: int,
     *     items: list<array<string, mixed>>,
     *     sidebar_badges: array<string, array{count: int, tone: string}>
     * }
     */
    public function getFeedFor(User $user, string $audience, int $limit = 20): array
    {
        $resolvedAudience = $audience === AppNotification::AUDIENCE_ADMIN && $user->is_admin
            ? AppNotification::AUDIENCE_ADMIN
            : AppNotification::AUDIENCE_CUSTOMER;

        $items = [];
        $unreadCount = 0;

        try {
            if (AppNotification::ensureTableExists()) {
                $baseQuery = AppNotification::query()->activeFor((int) $user->id, $resolvedAudience);

                $unreadCount = (clone $baseQuery)
                    ->whereNull('read_at')
                    ->count();

                $items = (clone $baseQuery)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get()
                    ->map(fn (AppNotification $n): array => $n->toFrontendPayload())
                    ->values()
                    ->all();
            }
        } catch (\Throwable) {
            $items = [];
            $unreadCount = 0;
        }

        $badges = $resolvedAudience === AppNotification::AUDIENCE_ADMIN
            ? $this->getAdminSidebarBadges($user)
            : $this->getPortalSidebarBadges($user);

        return [
            'audience' => $resolvedAudience,
            'unread_count' => $unreadCount,
            'items' => $items,
            'sidebar_badges' => $badges,
        ];
    }

    private function normalizeTone(string $tone): string
    {
        return in_array($tone, [
            AppNotification::TONE_INFO,
            AppNotification::TONE_SUCCESS,
            AppNotification::TONE_WARNING,
        ], true) ? $tone : AppNotification::TONE_INFO;
    }
}
