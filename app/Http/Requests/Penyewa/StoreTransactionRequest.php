<?php

namespace App\Http\Requests\Penyewa;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPenyewa() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rental_period_id' => ['required', 'integer', 'exists:rental_periods,id'],
            'payment_proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'max:2048',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rental_period_id.required' => 'Silakan pilih periode sewa terlebih dahulu.',
            'rental_period_id.exists' => 'Periode sewa yang dipilih tidak ditemukan.',
            'payment_proof.required' => 'Bukti pembayaran wajib diunggah.',
            'payment_proof.file' => 'Bukti pembayaran harus berupa file.',
            'payment_proof.uploaded' => 'Bukti pembayaran gagal diunggah. Pastikan ukuran file tidak lebih dari 2 MB.',
            'payment_proof.mimes' => 'Format bukti pembayaran harus JPG, JPEG, PNG, atau PDF.',
            'payment_proof.mimetypes' => 'Tipe file bukti pembayaran tidak dikenali. Gunakan gambar JPG/PNG atau dokumen PDF asli.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB (2048 KB).',
        ];
    }
}
