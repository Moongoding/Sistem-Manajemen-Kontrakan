<?php

namespace Tests\Feature;

use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomReleaseLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoReleaseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private RentalPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        \Illuminate\Support\Facades\Storage::fake('public');

        $this->owner = User::factory()->pemilik()->create();
        $this->period = RentalPeriod::factory()->create();
    }

    /**
     * Buat kamar terisi dengan penyewa dan pembayaran approved yang berakhir
     * pada $dueInDays hari dari hari ini (negatif = sudah lewat).
     *
     * @return array{0: Room, 1: User, 2: Transaction}
     */
    private function occupiedRoom(string $roomNumber, int $dueInDays): array
    {
        $room = Room::factory()->terisi()->create(['room_number' => $roomNumber]);
        $tenant = User::factory()->penyewa()->create(['room_id' => $room->id]);

        $approved = Transaction::factory()->approved($this->owner)->endingIn($dueInDays)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $this->period->id,
        ]);

        return [$room, $tenant, $approved];
    }

    public function test_kamar_terlambat_lebih_dari_14_hari_dilepas_otomatis_dan_dicatat(): void
    {
        [$room, $tenant, $approved] = $this->occupiedRoom('R-01', -20);
        [$roomStill, $tenantStill] = $this->occupiedRoom('R-02', -5);

        $this->artisan('rooms:auto-release')
            ->expectsOutputToContain('R-01')
            ->assertExitCode(0);

        $room->refresh();
        $tenant->refresh();

        $this->assertSame(Room::STATUS_KOSONG, $room->status);
        $this->assertNull($tenant->room_id);

        // Kamar kedua masih dalam masa tenggang -> tidak dilepas.
        $this->assertSame(Room::STATUS_TERISI, $roomStill->fresh()->status);
        $this->assertSame($roomStill->id, $tenantStill->fresh()->room_id);

        $log = RoomReleaseLog::query()->sole();
        $this->assertSame($room->id, $log->room_id);
        $this->assertSame($tenant->id, $log->user_id);
        $this->assertSame($approved->id, $log->transaction_id);
        $this->assertSame('R-01', $log->room_number);
        $this->assertSame($tenant->name, $log->tenant_name);
        $this->assertSame($approved->period_end_date->toDateString(), $log->due_date->toDateString());
        $this->assertSame(20, $log->days_overdue);
        $this->assertStringContainsString('14 hari', $log->reason);
        $this->assertNotNull($log->released_at);
    }

    public function test_batas_masa_tenggang_hari_ke_14_belum_dilepas_dan_hari_ke_15_dilepas(): void
    {
        // H+14: hari terakhir masa tenggang -> masih dipertahankan.
        [$room14, $tenant14] = $this->occupiedRoom('R-14', -14);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->assertSame(Room::STATUS_TERISI, $room14->fresh()->status);
        $this->assertSame($room14->id, $tenant14->fresh()->room_id);
        $this->assertDatabaseCount('room_release_logs', 0);

        // H+15: masa tenggang terlewati -> dilepas.
        [$room15, $tenant15] = $this->occupiedRoom('R-15', -15);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->assertSame(Room::STATUS_KOSONG, $room15->fresh()->status);
        $this->assertNull($tenant15->fresh()->room_id);

        $log = RoomReleaseLog::query()->sole();
        $this->assertSame('R-15', $log->room_number);
        $this->assertSame(15, $log->days_overdue);
    }

    public function test_kamar_dengan_perpanjangan_disetujui_tidak_dilepas(): void
    {
        [$room, $tenant] = $this->occupiedRoom('R-03', -20);

        // Pembayaran perpanjangan sudah disetujui -> masa sewa aktif baru.
        Transaction::factory()->approved($this->owner)->endingIn(25)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $this->period->id,
        ]);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->assertSame(Room::STATUS_TERISI, $room->fresh()->status);
        $this->assertSame($room->id, $tenant->fresh()->room_id);
        $this->assertDatabaseCount('room_release_logs', 0);
    }

    public function test_pembayaran_pending_atau_ditolak_tidak_menghalangi_auto_release(): void
    {
        [$room, $tenant] = $this->occupiedRoom('R-04', -17);

        // Pengajuan perpanjangan yang masih menunggu verifikasi.
        Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $this->period->id,
        ]);

        // Pengajuan lain yang ditolak.
        Transaction::factory()->rejected()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $this->period->id,
        ]);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
        $this->assertNull($tenant->fresh()->room_id);
        $this->assertDatabaseCount('room_release_logs', 1);
    }

    public function test_kamar_dengan_pembayaran_approved_lama_tetapi_penyewa_sudah_tidak_ter_mapping_tidak_diproses(): void
    {
        [$room, $tenant] = $this->occupiedRoom('R-05', -30);

        // Mapping sudah dilepas manual, kamar sudah kosong.
        $tenant->update(['room_id' => null]);
        $room->update(['status' => Room::STATUS_KOSONG]);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
        $this->assertDatabaseCount('room_release_logs', 0);
    }

    public function test_menjalankan_command_dua_kali_tidak_menggandakan_log(): void
    {
        [$room, $tenant] = $this->occupiedRoom('R-06', -25);

        $this->artisan('rooms:auto-release')->assertExitCode(0);
        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
        $this->assertNull($tenant->fresh()->room_id);
        $this->assertDatabaseCount('room_release_logs', 1);
    }

    public function test_mode_dry_run_hanya_menampilkan_kandidat_tanpa_mengubah_data(): void
    {
        [$room, $tenant] = $this->occupiedRoom('R-07', -20);

        $this->artisan('rooms:auto-release', ['--dry-run' => true])
            ->expectsOutputToContain('R-07')
            ->assertExitCode(0);

        $this->assertSame(Room::STATUS_TERISI, $room->fresh()->status);
        $this->assertSame($room->id, $tenant->fresh()->room_id);
        $this->assertDatabaseCount('room_release_logs', 0);
    }

    public function test_tidak_ada_kamar_yang_perlu_dilepas(): void
    {
        $this->occupiedRoom('R-08', 10);
        $this->occupiedRoom('R-09', -2);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->assertDatabaseCount('room_release_logs', 0);
        $this->assertSame(2, Room::query()->where('status', Room::STATUS_TERISI)->count());
    }

    public function test_command_auto_release_terjadwal_harian(): void
    {
        $events = collect(app(Schedule::class)->events());

        $event = $events->first(
            fn ($event) => str_contains((string) $event->command, 'rooms:auto-release')
        );

        $this->assertNotNull($event, 'Command rooms:auto-release tidak ditemukan di scheduler.');
        $this->assertSame('10 0 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertTrue($event->onOneServer);
    }

    public function test_halaman_log_auto_release_menampilkan_riwayat_pelepasan(): void
    {
        [$room, $tenant] = $this->occupiedRoom('R-10', -20);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->actingAs($this->owner)
            ->get('/pemilik/log-auto-release')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pemilik/LogAutoRelease')
                ->where('gracePeriodDays', 14)
                ->where('releaseThresholdDays', 15)
                ->has('logs.data', 1)
                ->where('logs.data.0.room_number', 'R-10')
                ->where('logs.data.0.tenant_name', $tenant->name)
                ->where('logs.data.0.days_overdue', 20));
    }

    public function test_setelah_auto_release_penyewa_tidak_dapat_mengirim_pembayaran_baru(): void
    {
        [$room, $tenant] = $this->occupiedRoom('R-11', -20);

        $this->artisan('rooms:auto-release')->assertExitCode(0);

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $this->period->id,
            'payment_proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.png'),
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('transactions', 1); // hanya transaksi approved lama
    }
}
