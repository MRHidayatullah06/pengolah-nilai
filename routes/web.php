<?php

use App\Http\Controllers\Admin\AdminBobotController;
use App\Http\Controllers\Admin\AdminKurikulumController;
use App\Http\Controllers\Admin\AdminMasterController;
use App\Http\Controllers\AsasController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Authenticated Routes (Admin & Guru/User)
Route::middleware(['auth', 'role:admin,user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // =========================================================================
    // TAHAP 3: MODUL ADMINISTRATOR (MASTER DATA, CP/TP/KKTP, BOBOT & KATROL)
    // =========================================================================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/master', [AdminMasterController::class, 'index'])->name('master.index');
        Route::put('/master/sekolah', [AdminMasterController::class, 'updateSchool'])->name('master.school.update');
        Route::post('/master/tahun-ajaran', [AdminMasterController::class, 'storeAcademicYear'])->name('master.year.store');
        Route::patch('/master/tahun-ajaran/{academicYear}/aktifkan', [AdminMasterController::class, 'activateAcademicYear'])->name('master.year.activate');
        Route::post('/master/kelas', [AdminMasterController::class, 'storeClass'])->name('master.class.store');
        Route::put('/master/kelas/{schoolClass}/siswa', [AdminMasterController::class, 'syncClassStudents'])->name('master.class.students');
        Route::delete('/master/kelas/{schoolClass}', [AdminMasterController::class, 'destroyClass'])->name('master.class.destroy');
        Route::post('/master/siswa', [AdminMasterController::class, 'storeStudent'])->name('master.student.store');
        Route::patch('/master/siswa/{student}/toggle', [AdminMasterController::class, 'toggleStudent'])->name('master.student.toggle');
        Route::post('/master/guru', [AdminMasterController::class, 'storeUser'])->name('master.user.store');
        Route::patch('/master/guru/{user}/toggle', [AdminMasterController::class, 'toggleUser'])->name('master.user.toggle');
        Route::post('/master/mapel', [AdminMasterController::class, 'storeSubject'])->name('master.subject.store');
        Route::post('/master/penugasan', [AdminMasterController::class, 'storeAssignment'])->name('master.assignment.store');
        Route::delete('/master/penugasan/{assignment}', [AdminMasterController::class, 'destroyAssignment'])->name('master.assignment.destroy');

        Route::get('/kurikulum', [AdminKurikulumController::class, 'index'])->name('kurikulum.index');
        Route::post('/kurikulum/cp', [AdminKurikulumController::class, 'storeCp'])->name('kurikulum.cp.store');
        Route::delete('/kurikulum/cp/{cp}', [AdminKurikulumController::class, 'destroyCp'])->name('kurikulum.cp.destroy');
        Route::post('/kurikulum/tp', [AdminKurikulumController::class, 'storeTp'])->name('kurikulum.tp.store');
        Route::delete('/kurikulum/tp/{tp}', [AdminKurikulumController::class, 'destroyTp'])->name('kurikulum.tp.destroy');

        Route::get('/bobot', [AdminBobotController::class, 'index'])->name('bobot.index');
        Route::post('/bobot/skema', [AdminBobotController::class, 'storeScheme'])->name('bobot.scheme.store');
        Route::delete('/bobot/skema/{scheme}', [AdminBobotController::class, 'destroyScheme'])->name('bobot.scheme.destroy');
        Route::post('/bobot/tipe-tambahan', [AdminBobotController::class, 'storeAdditionalType'])->name('bobot.type.store');
        Route::patch('/bobot/tipe-tambahan/{type}/toggle', [AdminBobotController::class, 'toggleAdditionalType'])->name('bobot.type.toggle');
        Route::delete('/bobot/tipe-tambahan/{type}', [AdminBobotController::class, 'destroyAdditionalType'])->name('bobot.type.destroy');
    });

    // =========================================================================
    // TAHAP 4: PENILAIAN BERJALAN (PRE-TEST, FORMATIF, SLM & TAMBAH PENILAIAN)
    // =========================================================================
    Route::prefix('penilaian')->name('assessments.')->group(function () {
        Route::get('/pretest', fn (\Illuminate\Http\Request $r) => app(AssessmentController::class)->index($r, 'pretest'))->name('pretest');
        Route::get('/formatif', fn (\Illuminate\Http\Request $r) => app(AssessmentController::class)->index($r, 'formative'))->name('formative');
        Route::get('/slm', fn (\Illuminate\Http\Request $r) => app(AssessmentController::class)->index($r, 'slm'))->name('slm');
        Route::get('/tambahan', fn (\Illuminate\Http\Request $r) => app(AssessmentController::class)->index($r, 'additional'))->name('additional');

        Route::get('/kategori/{category}', [AssessmentController::class, 'index'])
            ->whereIn('category', ['pretest', 'formative', 'slm', 'additional'])
            ->name('category');

        Route::post('/sesi', [AssessmentController::class, 'store'])->name('store');
        Route::get('/sesi/{assessment}/nilai', [AssessmentController::class, 'scores'])->name('scores');
        Route::post('/sesi/{assessment}/nilai', [AssessmentController::class, 'saveScores'])->name('scores.save');
        Route::delete('/sesi/{assessment}', [AssessmentController::class, 'destroy'])->name('destroy');
    });

    // =========================================================================
    // TAHAP 5: ASAS, SIMULATOR KATROL NILAI, FINALISASI & BUKA KUNCI ADMIN
    // =========================================================================
    Route::prefix('asas')->name('asas.')->group(function () {
        Route::get('/', [AsasController::class, 'index'])->name('index');
        Route::post('/{assignment}/raw', [AsasController::class, 'saveRawScores'])->name('raw.save');
        Route::post('/{assignment}/katrol', [AsasController::class, 'applyKatrol'])->name('katrol.apply');
        Route::post('/{assignment}/katrol/reset', [AsasController::class, 'resetKatrol'])->name('katrol.reset');

        Route::get('/finalisasi', [AsasController::class, 'finalizeIndex'])->name('finalize');
        Route::post('/{assignment}/finalisasi', [AsasController::class, 'storeFinalize'])->name('finalize.store');
        Route::post('/{assignment}/buka-kunci', [AsasController::class, 'unlock'])
            ->middleware('role:admin')
            ->name('unlock');
    });

    // =========================================================================
    // TAHAP 6: CETAK PDF KUSTOM KERTAS/MARGIN & EXPORT/IMPORT EXCEL
    // =========================================================================
    Route::prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::post('/preferensi-cetak', [ReportController::class, 'savePrintPreferences'])->name('preferences.save');
        Route::get('/{assignment}/pdf/rekap', [ReportController::class, 'exportPdfRecap'])->name('pdf.recap');
        Route::get('/{assignment}/pdf/analitik', [ReportController::class, 'exportPdfAnalytics'])->name('pdf.analytics');
        Route::get('/{assignment}/excel/rekap', [ReportController::class, 'exportExcelRecap'])->name('excel.recap');
        Route::get('/{assignment}/excel/template', [ReportController::class, 'downloadTemplate'])->name('excel.template');
        Route::post('/{assignment}/excel/import', [ReportController::class, 'importExcel'])->name('excel.import');
    });
});