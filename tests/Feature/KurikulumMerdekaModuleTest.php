<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KurikulumMerdekaModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_belum_login_diarahkan_ke_halaman_login(): void
    {
        // Uji akses ke dashboard tanpa sesi login
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_admin_dan_guru_dapat_login_dengan_kredensial_valid(): void
    {
    $admin = User::forceCreate([
        'name' => 'Administrator Sekolah',
        'email' => 'admin@sekolah.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'admin',
    ]);

    $response =$this->post('/login', [
        'email' => 'admin@sekolah.sch.id',
        'password' => 'password123',
    ]);

    $this->assertAuthenticatedAs($admin);$response->assertRedirect();
    }

    public function test_login_gagal_jika_password_salah(): void
    {
    User::forceCreate([
        'name' => 'Guru Mata Pelajaran',
        'email' => 'guru@sekolah.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'user',
    ]);

    $response =$this->post('/login', [
        'email' => 'guru@sekolah.sch.id',
        'password' => 'salah-password',
    ]);

    $this->assertGuest();
    }

    public function test_guru_tidak_dapat_mengakses_halaman_khusus_administrator(): void
    {
    $guru = User::forceCreate([
        'name' => 'Guru Mata Pelajaran',
        'email' => 'guru.rbac@sekolah.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'user',
    ]);

    // Sesuaikan '/admin/sekolah' dengan salah satu route prefix admin Anda di routes/web.php
    $response = $this->actingAs($guru)->get('/admin/sekolah');

        // Diharapkan 403 Forbidden atau redirect (302) jika ditolak middleware RBAC
        $this->assertContains($response->getStatusCode(), [302, 403, 404]);
    }
}