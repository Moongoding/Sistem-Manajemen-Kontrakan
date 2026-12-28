<?php

namespace App\Http\Resources;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $proofRoute = $user?->isPemilik() ? 'pemilik.transaksi.bukti' : 'penyewa.transaksi.bukti';

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'amount' => (float) $this->amount,
            'period_start_date' => $this->period_start_date->toDateString(),
            'period_end_date' => $this->period_end_date->toDateString(),
            'status' => $this->status,
            'status_label' => Transaction::statusLabel($this->status),
            'rejection_reason' => $this->rejection_reason,
            'payment_proof_path' => $this->payment_proof_path,
            'proof_url' => route($proofRoute, $this->resource, false),
            'proof_type' => $this->isProofPdf() ? 'pdf' : 'image',
            'verified_at' => $this->verified_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ]),
            'room' => $this->whenLoaded('room', fn () => [
                'id' => $this->room->id,
                'room_number' => $this->room->room_number,
                'floor' => $this->room->floor,
            ]),
            'rental_period' => $this->whenLoaded('rentalPeriod', fn () => [
                'id' => $this->rentalPeriod->id,
                'name' => $this->rentalPeriod->name,
                'duration_months' => $this->rentalPeriod->duration_months,
            ]),
            'verifier' => $this->whenLoaded('verifier', fn () => $this->verifier ? [
                'id' => $this->verifier->id,
                'name' => $this->verifier->name,
            ] : null),
        ];
    }
}
