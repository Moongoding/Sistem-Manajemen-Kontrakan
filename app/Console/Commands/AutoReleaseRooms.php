<?php

namespace App\Console\Commands;

use App\Services\AutoReleaseService;
use App\Services\TenancyService;
use Illuminate\Console\Command;

class AutoReleaseRooms extends Command
{
    protected $signature = 'rooms:auto-release
                            {--dry-run : Tampilkan kamar yang akan dilepas tanpa mengubah data}';

    protected $description = 'Lepas otomatis kamar yang jatuh tempo lebih dari 14 hari tanpa pembayaran disetujui';

    public function handle(AutoReleaseService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info(sprintf(
            'Memeriksa kamar dengan jatuh tempo sebelum %s (masa tenggang %d hari)...',
            today()->subDays(TenancyService::GRACE_PERIOD_DAYS + 1)->translatedFormat('d F Y'),
            TenancyService::GRACE_PERIOD_DAYS
        ));

        $released = $service->release($dryRun);

        if ($released->isEmpty()) {
            $this->info('Tidak ada kamar yang memenuhi kriteria auto-release. Semua aman.');

            return self::SUCCESS;
        }

        $this->table(
            ['Kamar', 'Penyewa', 'Jatuh Tempo', 'Terlambat (hari)', 'Status'],
            $released->map(fn ($log) => [
                $log->room_number,
                $log->tenant_name,
                $log->due_date->format('d-m-Y'),
                $log->days_overdue,
                $dryRun ? 'AKAN DILEPAS' : 'DILEPAS',
            ])->all()
        );

        $this->info($dryRun
            ? sprintf('%d kamar akan dilepas (mode dry-run, tidak ada data yang diubah).', $released->count())
            : sprintf('%d kamar berhasil dilepas otomatis dan dicatat di riwayat auto-release.', $released->count()));

        return self::SUCCESS;
    }
}
