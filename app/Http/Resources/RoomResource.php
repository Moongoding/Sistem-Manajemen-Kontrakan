<?php

namespace App\Http\Resources;

use App\Models\Room;
use App\Models\Transaction;
use App\Services\TenancyService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Room
 */
class RoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tenant = $this->relationLoaded('tenant') ? $this->tenant : null;

        // Masa sewa aktif = transaksi approved milik penyewa yang sedang ter-mapping.
        $transaction = ($tenant && $tenant->relationLoaded('latestApprovedTransaction'))
            ? $tenant->latestApprovedTransaction
            : null;

        // Abaikan transaksi lama milik penyewa ini jika berasal dari kamar yang berbeda.
        if ($transaction instanceof Transaction && (int) $transaction->room_id !== (int) $this->id) {
            $transaction = null;
        }

        $prices = $this->relationLoaded('prices') ? $this->prices : collect();

        return [
            'id' => $this->id,
            'room_number' => $this->room_number,
            'floor' => $this->floor,
            'description' => $this->description,
            'facilities' => $this->facilities ?? [],
            'status' => $this->status,
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
            ] : null,
            'tenancy' => $transaction instanceof Transaction ? $this->tenancySummary($transaction) : null,
            'prices' => $prices
                ->filter(fn ($price) => $price->rentalPeriod !== null && $price->rentalPeriod->is_active)
                ->sortBy(fn ($price) => $price->rentalPeriod->duration_months)
                ->map(fn ($price) => [
                    'room_price_id' => $price->id,
                    'rental_period_id' => $price->rental_period_id,
                    'period_name' => $price->rentalPeriod->name,
                    'duration_months' => $price->rentalPeriod->duration_months,
                    'price' => (float) $price->price,
                ])->values()->all(),
            'pending_transactions_count' => $this->whenCounted('pendingTransactions', fn ($count) => $count),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tenancySummary(Transaction $transaction): array
    {
        $today = today();
        $end = $transaction->period_end_date->copy()->startOfDay();
        $daysRemaining = (int) $today->diffInDays($end, false);

        return [
            'transaction_id' => $transaction->id,
            'invoice_number' => $transaction->invoice_number,
            'period_start_date' => $transaction->period_start_date->toDateString(),
            'period_end_date' => $end->toDateString(),
            'period_name' => $transaction->rentalPeriod?->name,
            'duration_months' => $transaction->rentalPeriod?->duration_months,
            'amount' => (float) $transaction->amount,
            'days_remaining' => $daysRemaining,
            'days_overdue' => $daysRemaining < 0 ? abs($daysRemaining) : 0,
            'due_state' => self::dueState($daysRemaining),
            'grace_days_left' => $daysRemaining < 0
                ? max(0, TenancyService::GRACE_PERIOD_DAYS - abs($daysRemaining))
                : null,
            'auto_release_on' => $daysRemaining < 0
                ? $end->copy()->addDays(TenancyService::GRACE_PERIOD_DAYS + 1)->toDateString()
                : null,
        ];
    }

    public static function dueState(int $daysRemaining): string
    {
        if ($daysRemaining < 0) {
            return 'terlambat';
        }

        if ($daysRemaining <= TenancyService::DUE_SOON_DAYS) {
            return 'jatuh_tempo';
        }

        return 'aman';
    }
}
