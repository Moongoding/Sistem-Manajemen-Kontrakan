<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'message', 'sent_via'];

    // Relasi many-to-one dengan User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
