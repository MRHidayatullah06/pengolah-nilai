<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\KktpRule;
use App\Models\Subject;
use App\Models\TujuanPembelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminKurikulumController extends Controller
{
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::active()->first();
        $subjects = Subject::orderBy('nama_mapel')->get();

        $selectedSubjectId = $request->query('subject_id', $subjects->first()?->id);
        $selectedFase = $request->query('fase', '');

        $cps = CapaianPembelajaran::with([
            'subject',
            'tujuanPembelajarans' => function ($q) use ($activeYear) {
                if ($activeYear) {
                    $q->where('academic_year_id', $activeYear->id);
                }
                $q->with('kktpRule')->orderBy('urutan');
            },
        ])
            ->when($selectedSubjectId, fn ($q) => $q->where('subject_id', $selectedSubjectId))
            ->when($selectedFase !== '', fn ($q) => $q->where('fase', $selectedFase))
            ->orderBy('fase')
            ->orderBy('kode_cp')
            ->get();

        return view('admin.kurikulum.index', compact(
            'activeYear',
            'subjects',
            'selectedSubjectId',
            'selectedFase',
            'cps'
        ));
    }

    public function storeCp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'fase' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'kode_cp' => ['required', 'string', 'max:30'],
            'deskripsi' => ['required', 'string', 'max:2000'],
        ]);

        $exists = CapaianPembelajaran::where('subject_id', $validated['subject_id'])
            ->where('fase', $validated['fase'])
            ->where('kode_cp', $validated['kode_cp'])
            ->exists();

        if ($exists) {
            return back()->with('swal_error', 'Kode CP sudah ada pada mata pelajaran dan fase ini.');
        }

        CapaianPembelajaran::create($validated);

        return redirect()->route('admin.kurikulum.index', [
            'subject_id' => $validated['subject_id'],
            'fase' => $validated['fase'],
        ])->with('swal_success', "Capaian Pembelajaran {$validated['kode_cp']} berhasil ditambahkan.");
    }

    public function destroyCp(CapaianPembelajaran $cp): RedirectResponse
    {
        $subjectId = $cp->subject_id;
        $cp->delete();

        return redirect()->route('admin.kurikulum.index', ['subject_id' => $subjectId])
            ->with('swal_success', 'Capaian Pembelajaran berhasil dihapus.');
    }

    public function storeTp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'capaian_pembelajaran_id' => ['required', 'exists:capaian_pembelajarans,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'kode_tp' => ['required', 'string', 'max:30'],
            'deskripsi' => ['required', 'string', 'max:1500'],
            'urutan' => ['required', 'integer', 'min:1', 'max:100'],
            'tipe_kktp' => ['required', Rule::in(['interval', 'deskripsi'])],
            'batas_tuntas' => ['required', 'numeric', 'min:0', 'max:100'],
            'desc_belum' => ['nullable', 'string', 'max:255'],
            'desc_bimbingan' => ['nullable', 'string', 'max:255'],
            'desc_tuntas' => ['nullable', 'string', 'max:255'],
            'desc_mahir' => ['nullable', 'string', 'max:255'],
        ]);

        $cp = CapaianPembelajaran::findOrFail($validated['capaian_pembelajaran_id']);
        $batas = (float) $validated['batas_tuntas'];
        $lowEnd = max(0, $batas - 15);
        $midStart = $lowEnd > 0 ? $lowEnd + 1 : 0;
        $midEnd = max($midStart, $batas - 1);

        DB::transaction(function () use ($validated, $batas, $lowEnd, $midStart, $midEnd) {
            $tp = TujuanPembelajaran::updateOrCreate(
                [
                    'capaian_pembelajaran_id' => $validated['capaian_pembelajaran_id'],
                    'academic_year_id' => $validated['academic_year_id'],
                    'kode_tp' => $validated['kode_tp'],
                ],
                [
                    'deskripsi' => $validated['deskripsi'],
                    'urutan' => $validated['urutan'],
                ]
            );

            KktpRule::updateOrCreate(
                ['tujuan_pembelajaran_id' => $tp->id],
                [
                    'tipe' => $validated['tipe_kktp'],
                    'batas_tuntas' => $batas,
                    'interval_config' => [
                        [
                            'min' => 0,
                            'max' => $lowEnd,
                            'status' => 'Belum Tercapai',
                            'label' => $validated['desc_belum'] ?: 'Perlu bimbingan intensif',
                        ],
                        [
                            'min' => $midStart,
                            'max' => $midEnd,
                            'status' => 'Perlu Bimbingan',
                            'label' => $validated['desc_bimbingan'] ?: 'Cukup memahami namun perlu penguatan',
                        ],
                        [
                            'min' => $batas,
                            'max' => 89,
                            'status' => 'Tercapai',
                            'label' => $validated['desc_tuntas'] ?: 'Mampu menguasai kompetensi dengan baik',
                        ],
                        [
                            'min' => 90,
                            'max' => 100,
                            'status' => 'Tercapai',
                            'label' => $validated['desc_mahir'] ?: 'Sangat mahir dan konsisten',
                        ],
                    ],
                ]
            );
        });

        return redirect()->route('admin.kurikulum.index', ['subject_id' => $cp->subject_id])
            ->with('swal_success', "TP {$validated['kode_tp']} & KKTP (batas {$batas}) berhasil disimpan.");
    }

    public function destroyTp(TujuanPembelajaran $tp): RedirectResponse
    {
        $subjectId = $tp->capaianPembelajaran?->subject_id;
        $tp->delete();

        return redirect()->route('admin.kurikulum.index', ['subject_id' => $subjectId])
            ->with('swal_success', 'Tujuan Pembelajaran berhasil dihapus.');
    }
}