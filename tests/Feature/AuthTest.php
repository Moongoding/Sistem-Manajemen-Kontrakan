<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login_saat_mengakses_halaman_terproteksi(): void
    {
        $this->get('/pemilik/dashboard')->assertRedirect('/login');
        $this->get('/penyewa/dashboard')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/profil')->assertRedirect('/login');
    }

    public function test_halaman_publik_dapat_diakses_tamu(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Welcome'));
        $this->get('/login')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Auth/Login')
            ->has('demoAccounts', 2));
        $this->get('/register')->assertOk()->assertInertia(fn ($page) => $page->component('Auth/Register'));
    }

    public function test_pemilik_dapat_login_dan_diarahkan_ke_dashboard_pemilik(): void
    {
        $owner = User::factory()->pemilik()->create([
            'email' => 'pemilik@example.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'pemilik@example.test',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($owner);

        $this->get('/dashboard')->assertRedirect('/pemilik/dashboard');
        $this->get('/pemilik/dashboard')->assertOk();
    }

    public function test_penyewa_dapat_login_dan_diarahkan_ke_dashboard_penyewa(): void
    {
        $tenant = User::factory()->penyewa()->create([
            'email' => 'penyewa@example.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->post('/login', [
            'email' => 'penyewa@example.test',
            'password' => 'rahasia123',
            'remember' => true,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($tenant);
        $this->get('/dashboard')->assertRedirect('/penyewa/dashboard');
        $this->get('/penyewa/dashboard')->assertOk();
    }

    public function test_login_dengan_kata_sandi_salah_ditolak(): void
    {
        User::factory()->penyewa()->create([
            'email' => 'penyewa@example.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'penyewa@example.test',
            'password' => 'kata-sandi-salah',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_memerlukan_email_dan_kata_sandi(): void
    {
        $this->from('/login')->post('/login', [])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_pengguna_yang_sudah_login_dialihkan_dari_halaman_login(): void
    {
        $tenant = User::factory()->penyewa()->create();

        $this->actingAs($tenant)->get('/login')->assertRedirect('/dashboard');
        $this->actingAs($tenant)->get('/register')->assertRedirect('/dashboard');
    }

    public function test_registrasi_membuat_akun_penyewa_dan_langsung_login(): void
    {
        $response = $this->post('/register', [
            'name' => 'Bayu Nugroho',
            'email' => 'bayu@example.test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            // Upaya pengguna mendaftar sebagai pemilik harus diabaikan.
            'role' => User::ROLE_PEMILIK,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'bayu@example.test')->firstOrFail();
        $this->assertSame('Bayu Nugroho', $user->name);
        $this->assertSame('081234567890', $user->phone);
        $this->assertSame(User::ROLE_PENYEWA, $user->role);
        $this->assertNull($user->room_id);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->get('/dashboard')->assertRedirect('/penyewa/dashboard');
    }

    public function test_registrasi_validasi_email_unik_dan_konfirmasi_kata_sandi(): void
    {
        User::factory()->penyewa()->create(['email' => 'sudah@example.test']);

        $this->from('/register')->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'sudah@example.test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'berbeda123',
        ])->assertRedirect('/register')->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registrasi_validasi_format_telepon(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.test',
            'phone' => 'bukan-nomor',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/register')->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $tenant = User::factory()->penyewa()->create();

        $this->actingAs($tenant)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/penyewa/dashboard')->assertRedirect('/login');
    }

    public function test_pengguna_dapat_memperbarui_profil_dan_kata_sandi(): void
    {
        $tenant = User::factory()->penyewa()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.test',
            'phone' => '0811111111',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->actingAs($tenant)->get('/profil')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Profil')
            ->where('profile.email', 'lama@example.test'));

        $this->actingAs($tenant)->put('/profil', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'phone' => '0822222222',
        ])->assertRedirect()->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('Nama Baru', $tenant->name);
        $this->assertSame('baru@example.test', $tenant->email);
        $this->assertSame('0822222222', $tenant->phone);

        // Kata sandi saat ini salah -> ditolak.
        $this->actingAs($tenant)->from('/profil')->put('/profil/password', [
            'current_password' => 'salah-sekali',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect('/profil')->assertSessionHasErrors('current_password');

        // Kata sandi saat ini benar -> berhasil.
        $this->actingAs($tenant)->put('/profil/password', [
            'current_password' => 'rahasia123',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandibaru123', $tenant->fresh()->password));
    }
}
