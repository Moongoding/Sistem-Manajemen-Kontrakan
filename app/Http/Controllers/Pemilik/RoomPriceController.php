<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\StoreRoomPriceRequest;
use App\Http\Requests\Pemilik\UpdateRoomPriceRequest;
use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomPrice;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RoomPriceController extends Controller
{
    public function index(): Response
    {
        $periods = RentalPeriod::query()->ordered()->get();
        $rooms = Room::query()->orderBy('floor')->orderBy('room_number')->get();

        $prices = RoomPrice::query()->get()->map(fn (RoomPrice $price) => [
            'id' => $price->id,
            'room_id' => $price->room_id,
            'rental_period_id' => $price->rental_period_id,
            'price' => (float) $price->price,
        ]);

        return Inertia::render('Pemilik/Harga', [
            'rooms' => $rooms->map(fn (Room $room) => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'status' => $room->status,
            ]),
            'periods' => $periods->map(fn (RentalPeriod $period) => [
                'id' => $period->id,
                'name' => $period->name,
                'duration_months' => $period->duration_months,
                'is_active' => $period->is_active,
            ]),
            'prices' => $prices,
        ]);
    }

    public function store(StoreRoomPriceRequest $request): RedirectResponse
    {
        $price = RoomPrice::create($request->validated());
        $price->load(['room', 'rentalPeriod']);

        return back()->with('success', sprintf(
            'Harga sewa kamar %s untuk periode %s berhasil disimpan (%s).',
            $price->room->room_number,
            $price->rentalPeriod->name,
            'Rp'.number_format((float) $price->price, 0, ',', '.')
        ));
    }

    public function update(UpdateRoomPriceRequest $request, RoomPrice $harga): RedirectResponse
    {
        $data = $request->validated();
        $harga->update([
            'room_id' => $data['room_id'] ?? $harga->room_id,
            'rental_period_id' => $data['rental_period_id'] ?? $harga->rental_period_id,
            'price' => $data['price'],
        ]);
        $harga->load(['room', 'rentalPeriod']);

        return back()->with('success', sprintf(
            'Harga sewa kamar %s untuk periode %s berhasil diperbarui menjadi %s.',
            $harga->room->room_number,
            $harga->rentalPeriod->name,
            'Rp'.number_format((float) $harga->price, 0, ',', '.')
        ));
    }

    public function destroy(RoomPrice $harga): RedirectResponse
    {
        $harga->load(['room', 'rentalPeriod']);
        $label = sprintf('Harga kamar %s untuk periode %s', $harga->room?->room_number ?? '-', $harga->rentalPeriod?->name ?? '-');
        $harga->delete();

        return back()->with('success', "{$label} berhasil dihapus.");
    }
}
