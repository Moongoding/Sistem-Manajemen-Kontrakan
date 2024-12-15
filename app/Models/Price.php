<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Price extends Model
{
    use HasFactory;
    protected $table = 'prices';

    protected $fillable = ['room_id', 'payment_type', 'amount'];

    // Relasi many-to-one dengan Room
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Relasi one-to-many dengan Transactions
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
