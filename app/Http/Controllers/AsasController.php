<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AsasScore;
use App\Models\GradeAuditLog;
use App\Models\GradingScheme;
use App\Models\KatrolLog;
use App\Models\TeachingAssignment;
use App\Services\AssessmentRecapService;
use App\Services\FinalGradeService;
use App\Services\KatrolService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AsasController extends Controller
{
    public function __construct(
        private readonly KatrolService $katrolService,
        private readonly FinalGradeService $finalGradeService,
        private readonly AssessmentRecapService $recapService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeYear = AcademicYear::active()->first();

        $assignmentsQuery = TeachingAssignment::with(['schoolClass.students', 'subject', 'teacher'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id));

        if (! $user->isAdmin()) {
            $assignmentsQuery->where('user_id', $user->id);
        }

        $assignments = $assignmentsQuery->get();
        $selectedId = (int) $request->query('assignment_id', $assignments->first()?->id ?? 0);
        $selectedAssignment = $assignments->firstWhere('id', $selectedId) ?? $assignments->first();

        $students = collect();
        $asasScores = collect();
        $gradingScheme = null;
        $isLocked = false;
        $katrolLogs = collect();
        $canKatrol = false;

        if ($selectedAssignment) {
            Gate::authorize('access-assignment', $selectedAssignment);

            $students = $selectedAssignment->schoolClass?->students()
                ->where('is_active', true)
                ->get() ?? collect();

            $asasScores = AsasScore::where('teaching_assignment_id', $selectedAssignment->id)
                ->get()
                ->keyBy('student_id');

            $gradingScheme = GradingScheme::resolveFor(
                $selectedAssignment->academic_year_id,
                $selectedAssignment->subject_id
            );

            $isLocked = $this->recapService->isAssignmentLocked($selectedAssignment->id);
            $allowTeacher = (bool) ($gradingScheme?->katrol_policy['allow_teacher'] ?? true);
            $canKatrol = ! $isLocked && ($user->isAdmin() || $allowTeacher);

            $katrolLogs = KatrolLog::with('applier')
                ->where('teaching_assignment_id', $selectedAssignment->id)
                ->latest('created_at')
                ->limit(10)
                ->get();
        }

        return view('asas.index', compact(
            'assignments',
            'selectedAssignment',
            'students',
            'asasScores',
            'gradingScheme',
            'isLocked',
            'canKatrol',
            'katrolLogs'
        ));
    }

    public function saveRawScores(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_error', 'Nilai sudah Final/Terkunci. Tidak dapat mengubah skor ASAS.');
        }

        $validated = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'scores.*.numeric' => 'Skor ASAS harus berupa angka.',
            'scores.*.min' => 'Skor ASAS minimal 0.',
            'scores.*.max' => 'Skor ASAS maksimal 100.',
        ]);

        $validStudentIds = $assignment->schoolClass?->students()
            ->where('is_active', true)
            ->pluck('students.id')
            ->map(fn ($id) => (int) $id)
            ->toArray() ?? [];

        DB::transaction(function () use ($validated, $assignment, $validStudentIds, $request) {
            $filled = 0;

            foreach ($validated['scores'] as $studentId => $raw) {
                $sid = (int) $studentId;
                if (! in_array($sid, $validStudentIds, true)) {
                    continue;
                }

                $val = ($raw === '' || $raw === null) ? null : round((float) $raw, 2);
                $existing = AsasScore::where('teaching_assignment_id', $assignment->id)
                    ->where('student_id', $sid)
                    ->first();

                $rawChanged = ! $existing || (float) ($existing->raw_score ?? -1) !== (float) ($val ?? -1);

                AsasScore::updateOrCreate(
                    [
                        'teaching_assignment_id' => $assignment->id,
                        'student_id' => $sid,
                    ],
                    [
                        'raw_score' => $val,
                        // Jika nilai mentah berubah, reset status katrol pada baris terkait agar tidak tidak sinkron
                        'adjusted_score' => $rawChanged ? null : $existing->adjusted_score,
                        'is_katrol_applied' => $rawChanged ? false : $existing->is_katrol_applied,
                    ]
                );

                if ($val !== null) {
                    $filled++;
                }
            }

            GradeAuditLog::create([
                'auditable_type' => AsasScore::class,
                'auditable_id' => null,
                'teaching_assignment_id' => $assignment->id,
                'action' => 'update',
                'old_values' => null,
                'new_values' => ['filled_students' => $filled],
                'reason' => "Menyimpan skor ASAS mentah ({$filled} siswa)",
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);
        });

        return redirect()->route('asas.index', ['assignment_id' => $assignment->id])
            ->with('swal_success', 'Nilai ASAS asli (mentah) berhasil disimpan.');
    }

    public function applyKatrol(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_error', 'Nilai sudah Final/Terkunci. Katrol tidak dapat diterapkan.');
        }

        $scheme = GradingScheme::resolveFor($assignment->academic_year_id, $assignment->subject_id);
        $allowTeacher = (bool) ($scheme?->katrol_policy['allow_teacher'] ?? true);

        if (! $request->user()->isAdmin() && ! $allowTeacher) {
            return back()->with('swal_error', 'Kebijakan sekolah saat ini membatasi eksekusi katrol nilai hanya untuk Administrator.');
        }

        $validated = $request->validate([
            'method' => ['required', Rule::in(['linear_minmax', 'bonus_cap', 'target_average'])],
            'target_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bonus_points' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'apply_mode' => ['nullable', Rule::in(['all', 'below_threshold'])],
            'threshold' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cap_max' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'target_avg' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan penerapan katrol nilai wajib diisi untuk audit akademik.',
            'reason.min' => 'Alasan katrol minimal 5 karakter.',
        ]);

        $affected = $this->katrolService->applyKatrol(
            $assignment,
            $validated['method'],
            $validated,
            $validated['reason'],
            $request->user()->id
        );

        return redirect()->route('asas.index', ['assignment_id' => $assignment->id])
            ->with('swal_success', "Katrol nilai ASAS berhasil diterapkan pada {$affected} siswa. Nilai asli tetap tersimpan aman.");
    }

    public function resetKatrol(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_error', 'Nilai sudah Final/Terkunci.');
        }

        $this->katrolService->resetKatrol(
            $assignment,
            'Mengembalikan nilai efektif ASAS ke skor asli (raw score)',
            $request->user()->id
        );

        return redirect()->route('asas.index', ['assignment_id' => $assignment->id])
            ->with('swal_success', 'Nilai ASAS berhasil dikembalikan ke skor asli sebelum katrol.');
    }

    public function finalizeIndex(Request $request): View
    {
        $user = $request->user();
        $activeYear = AcademicYear::active()->first();

        $assignmentsQuery = TeachingAssignment::with(['schoolClass.students', 'subject', 'teacher'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id));

        if (! $user->isAdmin()) {
            $assignmentsQuery->where('user_id', $user->id);
        }

        $assignments = $assignmentsQuery->get();
        $selectedId = (int) $request->query('assignment_id', $assignments->first()?->id ?? 0);
        $selectedAssignment = $assignments->firstWhere('id', $selectedId) ?? $assignments->first();

        $recap = ['scheme' => null, 'is_locked' => false, 'rows' => []];
        $auditLogs = collect();

        if ($selectedAssignment) {
            Gate::authorize('access-assignment', $selectedAssignment);
            $recap = $this->finalGradeService->buildRecap($selectedAssignment);

            $auditLogs = GradeAuditLog::with('user')
                ->where('teaching_assignment_id', $selectedAssignment->id)
                ->latest('created_at')
                ->limit(15)
                ->get();
        }

        return view('asas.finalize', compact(
            'assignments',
            'selectedAssignment',
            'recap',
            'auditLogs'
        ));
    }

    public function storeFinalize(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_info', 'Nilai pada kelas dan mapel ini sudah berstatus Final & Terkunci.');
        }

        $validated = $request->validate([
            'descriptions' => ['nullable', 'array'],
            'descriptions.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $count = $this->finalGradeService->finalize(
            $assignment,
            $validated['descriptions'] ?? [],
            $request->user()->id
        );

        return redirect()->route('asas.finalize', ['assignment_id' => $assignment->id])
            ->with('swal_success', "Selamat! {$count} nilai akhir siswa telah disahkan dan dikunci.");
    }

    public function unlock(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        Gate::authorize('unlock-grades');

        $validated = $request->validate([
            'unlock_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'unlock_reason.required' => 'Alasan pembukaan kunci wajib diisi oleh Administrator.',
            'unlock_reason.min' => 'Alasan pembukaan kunci minimal 5 karakter.',
        ]);

        $this->finalGradeService->unlock(
            $assignment,
            $validated['unlock_reason'],
            $request->user()->id
        );

        return redirect()->route('asas.finalize', ['assignment_id' => $assignment->id])
            ->with('swal_success', 'Kunci nilai berhasil dibuka kembali ke status Draft dan tercatat pada Audit Log.');
    }
}