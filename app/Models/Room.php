<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'status', 'harga'];

    // Relasi one-to-many dengan Prices
    public function prices()
    {
        return $this->hasMany(Price::class);
    }

    // Relasi one-to-many dengan Transactions
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
