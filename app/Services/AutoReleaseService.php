<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomReleaseLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Auto-release kamar:
 *
 * Kamar yang masa sewanya sudah lewat jatuh tempo DAN tidak ada pembayaran
 * berstatus "approved" selama 14 hari setelah jatuh tempo akan otomatis
 * dikosongkan dan mapping penyewanya dilepas.
 *
 * Dengan demikian kamar baru dilepas pada H+15 setelah jatuh tempo
 * (hari ke-14 masih dihitung sebagai masa tenggang).
 */
class AutoReleaseService
{
    /**
     * Jalankan pemindaian kamar. Mengembalikan daftar log (atau kandidat jika $dryRun).
     *
     * @return Collection<int, RoomReleaseLog>
     */
    public function release(bool $dryRun = false): Collection
    {
        $today = today();
        $released = collect();

        $rooms = Room::query()
            ->inTenancy()
            ->with(['tenant.latestApprovedTransaction'])
            ->orderBy('room_number')
            ->get();

        foreach ($rooms as $room) {
            /** @var Room $room */
            $tenant = $room->tenant;
            $transaction = $tenant?->latestApprovedTransaction;

            if (! $tenant || ! $transaction) {
                continue;
            }

            $due = $transaction->period_end_date->copy()->startOfDay();
            $graceEnds = $due->copy()->addDays(TenancyService::GRACE_PERIOD_DAYS);

            // Masih dalam masa tenggang (atau belum jatuh tempo) -> belum dilepas.
            if ($today->lte($graceEnds)) {
                continue;
            }

            $daysOverdue = (int) $due->diffInDays($today);

            $logData = [
                'room_id' => $room->id,
                'user_id' => $tenant->id,
                'transaction_id' => $transaction->id,
                'room_number' => $room->room_number,
                'tenant_name' => $tenant->name,
                'due_date' => $due->toDateString(),
                'days_overdue' => $daysOverdue,
                'reason' => sprintf(
                    'Masa sewa berakhir %s dan tidak ada pembayaran yang disetujui dalam masa tenggang %d hari (jatuh tempo terlewati %d hari).',
                    $due->translatedFormat('d F Y'),
                    TenancyService::GRACE_PERIOD_DAYS,
                    $daysOverdue
                ),
                'released_at' => now(),
            ];

            if ($dryRun) {
                $released->push(new RoomReleaseLog($logData));

                continue;
            }

            $log = DB::transaction(function () use ($room, $tenant, $logData) {
                /** @var RoomReleaseLog $log */
                $log = RoomReleaseLog::create($logData);

                $tenant->update(['room_id' => null]);
                $room->update(['status' => Room::STATUS_KOSONG]);

                return $log;
            });

            Log::info('[rooms:auto-release] Kamar dilepas otomatis.', [
                'room' => $room->room_number,
                'tenant' => $tenant->name,
                'tenant_id' => $tenant->id,
                'due_date' => $due->toDateString(),
                'days_overdue' => $daysOverdue,
                'log_id' => $log->id,
            ]);

            $released->push($log);
        }

        return $released;
    }
}
