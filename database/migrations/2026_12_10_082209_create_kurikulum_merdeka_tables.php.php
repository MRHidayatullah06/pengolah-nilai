<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 0. Infrastruktur Session & Cache (Stateless Vercel Support)
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });

        // 1. Users (Role: admin | user)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('password');
            $table->string('role', 20)->default('user')->index(); // admin | user
            $table->boolean('is_active')->default(true);
            $table->jsonb('print_preferences')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // 2. Pengaturan Sekolah
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sekolah');
            $table->string('npsn', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('kepala_sekolah')->nullable();
            $table->string('nip_kepala_sekolah', 30)->nullable();
            $table->string('kota_ttd', 100)->default('Indonesia');
            $table->string('default_paper_size', 20)->default('F4'); // A4, F4, Letter, Legal, Custom
            $table->string('default_orientation', 15)->default('portrait'); // portrait | landscape
            $table->jsonb('default_margins')->nullable(); // {"top":20,"bottom":20,"left":25,"right":20,"width":215,"height":330}
            $table->timestamps();
        });

        // 3. Tahun Ajaran & Semester
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('tahun', 20); // Contoh: 2026/2027
            $table->string('semester', 15); // Ganjil | Genap
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();

            $table->unique(['tahun', 'semester']);
        });

        // 4. Kelas
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('nama_kelas', 50);
            $table->string('fase', 5); // A, B, C, D, E, F
            $table->string('tingkat', 10); // 1..12 atau X, XI, XII
            $table->foreignId('wali_kelas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'nama_kelas']);
        });

        // 5. Siswa
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('nis', 30)->unique();
            $table->string('nisn', 30)->nullable()->unique();
            $table->string('nama_lengkap');
            $table->string('jenis_kelamin', 1); // L | P
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // 6. Rombongan Belajar (Pivot Kelas - Siswa)
        Schema::create('class_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor_absen')->nullable();
            $table->timestamps();

            $table->unique(['class_id', 'student_id']);
        });

        // 7. Mata Pelajaran
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('kode_mapel', 25)->unique();
            $table->string('nama_mapel');
            $table->string('kelompok', 50)->default('Umum');
            $table->timestamps();
        });

        // 8. Penugasan Mengajar (Guru - Kelas - Mapel - Tahun Ajaran)
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'class_id', 'subject_id'], 'ta_year_class_subject_unique');
        });

        // 9. Capaian Pembelajaran (CP)
        Schema::create('capaian_pembelajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('fase', 5);
            $table->string('kode_cp', 30);
            $table->text('deskripsi');
            $table->timestamps();

            $table->unique(['subject_id', 'fase', 'kode_cp']);
        });

        // 10. Tujuan Pembelajaran (TP)
        Schema::create('tujuan_pembelajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capaian_pembelajaran_id')->constrained('capaian_pembelajarans')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('kode_tp', 30);
            $table->text('deskripsi');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->unique(['capaian_pembelajaran_id', 'academic_year_id', 'kode_tp'], 'tp_cp_year_code_unique');
        });

        // 11. Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)
        Schema::create('kktp_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tujuan_pembelajaran_id')->unique()->constrained('tujuan_pembelajarans')->cascadeOnDelete();
            $table->string('tipe', 20)->default('interval'); // interval | deskripsi
            $table->decimal('batas_tuntas', 5, 2)->default(75.00);
            $table->jsonb('interval_config')->nullable();
            $table->timestamps();
        });

        // 12. Skema Bobot & Kebijakan Katrol
        Schema::create('grading_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->cascadeOnDelete();
            $table->decimal('bobot_pretest', 5, 2)->default(0.00);
            $table->decimal('bobot_formatif', 5, 2)->default(30.00);
            $table->decimal('bobot_slm', 5, 2)->default(30.00);
            $table->decimal('bobot_tambahan', 5, 2)->default(10.00);
            $table->decimal('bobot_asas', 5, 2)->default(30.00);
            $table->string('rounding_mode', 20)->default('integer'); // integer | one_decimal | two_decimals
            $table->jsonb('katrol_policy')->nullable(); // {"min_floor":0,"max_cap":100,"allow_teacher":true}
            $table->timestamps();

            $table->unique(['academic_year_id', 'subject_id']);
        });

        // 13. Tipe Penilaian Tambahan
        Schema::create('additional_assessment_types', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tipe', 100)->unique();
            $table->jsonb('default_focuses'); // ["proses", "kemampuan", "pemahaman"]
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 14. Header Penilaian (Pre-Test, Formatif, SLM, Penilaian Tambahan)
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->string('category', 20)->index(); // pretest | formative | slm | additional
            $table->string('title');
            $table->date('assessment_date');
            $table->foreignId('additional_type_id')->nullable()->constrained('additional_assessment_types')->nullOnDelete();
            $table->jsonb('focus_tags')->nullable(); // ["proses","kemampuan","pemahaman"]
            $table->string('calculation_role', 25)->default('include_formative'); // include_formative | separate_component | diagnostic_only
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // 15. Relasi Penilaian ke Tujuan Pembelajaran (TP)
        Schema::create('assessment_tp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajarans')->cascadeOnDelete();

            $table->unique(['assessment_id', 'tujuan_pembelajaran_id']);
        });

        // 16. Skor Penilaian Siswa (Pre-Test, Formatif, SLM, Tambahan)
        Schema::create('assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('observation_note')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'student_id']);
        });

        // 17. Skor ASAS (Menyimpan Nilai Asli & Nilai Terkatrol Terpisah)
        Schema::create('asas_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('raw_score', 5, 2)->nullable();
            $table->decimal('adjusted_score', 5, 2)->nullable();
            $table->boolean('is_katrol_applied')->default(false)->index();
            $table->timestamps();

            $table->unique(['teaching_assignment_id', 'student_id']);
        });

        // 18. Riwayat Eksekusi Katrol Nilai
        Schema::create('katrol_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->string('method', 30); // linear_minmax | bonus_cap | target_average | reset
            $table->jsonb('parameters')->nullable();
            $table->text('reason');
            $table->unsignedInteger('affected_students_count')->default(0);
            $table->foreignId('applied_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // 19. Snapshot Nilai Akhir & Status Penguncian Rapor
        Schema::create('final_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('avg_pretest', 5, 2)->nullable();
            $table->decimal('avg_formative', 5, 2)->nullable();
            $table->decimal('avg_slm', 5, 2)->nullable();
            $table->decimal('avg_additional', 5, 2)->nullable();
            $table->decimal('asas_used_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('predikat', 5)->nullable();
            $table->text('competency_description')->nullable();
            $table->string('status', 15)->default('draft')->index(); // draft | final | locked
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['teaching_assignment_id', 'student_id']);
        });

        // 20. Audit Log Perubahan Nilai & Buka Kunci
        Schema::create('grade_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('auditable_type', 100);
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->foreignId('teaching_assignment_id')->nullable()->constrained('teaching_assignments')->nullOnDelete();
            $table->string('action', 30)->index(); // create | update | katrol | finalize | unlock
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
        });

        // Tambahkan CHECK constraints khusus PostgreSQL untuk integritas rentang nilai 0-100
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE assessment_scores ADD CONSTRAINT chk_assessment_score_range CHECK (score IS NULL OR (score >= 0 AND score <= 100))');
            DB::statement('ALTER TABLE asas_scores ADD CONSTRAINT chk_asas_raw_range CHECK (raw_score IS NULL OR (raw_score >= 0 AND raw_score <= 100))');
            DB::statement('ALTER TABLE asas_scores ADD CONSTRAINT chk_asas_adj_range CHECK (adjusted_score IS NULL OR (adjusted_score >= 0 AND adjusted_score <= 100))');
            DB::statement('ALTER TABLE grading_schemes ADD CONSTRAINT chk_grading_weights_sum CHECK (ROUND(bobot_pretest + bobot_formatif + bobot_slm + bobot_tambahan + bobot_asas, 2) = 100.00)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_audit_logs');
        Schema::dropIfExists('final_grades');
        Schema::dropIfExists('katrol_logs');
        Schema::dropIfExists('asas_scores');
        Schema::dropIfExists('assessment_scores');
        Schema::dropIfExists('assessment_tp');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('additional_assessment_types');
        Schema::dropIfExists('grading_schemes');
        Schema::dropIfExists('kktp_rules');
        Schema::dropIfExists('tujuan_pembelajarans');
        Schema::dropIfExists('capaian_pembelajarans');
        Schema::dropIfExists('teaching_assignments');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('class_student');
        Schema::dropIfExists('students');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('school_settings');
        Schema::dropIfExists('users');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
    }
};