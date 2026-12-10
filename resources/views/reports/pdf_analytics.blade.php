<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan TP & Proses — {{ $assignment->schoolClass->nama_kelas }} — {{ $assignment->subject->nama_mapel }}</title>
    <style>
        @page {
            margin: {{ $margins['top'] }}mm {{ $margins['right'] }}mm {{ $margins['bottom'] }}mm {{ $margins['left'] }}mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .kop {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
            text-align: center;
        }
        .kop h1 { font-size: 13pt; margin: 0 0 2px 0; text-transform: uppercase; }
        .kop p { font-size: 8.5pt; margin: 0; color: #475569; }
        h2 { font-size: 10.5pt; text-align: center; margin: 0 0 10px 0; text-transform: uppercase; }
        h3 { font-size: 9.5pt; margin: 12px 0 6px 0; color: #0f172a; }
        .meta { width: 100%; margin-bottom: 8px; font-size: 8.5pt; }
        .meta td { padding: 2px 4px; }
        table.grid { width: 100%; border-collapse: collapse; font-size: 7.8pt; }
        table.grid th, table.grid td { border: 1px solid #94a3b8; padding: 4px 5px; vertical-align: top; }
        table.grid th { background-color: #f1f5f9; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>{{ $school->nama_sekolah ?? 'SEKOLAH KURIKULUM MERDEKA' }}</h1>
        <p>{{ $school->alamat ?? '' }}</p>
    </div>

    <h2>LAPORAN KETERCAPAIAN TP-KKTP & REKAP PENILAIAN PROSES</h2>

    <table class="meta">
        <tr>
            <td style="width: 18%;"><strong>Mata Pelajaran</strong></td>
            <td style="width: 34%;">: {{ $assignment->subject->nama_mapel }}</td>
            <td style="width: 18%;"><strong>Tahun Ajaran</strong></td>
            <td style="width: 30%;">: {{ $assignment->academicYear->tahun ?? '-' }} ({{ $assignment->academicYear->semester ?? '-' }})</td>
        </tr>
        <tr>
            <td><strong>Kelas / Fase</strong></td>
            <td>: {{ $assignment->schoolClass->nama_kelas }} / Fase {{ $assignment->schoolClass->fase }}</td>
            <td><strong>Guru Pengampu</strong></td>
            <td>: {{ $assignment->teacher->name ?? '-' }}</td>
        </tr>
    </table>

    <h3>A. Matriks Ketercapaian Tujuan Pembelajaran (TP) & KKTP</h3>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 140px;">Nama Siswa</th>
                @foreach($relevantTps as $tp)
                    <th>
                        {{ $tp->kode_tp }}<br>
                        <span style="font-weight: normal; font-size: 6.8pt;">KKTP ≥ {{ number_format($tp->kktpRule?->batas_tuntas ?? 75, 0) }}</span>
                    </th>
                @endforeach
                <th style="width: 65px;">Ketuntasan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $idx => $st)
                @php $row = $tpMatrix[$st->id] ?? null; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-bold">{{ $st->nama_lengkap }}</td>
                    @foreach($relevantTps as $tp)
                        @php $cell = $row['tps'][$tp->id] ?? ['avg' => null, 'status' => '-']; @endphp
                        <td class="text-center">
                            {{ $cell['avg'] ?? '-' }}<br>
                            <span style="font-size: 6.8pt;">{{ $cell['status'] }}</span>
                        </td>
                    @endforeach
                    <td class="text-center font-bold">{{ $row['passed_count'] ?? 0 }}/{{ $row['total_tps'] ?? 0 }} TP</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>B. Rekap Penilaian Tambahan (Proses, Kemampuan & Pemahaman)</h3>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 140px;">Nama Siswa</th>
                <th style="width: 48px;">Proses</th>
                <th style="width: 56px;">Kemampuan</th>
                <th style="width: 56px;">Pemahaman</th>
                <th style="width: 48px;">Rata-Rata</th>
                <th>Catatan Observasi Guru</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $idx => $st)
                @php $rec = $additionalRecap[$st->id] ?? null; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="font-bold">{{ $st->nama_lengkap }}</td>
                    <td class="text-center">{{ $rec['avg_proses'] ?? '-' }}</td>
                    <td class="text-center">{{ $rec['avg_kemampuan'] ?? '-' }}</td>
                    <td class="text-center">{{ $rec['avg_pemahaman'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $rec['avg_overall'] ?? '-' }}</td>
                    <td>{{ !empty($rec['notes']) ? implode('; ', $rec['notes']) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>