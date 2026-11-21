<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $licenses = License::query()
            ->with(['plan', 'activeActivations'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $orders = Order::query()
            ->with(['plan', 'bankAccount'])
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->orWhere('customer_email', strtolower($user->email));
            })
            ->latest()
            ->get();

        $latestRelease = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        $plans = Plan::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('portal.dashboard', [
            'user' => $user,
            'licenses' => $licenses,
            'orders' => $orders,
            'latestRelease' => $latestRelease,
            'plans' => $plans,
        ]);
    }

    public function revokeActivation(Request $request, LicenseActivation $activation): RedirectResponse
    {
        $user = $request->user();
        $activation->loadMissing('license');

        if ($user === null || $activation->license === null || ((int) $activation->license->user_id !== (int) $user->id && ! $user->is_admin)) {
            abort(403);
        }

        $activation->update(['deactivated_at' => now()]);

        return back()->with('status', 'Domain '.$activation->domain.' berhasil dilepas. Kuota domain tersedia kembali.');
    }

    public function downloadRelease(Request $request, License $license): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ((int) $license->user_id !== (int) $user->id && ! $user->is_admin)) {
            abort(403);
        }

        if (! $license->isUsable()) {
            return back()->withErrors(['license' => 'Lisensi tidak aktif atau telah kedaluwarsa.']);
        }

        $release = PluginRelease::latestPublished(
            (string) config('services.multibasa.plugin_slug', 'multibasa-pro')
        );

        if ($release === null) {
            return back()->withErrors(['license' => 'Berkas rilis MultiBasa Pro belum tersedia.']);
        }

        $signedUrl = URL::temporarySignedRoute(
            'api.releases.download',
            now()->addMinutes(10),
            ['release' => $release->id, 'lid' => $license->id]
        );

        return redirect()->away($signedUrl);
    }

    public function invoice(Request $request, Order $order): View
    {
        $user = $request->user();
        $ownsOrder = $user !== null && (
            $user->is_admin
            || ($order->user_id !== null && (int) $order->user_id === (int) $user->id)
            || strtolower($order->customer_email) === strtolower($user->email)
        );

        if (! $ownsOrder) {
            abort(403);
        }

        $order->load(['plan', 'bankAccount', 'license']);

        return view('portal.invoice', ['order' => $order]);
    }
}
