<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomResource;
use App\Http\Resources\TransactionResource;
use App\Models\Room;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $rooms = Room::query()
            ->with(['tenant.latestApprovedTransaction.rentalPeriod', 'prices.rentalPeriod'])
            ->withCount('pendingTransactions')
            ->withCount('transactions')
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        $roomPayload = collect(RoomResource::collection($rooms)->resolve());

        $dueRooms = $roomPayload
            ->filter(fn ($room) => in_array($room['tenancy']['due_state'] ?? null, ['jatuh_tempo', 'terlambat'], true))
            ->sortBy(fn ($room) => $room['tenancy']['period_end_date'])
            ->values();

        $pendingTransactions = Transaction::query()
            ->pending()
            ->with(['user', 'room', 'rentalPeriod'])
            ->latest()
            ->limit(5)
            ->get();

        return Inertia::render('Pemilik/Dashboard', [
            'stats' => [
                'total_rooms' => $roomPayload->count(),
                'occupied_rooms' => $roomPayload->where('status', Room::STATUS_TERISI)->count(),
                'available_rooms' => $roomPayload->where('status', Room::STATUS_KOSONG)->count(),
                'pending_transactions' => Transaction::query()->pending()->count(),
                'due_soon' => $dueRooms->where('tenancy.due_state', 'jatuh_tempo')->count(),
                'overdue' => $dueRooms->where('tenancy.due_state', 'terlambat')->count(),
                'mapped_tenants' => $roomPayload->filter(fn ($room) => $room['tenant'] !== null)->count(),
            ],
            'rooms' => $roomPayload,
            'dueRooms' => $dueRooms,
            'pendingTransactions' => TransactionResource::collection($pendingTransactions)->resolve(),
        ]);
    }
}
