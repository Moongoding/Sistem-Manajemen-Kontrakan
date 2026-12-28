<?php

namespace App\Services;

use App\Exceptions\TenancyException;
use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomPrice;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pusat aturan bisnis sewa-menyewa:
 *  - perhitungan periode sewa (mulai & jatuh tempo),
 *  - pengajuan pembayaran oleh penyewa,
 *  - verifikasi (approve / reject) oleh pemilik,
 *  - mapping & pelepasan penyewa dari kamar.
 */
class TenancyService
{
    /** Ambang batas peringatan jatuh tempo (hari). */
    public const DUE_SOON_DAYS = 7;

    /** Masa tenggang sebelum kamar dilepas otomatis (hari). */
    public const GRACE_PERIOD_DAYS = 14;

    /**
     * Hitung periode sewa berikutnya untuk sebuah kamar.
     *
     * Jika masih ada masa sewa aktif (jatuh tempo >= hari ini), periode baru dimulai
     * sehari setelah jatuh tempo (perpanjangan). Jika tidak, periode dimulai hari ini.
     * Tanggal akhir bersifat inklusif: mulai 1 Jan + 1 bulan = berakhir 31 Jan.
     *
     * @return array{start: Carbon, end: Carbon}
     */
    public function nextPeriod(User $tenant, Room $room, RentalPeriod $period, ?int $ignoreTransactionId = null): array
    {
        // Hanya transaksi milik penyewa yang sama di kamar ini yang menjadi acuan perpanjangan.
        $latestEnd = Transaction::query()
            ->where('user_id', $tenant->id)
            ->where('room_id', $room->id)
            ->where('status', Transaction::STATUS_APPROVED)
            ->when($ignoreTransactionId, fn ($query) => $query->whereKeyNot($ignoreTransactionId))
            ->max('period_end_date');

        $today = today();

        $start = ($latestEnd && $latestEnd >= $today->toDateString())
            ? Carbon::parse($latestEnd)->addDay()->startOfDay()
            : $today->copy();

        $end = $start->copy()->addMonthsNoOverflow($period->duration_months)->subDay();

        return ['start' => $start, 'end' => $end];
    }

    /**
     * Kirim pengajuan pembayaran baru oleh penyewa (status: pending).
     */
    public function submitPayment(User $tenant, RentalPeriod $period, UploadedFile $proof): Transaction
    {
        if (! $period->is_active) {
            throw new TenancyException('Periode sewa yang dipilih sedang tidak aktif.');
        }

        $room = $tenant->room;

        if (! $room) {
            throw new TenancyException('Akun Anda belum terhubung ke kamar mana pun. Silakan hubungi pemilik untuk melakukan mapping kamar.');
        }

        if ($tenant->transactions()->where('status', Transaction::STATUS_PENDING)->exists()) {
            throw new TenancyException('Masih ada pembayaran yang menunggu verifikasi. Tunggu keputusan pemilik sebelum mengirim pengajuan baru.');
        }

        $price = RoomPrice::query()
            ->where('room_id', $room->id)
            ->where('rental_period_id', $period->id)
            ->first();

        if (! $price) {
            throw new TenancyException('Harga sewa untuk kamar Anda pada periode tersebut belum diatur oleh pemilik.');
        }

        $dates = $this->nextPeriod($tenant, $room, $period);

        // Simpan file dengan nama acak di disk "public" (storage/app/public/payment-proofs).
        $path = $proof->store('payment-proofs', 'public');

        try {
            return DB::transaction(function () use ($tenant, $room, $period, $price, $dates, $path) {
                return Transaction::create([
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'user_id' => $tenant->id,
                    'room_id' => $room->id,
                    'rental_period_id' => $period->id,
                    'amount' => $price->price,
                    'period_start_date' => $dates['start']->toDateString(),
                    'period_end_date' => $dates['end']->toDateString(),
                    'payment_proof_path' => $path,
                    'status' => Transaction::STATUS_PENDING,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);

            throw $e;
        }
    }

    /**
     * Setujui pembayaran: kamar otomatis "terisi", periode & jatuh tempo dihitung ulang
     * dari saat persetujuan diberikan.
     */
    public function approve(Transaction $transaction, User $owner): Transaction
    {
        return DB::transaction(function () use ($transaction, $owner) {
            /** @var Transaction $transaction */
            $transaction = Transaction::with(['user', 'room', 'rentalPeriod'])
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if (! $transaction->isPending()) {
                throw new TenancyException('Transaksi ini sudah diproses sebelumnya (status: '.Transaction::statusLabel($transaction->status).').');
            }

            // Kunci baris kamar agar dua persetujuan bersamaan tidak menghasilkan periode yang tumpang tindih.
            $room = Room::query()->lockForUpdate()->find($transaction->room_id);
            $tenant = $transaction->user;

            if (! $room || ! $tenant || (int) $tenant->room_id !== (int) $room->id) {
                throw new TenancyException('Pembayaran tidak dapat disetujui karena penyewa sudah tidak ter-mapping ke kamar ini. Silakan tolak pembayaran ini.');
            }

            if (! $transaction->rentalPeriod) {
                throw new TenancyException('Periode sewa pada transaksi ini sudah tidak tersedia.');
            }

            $dates = $this->nextPeriod($tenant, $room, $transaction->rentalPeriod, $transaction->id);

            $transaction->update([
                'status' => Transaction::STATUS_APPROVED,
                'period_start_date' => $dates['start']->toDateString(),
                'period_end_date' => $dates['end']->toDateString(),
                'rejection_reason' => null,
                'verified_by' => $owner->id,
                'verified_at' => now(),
            ]);

            if ($room->status !== Room::STATUS_TERISI) {
                $room->update(['status' => Room::STATUS_TERISI]);
            }

            return $transaction->refresh();
        });
    }

    /**
     * Tolak pembayaran dengan alasan yang wajib diisi.
     */
    public function reject(Transaction $transaction, User $owner, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $owner, $reason) {
            /** @var Transaction $transaction */
            $transaction = Transaction::lockForUpdate()->findOrFail($transaction->id);

            if (! $transaction->isPending()) {
                throw new TenancyException('Transaksi ini sudah diproses sebelumnya (status: '.Transaction::statusLabel($transaction->status).').');
            }

            $transaction->update([
                'status' => Transaction::STATUS_REJECTED,
                'rejection_reason' => trim($reason),
                'verified_by' => $owner->id,
                'verified_at' => now(),
            ]);

            return $transaction->refresh();
        });
    }

    /**
     * Mapping penyewa ke kamar.
     */
    public function assignTenant(User $tenant, Room $room): void
    {
        if (! $tenant->isPenyewa()) {
            throw new TenancyException('Hanya akun dengan role penyewa yang dapat di-mapping ke kamar.');
        }

        if ((int) $tenant->room_id === (int) $room->id) {
            throw new TenancyException("Penyewa ini sudah ter-mapping ke kamar {$room->room_number}.");
        }

        if ($tenant->room_id) {
            throw new TenancyException('Penyewa ini masih ter-mapping ke kamar lain. Lepaskan mapping sebelumnya terlebih dahulu.');
        }

        if ($room->isTerisi()) {
            throw new TenancyException("Kamar {$room->room_number} sedang berstatus terisi. Kosongkan kamar terlebih dahulu melalui Master Kamar.");
        }

        if ($room->tenant()->exists()) {
            throw new TenancyException("Kamar {$room->room_number} sudah ter-mapping ke penyewa lain.");
        }

        try {
            $tenant->update(['room_id' => $room->id]);
        } catch (QueryException) {
            // Mengantisipasi dua permintaan mapping bersamaan (unique index pada users.room_id).
            throw new TenancyException("Kamar {$room->room_number} baru saja di-mapping ke penyewa lain. Muat ulang halaman lalu coba lagi.");
        }
    }

    /**
     * Lepaskan mapping penyewa. Jika kamar sedang terisi, kamar otomatis ditandai kosong.
     */
    public function unassignTenant(User $tenant): void
    {
        DB::transaction(function () use ($tenant) {
            $room = $tenant->room;

            if (! $room) {
                throw new TenancyException('Penyewa ini memang belum ter-mapping ke kamar mana pun.');
            }

            $tenant->update(['room_id' => null]);

            if ($room->isTerisi()) {
                $room->update(['status' => Room::STATUS_KOSONG]);
            }
        });
    }

    /**
     * Ubah status kamar secara manual dari Master Kamar.
     *
     * - "terisi" hanya boleh jika kamar punya penyewa ter-mapping dan pembayaran yang disetujui
     *   (status terisi normalnya otomatis dari persetujuan pembayaran).
     * - "kosong" akan melepas mapping penyewa dari kamar tersebut.
     */
    public function setRoomStatus(Room $room, string $status): void
    {
        if ($status === Room::STATUS_TERISI) {
            if ($room->isTerisi()) {
                return;
            }

            $tenant = $room->tenant;

            if (! $tenant) {
                throw new TenancyException('Kamar belum memiliki penyewa ter-mapping. Mapping penyewa terlebih dahulu melalui menu Mapping Penyewa.');
            }

            $hasApprovedPayment = Transaction::query()
                ->where('room_id', $room->id)
                ->where('user_id', $tenant->id)
                ->where('status', Transaction::STATUS_APPROVED)
                ->exists();

            if (! $hasApprovedPayment) {
                throw new TenancyException('Kamar belum memiliki pembayaran yang disetujui. Status "terisi" otomatis diberikan saat Anda menyetujui pembayaran penyewa.');
            }

            $room->update(['status' => Room::STATUS_TERISI]);

            return;
        }

        DB::transaction(function () use ($room) {
            $tenant = $room->tenant;

            if ($tenant) {
                $tenant->update(['room_id' => null]);
            }

            if ($room->status !== Room::STATUS_KOSONG) {
                $room->update(['status' => Room::STATUS_KOSONG]);
            }
        });
    }

    private function generateInvoiceNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (Transaction::where('invoice_number', $number)->exists());

        return $number;
    }
}
