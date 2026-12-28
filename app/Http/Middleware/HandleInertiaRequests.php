<?php

namespace App\Http\Middleware;

use App\Models\Room;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'room_id' => $user->room_id,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            // Badge notifikasi untuk sidebar pemilik (dihitung lazy, hanya saat dibutuhkan).
            'badges' => fn () => $user && $user->isPemilik() ? $this->ownerBadges() : null,
        ];
    }

    /**
     * @return array{pending: int, due: int, overdue: int}
     */
    private function ownerBadges(): array
    {
        $today = today();
        $due = Room::query()
            ->whereHas('tenant.latestApprovedTransaction', fn ($query) => $query
                ->whereDate('period_end_date', '>=', $today->toDateString())
                ->whereDate('period_end_date', '<=', $today->copy()->addDays(7)->toDateString()))
            ->count();

        $overdue = Room::query()
            ->whereHas('tenant.latestApprovedTransaction', fn ($query) => $query
                ->whereDate('period_end_date', '<', $today->toDateString()))
            ->count();

        return [
            'pending' => Transaction::query()->pending()->count(),
            'due' => $due,
            'overdue' => $overdue,
        ];
    }
}
