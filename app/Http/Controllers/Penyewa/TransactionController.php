<?php

namespace App\Http\Controllers\Penyewa;

use App\Exceptions\TenancyException;
use App\Http\Controllers\Concerns\StreamsPaymentProof;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penyewa\StoreTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\RentalPeriod;
use App\Models\Transaction;
use App\Services\TenancyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    use StreamsPaymentProof;

    public function __construct(private readonly TenancyService $tenancy)
    {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->load(['room.prices.rentalPeriod', 'pendingTransaction']);

        $room = $user->room;
        $pricesByPeriod = $room
            ? $room->prices->keyBy('rental_period_id')
            : collect();

        $periods = RentalPeriod::query()
            ->active()
            ->ordered()
            ->get()
            ->map(function (RentalPeriod $period) use ($pricesByPeriod) {
                $price = $pricesByPeriod->get($period->id);

                return [
                    'id' => $period->id,
                    'name' => $period->name,
                    'duration_months' => $period->duration_months,
                    'price' => $price ? (float) $price->price : null,
                ];
            });

        $history = $user->transactions()
            ->with(['room', 'rentalPeriod', 'verifier'])
            ->latest()
            ->paginate(6)
            ->withQueryString();

        return Inertia::render('Penyewa/Transaksi', [
            'room' => $room ? [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'status' => $room->status,
            ] : null,
            'periods' => $periods,
            'pendingTransaction' => $user->pendingTransaction
                ? (new TransactionResource($user->pendingTransaction))->resolve()
                : null,
            'transactions' => TransactionResource::collection($history),
            'canSubmit' => $room !== null && $user->pendingTransaction === null && $periods->contains(fn ($period) => $period['price'] !== null),
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $period = RentalPeriod::query()->findOrFail($request->validated('rental_period_id'));

        try {
            $transaction = $this->tenancy->submitPayment(
                $request->user(),
                $period,
                $request->file('payment_proof')
            );
        } catch (TenancyException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('penyewa.transaksi.index')->with('success', sprintf(
            'Pengajuan pembayaran %s berhasil dikirim dan sedang menunggu verifikasi pemilik.',
            $transaction->invoice_number
        ));
    }

    /**
     * Bukti pembayaran hanya boleh dilihat oleh penyewa pemilik transaksi.
     */
    public function proof(Request $request, Transaction $transaction): StreamedResponse
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->id, 403, 'Anda tidak berhak melihat bukti pembayaran ini.');

        return $this->streamProof($transaction);
    }
}
