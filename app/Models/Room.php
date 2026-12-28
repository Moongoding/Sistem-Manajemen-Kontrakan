<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    use HasFactory;

    public const STATUS_KOSONG = 'kosong';
    public const STATUS_TERISI = 'terisi';

    protected $fillable = ['room_number', 'floor', 'description', 'facilities', 'status'];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'floor' => 'string',
        ];
    }

    /* ---------------------------------------------------------------
     | Relasi
     * ------------------------------------------------------------- */

    public function prices(): HasMany
    {
        return $this->hasMany(RoomPrice::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Penyewa yang sedang ter-mapping ke kamar ini (users.room_id = rooms.id). */
    public function tenant(): HasOne
    {
        return $this->hasOne(User::class, 'room_id');
    }

    public function pendingTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class)->where('status', Transaction::STATUS_PENDING);
    }

    /*
     | Catatan desain:
     | "Masa sewa aktif" sebuah kamar selalu dibaca dari penyewa yang sedang
     | ter-mapping -> $room->tenant->latestApprovedTransaction. Dengan begitu
     | riwayat penyewa lama tidak pernah terbaca sebagai masa sewa penghuni baru.
     */

    /* ---------------------------------------------------------------
     | Scope & helper
     * ------------------------------------------------------------- */

    /** Kamar yang benar-benar tersedia: berstatus kosong dan belum di-mapping ke siapa pun. */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_KOSONG)->whereDoesntHave('tenant');
    }

    /** Kamar yang sedang ditempati (terisi) atau sudah di-mapping ke penyewa. */
    public function scopeInTenancy(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', self::STATUS_TERISI)->orWhereHas('tenant');
        });
    }

    public function isKosong(): bool
    {
        return $this->status === self::STATUS_KOSONG;
    }

    public function isTerisi(): bool
    {
        return $this->status === self::STATUS_TERISI;
    }
}
