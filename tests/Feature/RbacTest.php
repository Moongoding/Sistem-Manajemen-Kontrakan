<?php

namespace Tests\Feature;

use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomPrice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_penyewa_tidak_boleh_mengakses_semua_halaman_pemilik(): void
    {
        $tenant = User::factory()->penyewa()->create();
        $room = Room::factory()->create();
        $period = RentalPeriod::factory()->create();
        $price = RoomPrice::factory()->create(['room_id' => $room->id, 'rental_period_id' => $period->id]);
        $transaction = Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($tenant);

        // Halaman (GET)
        $this->get('/pemilik/dashboard')->assertForbidden();
        $this->get('/pemilik/transaksi')->assertForbidden();
        $this->get('/pemilik/jatuh-tempo')->assertForbidden();
        $this->get('/pemilik/periode-sewa')->assertForbidden();
        $this->get('/pemilik/kamar')->assertForbidden();
        $this->get('/pemilik/harga')->assertForbidden();
        $this->get('/pemilik/mapping')->assertForbidden();
        $this->get('/pemilik/log-auto-release')->assertForbidden();
        $this->get("/pemilik/transaksi/{$transaction->id}/bukti")->assertForbidden();

        // Aksi (POST/PUT/DELETE)
        $this->post('/pemilik/transaksi/'.$transaction->id.'/approve')->assertForbidden();
        $this->post('/pemilik/transaksi/'.$transaction->id.'/reject', ['rejection_reason' => 'Alasan palsu dari penyewa'])->assertForbidden();
        $this->post('/pemilik/periode-sewa', ['name' => '2 Bulan', 'duration_months' => 2, 'is_active' => true])->assertForbidden();
        $this->post('/pemilik/kamar', ['room_number' => 'Z-99'])->assertForbidden();
        $this->post('/pemilik/harga', ['room_id' => $room->id, 'rental_period_id' => $period->id, 'price' => 1])->assertForbidden();
        $this->post('/pemilik/mapping', ['user_id' => $tenant->id, 'room_id' => $room->id])->assertForbidden();

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->fresh()->status);
        $this->assertDatabaseMissing('rooms', ['room_number' => 'Z-99']);
        $this->assertDatabaseMissing('rental_periods', ['duration_months' => 2]);
    }

    public function test_pemilik_tidak_boleh_mengakses_halaman_penyewa(): void
    {
        $owner = User::factory()->pemilik()->create();
        $transaction = Transaction::factory()->create();

        $this->actingAs($owner);

        $this->get('/penyewa/dashboard')->assertForbidden();
        $this->get('/penyewa/transaksi')->assertForbidden();
        $this->post('/penyewa/transaksi', [])->assertForbidden();
        $this->get("/penyewa/transaksi/{$transaction->id}/bukti")->assertForbidden();
    }

    public function test_halaman_pemilik_dapat_diakses_pemilik(): void
    {
        $owner = User::factory()->pemilik()->create();

        $this->actingAs($owner);

        $this->get('/pemilik/dashboard')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/Dashboard'));
        $this->get('/pemilik/transaksi')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/Transaksi'));
        $this->get('/pemilik/jatuh-tempo')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/JatuhTempo'));
        $this->get('/pemilik/periode-sewa')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/PeriodeSewa'));
        $this->get('/pemilik/kamar')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/Kamar'));
        $this->get('/pemilik/harga')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/Harga'));
        $this->get('/pemilik/mapping')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/Mapping'));
        $this->get('/pemilik/log-auto-release')->assertOk()->assertInertia(fn ($page) => $page->component('Pemilik/LogAutoRelease'));
    }

    public function test_halaman_penyewa_dapat_diakses_penyewa(): void
    {
        $tenant = User::factory()->penyewa()->create();

        $this->actingAs($tenant);

        $this->get('/penyewa/dashboard')->assertOk()->assertInertia(fn ($page) => $page->component('Penyewa/Dashboard'));
        $this->get('/penyewa/transaksi')->assertOk()->assertInertia(fn ($page) => $page->component('Penyewa/Transaksi'));
    }

    public function test_halaman_error_role_menampilkan_komponen_error_dengan_status_403(): void
    {
        $tenant = User::factory()->penyewa()->create();

        // Request tanpa header Inertia -> dirender sebagai halaman Error Inertia.
        $this->actingAs($tenant)
            ->get('/pemilik/dashboard')
            ->assertForbidden()
            ->assertInertia(fn ($page) => $page->component('Error')->where('status', 403));
    }

    public function test_prop_badge_pemilik_hanya_berisi_angka_yang_sesuai(): void
    {
        $owner = User::factory()->pemilik()->create();
        $roomDue = Room::factory()->terisi()->create();
        $roomOverdue = Room::factory()->terisi()->create();
        $roomSafe = Room::factory()->terisi()->create();

        $tenantDue = User::factory()->penyewa()->create(['room_id' => $roomDue->id]);
        $tenantOverdue = User::factory()->penyewa()->create(['room_id' => $roomOverdue->id]);
        $tenantSafe = User::factory()->penyewa()->create(['room_id' => $roomSafe->id]);

        $period = RentalPeriod::factory()->create();

        Transaction::factory()->approved($owner)->endingIn(5)->create(['user_id' => $tenantDue->id, 'room_id' => $roomDue->id, 'rental_period_id' => $period->id]);
        Transaction::factory()->approved($owner)->endingIn(-3)->create(['user_id' => $tenantOverdue->id, 'room_id' => $roomOverdue->id, 'rental_period_id' => $period->id]);
        Transaction::factory()->approved($owner)->endingIn(20)->create(['user_id' => $tenantSafe->id, 'room_id' => $roomSafe->id, 'rental_period_id' => $period->id]);
        Transaction::factory()->create(['user_id' => $tenantSafe->id, 'room_id' => $roomSafe->id, 'rental_period_id' => $period->id]);

        $this->actingAs($owner)
            ->get('/pemilik/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('badges.pending', 1)
                ->where('badges.due', 1)
                ->where('badges.overdue', 1));
    }
}
