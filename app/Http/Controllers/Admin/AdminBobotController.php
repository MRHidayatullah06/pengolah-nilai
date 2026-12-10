<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AdditionalAssessmentType;
use App\Models\GradingScheme;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminBobotController extends Controller
{
    public function index(): View
    {
        $activeYear = AcademicYear::active()->first();
        $subjects = Subject::orderBy('nama_mapel')->get();

        $schemes = GradingScheme::with(['academicYear', 'subject'])
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderByRaw('subject_id IS NOT NULL')
            ->get();

        $additionalTypes = AdditionalAssessmentType::orderByDesc('is_system')
            ->orderBy('nama_tipe')
            ->get();

        return view('admin.bobot.index', compact(
            'activeYear',
            'subjects',
            'schemes',
            'additionalTypes'
        ));
    }

    public function storeScheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'bobot_pretest' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_formatif' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_slm' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_tambahan' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_asas' => ['required', 'numeric', 'min:0', 'max:100'],
            'rounding_mode' => ['required', Rule::in(['integer', 'one_decimal', 'two_decimals'])],
            'min_floor' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_cap' => ['required', 'numeric', 'min:0', 'max:100', 'gte:min_floor'],
            'allow_teacher' => ['nullable', 'boolean'],
        ]);

        $pre = round((float) $validated['bobot_pretest'], 2);
        $form = round((float) $validated['bobot_formatif'], 2);
        $slm = round((float) $validated['bobot_slm'], 2);
        $tamb = round((float) $validated['bobot_tambahan'], 2);
        $asas = round((float) $validated['bobot_asas'], 2);
        $total = round($pre + $form + $slm + $tamb + $asas, 2);

        if (abs($total - 100.00) > 0.001) {
            return back()->withInput()->with('swal_error', "Total bobot saat ini {$total}%. Jumlah seluruh komponen wajib tepat 100%.");
        }

        GradingScheme::updateOrCreate(
            [
                'academic_year_id' => $validated['academic_year_id'],
                'subject_id' => $validated['subject_id'] ?: null,
            ],
            [
                'bobot_pretest' => $pre,
                'bobot_formatif' => $form,
                'bobot_slm' => $slm,
                'bobot_tambahan' => $tamb,
                'bobot_asas' => $asas,
                'rounding_mode' => $validated['rounding_mode'],
                'katrol_policy' => [
                    'min_floor' => (float) $validated['min_floor'],
                    'max_cap' => (float) $validated['max_cap'],
                    'allow_teacher' => $request->boolean('allow_teacher'),
                ],
            ]
        );

        return redirect()->route('admin.bobot.index')
            ->with('swal_success', 'Skema bobot 100% & kebijakan katrol berhasil disimpan.');
    }

    public function destroyScheme(GradingScheme $scheme): RedirectResponse
    {
        if ($scheme->subject_id === null) {
            return back()->with('swal_error', 'Skema bobot global default tidak boleh dihapus, cukup diperbarui.');
        }

        $scheme->delete();

        return redirect()->route('admin.bobot.index')
            ->with('swal_success', 'Skema bobot khusus mata pelajaran dihapus.');
    }

    public function storeAdditionalType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tipe' => ['required', 'string', 'max:100', 'unique:additional_assessment_types,nama_tipe'],
            'default_focuses' => ['required', 'array', 'min:1'],
            'default_focuses.*' => [Rule::in(['proses', 'kemampuan', 'pemahaman'])],
        ], [
            'default_focuses.required' => 'Pilih minimal satu fokus penilaian default (Proses, Kemampuan, atau Pemahaman).',
        ]);

        AdditionalAssessmentType::create([
            'nama_tipe' => $validated['nama_tipe'],
            'default_focuses' => array_values(array_unique($validated['default_focuses'])),
            'is_system' => false,
            'is_active' => true,
        ]);

        return redirect()->route('admin.bobot.index')
            ->with('swal_success', "Tipe penilaian tambahan \"{$validated['nama_tipe']}\" berhasil ditambahkan.");
    }

    public function toggleAdditionalType(AdditionalAssessmentType $type): RedirectResponse
    {
        $type->update(['is_active' => ! $type->is_active]);

        return redirect()->route('admin.bobot.index')
            ->with('swal_success', "Status tipe \"{$type->nama_tipe}\" diperbarui.");
    }

    public function destroyAdditionalType(AdditionalAssessmentType $type): RedirectResponse
    {
        if ($type->is_system) {
            return back()->with('swal_error', 'Tipe bawaan sistem tidak dapat dihapus, Anda dapat menonaktifkannya.');
        }

        $type->delete();

        return redirect()->route('admin.bobot.index')
            ->with('swal_success', 'Tipe penilaian tambahan kustom dihapus.');
    }
}