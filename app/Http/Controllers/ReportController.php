<?php

namespace App\Http\Controllers;

use App\Exports\RecapNilaiExport;
use App\Exports\TemplateNilaiExport;
use App\Imports\NilaiImport;
use App\Models\AcademicYear;
use App\Models\AsasScore;
use App\Models\Assessment;
use App\Models\GradeAuditLog;
use App\Models\SchoolSetting;
use App\Models\TeachingAssignment;
use App\Services\AssessmentRecapService;
use App\Services\FinalGradeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    private const PAPER_PRESETS = [
        'A4' => ['width' => 210.0, 'height' => 297.0, 'label' => 'A4 (210 × 297 mm)'],
        'F4' => ['width' => 215.0, 'height' => 330.0, 'label' => 'F4 / Folio (215 × 330 mm)'],
        'Letter' => ['width' => 215.9, 'height' => 279.4, 'label' => 'Letter (215.9 × 279.4 mm)'],
        'Legal' => ['width' => 215.9, 'height' => 355.6, 'label' => 'Legal (215.9 × 355.6 mm)'],
        'Custom' => ['width' => 215.0, 'height' => 330.0, 'label' => 'Ukuran Kustom (mm)'],
    ];

    public function __construct(
        private readonly FinalGradeService $finalGradeService,
        private readonly AssessmentRecapService $recapService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeYear = AcademicYear::active()->first();
        $school = SchoolSetting::first();

        $assignmentsQuery = TeachingAssignment::with(['schoolClass.students', 'subject', 'teacher'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id));

        if (! $user->isAdmin()) {
            $assignmentsQuery->where('user_id', $user->id);
        }

        $assignments = $assignmentsQuery->get();
        $selectedId = (int) $request->query('assignment_id', $assignments->first()?->id ?? 0);
        $selectedAssignment = $assignments->firstWhere('id', $selectedId) ?? $assignments->first();

        $assessments = collect();
        $isLocked = false;

        if ($selectedAssignment) {
            Gate::authorize('access-assignment', $selectedAssignment);
            $isLocked = $this->recapService->isAssignmentLocked($selectedAssignment->id);
            $assessments = Assessment::where('teaching_assignment_id', $selectedAssignment->id)
                ->orderBy('category')
                ->orderBy('assessment_date')
                ->get();
        }

        $printPrefs = $this->resolvePrintPreferences($user, $school);

        return view('reports.index', [
            'assignments' => $assignments,
            'selectedAssignment' => $selectedAssignment,
            'assessments' => $assessments,
            'isLocked' => $isLocked,
            'printPrefs' => $printPrefs,
            'paperPresets' => self::PAPER_PRESETS,
        ]);
    }

    public function savePrintPreferences(Request $request): RedirectResponse
    {
        $validated = $this->validatePrintConfig($request);

        $user = $request->user();
        $user->update([
            'print_preferences' => [
                'paper_size' => $validated['paper_size'],
                'orientation' => $validated['orientation'],
                'width' => (float) $validated['paper_width'],
                'height' => (float) $validated['paper_height'],
                'margins' => [
                    'top' => (float) $validated['margin_top'],
                    'bottom' => (float) $validated['margin_bottom'],
                    'left' => (float) $validated['margin_left'],
                    'right' => (float) $validated['margin_right'],
                ],
            ],
        ]);

        return back()->with('swal_success', 'Preferensi ukuran kertas & margin cetak pribadi berhasil disimpan.');
    }

    public function exportPdfRecap(Request $request, TeachingAssignment $assignment): Response
    {
        Gate::authorize('access-assignment', $assignment);

        $assignment->load(['academicYear', 'schoolClass.waliKelas', 'subject', 'teacher']);
        $school = SchoolSetting::first();
        $config = $this->resolveConfigFromRequestOrDefaults($request, $request->user(), $school);
        $recap = $this->finalGradeService->buildRecap($assignment);

        $pdf = Pdf::loadView('reports.pdf_recap', [
            'school' => $school,
            'assignment' => $assignment,
            'recap' => $recap,
            'margins' => $config['margins'],
            'printedAt' => now(),
        ]);

        $this->applyDompdfPaper($pdf, $config['width'], $config['height'], $config['orientation']);

        $filename = sprintf(
            'Rekap_Nilai_%s_%s.pdf',
            preg_replace('/[^A-Za-z0-9\-]/', '_', $assignment->schoolClass->nama_kelas ?? 'Kelas'),
            preg_replace('/[^A-Za-z0-9\-]/', '_', $assignment->subject->kode_mapel ?? 'Mapel')
        );

        return $pdf->stream($filename);
    }

    public function exportPdfAnalytics(Request $request, TeachingAssignment $assignment): Response
    {
        Gate::authorize('access-assignment', $assignment);

        $assignment->load(['academicYear', 'schoolClass.waliKelas', 'subject', 'teacher']);
        $school = SchoolSetting::first();
        $config = $this->resolveConfigFromRequestOrDefaults($request, $request->user(), $school);

        $students = $assignment->schoolClass?->students()->where('is_active', true)->get() ?? collect();
        $relevantTps = $this->recapService->getRelevantTps($assignment);
        $tpMatrix = ($students->isNotEmpty() && $relevantTps->isNotEmpty())
            ? $this->recapService->buildTpMatrix($assignment, $students, $relevantTps)
            : [];
        $additionalRecap = $students->isNotEmpty()
            ? $this->recapService->buildAdditionalRecap($assignment, $students)
            : [];

        $pdf = Pdf::loadView('reports.pdf_analytics', [
            'school' => $school,
            'assignment' => $assignment,
            'students' => $students,
            'relevantTps' => $relevantTps,
            'tpMatrix' => $tpMatrix,
            'additionalRecap' => $additionalRecap,
            'margins' => $config['margins'],
            'printedAt' => now(),
        ]);

        $this->applyDompdfPaper($pdf, $config['width'], $config['height'], $config['orientation']);

        $filename = sprintf(
            'Laporan_TP_Proses_%s_%s.pdf',
            preg_replace('/[^A-Za-z0-9\-]/', '_', $assignment->schoolClass->nama_kelas ?? 'Kelas'),
            preg_replace('/[^A-Za-z0-9\-]/', '_', $assignment->subject->kode_mapel ?? 'Mapel')
        );

        return $pdf->stream($filename);
    }

    public function exportExcelRecap(TeachingAssignment $assignment): BinaryFileResponse
    {
        Gate::authorize('access-assignment', $assignment);
        $this->ensureWritableExcelTempPath();

        $assignment->load(['schoolClass', 'subject']);
        $recap = $this->finalGradeService->buildRecap($assignment);

        $filename = sprintf(
            'Rekap_Nilai_%s_%s.xlsx',
            preg_replace('/[^A-Za-z0-9\-]/', '_', $assignment->schoolClass->nama_kelas ?? 'Kelas'),
            preg_replace('/[^A-Za-z0-9\-]/', '_', $assignment->subject->kode_mapel ?? 'Mapel')
        );

        return Excel::download(new RecapNilaiExport($assignment, $recap), $filename);
    }

    public function downloadTemplate(Request $request, TeachingAssignment $assignment): BinaryFileResponse
    {
        Gate::authorize('access-assignment', $assignment);
        $this->ensureWritableExcelTempPath();

        $target = (string) $request->query('target', 'asas');
        $students = $assignment->schoolClass?->students()->where('is_active', true)->get() ?? collect();

        $existingMap = [];
        $label = 'ASAS_Mentah';

        if ($target === 'asas') {
            $scores = AsasScore::where('teaching_assignment_id', $assignment->id)->get()->keyBy('student_id');
            foreach ($scores as $sid => $row) {
                $existingMap[$sid] = [
                    'score' => $row->raw_score !== null ? (float) $row->raw_score : '',
                    'note' => '',
                ];
            }
        } else {
            $assessment = Assessment::where('teaching_assignment_id', $assignment->id)
                ->findOrFail((int) $target);
            $label = $assessment->title;

            foreach ($assessment->scores as $sc) {
                $existingMap[$sc->student_id] = [
                    'score' => $sc->score !== null ? (float) $sc->score : '',
                    'note' => $sc->observation_note ?? '',
                ];
            }
        }

        $filename = sprintf(
            'Template_Import_%s_%s.xlsx',
            preg_replace('/[^A-Za-z0-9\-]/', '_', $assignment->schoolClass->nama_kelas ?? 'Kelas'),
            preg_replace('/[^A-Za-z0-9\-]/', '_', $label)
        );

        return Excel::download(new TemplateNilaiExport($label, $students, $existingMap), $filename);
    }

    public function importExcel(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        Gate::authorize('access-assignment', $assignment);

        if ($this->recapService->isAssignmentLocked($assignment->id)) {
            return back()->with('swal_error', 'Nilai pada kelas dan mapel ini sudah Final/Terkunci. Import dibatalkan.');
        }

        $validated = $request->validate([
            'target' => ['required', 'string'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas Excel (.xlsx, .xls, atau .csv) terlebih dahulu.',
            'file.mimes' => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV.',
            'file.max' => 'Ukuran maksimal file import adalah 5 MB.',
        ]);

        $this->ensureWritableExcelTempPath();

        $target = $validated['target'];
        $assessment = null;
        $targetLabel = 'Nilai ASAS Mentah';

        if ($target !== 'asas') {
            $assessment = Assessment::where('teaching_assignment_id', $assignment->id)
                ->findOrFail((int) $target);
            $targetLabel = "{$assessment->category}: {$assessment->title}";
        }

        $importer = new NilaiImport($assignment, $assessment);
        Excel::import($importer, $request->file('file'));

        GradeAuditLog::create([
            'auditable_type' => $assessment ? Assessment::class : AsasScore::class,
            'auditable_id' => $assessment?->id,
            'teaching_assignment_id' => $assignment->id,
            'action' => 'import_excel',
            'old_values' => null,
            'new_values' => [
                'target' => $targetLabel,
                'imported' => $importer->importedCount,
                'skipped' => $importer->skippedCount,
            ],
            'reason' => "Import nilai dari Excel ({$importer->importedCount} berhasil, {$importer->skippedCount} dilewati)",
            'user_id' => $request->user()->id,
            'created_at' => now(),
        ]);

        $msg = "Import selesai: {$importer->importedCount} nilai siswa berhasil diperbarui.";
        if ($importer->skippedCount > 0) {
            $previewErr = implode(' | ', array_slice($importer->rowErrors, 0, 3));
            $msg .= " ({$importer->skippedCount} baris dilewati: {$previewErr})";
        }

        return redirect()->route('reports.index', ['assignment_id' => $assignment->id])
            ->with('swal_success', $msg);
    }

    private function validatePrintConfig(Request $request): array
    {
        return $request->validate([
            'paper_size' => ['required', Rule::in(array_keys(self::PAPER_PRESETS))],
            'orientation' => ['required', Rule::in(['portrait', 'landscape'])],
            'paper_width' => ['required', 'numeric', 'min:80', 'max:1000'],
            'paper_height' => ['required', 'numeric', 'min:80', 'max:1000'],
            'margin_top' => ['required', 'numeric', 'min:0', 'max:100'],
            'margin_bottom' => ['required', 'numeric', 'min:0', 'max:100'],
            'margin_left' => ['required', 'numeric', 'min:0', 'max:100'],
            'margin_right' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
    }

    private function resolvePrintPreferences($user, ?SchoolSetting $school): array
    {
        $uPrefs = is_array($user?->print_preferences) ? $user->print_preferences : [];
        $sMargins = is_array($school?->default_margins) ? $school->default_margins : [];

        $paperSize = $uPrefs['paper_size'] ?? $school?->default_paper_size ?? 'F4';
        $preset = self::PAPER_PRESETS[$paperSize] ?? self::PAPER_PRESETS['F4'];

        return [
            'paper_size' => $paperSize,
            'orientation' => $uPrefs['orientation'] ?? $school?->default_orientation ?? 'portrait',
            'width' => (float) ($uPrefs['width'] ?? $sMargins['width'] ?? $preset['width']),
            'height' => (float) ($uPrefs['height'] ?? $sMargins['height'] ?? $preset['height']),
            'margins' => [
                'top' => (float) ($uPrefs['margins']['top'] ?? $sMargins['top'] ?? 15),
                'bottom' => (float) ($uPrefs['margins']['bottom'] ?? $sMargins['bottom'] ?? 15),
                'left' => (float) ($uPrefs['margins']['left'] ?? $sMargins['left'] ?? 20),
                'right' => (float) ($uPrefs['margins']['right'] ?? $sMargins['right'] ?? 15),
            ],
        ];
    }

    private function resolveConfigFromRequestOrDefaults(Request $request, $user, ?SchoolSetting $school): array
    {
        $defaults = $this->resolvePrintPreferences($user, $school);

        if ($request->has('paper_size')) {
            $v = $this->validatePrintConfig($request);
            return [
                'paper_size' => $v['paper_size'],
                'orientation' => $v['orientation'],
                'width' => (float) $v['paper_width'],
                'height' => (float) $v['paper_height'],
                'margins' => [
                    'top' => (float) $v['margin_top'],
                    'bottom' => (float) $v['margin_bottom'],
                    'left' => (float) $v['margin_left'],
                    'right' => (float) $v['margin_right'],
                ],
            ];
        }

        return $defaults;
    }

    private function applyDompdfPaper($pdf, float $widthMm, float $heightMm, string $orientation): void
    {
        // Konversi milimeter ke point PDF (1 mm = 2.834645669 pt)
        $mmToPt = 2.834645669;
        $wPt = round($widthMm * $mmToPt, 2);
        $hPt = round($heightMm * $mmToPt, 2);

        $pdf->setPaper([0, 0, $wPt, $hPt], $orientation);
    }

    private function ensureWritableExcelTempPath(): void
    {
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laravel-excel-km';
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }
        config(['excel.temporary_files.local_path' => $tmpDir]);
    }
}