<?php

namespace Tests\Feature;

use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomPrice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->pemilik()->create();
    }

    /* =====================================================================
     | Master periode sewa
     * =================================================================== */

    public function test_pemilik_dapat_menambah_periode_sewa(): void
    {
        $this->actingAs($this->owner)->post('/pemilik/periode-sewa', [
            'name' => '3 Bulan',
            'duration_months' => 3,
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('rental_periods', [
            'name' => '3 Bulan',
            'duration_months' => 3,
            'is_active' => true,
        ]);
    }

    public function test_durasi_periode_sewa_dibatasi_1_sampai_12_bulan_dan_tidak_boleh_kembar(): void
    {
        RentalPeriod::factory()->months(1)->create();

        $this->actingAs($this->owner)->from('/pemilik/periode-sewa')->post('/pemilik/periode-sewa', [
            'name' => '13 Bulan',
            'duration_months' => 13,
            'is_active' => true,
        ])->assertRedirect('/pemilik/periode-sewa')->assertSessionHasErrors('duration_months');

        $this->actingAs($this->owner)->from('/pemilik/periode-sewa')->post('/pemilik/periode-sewa', [
            'name' => 'Nol Bulan',
            'duration_months' => 0,
            'is_active' => true,
        ])->assertSessionHasErrors('duration_months');

        // Durasi 1 bulan sudah ada -> ditolak.
        $this->actingAs($this->owner)->from('/pemilik/periode-sewa')->post('/pemilik/periode-sewa', [
            'name' => 'Satu Bulan Lagi',
            'duration_months' => 1,
            'is_active' => true,
        ])->assertSessionHasErrors('duration_months');

        $this->actorPeriodCount(1);
    }

    private function actorPeriodCount(int $expected): void
    {
        $this->assertSame($expected, RentalPeriod::query()->count());
    }

    public function test_pemilik_dapat_mengubah_dan_menonaktifkan_periode_sewa(): void
    {
        $period = RentalPeriod::factory()->months(3)->create();

        $this->actingAs($this->owner)->put("/pemilik/periode-sewa/{$period->id}", [
            'name' => '3 Bulan Hemat',
            'duration_months' => 3,
            'is_active' => false,
        ])->assertSessionHas('success');

        $period->refresh();
        $this->assertSame('3 Bulan Hemat', $period->name);
        $this->assertFalse($period->is_active);
    }

    public function test_periode_sewa_yang_dipakai_harga_atau_transaksi_tidak_dapat_dihapus(): void
    {
        $period = RentalPeriod::factory()->months(1)->create();

        // Belum dipakai -> boleh dihapus.
        $unused = RentalPeriod::factory()->months(6)->create();
        $this->actingAs($this->owner)->delete("/pemilik/periode-sewa/{$unused->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('rental_periods', ['id' => $unused->id]);

        // Dipakai harga -> ditolak.
        RoomPrice::factory()->create(['rental_period_id' => $period->id]);
        $this->actingAs($this->owner)->delete("/pemilik/periode-sewa/{$period->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('rental_periods', ['id' => $period->id]);
    }

    /* =====================================================================
     | Master kamar
     * =================================================================== */

    public function test_kamar_baru_selalu_berstatus_kosong(): void
    {
        $this->actingAs($this->owner)->post('/pemilik/kamar', [
            'room_number' => 'C-01',
            'floor' => '3',
            'description' => 'Kamar baru di lantai 3.',
            'facilities' => 'Kasur, Lemari, AC, Kasur',
        ])->assertRedirect()->assertSessionHas('success');

        $room = Room::query()->where('room_number', 'C-01')->firstOrFail();
        $this->assertSame(Room::STATUS_KOSONG, $room->status);
        $this->assertSame('3', $room->floor);
        $this->assertSame(['Kasur', 'Lemari', 'AC'], $room->facilities);
    }

    public function test_nomor_kamar_tidak_boleh_kembar_dan_status_terisi_ditolak_saat_menambah(): void
    {
        Room::factory()->create(['room_number' => 'C-02']);

        $this->actingAs($this->owner)->from('/pemilik/kamar')->post('/pemilik/kamar', [
            'room_number' => 'C-02',
        ])->assertSessionHasErrors('room_number');

        $this->actingAs($this->owner)->from('/pemilik/kamar')->post('/pemilik/kamar', [
            'room_number' => 'C-03',
            'status' => Room::STATUS_TERISI,
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseMissing('rooms', ['room_number' => 'C-03']);
        $this->assertSame(1, Room::query()->count());
    }

    public function test_status_terisi_manual_ditolak_jika_belum_ada_penyewa_dan_pembayaran_disetujui(): void
    {
        $room = Room::factory()->create(['room_number' => 'C-04']);

        // Belum ada penyewa.
        $this->actingAs($this->owner)->from('/pemilik/kamar')->put("/pemilik/kamar/{$room->id}", [
            'room_number' => 'C-04',
            'status' => Room::STATUS_TERISI,
        ])->assertRedirect('/pemilik/kamar')->assertSessionHas('error');
        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);

        // Sudah ada penyewa tapi belum ada pembayaran disetujui.
        $tenant = User::factory()->penyewa()->create(['room_id' => $room->id]);
        $this->actingAs($this->owner)->from('/pemilik/kamar')->put("/pemilik/kamar/{$room->id}", [
            'room_number' => 'C-04',
            'status' => Room::STATUS_TERISI,
        ])->assertSessionHas('error');
        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);

        // Ada pembayaran yang disetujui untuk penyewa tersebut -> boleh terisi.
        Transaction::factory()->approved($this->owner)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => RentalPeriod::factory()->create()->id,
        ]);

        $this->actingAs($this->owner)->from('/pemilik/kamar')->put("/pemilik/kamar/{$room->id}", [
            'room_number' => 'C-04',
            'floor' => '1',
            'status' => Room::STATUS_TERISI,
        ])->assertSessionHas('success');
        $this->assertSame(Room::STATUS_TERISI, $room->fresh()->status);
    }

    public function test_mengubah_status_kamar_menjadi_kosong_melepas_mapping_penyewa(): void
    {
        $room = Room::factory()->terisi()->create(['room_number' => 'C-05']);
        $tenant = User::factory()->penyewa()->create(['room_id' => $room->id]);

        $this->actingAs($this->owner)->put("/pemilik/kamar/{$room->id}", [
            'room_number' => 'C-05',
            'status' => Room::STATUS_KOSONG,
        ])->assertSessionHas('success');

        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
        $this->assertNull($tenant->fresh()->room_id);
    }

    public function test_kamar_tidak_dapat_dihapus_jika_masih_ter_mapping_atau_punya_riwayat_transaksi(): void
    {
        // Masih ter-mapping.
        $mapped = Room::factory()->create(['room_number' => 'C-06']);
        User::factory()->penyewa()->create(['room_id' => $mapped->id]);

        $this->actingAs($this->owner)->from('/pemilik/kamar')
            ->delete("/pemilik/kamar/{$mapped->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('rooms', ['id' => $mapped->id]);

        // Punya riwayat transaksi walau sudah tidak ditempati.
        $withHistory = Room::factory()->create(['room_number' => 'C-07']);
        Transaction::factory()->create([
            'room_id' => $withHistory->id,
            'rental_period_id' => RentalPeriod::factory()->create()->id,
        ]);

        $this->actingAs($this->owner)->from('/pemilik/kamar')
            ->delete("/pemilik/kamar/{$withHistory->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('rooms', ['id' => $withHistory->id]);

        // Kamar bebas -> boleh dihapus.
        $free = Room::factory()->create(['room_number' => 'C-08']);
        $this->actingAs($this->owner)->from('/pemilik/kamar')
            ->delete("/pemilik/kamar/{$free->id}")
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('rooms', ['id' => $free->id]);
    }

    /* =====================================================================
     | Master harga (kamar x periode)
     * =================================================================== */

    public function test_pemilik_dapat_menambah_mengubah_dan_menghapus_harga(): void
    {
        $room = Room::factory()->create();
        $period = RentalPeriod::factory()->create();

        // Tambah
        $this->actingAs($this->owner)->post('/pemilik/harga', [
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'price' => 750000,
        ])->assertSessionHas('success');

        $price = RoomPrice::query()->sole();
        $this->assertEquals(750000, (float) $price->price);

        // Kombinasi kembar ditolak
        $this->actingAs($this->owner)->from('/pemilik/harga')->post('/pemilik/harga', [
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'price' => 800000,
        ])->assertSessionHasErrors('room_id');
        $this->assertSame(1, RoomPrice::query()->count());

        // Ubah nominal
        $this->actingAs($this->owner)->put("/pemilik/harga/{$price->id}", [
            'price' => 825000,
        ])->assertSessionHas('success');
        $this->assertEquals(825000, (float) $price->fresh()->price);

        // Hapus
        $this->actingAs($this->owner)->delete("/pemilik/harga/{$price->id}")->assertSessionHas('success');
        $this->assertDatabaseCount('room_prices', 0);
    }

    public function test_harga_minimal_seribu_rupiah_dan_field_wajib_diisi(): void
    {
        $room = Room::factory()->create();
        $period = RentalPeriod::factory()->create();

        $this->actingAs($this->owner)->from('/pemilik/harga')->post('/pemilik/harga', [
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'price' => 500,
        ])->assertSessionHasErrors('price');

        $this->actingAs($this->owner)->from('/pemilik/harga')->post('/pemilik/harga', [
            'room_id' => $room->id,
            'rental_period_id' => 99999,
            'price' => 500000,
        ])->assertSessionHasErrors('rental_period_id');

        $this->assertDatabaseCount('room_prices', 0);
    }

    /* =====================================================================
     | Mapping penyewa ke kamar
     * =================================================================== */

    public function test_pemilik_dapat_memetakan_penyewa_ke_kamar_kosong(): void
    {
        $room = Room::factory()->create(['room_number' => 'M-01']);
        $tenant = User::factory()->penyewa()->create();

        $this->actingAs($this->owner)->post('/pemilik/mapping', [
            'user_id' => $tenant->id,
            'room_id' => $room->id,
        ])->assertSessionHas('success');

        $this->assertSame($room->id, $tenant->fresh()->room_id);
        // Kamar tetap kosong sampai pembayaran pertama disetujui.
        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
    }

    public function test_mapping_ditolak_jika_kamar_terisi_sudah_ditempati_atau_penyewa_sudah_punya_kamar(): void
    {
        // Kamar terisi.
        $occupied = Room::factory()->terisi()->create(['room_number' => 'M-02']);
        $tenantA = User::factory()->penyewa()->create();
        $this->actingAs($this->owner)->from('/pemilik/mapping')->post('/pemilik/mapping', [
            'user_id' => $tenantA->id,
            'room_id' => $occupied->id,
        ])->assertSessionHas('error');
        $this->assertNull($tenantA->fresh()->room_id);

        // Kamar berstatus kosong tetapi sudah ter-mapping ke penyewa lain.
        $booked = Room::factory()->create(['room_number' => 'M-03']);
        User::factory()->penyewa()->create(['room_id' => $booked->id]);
        $tenantB = User::factory()->penyewa()->create();
        $this->actingAs($this->owner)->from('/pemilik/mapping')->post('/pemilik/mapping', [
            'user_id' => $tenantB->id,
            'room_id' => $booked->id,
        ])->assertSessionHas('error');
        $this->assertNull($tenantB->fresh()->room_id);

        // Penyewa sudah ter-mapping ke kamar lain.
        $free = Room::factory()->create(['room_number' => 'M-04']);
        $this->actingAs($this->owner)->from('/pemilik/mapping')->post('/pemilik/mapping', [
            'user_id' => $booked->tenant->id,
            'room_id' => $free->id,
        ])->assertSessionHas('error');
        $this->assertSame($booked->id, $booked->tenant->fresh()->room_id);
    }

    public function test_mapping_hanya_untuk_akun_berrole_penyewa(): void
    {
        $room = Room::factory()->create();

        $this->actingAs($this->owner)->from('/pemilik/mapping')->post('/pemilik/mapping', [
            'user_id' => $this->owner->id,
            'room_id' => $room->id,
        ])->assertSessionHasErrors('user_id');

        $this->assertNull($this->owner->fresh()->room_id);
    }

    public function test_melepas_mapping_akan_mengosongkan_kamar_yang_terisi(): void
    {
        $room = Room::factory()->terisi()->create(['room_number' => 'M-05']);
        $tenant = User::factory()->penyewa()->create(['room_id' => $room->id]);

        $this->actingAs($this->owner)->delete("/pemilik/mapping/{$tenant->id}")->assertSessionHas('success');

        $this->assertNull($tenant->fresh()->room_id);
        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
    }

    public function test_melepas_mapping_penyewa_yang_belum_punya_kamar_menampilkan_pesan_error(): void
    {
        $tenant = User::factory()->penyewa()->create(['room_id' => null]);

        $this->actingAs($this->owner)->from('/pemilik/mapping')
            ->delete("/pemilik/mapping/{$tenant->id}")
            ->assertSessionHas('error');
    }

    public function test_halaman_mapping_hanya_menawarkan_kamar_kosong_tanpa_penyewa(): void
    {
        $available = Room::factory()->create(['room_number' => 'A-99']);
        $occupied = Room::factory()->terisi()->create(['room_number' => 'B-99']);
        $booked = Room::factory()->create(['room_number' => 'C-99']);
        User::factory()->penyewa()->create(['room_id' => $booked->id]);

        $this->actingAs($this->owner)->get('/pemilik/mapping')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pemilik/Mapping')
                ->has('availableRooms', 1)
                ->where('availableRooms.0.id', $available->id)
                ->has('tenants', 1)
                ->where('tenants.0.room.room_number', 'C-99'));
    }
}
