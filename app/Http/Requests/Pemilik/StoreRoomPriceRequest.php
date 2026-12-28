<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomPriceRequest extends FormRequest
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
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'rental_period_id' => ['required', 'integer', 'exists:rental_periods,id'],
            'price' => ['required', 'numeric', 'min:1000', 'max:999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function getValidatorInstance(): \Illuminate\Contracts\Validation\Validator
    {
        $validator = parent::getValidatorInstance();

        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $exists = \App\Models\RoomPrice::query()
                ->where('room_id', $this->input('room_id'))
                ->where('rental_period_id', $this->input('rental_period_id'))
                ->exists();

            if ($exists) {
                $validator->errors()->add('room_id', 'Harga untuk kombinasi kamar dan periode ini sudah ada. Silakan ubah data harga yang sudah tersedia.');
            }
        });

        return $validator;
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
