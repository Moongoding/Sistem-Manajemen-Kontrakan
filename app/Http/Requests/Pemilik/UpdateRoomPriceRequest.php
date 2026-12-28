<?php

namespace App\Http\Requests\Pemilik;

use App\Models\RoomPrice;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPemilik() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['sometimes', 'required', 'integer', 'exists:rooms,id'],
            'rental_period_id' => ['sometimes', 'required', 'integer', 'exists:rental_periods,id'],
            'price' => ['required', 'numeric', 'min:1000', 'max:999999999'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var RoomPrice $current */
            $current = $this->route('harga');

            $duplicate = RoomPrice::query()
                ->where('room_id', $this->input('room_id', $current->room_id))
                ->where('rental_period_id', $this->input('rental_period_id', $current->rental_period_id))
                ->whereKeyNot($current->id)
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('room_id', 'Harga untuk kombinasi kamar dan periode ini sudah ada.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price.min' => 'Harga sewa minimal Rp1.000.',
            'price.max' => 'Harga sewa terlalu besar.',
        ];
    }
}
