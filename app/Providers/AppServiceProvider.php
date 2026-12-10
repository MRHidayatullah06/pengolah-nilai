<?php

namespace App\Providers;

use App\Models\AcademicYear;
use App\Models\SchoolSetting;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paksa HTTPS saat di produksi (Vercel)
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Definisi Gate Hak Akses Kurikulum Merdeka
        Gate::define('manage-master', fn (User $user): bool => $user->isAdmin());
        Gate::define('unlock-grades', fn (User $user): bool => $user->isAdmin());

        Gate::define('access-assignment', function (User $user, TeachingAssignment $assignment): bool {
            if ($user->isAdmin()) {
                return true;
            }

            return (int) $assignment->user_id === (int) $user->id;
        });

        // Bagikan identitas sekolah & tahun ajaran aktif ke seluruh view
        View::composer('*', function ($view): void {
            static $shared = null;

            if ($shared === null) {
                $school = null;
                $activeYear = null;

                try {
                    if (Schema::hasTable('school_settings')) {
                        $school = SchoolSetting::first();
                    }
                    if (Schema::hasTable('academic_years')) {
                        $activeYear = AcademicYear::where('is_active', true)->first();
                    }
                } catch (\Throwable) {
                    // Abaikan saat migrasi awal belum dijalankan
                }

                $shared = [
                    'appSchool' => $school,
                    'appActiveYear' => $activeYear,
                ];
            }

            $view->with($shared);
        });
    }
}