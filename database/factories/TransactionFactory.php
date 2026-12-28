<?php

namespace Database\Factories;

use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = today()->copy();
        $end = $start->copy()->addMonthNoOverflow()->subDay();

        return [
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'rental_period_id' => RentalPeriod::factory(),
            'amount' => 750000,
            'period_start_date' => $start->toDateString(),
            'period_end_date' => $end->toDateString(),
            'payment_proof_path' => 'payment-proofs/contoh-bukti.png',
            'status' => Transaction::STATUS_PENDING,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function approved(?User $verifier = null): static
    {
        return $this->state(fn () => [
            'status' => Transaction::STATUS_APPROVED,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Nominal transfer tidak sesuai.'): static
    {
        return $this->state(fn () => [
            'status' => Transaction::STATUS_REJECTED,
            'rejection_reason' => $reason,
            'verified_at' => now(),
        ]);
    }

    /**
     * Atur periode sewa: berakhir $endDaysFromToday hari dari hari ini.
     */
    public function endingIn(int $endDaysFromToday, int $durationMonths = 1): static
    {
        return $this->state(function () use ($endDaysFromToday, $durationMonths) {
            $end = today()->addDays($endDaysFromToday);
            $start = $end->copy()->subMonthsNoOverflow($durationMonths)->addDay();

            return [
                'period_start_date' => $start->toDateString(),
                'period_end_date' => $end->toDateString(),
            ];
        });
    }
}
