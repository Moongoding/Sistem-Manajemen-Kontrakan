<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'phone', 'password', 'email'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // Relasi one-to-many dengan Transactions
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // Relasi one-to-many dengan Notifications
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
