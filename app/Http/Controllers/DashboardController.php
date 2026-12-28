<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Pintu masuk setelah login: arahkan sesuai role.
     */
    public function index(Request $request): RedirectResponse
    {
        return $request->user()->isPemilik()
            ? redirect()->route('pemilik.dashboard')
            : redirect()->route('penyewa.dashboard');
    }
}
