<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Penjadwalan Tugas (Laravel Scheduler)
|--------------------------------------------------------------------------
| Jalankan `php artisan schedule:work` (development) atau cron `schedule:run`
| setiap menit (production) agar tugas di bawah ini berjalan otomatis.
*/

// Auto-release kamar: jalan setiap hari. Kamar yang jatuh tempo lebih dari 14 hari
// tanpa pembayaran disetujui akan dikosongkan dan mapping penyewanya dilepas.
Schedule::command('rooms:auto-release')
    ->dailyAt('00:10')
    ->withoutOverlapping()
    ->onOneServer();
