<?php

namespace App\Http\Controllers\Pemilik;

use App\Exceptions\TenancyException;
use App\Http\Controllers\Concerns\StreamsPaymentProof;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\RejectTransactionRequest;
use App\Http\Resources\RoomResource;
use App\Http\Resources\TransactionResource;
use App\Models\Room;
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
        $status = $request->query('status');
        $status = in_array($status, Transaction::STATUSES, true) ? $status : null;
        $search = trim((string) $request->query('q', ''));

        $transactions = Transaction::query()
            ->with(['user', 'room', 'rentalPeriod', 'verifier'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('room', fn ($room) => $room->where('room_number', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $counts = Transaction::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Pemilik/Transaksi', [
            'transactions' => TransactionResource::collection($transactions),
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
            'counts' => [
                'all' => (int) $counts->sum(),
                'pending' => (int) ($counts[Transaction::STATUS_PENDING] ?? 0),
                'approved' => (int) ($counts[Transaction::STATUS_APPROVED] ?? 0),
                'rejected' => (int) ($counts[Transaction::STATUS_REJECTED] ?? 0),
            ],
        ]);
    }

    public function approve(Transaction $transaction): RedirectResponse
    {
        try {
            $approved = $this->tenancy->approve($transaction, request()->user());

            return back()->with('success', sprintf(
                'Pembayaran %s disetujui. Kamar %s kini berstatus terisi dengan jatuh tempo %s.',
                $approved->invoice_number,
                $approved->room->room_number,
                $approved->period_end_date->translatedFormat('d F Y')
            ));
        } catch (TenancyException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(RejectTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        try {
            $rejected = $this->tenancy->reject($transaction, $request->user(), $request->validated('rejection_reason'));

            return back()->with('success', sprintf(
                'Pembayaran %s ditolak. Alasan penolakan telah dicatat dan dapat dilihat oleh penyewa.',
                $rejected->invoice_number
            ));
        } catch (TenancyException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Tampilkan bukti pembayaran secara aman (hanya untuk pemilik yang login).
     */
    public function proof(Transaction $transaction): StreamedResponse
    {
        return $this->streamProof($transaction);
    }

    /**
     * Halaman peringatan jatuh tempo: lewat jatuh tempo, H-7, dan kandidat auto-release.
     */
    public function dueSoon(): Response
    {
        $rooms = Room::query()
            ->whereHas('tenant.latestApprovedTransaction')
            ->with(['tenant.latestApprovedTransaction.rentalPeriod'])
            ->orderBy('room_number')
            ->get();

        $payload = collect(RoomResource::collection($rooms)->resolve());

        $overdue = $payload
            ->filter(fn ($room) => ($room['tenancy']['due_state'] ?? null) === 'terlambat')
            ->sortBy(fn ($room) => $room['tenancy']['period_end_date'])
            ->values();

        $dueSoon = $payload
            ->filter(fn ($room) => ($room['tenancy']['due_state'] ?? null) === 'jatuh_tempo')
            ->sortBy(fn ($room) => $room['tenancy']['period_end_date'])
            ->values();

        $autoReleaseCandidates = $overdue
            ->filter(fn ($room) => $room['tenancy']['days_overdue'] > TenancyService::GRACE_PERIOD_DAYS)
            ->values();

        return Inertia::render('Pemilik/JatuhTempo', [
            'overdue' => $overdue,
            'dueSoon' => $dueSoon,
            'autoReleaseCandidates' => $autoReleaseCandidates,
            'gracePeriodDays' => TenancyService::GRACE_PERIOD_DAYS,
            'dueSoonDays' => TenancyService::DUE_SOON_DAYS,
        ]);
    }
}
