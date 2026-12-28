<?php

namespace App\Http\Controllers\Penyewa;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomResource;
use App\Http\Resources\TransactionResource;
use App\Models\Room;
use App\Services\TenancyService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $user->load([
            'room.prices.rentalPeriod',
            'latestApprovedTransaction.rentalPeriod',
            'latestTransaction.rentalPeriod',
            'pendingTransaction.rentalPeriod',
        ]);

        $roomPayload = null;

        if ($user->room) {
            // Bentuk resource kamar dari sudut pandang penyewa yang sedang login.
            $room = $user->room;
            $room->setRelation('tenant', $user);
            $roomPayload = (new RoomResource($room))->resolve();
        }

        $availableRooms = Room::query()
            ->available()
            ->with('prices.rentalPeriod')
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        return Inertia::render('Penyewa/Dashboard', [
            'room' => $roomPayload,
            'latestTransaction' => $user->latestTransaction
                ? (new TransactionResource($user->latestTransaction))->resolve()
                : null,
            'pendingTransaction' => $user->pendingTransaction
                ? (new TransactionResource($user->pendingTransaction))->resolve()
                : null,
            'availableRooms' => RoomResource::collection($availableRooms)->resolve(),
            'gracePeriodDays' => TenancyService::GRACE_PERIOD_DAYS,
        ]);
    }
}
