<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\StoreRentalPeriodRequest;
use App\Http\Requests\Pemilik\UpdateRentalPeriodRequest;
use App\Models\RentalPeriod;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RentalPeriodController extends Controller
{
    public function index(): Response
    {
        $periods = RentalPeriod::query()
            ->withCount('prices')
            ->ordered()
            ->get()
            ->map(fn (RentalPeriod $period) => [
                'id' => $period->id,
                'name' => $period->name,
                'duration_months' => $period->duration_months,
                'is_active' => $period->is_active,
                'prices_count' => $period->prices_count,
                'updated_at' => $period->updated_at?->toDateTimeString(),
            ]);

        return Inertia::render('Pemilik/PeriodeSewa', [
            'periods' => $periods,
        ]);
    }

    public function store(StoreRentalPeriodRequest $request): RedirectResponse
    {
        $period = RentalPeriod::create($request->validated());

        return back()->with('success', "Periode sewa \"{$period->name}\" berhasil ditambahkan.");
    }

    public function update(UpdateRentalPeriodRequest $request, RentalPeriod $periodeSewa): RedirectResponse
    {
        $periodeSewa->update($request->validated());

        return back()->with('success', "Periode sewa \"{$periodeSewa->name}\" berhasil diperbarui.");
    }

    public function destroy(RentalPeriod $periodeSewa): RedirectResponse
    {
        if ($periodeSewa->prices()->exists() || $periodeSewa->transactions()->exists()) {
            return back()->with('error', "Periode \"{$periodeSewa->name}\" masih dipakai oleh data harga atau transaksi. Nonaktifkan saja periodenya jika tidak ingin digunakan.");
        }

        $name = $periodeSewa->name;
        $periodeSewa->delete();

        return back()->with('success', "Periode sewa \"{$name}\" berhasil dihapus.");
    }
}
