<?php

namespace App\Http\Requests\Pemilik;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignTenantRequest extends FormRequest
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
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_PENYEWA),
            ],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.exists' => 'Akun penyewa yang dipilih tidak ditemukan.',
            'room_id.exists' => 'Kamar yang dipilih tidak ditemukan.',
        ];
    }
}
