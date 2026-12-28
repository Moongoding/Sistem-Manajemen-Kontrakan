<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Transaction;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait StreamsPaymentProof
{
    /**
     * Kirim file bukti pembayaran secara inline (gambar/PDF) hanya untuk pengguna
     * yang sudah diotorisasi oleh route + pengecekan pemanggil.
     */
    protected function streamProof(Transaction $transaction): StreamedResponse
    {
        $disk = Storage::disk('public');

        abort_unless($disk->exists($transaction->payment_proof_path), 404, 'File bukti pembayaran tidak ditemukan di penyimpanan.');

        $path = $disk->path($transaction->payment_proof_path);
        $extension = strtolower(pathinfo($transaction->payment_proof_path, PATHINFO_EXTENSION));

        // Content-Type ditentukan dari ekstensi yang sudah tervalidasi saat upload,
        // bukan dari input pengguna, agar file tidak bisa disisipi konten berbahaya.
        $mime = match ($extension) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            default => 'image/jpeg',
        };

        return response()->stream(function () use ($path) {
            $stream = fopen($path, 'rb');
            if ($stream !== false) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) filesize($path),
            'Content-Disposition' => 'inline; filename="bukti-'.$transaction->invoice_number.'.'.$extension.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
