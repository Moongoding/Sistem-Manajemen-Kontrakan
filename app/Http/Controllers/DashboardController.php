<?php

namespace App\Http\Controllers;

use App\Models\Price;
use App\Models\User;
use App\Models\Room;
use App\Models\Transaction;

class DashboardController extends Controller
{
    public function index()
    {
        // Ambil data dari semua tabel
        $users = User::all();
        $rooms = Room::all();
        // $kris = Price::all();
        $transactions = Transaction::with(['user', 'room'])->get();
        return view('dashboard', compact('users', 'rooms', 'transactions'));
    }
}
