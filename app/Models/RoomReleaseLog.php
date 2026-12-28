<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomReleaseLog extends Model
{
    protected $fillable = [
        'room_id',
        'user_id',
        'transaction_id',
        'room_number',
        'tenant_name',
        'due_date',
        'days_overdue',
        'reason',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'released_at' => 'datetime',
            'days_overdue' => 'integer',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
