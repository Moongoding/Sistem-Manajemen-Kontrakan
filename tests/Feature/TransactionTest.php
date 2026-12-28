<?php

namespace Tests\Feature;

use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomPrice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->owner = User::factory()->pemilik()->create();
    }

    /**
     * @return array{0: User, 1: Room, 2: RentalPeriod}
     */
    private function tenantWithRoom(array $roomAttributes = [], int $price = 750000, array $periodAttributes = []): array
    {
        $room = Room::factory()->create($roomAttributes);

        // Periode default (1 bulan) dipakai bersama agar tidak melanggar unique duration_months.
        $period = $periodAttributes === []
            ? (RentalPeriod::query()->where('duration_months', 1)->first()
                ?? RentalPeriod::factory()->create(['name' => '1 Bulan', 'duration_months' => 1, 'is_active' => true]))
            : RentalPeriod::factory()->create(array_merge([
                'name' => '1 Bulan',
                'duration_months' => 1,
                'is_active' => true,
            ], $periodAttributes));

        RoomPrice::factory()->create([
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'price' => $price,
        ]);

        $tenant = User::factory()->penyewa()->create(['room_id' => $room->id]);

        return [$tenant, $room, $period];
    }

    /* =====================================================================
     | Pengajuan pembayaran oleh penyewa
     * =================================================================== */

    public function test_penyewa_dapat_mengirim_pembayaran_dengan_bukti_png(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();

        $file = UploadedFile::fake()->image('bukti-transfer.png', 600, 800);

        $response = $this->actingAs($tenant)->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => $file,
        ]);

        $response->assertRedirect('/penyewa/transaksi')->assertSessionHas('success');

        $transaction = Transaction::query()->sole();

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status);
        $this->assertSame($tenant->id, $transaction->user_id);
        $this->assertSame($room->id, $transaction->room_id);
        $this->assertSame($period->id, $transaction->rental_period_id);
        $this->assertEquals(750000, (float) $transaction->amount);
        $this->assertStringStartsWith('INV-'.now()->format('Ymd').'-', $transaction->invoice_number);
        $this->assertStringStartsWith('payment-proofs/', $transaction->payment_proof_path);
        $this->assertStringEndsWith('.png', $transaction->payment_proof_path);
        Storage::disk('public')->assertExists($transaction->payment_proof_path);

        // Tanpa riwayat approved: masa sewa dimulai hari ini.
        $this->assertSame(today()->toDateString(), $transaction->period_start_date->toDateString());
        $this->assertSame(today()->addMonthNoOverflow()->subDay()->toDateString(), $transaction->period_end_date->toDateString());
    }

    public function test_penyewa_dapat_mengirim_pembayaran_dengan_bukti_pdf(): void
    {
        [$tenant, , $period] = $this->tenantWithRoom();

        $file = UploadedFile::fake()->create('bukti-transfer.pdf', 300, 'application/pdf');

        $this->actingAs($tenant)->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => $file,
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHas('success');

        $transaction = Transaction::query()->sole();
        $this->assertStringEndsWith('.pdf', $transaction->payment_proof_path);
        Storage::disk('public')->assertExists($transaction->payment_proof_path);
    }

    public function test_masa_sewa_perpanjangan_dihitung_dari_jatuh_tempo_transaksi_approved_terakhir(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom(['status' => Room::STATUS_TERISI]);

        $currentEnd = today()->addDays(10);
        Transaction::factory()->approved($this->owner)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'period_start_date' => $currentEnd->copy()->subMonthNoOverflow()->addDay()->toDateString(),
            'period_end_date' => $currentEnd->toDateString(),
        ]);

        $this->actingAs($tenant)->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertSessionHas('success');

        $pending = Transaction::query()->pending()->sole();

        $this->assertSame($currentEnd->copy()->addDay()->toDateString(), $pending->period_start_date->toDateString());
        $this->assertSame(
            $currentEnd->copy()->addDay()->addMonthNoOverflow()->subDay()->toDateString(),
            $pending->period_end_date->toDateString()
        );
    }

    public function test_file_dengan_format_tidak_didukung_ditolak(): void
    {
        [$tenant, , $period] = $this->tenantWithRoom();

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHasErrors('payment_proof');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_file_lebih_dari_2mb_ditolak(): void
    {
        [$tenant, , $period] = $this->tenantWithRoom();

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => UploadedFile::fake()->create('bukti-besar.png', 2100, 'image/png'),
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHasErrors('payment_proof');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_bukti_pembayaran_wajib_diunggah(): void
    {
        [$tenant, , $period] = $this->tenantWithRoom();

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHasErrors('payment_proof');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_penyewa_tanpa_kamar_tidak_dapat_mengirim_pembayaran(): void
    {
        $period = RentalPeriod::factory()->create();
        $tenant = User::factory()->penyewa()->create(['room_id' => null]);

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHas('error');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_penyewa_tidak_dapat_mengirim_pengajuan_baru_saat_masih_ada_yang_pending(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();

        Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHas('error');

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_pengajuan_ditolak_jika_harga_kamar_untuk_periode_tersebut_belum_ada(): void
    {
        [$tenant, $room] = $this->tenantWithRoom();

        $otherPeriod = RentalPeriod::factory()->months(3)->create();

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $otherPeriod->id,
            'payment_proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHas('error');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_pengajuan_ditolak_jika_periode_sewa_nonaktif(): void
    {
        [$tenant, , $period] = $this->tenantWithRoom(['status' => Room::STATUS_TERISI], 750000, ['is_active' => false]);

        $this->actingAs($tenant)->from('/penyewa/transaksi')->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect('/penyewa/transaksi')->assertSessionHas('error');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_harga_diambil_dari_tabel_room_prices_bukan_dari_input_penyewa(): void
    {
        [$tenant, , $period] = $this->tenantWithRoom(['status' => Room::STATUS_TERISI], 1250000);

        $this->actingAs($tenant)->post('/penyewa/transaksi', [
            'rental_period_id' => $period->id,
            'payment_proof' => UploadedFile::fake()->image('bukti.png'),
            'amount' => 1, // diabaikan
            'price' => 1, // diabaikan
        ])->assertSessionHas('success');

        $this->assertEquals(1250000, (float) Transaction::query()->sole()->amount);
    }

    public function test_halaman_transaksi_penyewa_menampilkan_harga_per_periode_dan_status_pending(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom(['status' => Room::STATUS_TERISI], 900000);
        $otherPeriod = RentalPeriod::factory()->months(3)->create();

        $this->actingAs($tenant)->get('/penyewa/transaksi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Penyewa/Transaksi')
                ->where('room.room_number', $room->room_number)
                ->where('canSubmit', true)
                ->has('periods', 2)
                ->where('periods.0.id', $period->id)
                ->where('periods.0.price', 900000)
                ->where('periods.1.id', $otherPeriod->id)
                ->where('periods.1.price', null));

        Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($tenant)->get('/penyewa/transaksi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canSubmit', false)
                ->where('pendingTransaction.status', Transaction::STATUS_PENDING)
                ->where('transactions.meta.total', 1));
    }

    /* =====================================================================
     | Verifikasi oleh pemilik
     * =================================================================== */

    public function test_pemilik_menyetujui_pembayaran_kamar_menjadi_terisi_dan_jatuh_tempo_diperbarui(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();

        $existingEnd = today()->addDays(5);
        Transaction::factory()->approved($this->owner)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'period_start_date' => $existingEnd->copy()->subMonthNoOverflow()->addDay()->toDateString(),
            'period_end_date' => $existingEnd->toDateString(),
        ]);

        $pending = Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'amount' => 750000,
        ]);

        $this->actingAs($this->owner)
            ->from('/pemilik/transaksi')
            ->post("/pemilik/transaksi/{$pending->id}/approve")
            ->assertRedirect('/pemilik/transaksi')
            ->assertSessionHas('success');

        $pending->refresh();

        $this->assertSame(Transaction::STATUS_APPROVED, $pending->status);
        $this->assertSame($this->owner->id, $pending->verified_by);
        $this->assertNotNull($pending->verified_at);
        $this->assertNull($pending->rejection_reason);

        // Perpanjangan dimulai sehari setelah jatuh tempo sebelumnya.
        $this->assertSame($existingEnd->copy()->addDay()->toDateString(), $pending->period_start_date->toDateString());
        $this->assertSame(
            $existingEnd->copy()->addDay()->addMonthNoOverflow()->subDay()->toDateString(),
            $pending->period_end_date->toDateString()
        );

        $room->refresh();
        $this->assertSame(Room::STATUS_TERISI, $room->status);
    }

    public function test_persamaan_periode_saat_disetujui_dihitung_ulang_dari_tanggal_persetujuan(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();

        // Masa sewa sebelumnya sudah lewat 3 hari -> periode baru mulai hari ini.
        Transaction::factory()->approved($this->owner)->endingIn(-3)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        // Tanggal pada transaksi pending sengaja dibuat tidak akurat (mis. dihitung saat pengajuan).
        $pending = Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'period_start_date' => today()->subDays(4)->toDateString(),
            'period_end_date' => today()->addDays(20)->toDateString(),
        ]);

        $this->actingAs($this->owner)->post("/pemilik/transaksi/{$pending->id}/approve")->assertSessionHas('success');

        $pending->refresh();
        $this->assertSame(today()->toDateString(), $pending->period_start_date->toDateString());
        $this->assertSame(today()->addMonthNoOverflow()->subDay()->toDateString(), $pending->period_end_date->toDateString());
    }

    public function test_pembayaran_tidak_dapat_disetujui_jika_penyewa_sudah_tidak_ter_mapping(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();

        $pending = Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $tenant->update(['room_id' => null]);

        $this->actingAs($this->owner)
            ->from('/pemilik/transaksi')
            ->post("/pemilik/transaksi/{$pending->id}/approve")
            ->assertRedirect('/pemilik/transaksi')
            ->assertSessionHas('error');

        $this->assertSame(Transaction::STATUS_PENDING, $pending->fresh()->status);
        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
    }

    public function test_transaksi_yang_sudah_diproses_tidak_dapat_disetujui_ulang(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();
        $approved = Transaction::factory()->approved($this->owner)->endingIn(10)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($this->owner)
            ->from('/pemilik/transaksi')
            ->post("/pemilik/transaksi/{$approved->id}/approve")
            ->assertSessionHas('error');

        $this->assertSame($approved->period_end_date->toDateString(), $approved->fresh()->period_end_date->toDateString());
    }

    public function test_pemilik_menolak_pembayaran_dengan_alasan(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();
        $pending = Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($this->owner)
            ->from('/pemilik/transaksi')
            ->post("/pemilik/transaksi/{$pending->id}/reject", [
                'rejection_reason' => '  Nominal transfer kurang Rp50.000 dari harga sewa.  ',
            ])
            ->assertRedirect('/pemilik/transaksi')
            ->assertSessionHas('success');

        $pending->refresh();
        $this->assertSame(Transaction::STATUS_REJECTED, $pending->status);
        $this->assertSame('Nominal transfer kurang Rp50.000 dari harga sewa.', $pending->rejection_reason);
        $this->assertSame($this->owner->id, $pending->verified_by);
        $this->assertNotNull($pending->verified_at);
        $this->assertSame(Room::STATUS_KOSONG, $room->fresh()->status);
    }

    public function test_alasan_penolakan_wajib_diisi_dan_minimal_5_karakter(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();
        $pending = Transaction::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($this->owner)->from('/pemilik/transaksi')
            ->post("/pemilik/transaksi/{$pending->id}/reject", ['rejection_reason' => ''])
            ->assertRedirect('/pemilik/transaksi')
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($this->owner)->from('/pemilik/transaksi')
            ->post("/pemilik/transaksi/{$pending->id}/reject", ['rejection_reason' => 'abc'])
            ->assertRedirect('/pemilik/transaksi')
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(Transaction::STATUS_PENDING, $pending->fresh()->status);
        $this->assertNull($pending->fresh()->rejection_reason);
    }

    public function test_transaksi_yang_sudah_diproses_tidak_dapat_ditolak(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();
        $approved = Transaction::factory()->approved($this->owner)->endingIn(10)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($this->owner)->from('/pemilik/transaksi')
            ->post("/pemilik/transaksi/{$approved->id}/reject", ['rejection_reason' => 'Alasan apa pun yang cukup panjang'])
            ->assertSessionHas('error');

        $this->assertSame(Transaction::STATUS_APPROVED, $approved->fresh()->status);
    }

    public function test_penyewa_dapat_melihat_alasan_penolakan_di_riwayat_transaksi(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();
        $reason = 'Nominal transfer tidak sesuai dengan harga sewa periode yang dipilih.';

        Transaction::factory()->rejected($reason)->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($tenant)->get('/penyewa/transaksi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('transactions.meta.total', 1)
                ->where('transactions.data.0.status', Transaction::STATUS_REJECTED)
                ->where('transactions.data.0.rejection_reason', $reason)
                ->where('canSubmit', true));
    }

    public function test_halaman_transaksi_pemilik_dapat_difilter_berdasarkan_status_dan_kata_kunci(): void
    {
        [$tenant, $room, $period] = $this->tenantWithRoom();

        $pending = Transaction::factory()->create([
            'invoice_number' => 'INV-PENDING-001',
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);
        Transaction::factory()->approved($this->owner)->create([
            'invoice_number' => 'INV-APPROVED-002',
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
        ]);

        $this->actingAs($this->owner)->get('/pemilik/transaksi?status=pending')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.status', 'pending')
                ->where('counts.pending', 1)
                ->where('counts.approved', 1)
                ->where('counts.all', 2)
                ->has('transactions.data', 1)
                ->where('transactions.data.0.id', $pending->id));

        $this->actingAs($this->owner)->get('/pemilik/transaksi?q=APPROVED-002')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('transactions.data', 1)
                ->where('transactions.data.0.invoice_number', 'INV-APPROVED-002'));

        $this->actingAs($this->owner)->get('/pemilik/transaksi?q='.$room->room_number)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('transactions.data', 2));
    }

    public function test_halaman_jatuh_tempo_mengelompokkan_kamar_berdasarkan_kondisi(): void
    {
        [$tenantDue, $roomDue, $period] = $this->tenantWithRoom(['room_number' => 'D-01', 'status' => Room::STATUS_TERISI]);
        [$tenantLate, $roomLate] = $this->tenantWithRoom(['room_number' => 'D-02', 'status' => Room::STATUS_TERISI]);
        [$tenantCandidate, $roomCandidate] = $this->tenantWithRoom(['room_number' => 'D-03', 'status' => Room::STATUS_TERISI]);
        [$tenantSafe, $roomSafe] = $this->tenantWithRoom(['room_number' => 'D-04', 'status' => Room::STATUS_TERISI]);

        Transaction::factory()->approved($this->owner)->endingIn(5)->create(['user_id' => $tenantDue->id, 'room_id' => $roomDue->id, 'rental_period_id' => $period->id]);
        Transaction::factory()->approved($this->owner)->endingIn(-4)->create(['user_id' => $tenantLate->id, 'room_id' => $roomLate->id, 'rental_period_id' => $period->id]);
        Transaction::factory()->approved($this->owner)->endingIn(-20)->create(['user_id' => $tenantCandidate->id, 'room_id' => $roomCandidate->id, 'rental_period_id' => $period->id]);
        Transaction::factory()->approved($this->owner)->endingIn(30)->create(['user_id' => $tenantSafe->id, 'room_id' => $roomSafe->id, 'rental_period_id' => $period->id]);

        $this->actingAs($this->owner)->get('/pemilik/jatuh-tempo')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pemilik/JatuhTempo')
                ->has('dueSoon', 1)
                ->where('dueSoon.0.room_number', 'D-01')
                ->where('dueSoon.0.tenancy.due_state', 'jatuh_tempo')
                ->has('overdue', 2)
                // Diurutkan dari jatuh tempo paling lama (paling terlambat) lebih dulu.
                ->where('overdue.0.room_number', 'D-03')
                ->where('overdue.0.tenancy.due_state', 'terlambat')
                ->where('overdue.1.room_number', 'D-02')
                ->has('autoReleaseCandidates', 1)
                ->where('autoReleaseCandidates.0.room_number', 'D-03'));
    }

    /* =====================================================================
     | Akses bukti pembayaran
     * =================================================================== */

    private function transactionWithStoredProof(string $path = 'payment-proofs/bukti.png', string $content = 'isi-bukti'): Transaction
    {
        Storage::disk('public')->put($path, $content);

        return Transaction::factory()->create(['payment_proof_path' => $path]);
    }

    public function test_penyewa_hanya_dapat_melihat_bukti_miliknya_sendiri(): void
    {
        $transaction = $this->transactionWithStoredProof();

        $owner = User::query()->findOrFail($transaction->user_id);
        $otherTenant = User::factory()->penyewa()->create();

        $response = $this->actingAs($owner)->get("/penyewa/transaksi/{$transaction->id}/bukti");
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('isi-bukti', $response->streamedContent());

        $this->actingAs($otherTenant)->get("/penyewa/transaksi/{$transaction->id}/bukti")->assertForbidden();
    }

    public function test_pemilik_dapat_melihat_semua_bukti_pembayaran_termasuk_pdf(): void
    {
        $pdf = $this->transactionWithStoredProof('payment-proofs/bukti.pdf', '%PDF-1.4 isi');

        $response = $this->actingAs($this->owner)->get("/pemilik/transaksi/{$pdf->id}/bukti");
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('%PDF-1.4 isi', $response->streamedContent());
    }

    public function test_bukti_pembayaran_tidak_dapat_diakses_tamu_atau_file_hilang_404(): void
    {
        $transaction = $this->transactionWithStoredProof();

        auth()->logout();
        $this->get("/pemilik/transaksi/{$transaction->id}/bukti")->assertRedirect('/login');
        $this->get("/penyewa/transaksi/{$transaction->id}/bukti")->assertRedirect('/login');

        Storage::disk('public')->delete($transaction->payment_proof_path);
        $this->actingAs($this->owner)->get("/pemilik/transaksi/{$transaction->id}/bukti")->assertNotFound();
    }
}
