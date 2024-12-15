<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'room_id', 'price_id', 'start_date', 'end_date'];

    // Relasi many-to-one dengan User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi many-to-one dengan Room
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Relasi many-to-one dengan Price
    public function price()
    {
        return $this->belongsTo(Price::class);
    }
}
