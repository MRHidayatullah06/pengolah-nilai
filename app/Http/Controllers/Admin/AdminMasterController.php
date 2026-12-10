<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminMasterController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab', 'sekolah');
        $activeYear = AcademicYear::active()->first();

        $school = SchoolSetting::first();
        $academicYears = AcademicYear::orderByDesc('tahun')->orderBy('semester')->get();

        $classes = SchoolClass::with(['academicYear', 'waliKelas', 'students'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('nama_kelas')
            ->get();

        $students = Student::with('classes')
            ->orderBy('nama_lengkap')
            ->get();

        $users = User::orderBy('role')->orderBy('name')->get();
        $teachers = $users->where('is_active', true);

        $subjects = Subject::orderBy('kode_mapel')->get();

        $assignments = TeachingAssignment::with(['academicYear', 'schoolClass', 'subject', 'teacher'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get();

        return view('admin.master.index', compact(
            'activeTab',
            'activeYear',
            'school',
            'academicYears',
            'classes',
            'students',
            'users',
            'teachers',
            'subjects',
            'assignments'
        ));
    }

    public function updateSchool(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:200'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'logo_url' => ['nullable', 'url', 'max:500'],
            'kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'kota_ttd' => ['required', 'string', 'max:100'],
            'default_paper_size' => ['required', Rule::in(['A4', 'F4', 'Letter', 'Legal', 'Custom'])],
            'default_orientation' => ['required', Rule::in(['portrait', 'landscape'])],
            'margin_top' => ['required', 'numeric', 'min:0', 'max:100'],
            'margin_bottom' => ['required', 'numeric', 'min:0', 'max:100'],
            'margin_left' => ['required', 'numeric', 'min:0', 'max:100'],
            'margin_right' => ['required', 'numeric', 'min:0', 'max:100'],
            'paper_width' => ['nullable', 'numeric', 'min:50', 'max:1000'],
            'paper_height' => ['nullable', 'numeric', 'min:50', 'max:1000'],
        ]);

        $school = SchoolSetting::firstOrNew(['id' => 1]);
        $school->fill([
            'nama_sekolah' => $validated['nama_sekolah'],
            'npsn' => $validated['npsn'],
            'alamat' => $validated['alamat'],
            'logo_url' => $validated['logo_url'],
            'kepala_sekolah' => $validated['kepala_sekolah'],
            'nip_kepala_sekolah' => $validated['nip_kepala_sekolah'],
            'kota_ttd' => $validated['kota_ttd'],
            'default_paper_size' => $validated['default_paper_size'],
            'default_orientation' => $validated['default_orientation'],
            'default_margins' => [
                'top' => (float) $validated['margin_top'],
                'bottom' => (float) $validated['margin_bottom'],
                'left' => (float) $validated['margin_left'],
                'right' => (float) $validated['margin_right'],
                'width' => (float) ($validated['paper_width'] ?? 215),
                'height' => (float) ($validated['paper_height'] ?? 330),
            ],
        ]);
        $school->save();

        return redirect()->route('admin.master.index', ['tab' => 'sekolah'])
            ->with('swal_success', 'Identitas sekolah & pengaturan cetak default berhasil disimpan.');
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $exists = AcademicYear::where('tahun', $validated['tahun'])
            ->where('semester', $validated['semester'])
            ->exists();

        if ($exists) {
            return redirect()->route('admin.master.index', ['tab' => 'tahun_ajaran'])
                ->with('swal_error', 'Tahun ajaran dan semester tersebut sudah terdaftar.');
        }

        DB::transaction(function () use ($validated, $request) {
            $activate = $request->boolean('is_active');
            if ($activate) {
                AcademicYear::query()->update(['is_active' => false]);
            }

            AcademicYear::create([
                'tahun' => $validated['tahun'],
                'semester' => $validated['semester'],
                'is_active' => $activate,
            ]);
        });

        return redirect()->route('admin.master.index', ['tab' => 'tahun_ajaran'])
            ->with('swal_success', 'Tahun ajaran baru berhasil ditambahkan.');
    }

    public function activateAcademicYear(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::query()->update(['is_active' => false]);
            $academicYear->update(['is_active' => true]);
        });

        return redirect()->route('admin.master.index', ['tab' => 'tahun_ajaran'])
            ->with('swal_success', "Tahun Ajaran {$academicYear->label} kini aktif.");
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'nama_kelas' => ['required', 'string', 'max:50'],
            'fase' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'tingkat' => ['required', 'string', 'max:10'],
            'wali_kelas_id' => ['nullable', 'exists:users,id'],
        ]);

        $duplicate = SchoolClass::where('academic_year_id', $validated['academic_year_id'])
            ->where('nama_kelas', $validated['nama_kelas'])
            ->exists();

        if ($duplicate) {
            return redirect()->route('admin.master.index', ['tab' => 'kelas'])
                ->with('swal_error', 'Nama kelas sudah ada pada tahun ajaran yang dipilih.');
        }

        SchoolClass::create($validated);

        return redirect()->route('admin.master.index', ['tab' => 'kelas'])
            ->with('swal_success', "Kelas {$validated['nama_kelas']} berhasil ditambahkan.");
    }

    public function syncClassStudents(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validate([
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['exists:students,id'],
        ]);

        $ids = $validated['student_ids'] ?? [];
        $syncData = [];
        foreach (array_values($ids) as $idx => $studentId) {
            $syncData[$studentId] = ['nomor_absen' => $idx + 1];
        }

        $schoolClass->students()->sync($syncData);

        return redirect()->route('admin.master.index', ['tab' => 'kelas'])
            ->with('swal_success', "Anggota rombel {$schoolClass->nama_kelas} diperbarui (" . count($ids) . " siswa).");
    }

    public function destroyClass(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return redirect()->route('admin.master.index', ['tab' => 'kelas'])
            ->with('swal_success', 'Data kelas berhasil dihapus.');
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:30', 'unique:students,nis'],
            'nisn' => ['nullable', 'string', 'max:30', 'unique:students,nisn'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        DB::transaction(function () use ($validated) {
            $student = Student::create([
                'nis' => $validated['nis'],
                'nisn' => $validated['nisn'] ?: null,
                'nama_lengkap' => $validated['nama_lengkap'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'is_active' => true,
            ]);

            if (! empty($validated['class_id'])) {
                $class = SchoolClass::find($validated['class_id']);
                if ($class) {
                    $nextAbsen = ($class->students()->max('class_student.nomor_absen') ?? 0) + 1;
                    $class->students()->attach($student->id, ['nomor_absen' => $nextAbsen]);
                }
            }
        });

        return redirect()->route('admin.master.index', ['tab' => 'siswa'])
            ->with('swal_success', "Siswa {$validated['nama_lengkap']} berhasil ditambahkan.");
    }

    public function toggleStudent(Student $student): RedirectResponse
    {
        $student->update(['is_active' => ! $student->is_active]);

        return redirect()->route('admin.master.index', ['tab' => 'siswa'])
            ->with('swal_success', "Status siswa {$student->nama_lengkap} diperbarui.");
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'nip' => ['nullable', 'string', 'max:30', 'unique:users,nip'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nip' => $validated['nip'] ?: null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'guru'])
            ->with('swal_success', "Akun {$validated['name']} berhasil dibuat.");
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return redirect()->route('admin.master.index', ['tab' => 'guru'])
                ->with('swal_error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->route('admin.master.index', ['tab' => 'guru'])
            ->with('swal_success', "Status akun {$user->name} diperbarui.");
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_mapel' => ['required', 'string', 'max:25', 'unique:subjects,kode_mapel'],
            'nama_mapel' => ['required', 'string', 'max:150'],
            'kelompok' => ['required', 'string', 'max:50'],
        ]);

        Subject::create($validated);

        return redirect()->route('admin.master.index', ['tab' => 'mapel'])
            ->with('swal_success', "Mata pelajaran {$validated['nama_mapel']} berhasil ditambahkan.");
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'user_id' => ['required', 'exists:users,id'],
        ]);

        TeachingAssignment::updateOrCreate(
            [
                'academic_year_id' => $validated['academic_year_id'],
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
            ],
            ['user_id' => $validated['user_id']]
        );

        return redirect()->route('admin.master.index', ['tab' => 'mapel'])
            ->with('swal_success', 'Penugasan guru pengampu berhasil disimpan.');
    }

    public function destroyAssignment(TeachingAssignment $assignment): RedirectResponse
    {
        $assignment->delete();

        return redirect()->route('admin.master.index', ['tab' => 'mapel'])
            ->with('swal_success', 'Penugasan mengajar dihapus.');
    }
}