<?php

namespace App\Http\Controllers\Pemilik;

use App\Exceptions\TenancyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\AssignTenantRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use App\Models\User;
use App\Services\TenancyService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TenantMappingController extends Controller
{
    public function __construct(private readonly TenancyService $tenancy)
    {
    }

    public function index(): Response
    {
        $tenants = User::query()
            ->where('role', User::ROLE_PENYEWA)
            ->with(['room', 'latestApprovedTransaction', 'pendingTransaction'])
            ->orderBy('name')
            ->get()
            ->map(function (User $tenant) {
                $room = $tenant->room;
                $approved = $tenant->latestApprovedTransaction;

                $daysRemaining = null;
                $dueState = null;
                if ($approved && $room && (int) $approved->room_id === (int) $room->id) {
                    $daysRemaining = (int) today()->diffInDays($approved->period_end_date->copy()->startOfDay(), false);
                    $dueState = RoomResource::dueState($daysRemaining);
                }

                return [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'email' => $tenant->email,
                    'phone' => $tenant->phone,
                    'room' => $room ? [
                        'id' => $room->id,
                        'room_number' => $room->room_number,
                        'floor' => $room->floor,
                        'status' => $room->status,
                    ] : null,
                    'tenancy' => $room ? [
                        'due_date' => $approved && (int) $approved->room_id === (int) $room->id
                            ? $approved->period_end_date->toDateString()
                            : null,
                        'days_remaining' => $daysRemaining,
                        'due_state' => $dueState,
                    ] : null,
                    'has_pending_payment' => $tenant->pendingTransaction !== null,
                    'created_at' => $tenant->created_at?->toDateTimeString(),
                ];
            });

        $availableRooms = Room::query()
            ->where('status', Room::STATUS_KOSONG)
            ->whereDoesntHave('tenant')
            ->with('prices.rentalPeriod')
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        return Inertia::render('Pemilik/Mapping', [
            'tenants' => $tenants,
            'availableRooms' => collect(RoomResource::collection($availableRooms)->resolve())
                ->map(fn ($room) => [
                    'id' => $room['id'],
                    'room_number' => $room['room_number'],
                    'floor' => $room['floor'],
                    'prices' => $room['prices'],
                ])
                ->values(),
        ]);
    }

    public function store(AssignTenantRequest $request): RedirectResponse
    {
        $tenant = User::query()->where('role', User::ROLE_PENYEWA)->findOrFail($request->validated('user_id'));
        $room = Room::query()->findOrFail($request->validated('room_id'));

        try {
            $this->tenancy->assignTenant($tenant, $room);
        } catch (TenancyException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Penyewa {$tenant->name} berhasil di-mapping ke kamar {$room->room_number}. Penyewa sekarang dapat mengirim pembayaran untuk kamar tersebut.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->isPenyewa(), 404);

        $roomNumber = $user->room?->room_number;

        try {
            $this->tenancy->unassignTenant($user);
        } catch (TenancyException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $roomNumber
            ? "Mapping penyewa {$user->name} dari kamar {$roomNumber} berhasil dilepas. Kamar {$roomNumber} kini berstatus kosong."
            : "Mapping penyewa {$user->name} berhasil dilepas.");
    }
}
