<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRentalPeriodRequest extends FormRequest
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
            'duration_months' => [
                'required',
                'integer',
                'min:1',
                'max:12',
                Rule::unique('rental_periods', 'duration_months')->ignore($this->route('periodeSewa')),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'duration_months.unique' => 'Sudah ada periode sewa lain dengan durasi :input bulan.',
            'duration_months.min' => 'Durasi sewa minimal 1 bulan.',
            'duration_months.max' => 'Durasi sewa maksimal 12 bulan.',
        ];
    }
}
