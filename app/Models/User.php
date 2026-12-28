<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_PEMILIK = 'pemilik';
    public const ROLE_PENYEWA = 'penyewa';

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'room_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /* ---------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------- */

    /** Kamar yang sedang ter-mapping ke penyewa ini (satu penyewa = satu kamar). */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Transaksi terakhir yang disetujui (jatuh tempo paling jauh). */
    public function latestApprovedTransaction(): HasOne
    {
        // Filter status juga diterapkan pada subquery agregat. Tanpa closure ini,
        // transaksi pending/rejected yang lebih baru bisa "mengalahkan" approved.
        return $this->hasOne(Transaction::class)
            ->where('status', Transaction::STATUS_APPROVED)
            ->ofMany(
                ['period_end_date' => 'max', 'id' => 'max'],
                fn ($query) => $query->where('status', Transaction::STATUS_APPROVED),
            );
    }

    /** Transaksi terbaru apa pun statusnya (untuk "status pembayaran terakhir"). */
    public function latestTransaction(): HasOne
    {
        return $this->hasOne(Transaction::class)->latestOfMany();
    }

    /** Transaksi yang sedang menunggu verifikasi. */
    public function pendingTransaction(): HasOne
    {
        return $this->hasOne(Transaction::class)->where('status', Transaction::STATUS_PENDING)->latestOfMany();
    }

    /* ---------------------------------------------------------------
     | Helper role
     * ------------------------------------------------------------- */

    public function isPemilik(): bool
    {
        return $this->role === self::ROLE_PEMILIK;
    }

    public function isPenyewa(): bool
    {
        return $this->role === self::ROLE_PENYEWA;
    }
}
