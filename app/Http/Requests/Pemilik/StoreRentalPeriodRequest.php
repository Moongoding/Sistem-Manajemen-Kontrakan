<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;

class StoreRentalPeriodRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:50'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:12', 'unique:rental_periods,duration_months'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'duration_months.unique' => 'Sudah ada periode sewa dengan durasi :input bulan. Silakan ubah data periode tersebut.',
            'duration_months.min' => 'Durasi sewa minimal 1 bulan.',
            'duration_months.max' => 'Durasi sewa maksimal 12 bulan.',
        ];
    }
}
