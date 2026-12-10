<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('users')->where('email', 'admin@sekolah.sch.id')->exists()) {
            $this->command?->info('Data awal Kurikulum Merdeka sudah tersedia.');
            return;
        }

        $now = now();

        // 1. Akun Admin & Guru (User)
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Administrator Kurikulum',
            'email' => 'admin@sekolah.sch.id',
            'nip' => '198001012005011001',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
            'print_preferences' => json_encode([
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'margins' => ['top' => 20, 'bottom' => 20, 'left' => 25, 'right' => 20],
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $guruId = DB::table('users')->insertGetId([
            'name' => 'Budi Santoso, S.Pd.',
            'email' => 'guru@sekolah.sch.id',
            'nip' => '199005152015031002',
            'password' => Hash::make('password'),
            'role' => 'user',
            'is_active' => true,
            'print_preferences' => json_encode([
                'paper_size' => 'F4',
                'orientation' => 'landscape',
                'margins' => ['top' => 15, 'bottom' => 15, 'left' => 20, 'right' => 20],
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 2. Pengaturan Sekolah
        DB::table('school_settings')->insert([
            'nama_sekolah' => 'SMA Negeri 1 Merdeka Nusantara',
            'npsn' => '20324001',
            'alamat' => 'Jl. Pendidikan No. 45, Pemalang, Jawa Tengah',
            'kepala_sekolah' => 'Dr. Siti Aminah, M.Pd.',
            'nip_kepala_sekolah' => '197508172000122001',
            'kota_ttd' => 'Pemalang',
            'default_paper_size' => 'F4',
            'default_orientation' => 'portrait',
            'default_margins' => json_encode([
                'top' => 20,
                'bottom' => 20,
                'left' => 25,
                'right' => 20,
                'width' => 215,
                'height' => 330,
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 3. Tahun Ajaran Aktif
        $yearId = DB::table('academic_years')->insertGetId([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 4. Kelas & Siswa Contoh
        $classId = DB::table('classes')->insertGetId([
            'academic_year_id' => $yearId,
            'nama_kelas' => 'X-A',
            'fase' => 'E',
            'tingkat' => 'X',
            'wali_kelas_id' => $guruId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $students = [
            ['nis' => '2026001', 'nisn' => '0091234501', 'nama_lengkap' => 'Ahmad Fauzi Pratama', 'jenis_kelamin' => 'L'],
            ['nis' => '2026002', 'nisn' => '0091234502', 'nama_lengkap' => 'Aisyah Putri Ramadhani', 'jenis_kelamin' => 'P'],
            ['nis' => '2026003', 'nisn' => '0091234503', 'nama_lengkap' => 'Bagas Saputra Wijaya', 'jenis_kelamin' => 'L'],
            ['nis' => '2026004', 'nisn' => '0091234504', 'nama_lengkap' => 'Citra Dewi Lestari', 'jenis_kelamin' => 'P'],
            ['nis' => '2026005', 'nisn' => '0091234505', 'nama_lengkap' => 'Dimas Arya Nugroho', 'jenis_kelamin' => 'L'],
            ['nis' => '2026006', 'nisn' => '0091234506', 'nama_lengkap' => 'Fitria Nur Khasanah', 'jenis_kelamin' => 'P'],
        ];

        $studentIds = [];
        foreach ($students as $idx => $s) {
            $sid = DB::table('students')->insertGetId(array_merge($s, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
            $studentIds[] = $sid;

            DB::table('class_student')->insert([
                'class_id' => $classId,
                'student_id' => $sid,
                'nomor_absen' => $idx + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 5. Mata Pelajaran & Penugasan Mengajar
        $subjectId = DB::table('subjects')->insertGetId([
            'kode_mapel' => 'MAT-X',
            'nama_mapel' => 'Matematika',
            'kelompok' => 'Mata Pelajaran Umum',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $taId = DB::table('teaching_assignments')->insertGetId([
            'academic_year_id' => $yearId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'user_id' => $guruId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 6. CP, TP & KKTP
        $cpId = DB::table('capaian_pembelajarans')->insertGetId([
            'subject_id' => $subjectId,
            'fase' => 'E',
            'kode_cp' => 'CP-MAT-E1',
            'deskripsi' => 'Peserta didik dapat menggeneralisasi sifat-sifat bilangan berpangkat (termasuk bilangan pangkat pecahan) serta menerapkan sistem persamaan dan pertidaksamaan linear.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tp1Id = DB::table('tujuan_pembelajarans')->insertGetId([
            'capaian_pembelajaran_id' => $cpId,
            'academic_year_id' => $yearId,
            'kode_tp' => 'TP-1',
            'deskripsi' => 'Menyederhanakan bentuk bilangan berpangkat dan bentuk akar menggunakan sifat eksponen.',
            'urutan' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tp2Id = DB::table('tujuan_pembelajarans')->insertGetId([
            'capaian_pembelajaran_id' => $cpId,
            'academic_year_id' => $yearId,
            'kode_tp' => 'TP-2',
            'deskripsi' => 'Menyelesaikan masalah kontekstual yang berkaitan dengan sistem persamaan linear tiga variabel (SPLTV).',
            'urutan' => 2,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([$tp1Id, $tp2Id] as $tpId) {
            DB::table('kktp_rules')->insert([
                'tujuan_pembelajaran_id' => $tpId,
                'tipe' => 'interval',
                'batas_tuntas' => 75.00,
                'interval_config' => json_encode([
                    ['min' => 0, 'max' => 60, 'status' => 'Belum Tercapai', 'label' => 'Perlu bimbingan intensif'],
                    ['min' => 61, 'max' => 74, 'status' => 'Perlu Bimbingan', 'label' => 'Cukup memahami namun perlu penguatan'],
                    ['min' => 75, 'max' => 89, 'status' => 'Tercapai', 'label' => 'Mampu menguasai kompetensi dengan baik'],
                    ['min' => 90, 'max' => 100, 'status' => 'Tercapai', 'label' => 'Sangat mahir dan konsisten'],
                ]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 7. Skema Bobot Penilaian (Total = 100%)
        DB::table('grading_schemes')->insert([
            'academic_year_id' => $yearId,
            'subject_id' => null, // Global default
            'bobot_pretest' => 0.00,
            'bobot_formatif' => 30.00,
            'bobot_slm' => 30.00,
            'bobot_tambahan' => 10.00,
            'bobot_asas' => 30.00,
            'rounding_mode' => 'integer',
            'katrol_policy' => json_encode([
                'min_floor' => 0,
                'max_cap' => 100,
                'allow_teacher' => true,
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 8. Tipe Penilaian Tambahan Bawaan
        $types = [
            ['nama_tipe' => 'Kuis / Exit Ticket', 'default_focuses' => json_encode(['pemahaman']), 'is_system' => true],
            ['nama_tipe' => 'Observasi Proses', 'default_focuses' => json_encode(['proses']), 'is_system' => true],
            ['nama_tipe' => 'Unjuk Kerja / Praktik', 'default_focuses' => json_encode(['kemampuan', 'proses']), 'is_system' => true],
            ['nama_tipe' => 'Diskusi / Tanya Jawab', 'default_focuses' => json_encode(['proses', 'pemahaman']), 'is_system' => true],
            ['nama_tipe' => 'Latihan / Tugas Singkat', 'default_focuses' => json_encode(['pemahaman', 'kemampuan']), 'is_system' => true],
        ];

        $kuisTypeId = null;
        foreach ($types as $t) {
            $tid = DB::table('additional_assessment_types')->insertGetId(array_merge($t, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
            if ($kuisTypeId === null) {
                $kuisTypeId = $tid;
            }
        }

        // 9. Data Contoh Penilaian (Pre-Test, Formatif, SLM, Penilaian Tambahan, ASAS Mentah)
        $preId = DB::table('assessments')->insertGetId([
            'teaching_assignment_id' => $taId,
            'category' => 'pretest',
            'title' => 'Asesmen Diagnostik Awal Semester',
            'assessment_date' => '2026-07-20',
            'calculation_role' => 'diagnostic_only',
            'created_by' => $guruId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $formId = DB::table('assessments')->insertGetId([
            'teaching_assignment_id' => $taId,
            'category' => 'formative',
            'title' => 'Formatif TP-1 Sifat Eksponen',
            'assessment_date' => '2026-08-05',
            'calculation_role' => 'include_formative',
            'created_by' => $guruId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('assessment_tp')->insert(['assessment_id' => $formId, 'tujuan_pembelajaran_id' => $tp1Id]);

        $slmId = DB::table('assessments')->insertGetId([
            'teaching_assignment_id' => $taId,
            'category' => 'slm',
            'title' => 'SLM 1 Eksponen & SPLTV',
            'assessment_date' => '2026-09-10',
            'calculation_role' => 'include_formative',
            'created_by' => $guruId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('assessment_tp')->insert([
            ['assessment_id' => $slmId, 'tujuan_pembelajaran_id' => $tp1Id],
            ['assessment_id' => $slmId, 'tujuan_pembelajaran_id' => $tp2Id],
        ]);

        $addId = DB::table('assessments')->insertGetId([
            'teaching_assignment_id' => $taId,
            'category' => 'additional',
            'title' => 'Exit Ticket & Observasi Diskusi SPLTV',
            'assessment_date' => '2026-08-25',
            'additional_type_id' => $kuisTypeId,
            'focus_tags' => json_encode(['proses', 'pemahaman']),
            'calculation_role' => 'separate_component',
            'notes' => 'Penilaian keaktifan kelompok dan kuis singkat 10 menit',
            'created_by' => $guruId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('assessment_tp')->insert(['assessment_id' => $addId, 'tujuan_pembelajaran_id' => $tp2Id]);

        $sampleScores = [
            ['pre' => 55, 'form' => 82, 'slm' => 80, 'add' => 85, 'asas' => 68],
            ['pre' => 70, 'form' => 90, 'slm' => 88, 'add' => 92, 'asas' => 84],
            ['pre' => 45, 'form' => 72, 'slm' => 70, 'add' => 78, 'asas' => 56],
            ['pre' => 65, 'form' => 86, 'slm' => 84, 'add' => 88, 'asas' => 76],
            ['pre' => 50, 'form' => 68, 'slm' => 65, 'add' => 74, 'asas' => 52],
            ['pre' => 75, 'form' => 94, 'slm' => 92, 'add' => 95, 'asas' => 89],
        ];

        foreach ($studentIds as $i => $sid) {
            $sc = $sampleScores[$i];
            DB::table('assessment_scores')->insert([
                ['assessment_id' => $preId, 'student_id' => $sid, 'score' => $sc['pre'], 'observation_note' => null, 'created_at' => $now, 'updated_at' => $now],
                ['assessment_id' => $formId, 'student_id' => $sid, 'score' => $sc['form'], 'observation_note' => null, 'created_at' => $now, 'updated_at' => $now],
                ['assessment_id' => $slmId, 'student_id' => $sid, 'score' => $sc['slm'], 'observation_note' => null, 'created_at' => $now, 'updated_at' => $now],
                ['assessment_id' => $addId, 'student_id' => $sid, 'score' => $sc['add'], 'observation_note' => 'Aktif bertanya & menyelesaikan latihan tepat waktu', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('asas_scores')->insert([
                'teaching_assignment_id' => $taId,
                'student_id' => $sid,
                'raw_score' => $sc['asas'],
                'adjusted_score' => null,
                'is_katrol_applied' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}