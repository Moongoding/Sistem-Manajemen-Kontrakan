<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\RoomReleaseLog;
use App\Services\TenancyService;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseLogController extends Controller
{
    public function index(): Response
    {
        $logs = RoomReleaseLog::query()
            ->latest('released_at')
            ->latest('id')
            ->paginate(10)
            ->through(fn (RoomReleaseLog $log) => [
                'id' => $log->id,
                'room_number' => $log->room_number,
                'tenant_name' => $log->tenant_name,
                'due_date' => $log->due_date->toDateString(),
                'days_overdue' => $log->days_overdue,
                'reason' => $log->reason,
                'released_at' => $log->released_at?->toDateTimeString(),
            ]);

        return Inertia::render('Pemilik/LogAutoRelease', [
            'logs' => $logs,
            'gracePeriodDays' => TenancyService::GRACE_PERIOD_DAYS,
            'releaseThresholdDays' => TenancyService::GRACE_PERIOD_DAYS + 1,
        ]);
    }
}
