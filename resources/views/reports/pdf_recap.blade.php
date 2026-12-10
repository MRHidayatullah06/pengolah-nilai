<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Nilai Akhir — {{ $assignment->schoolClass->nama_kelas }} — {{ $assignment->subject->nama_mapel }}</title>
    <style>
        @page {
            margin: {{ $margins['top'] }}mm {{ $margins['right'] }}mm {{ $margins['bottom'] }}mm {{ $margins['left'] }}mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9pt;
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
        .kop h1 {
            font-size: 13pt;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .kop p {
            font-size: 8.5pt;
            margin: 1px 0;
            color: #475569;
        }
        .doc-title {
            text-align: center;
            margin-bottom: 10px;
        }
        .doc-title h2 {
            font-size: 11pt;
            margin: 0;
            text-transform: uppercase;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }
        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        .data-table th, .data-table td {
            border: 1px solid #94a3b8;
            padding: 4px 5px;
            vertical-align: top;
        }
        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
            color: #0f172a;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .katrol-note {
            display: block;
            font-size: 6.8pt;
            color: #be123c;
        }
        .ttd-table {
            width: 100%;
            margin-top: 22px;
            font-size: 8.5pt;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 50%;
            vertical-align: top;
            padding: 0 12px;
        }
        .ttd-space {
            height: 52px;
        }
    </style>
</head>
<body>
    @php
        $scheme = $recap['scheme'];
    @endphp

    <!-- Kop Sekolah -->
    <div class="kop">
        <h1>{{ $school->nama_sekolah ?? 'SEKOLAH KURIKULUM MERDEKA' }}</h1>
        @if(!empty($school?->npsn))
            <p>NPSN: {{ $school->npsn }} {{ !empty($school?->alamat) ? '• ' . $school->alamat : '' }}</p>
        @elseif(!empty($school?->alamat))
            <p>{{ $school->alamat }}</p>
        @endif
    </div>

    <div class="doc-title">
        <h2>DAFTAR REKAPITULASI NILAI AKHIR & CAPAIAN KOMPETENSI</h2>
    </div>

    <!-- Identitas Mata Pelajaran & Kelas -->
    <table class="meta-table">
        <tr>
            <td style="width: 18%;"><strong>Mata Pelajaran</strong></td>
            <td style="width: 34%;">: {{ $assignment->subject->nama_mapel }} ({{ $assignment->subject->kode_mapel }})</td>
            <td style="width: 18%;"><strong>Tahun Ajaran</strong></td>
            <td style="width: 30%;">: {{ $assignment->academicYear->tahun ?? '-' }} ({{ $assignment->academicYear->semester ?? '-' }})</td>
        </tr>
        <tr>
            <td><strong>Kelas / Fase</strong></td>
            <td>: {{ $assignment->schoolClass->nama_kelas }} / Fase {{ $assignment->schoolClass->fase }}</td>
            <td><strong>Guru Pengampu</strong></td>
            <td>: {{ $assignment->teacher->name ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Status Rapor</strong></td>
            <td>: {{ $recap['is_locked'] ? 'FINAL & TERKUNCI' : 'DRAFT' }}</td>
            <td><strong>Skema Bobot</strong></td>
            <td>:
                @if($scheme)
                    Pre {{ number_format($scheme->bobot_pretest, 0) }}% •
                    Form {{ number_format($scheme->bobot_formatif, 0) }}% •
                    SLM {{ number_format($scheme->bobot_slm, 0) }}% •
                    Tamb {{ number_format($scheme->bobot_tambahan, 0) }}% •
                    ASAS {{ number_format($scheme->bobot_asas, 0) }}%
                @else
                    Default Kurikulum Merdeka
                @endif
            </td>
        </tr>
    </table>

    <!-- Tabel Rekap Nilai -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 62px;">NIS</th>
                <th style="width: 135px;">Nama Lengkap Siswa</th>
                <th style="width: 34px;">Pre</th>
                <th style="width: 34px;">Form</th>
                <th style="width: 34px;">SLM</th>
                <th style="width: 34px;">Tamb</th>
                <th style="width: 48px;">ASAS</th>
                <th style="width: 42px;">Nilai Akhir</th>
                <th style="width: 30px;">Pred</th>
                <th>Deskripsi Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($recap['rows'] as $idx => $row)
                @php $st = $row['student']; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $st->nis }}</td>
                    <td class="font-bold">{{ $st->nama_lengkap }}</td>
                    <td class="text-center">{{ $row['avg_pretest'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['avg_formative'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['avg_slm'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['avg_additional'] ?? '-' }}</td>
                    <td class="text-center">
                        <strong>{{ $row['asas_used'] ?? '-' }}</strong>
                        @if($row['is_katrol'])
                            <span class="katrol-note">(Asli: {{ $row['asas_raw'] }})</span>
                        @endif
                    </td>
                    <td class="text-center font-bold">{{ $row['final_score'] }}</td>
                    <td class="text-center font-bold">{{ $row['predikat'] }}</td>
                    <td>{{ $row['description'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Blok Tanda Tangan -->
    <table class="ttd-table">
        <tr>
            <td>
                Mengetahui,<br>
                Kepala Sekolah
                <div class="ttd-space"></div>
                <strong><u>{{ $school->kepala_sekolah ?? '........................................' }}</u></strong><br>
                NIPY. {{ $school->nip_kepala_sekolah ?? '-' }}
            </td>
            <td style="padding-left: 60px;">
                {{ $school->kota_ttd ?? 'Indonesia' }}, {{ $printedAt->translatedFormat('d F Y') }}<br>
                Guru Mata Pelajaran
                <div class="ttd-space"></div>
                <strong><u>{{ $assignment->teacher->name ?? '........................................' }}</u></strong><br>
                NIPY. {{ $assignment->teacher->nip ?? '-' }}
            </td>
        </tr>
    </table>
</body>
</html>