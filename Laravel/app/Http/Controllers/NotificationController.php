<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $audience = $this->resolveAudience($request, $user);

        return response()->json($this->notifications->getFeedFor($user, $audience));
    }

    public function markRead(Request $request, AppNotification $notification): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null || (int) $notification->user_id !== (int) $user->id, 403);

        $read = $request->has('read') ? $request->boolean('read') : true;
        $notification->update([
            'read_at' => $read ? ($notification->read_at ?? now()) : null,
        ]);

        return response()->json(
            $this->notifications->getFeedFor($user, (string) $notification->audience)
        );
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $audience = $this->resolveAudience($request, $user);

        if (AppNotification::ensureTableExists()) {
            AppNotification::query()
                ->activeFor((int) $user->id, $audience)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        return response()->json($this->notifications->getFeedFor($user, $audience));
    }

    public function dismiss(Request $request, AppNotification $notification): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null || (int) $notification->user_id !== (int) $user->id, 403);

        $audience = (string) $notification->audience;
        $notification->update(['dismissed_at' => now()]);

        return response()->json($this->notifications->getFeedFor($user, $audience));
    }

    public function clearRead(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $audience = $this->resolveAudience($request, $user);

        if (AppNotification::ensureTableExists()) {
            AppNotification::query()
                ->activeFor((int) $user->id, $audience)
                ->whereNotNull('read_at')
                ->update(['dismissed_at' => now()]);
        }

        return response()->json($this->notifications->getFeedFor($user, $audience));
    }

    private function resolveAudience(Request $request, User $user): string
    {
        $requested = strtolower(trim((string) $request->input('audience', 'customer')));
        if ($requested === AppNotification::AUDIENCE_ADMIN) {
            abort_unless((bool) $user->is_admin, 403);

            return AppNotification::AUDIENCE_ADMIN;
        }

        return AppNotification::AUDIENCE_CUSTOMER;
    }
}
