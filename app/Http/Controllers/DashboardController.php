<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AsasScore;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\FinalGrade;
use App\Models\GradeAuditLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeYear = AcademicYear::active()->first();

        $assignmentQuery = TeachingAssignment::with(['schoolClass.students', 'subject', 'teacher'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id));

        if (! $user->isAdmin()) {
            $assignmentQuery->where('user_id', $user->id);
        }

        $assignments = $assignmentQuery->get();
        $assignmentIds = $assignments->pluck('id');

        // Hitung total siswa unik pada penugasan terkait (atau seluruh siswa aktif bagi Admin)
        $totalStudents = $user->isAdmin()
            ? Student::where('is_active', true)->count()
            : $assignments->flatMap(fn ($ta) => $ta->schoolClass?->students ?? collect())->unique('id')->count();

        $totalClasses = $user->isAdmin()
            ? SchoolClass::when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))->count()
            : $assignments->pluck('class_id')->unique()->count();

        $totalSubjects = $user->isAdmin()
            ? Subject::count()
            : $assignments->pluck('subject_id')->unique()->count();

        // Statistik tiap tahap penilaian
        $assessmentsByCategory = Assessment::whereIn('teaching_assignment_id', $assignmentIds)
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $asasStats = AsasScore::whereIn('teaching_assignment_id', $assignmentIds)
            ->selectRaw('COUNT(*) as total_rows, SUM(CASE WHEN is_katrol_applied THEN 1 ELSE 0 END) as total_katrol, AVG(COALESCE(adjusted_score, raw_score)) as avg_effective')
            ->first();

        $avgScoreAll = AssessmentScore::whereHas('assessment', fn ($q) => $q->whereIn('teaching_assignment_id', $assignmentIds))
            ->whereNotNull('score')
            ->avg('score');

        $finalizedCount = FinalGrade::whereIn('teaching_assignment_id', $assignmentIds)
            ->whereIn('status', ['final', 'locked'])
            ->count();

        $recentAssessments = Assessment::with(['teachingAssignment.schoolClass', 'teachingAssignment.subject', 'additionalType'])
            ->whereIn('teaching_assignment_id', $assignmentIds)
            ->latest('assessment_date')
            ->limit(5)
            ->get();

        $recentLogs = GradeAuditLog::with(['user', 'teachingAssignment.schoolClass', 'teachingAssignment.subject'])
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('teaching_assignment_id', $assignmentIds))
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'user' => $user,
            'activeYear' => $activeYear,
            'assignments' => $assignments,
            'stats' => [
                'students' => $totalStudents,
                'classes' => $totalClasses,
                'subjects' => $totalSubjects,
                'assignments' => $assignments->count(),
                'pretest_sessions' => (int) ($assessmentsByCategory['pretest'] ?? 0),
                'formative_sessions' => (int) ($assessmentsByCategory['formative'] ?? 0),
                'slm_sessions' => (int) ($assessmentsByCategory['slm'] ?? 0),
                'additional_sessions' => (int) ($assessmentsByCategory['additional'] ?? 0),
                'asas_entries' => (int) ($asasStats->total_rows ?? 0),
                'katrol_count' => (int) ($asasStats->total_katrol ?? 0),
                'avg_asas' => $asasStats->avg_effective ? round((float) $asasStats->avg_effective, 1) : 0,
                'avg_assessment' => $avgScoreAll ? round((float) $avgScoreAll, 1) : 0,
                'finalized_count' => $finalizedCount,
            ],
            'recentAssessments' => $recentAssessments,
            'recentLogs' => $recentLogs,
        ]);
    }
}