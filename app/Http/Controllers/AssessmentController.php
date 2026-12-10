<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AdditionalAssessmentType;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\GradeAuditLog;
use App\Models\GradingScheme;
use App\Models\TeachingAssignment;
use App\Services\AssessmentRecapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    private const CATEGORY_META = [
        'pretest' => [
            'label' => '1. Asesmen Awal (Pre-Test)',
            'short' => 'Pre-Test',
            'badge_bg' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
            'description' => 'Pemetaan kesiapan belajar awal siswa sebelum pembelajaran dimulai.',
        ],
        'formative' => [
            'label' => '2. Asesmen Formatif (TP & KKTP)',
            'short' => 'Formatif',
            'badge_bg' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
            'description' => 'Penilaian ketercapaian Tujuan Pembelajaran (TP) yang dievaluasi terhadap batas KKTP.',
        ],
        'slm' => [
            'label' => '3. Sumatif Lingkup Materi (SLM)',
            'short' => 'SLM',
            'badge_bg' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300',
            'description' => 'Penilaian sumatif setelah satu atau beberapa lingkup materi selesai diajarkan.',
        ],
        'additional' => [
            'label' => '4. Penilaian Tambahan (Proses, Kemampuan & Pemahaman)',
            'short' => 'Tambahan',
            'badge_bg' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
            'description' => 'Catatan & skor fleksibel untuk keaktifan proses, unjuk kemampuan, serta pemahaman siswa.',
        ],
    ];

    public function __construct(
        private readonly AssessmentRecapService $recapService
    ) {}

    public function index(Request $request, string $category): View
    {
        abort_unless(array_key_exists($category, self::CATEGORY_META), 404);

        $user = $request->user();
        $activeYear = AcademicYear::active()->first();

        $assignmentsQuery = TeachingAssignment::with(['schoolClass.students', 'subject', 'teacher'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id));

        if (! $user->isAdmin()) {
            $assignmentsQuery->where('user_id', $user->id);
        }

        $assignments = $assignmentsQuery->get();

        $selectedAssignmentId = (int) $request->query('assignment_id', $assignments->first()?->id ?? 0);
        $selectedAssignment = $assignments->firstWhere('id', $selectedAssignmentId) ?? $assignments->first();

        $assessments = collect();
        $students = collect();
        $relevantTps = collect();
        $gradingScheme = null;
        $isLocked = false;
        $tpMatrix = [];
        $additionalRecap = [];

        if ($selectedAssignment) {
            Gate::authorize('access-assignment', $selectedAssignment);

            $students = $selectedAssignment->schoolClass?->students()
                ->where('is_active', true)
                ->get() ?? collect();

            $relevantTps = $this->recapService->getRelevantTps($selectedAssignment);
            $gradingScheme = GradingScheme::resolveFor(
                $selectedAssignment->academic_year_id,
                $selectedAssignment->subject_id
            );
            $isLocked = $this->recapService->isAssignmentLocked($selectedAssignment->id);

            $assessments = Assessment::with(['tujuanPembelajarans', 'additionalType', 'scores', 'creator'])
                ->where('teaching_assignment_id', $selectedAssignment->id)
                ->where('category', $category)
                ->orderByDesc('assessment_date')
                ->orderByDesc('id')
                ->get();

            if ($category === 'formative' && $students->isNotEmpty() && $relevantTps->isNotEmpty()) {
                $tpMatrix = $this->recapService->buildTpMatrix($selectedAssignment, $students, $relevantTps);
            }

            if ($category === 'additional' && $students->isNotEmpty()) {
                $additionalRecap = $this->recapService->buildAdditionalRecap($selectedAssignment, $students);
            }
        }

        $additionalTypes = $category === 'additional'
            ? AdditionalAssessmentType::where('is_active', true)->orderByDesc('is_system')->orderBy('nama_tipe')->get()
            : collect();

        return view('assessments.index', [
            'category' => $category,
            'meta' => self::CATEGORY_META[$category],
            'assignments' => $assignments,
            'selectedAssignment' => $selectedAssignment,
            'assessments' => $assessments,
            'students' => $students,
            'relevantTps' => $relevantTps,
            'gradingScheme' => $gradingScheme,
            'isLocked' => $isLocked,
            'tpMatrix' => $tpMatrix,
            'additionalRecap' => $additionalRecap,
            'additionalTypes' => $additionalTypes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignments,id'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORY_META))],
            'title' => ['required', 'string', 'max:200'],
            'assessment_date' => ['required', 'date'],
            'tp_ids' => ['nullable', 'array'],
            'tp_ids.*' => ['exists:tujuan_pembelajarans,id'],
            'additional_type_id' => ['nullable', 'exists:additional_assessment_types,id'],
            'focus_tags' => ['nullable', 'array'],
            'focus_tags.*' => [Rule::in(['proses', 'kemampuan', 'pemahaman'])],
            'calculation_role' => ['nullable', Rule::in(['include_formative', 'separate_component', 'diagnostic_only'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment = TeachingAssignment::findOrFail($validated['teaching_assignment_id']);
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_error', 'Nilai pada kelas dan mapel ini sudah berstatus Final/Terkunci. Hubungi Admin jika perlu membuka kunci.');
        }

        $category = $validated['category'];

        // Validasi khusus per kategori
        if (in_array($category, ['formative', 'slm'], true) && empty($validated['tp_ids'])) {
            return back()->withInput()->with('swal_error', 'Pilih minimal satu Tujuan Pembelajaran (TP) untuk sesi Formatif / SLM.');
        }

        $calcRole = match ($category) {
            'pretest' => 'diagnostic_only',
            'formative', 'slm' => 'include_formative',
            'additional' => $validated['calculation_role'] ?? 'include_formative',
        };

        if ($category === 'additional') {
            if (empty($validated['focus_tags'])) {
                return back()->withInput()->with('swal_error', 'Pilih minimal satu fokus penilaian tambahan (Proses, Kemampuan, atau Pemahaman).');
            }

            if ($calcRole === 'separate_component') {
                $scheme = GradingScheme::resolveFor($assignment->academic_year_id, $assignment->subject_id);
                if (! $scheme || (float) $scheme->bobot_tambahan <= 0) {
                    return back()->withInput()->with(
                        'swal_error',
                        'Bobot Penilaian Tambahan pada skema saat ini adalah 0%. Pilih "Gabung ke Komponen Formatif" atau "Diagnostik / Non-Bobot" agar nilai tidak hilang dan tidak terhitung ganda.'
                    );
                }
            }
        }

        $assessment = DB::transaction(function () use ($validated, $assignment, $category, $calcRole, $request) {
            $item = Assessment::create([
                'teaching_assignment_id' => $assignment->id,
                'category' => $category,
                'title' => $validated['title'],
                'assessment_date' => $validated['assessment_date'],
                'additional_type_id' => $category === 'additional' ? ($validated['additional_type_id'] ?? null) : null,
                'focus_tags' => $category === 'additional' ? array_values(array_unique($validated['focus_tags'] ?? [])) : null,
                'calculation_role' => $calcRole,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            if (! empty($validated['tp_ids'])) {
                $item->tujuanPembelajarans()->sync($validated['tp_ids']);
            }

            GradeAuditLog::create([
                'auditable_type' => Assessment::class,
                'auditable_id' => $item->id,
                'teaching_assignment_id' => $assignment->id,
                'action' => 'create',
                'old_values' => null,
                'new_values' => ['category' => $category, 'title' => $item->title, 'role' => $calcRole],
                'reason' => 'Membuat sesi penilaian baru',
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);

            return $item;
        });

        return redirect()->route('assessments.scores', $assessment)
            ->with('swal_success', "Sesi \"{$assessment->title}\" berhasil dibuat. Silakan isi skor siswa.");
    }

    public function scores(Assessment $assessment): View
    {
        $assessment->load([
            'teachingAssignment.schoolClass',
            'teachingAssignment.subject',
            'teachingAssignment.teacher',
            'tujuanPembelajarans.kktpRule',
            'additionalType',
            'scores',
        ]);

        $assignment = $assessment->teachingAssignment;
        Gate::authorize('access-assignment', $assignment);

        $students = $assignment->schoolClass?->students()
            ->where('is_active', true)
            ->get() ?? collect();

        $existingScores = $assessment->scores->keyBy('student_id');
        $isLocked = $this->recapService->isAssignmentLocked($assignment->id);
        $meta = self::CATEGORY_META[$assessment->category] ?? self::CATEGORY_META['formative'];

        // Tentukan batas KKTP acuan (rata-rata batas tuntas TP terkait atau 75)
        $kktpThresholds = $assessment->tujuanPembelajarans
            ->map(fn ($tp) => $tp->kktpRule?->batas_tuntas)
            ->filter()
            ->values();
        $targetKktp = $kktpThresholds->isNotEmpty() ? round((float) $kktpThresholds->avg(), 1) : 75.0;

        return view('assessments.scores', compact(
            'assessment',
            'assignment',
            'students',
            'existingScores',
            'isLocked',
            'meta',
            'targetKktp'
        ));
    }

    public function saveScores(Request $request, Assessment $assessment): RedirectResponse
    {
        $assignment = $assessment->teachingAssignment;
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_error', 'Nilai pada kelas dan mapel ini sudah Final/Terkunci dan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
        ], [
            'scores.*.numeric' => 'Semua nilai harus berupa angka valid.',
            'scores.*.min' => 'Nilai minimal adalah 0.',
            'scores.*.max' => 'Nilai maksimal adalah 100.',
        ]);

        $validStudentIds = $assignment->schoolClass?->students()
            ->where('is_active', true)
            ->pluck('students.id')
            ->map(fn ($id) => (int) $id)
            ->toArray() ?? [];

        DB::transaction(function () use ($validated, $assessment, $assignment, $validStudentIds, $request) {
            $updatedCount = 0;

            foreach ($validated['scores'] as $studentId => $rawScore) {
                $sid = (int) $studentId;
                if (! in_array($sid, $validStudentIds, true)) {
                    continue;
                }

                $scoreVal = ($rawScore === '' || $rawScore === null) ? null : round((float) $rawScore, 2);
                $noteVal = trim((string) ($validated['notes'][$sid] ?? '')) ?: null;

                AssessmentScore::updateOrCreate(
                    [
                        'assessment_id' => $assessment->id,
                        'student_id' => $sid,
                    ],
                    [
                        'score' => $scoreVal,
                        'observation_note' => $noteVal,
                    ]
                );

                if ($scoreVal !== null) {
                    $updatedCount++;
                }
            }

            GradeAuditLog::create([
                'auditable_type' => Assessment::class,
                'auditable_id' => $assessment->id,
                'teaching_assignment_id' => $assignment->id,
                'action' => 'update',
                'old_values' => null,
                'new_values' => ['title' => $assessment->title, 'filled_students' => $updatedCount],
                'reason' => "Menyimpan input nilai massal ({$updatedCount} siswa dinilai)",
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);
        });

        return redirect()->route('assessments.scores', $assessment)
            ->with('swal_success', "Skor penilaian \"{$assessment->title}\" berhasil disimpan ke database.");
    }

    public function destroy(Request $request, Assessment $assessment): RedirectResponse
    {
        $assignment = $assessment->teachingAssignment;
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_error', 'Nilai sudah Final/Terkunci. Sesi penilaian tidak dapat dihapus.');
        }

        $category = $assessment->category;
        $title = $assessment->title;
        $assignmentId = $assignment->id;

        DB::transaction(function () use ($assessment, $assignmentId, $category, $title, $request) {
            GradeAuditLog::create([
                'auditable_type' => Assessment::class,
                'auditable_id' => $assessment->id,
                'teaching_assignment_id' => $assignmentId,
                'action' => 'delete',
                'old_values' => ['category' => $category, 'title' => $title],
                'new_values' => null,
                'reason' => 'Menghapus sesi penilaian',
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);

            $assessment->delete();
        });

        return redirect()->route('assessments.category', [
            'category' => $category,
            'assignment_id' => $assignmentId,
        ])->with('swal_success', "Sesi penilaian \"{$title}\" berhasil dihapus.");
    }
}