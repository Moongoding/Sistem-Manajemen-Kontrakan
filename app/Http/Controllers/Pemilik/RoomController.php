<?php

namespace App\Http\Controllers\Pemilik;

use App\Exceptions\TenancyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\StoreRoomRequest;
use App\Http\Requests\Pemilik\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use App\Services\TenancyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function __construct(private readonly TenancyService $tenancy)
    {
    }

    public function index(): Response
    {
        $rooms = Room::query()
            ->with(['tenant.latestApprovedTransaction.rentalPeriod', 'prices.rentalPeriod'])
            ->withCount('pendingTransactions')
            ->withCount('transactions')
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        return Inertia::render('Pemilik/Kamar', [
            'rooms' => collect(RoomResource::collection($rooms)->resolve())
                ->map(fn ($room, $index) => array_merge($room, [
                    'transactions_count' => $rooms[$index]->transactions_count,
                ]))
                ->values(),
        ]);
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $room = Room::create([
            'room_number' => $data['room_number'],
            'floor' => $data['floor'] ?? null,
            'description' => $data['description'] ?? null,
            'facilities' => $data['facilities'] ?? null,
            'status' => Room::STATUS_KOSONG,
        ]);

        return back()->with('success', "Kamar {$room->room_number} berhasil ditambahkan dengan status kosong.");
    }

    public function update(UpdateRoomRequest $request, Room $kamar): RedirectResponse
    {
        $data = $request->validated();
        $previousStatus = $kamar->status;
        $previousTenantName = $kamar->tenant?->name;

        try {
            DB::transaction(function () use ($kamar, $data) {
                $kamar->update([
                    'room_number' => $data['room_number'],
                    'floor' => $data['floor'] ?? null,
                    'description' => $data['description'] ?? null,
                    'facilities' => $data['facilities'] ?? null,
                ]);

                if ($data['status'] !== $kamar->status) {
                    $this->tenancy->setRoomStatus($kamar, $data['status']);
                }
            });
        } catch (TenancyException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = "Data kamar {$kamar->room_number} berhasil diperbarui.";

        if ($data['status'] !== $previousStatus && $data['status'] === Room::STATUS_KOSONG) {
            $message .= $previousTenantName
                ? " Kamar ditandai kosong dan mapping penyewa {$previousTenantName} telah dilepas."
                : ' Kamar ditandai kosong.';
        }

        return back()->with('success', $message);
    }

    public function destroy(Room $kamar): RedirectResponse
    {
        if ($kamar->tenant()->exists()) {
            return back()->with('error', "Kamar {$kamar->room_number} masih ter-mapping ke penyewa. Lepaskan mapping terlebih dahulu sebelum menghapus kamar.");
        }

        if ($kamar->transactions()->exists()) {
            return back()->with('error', "Kamar {$kamar->room_number} memiliki riwayat transaksi sehingga tidak dapat dihapus. Nonaktifkan dengan membiarkannya kosong.");
        }

        $number = $kamar->room_number;
        $kamar->delete();

        return back()->with('success', "Kamar {$number} berhasil dihapus.");
    }
}
