<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PreDeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_ekstensi_php_wajib_untuk_supabase_excel_dan_pdf_aktif(): void
    {
        $requiredExtensions = [
            'pdo',
            'mbstring',
            'xml',
            'ctype',
            'json',
            'bcmath',
            'fileinfo',
            'gd',
            'zip',
        ];

        foreach ($requiredExtensions as $ext) {
            $this->assertTrue(
                extension_loaded($ext),
                "Ekstensi PHP '{$ext}' belum aktif. Aktifkan di php.ini sebelum lanjut."
            );
        }
    }

    public function test_package_dompdf_dan_maatwebsite_excel_terinstal(): void
    {
        $this->assertTrue(
            class_exists(\Barryvdh\DomPDF\Facade\Pdf::class),
            'Package barryvdh/laravel-dompdf belum terpasang dengan benar.'
        );

        $this->assertTrue(
            class_exists(\Maatwebsite\Excel\Facades\Excel::class),
            'Package maatwebsite/excel belum terpasang dengan benar.'
        );
    }

    public function test_file_penting_vercel_dan_keamanan_gitignore_tersedia(): void
    {
        $this->assertFileExists(base_path('api/index.php'), 'Entry point api/index.php untuk Vercel tidak ditemukan.');
        $this->assertFileExists(base_path('vercel.json'), 'Konfigurasi vercel.json tidak ditemukan.');
        $this->assertFileExists(base_path('.gitignore'), 'File .gitignore tidak ditemukan.');

        $gitignore = file_get_contents(base_path('.gitignore'));
        $this->assertStringContainsString('.env', $gitignore, 'File .env wajib tercantum di .gitignore agar kredensial Supabase aman!');
    }

    public function test_halaman_utama_atau_login_dapat_diakses_tanpa_server_error(): void
    {
        $response = $this->get('/');

        // Bisa 200 (landing/login) atau 302 (redirect ke /login)
        $this->assertContains($response->getStatusCode(), [200, 302]);
    }

    public function test_seluruh_migrasi_database_berhasil_dijalankan(): void
    {
        // Memastikan tabel inti Laravel & sessions/cache untuk driver stateless terbentuk
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('cache'));
    }
}
