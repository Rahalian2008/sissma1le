@php
    $is2025 = $setting->usesKokurikuler2025();
    $hmLabel = $setting->headmaster_label ?: 'Kepala Sekolah,';
    $nipPrefix = $setting->nip_label ?: 'NIP.';
    $hmName = $setting->headmaster_name ?? ($identity->headmaster_name ?? 'H. Jajang Sutisna, M.Pd.');
    $hmNip = $setting->headmaster_nip ?? ($identity->headmaster_nip ?? '196805141994121001');
@endphp

<div style="text-align: center; margin-bottom: 15px; margin-top: 5px;">
    <h2 style="margin: 0; font-size: 13pt; font-weight: bold; text-decoration: underline; letter-spacing: 0.5px;">
        {{ $is2025 ? 'LAPORAN HASIL CAPAIAN KOKURIKULER' : 'RAPOR PROJEK PENGUATAN PROFIL PELAJAR PANCASILA (P5)' }}
    </h2>
    <p style="margin: 3px 0 0 0; font-size: 10pt; font-weight: bold;">
        {{ strtoupper(($identity->name ?? null) ?: 'SMA NEGERI 1 LENGKONG') }} &bull; TAHUN PELAJARAN {{ $setting->academicYear->name ?? '2025/2026' }}
    </p>
</div>

<table style="width: 100%; margin-bottom: 14px; font-size: 9.5pt;">
    <tr>
        <td style="width: 18%;">Nama Peserta Didik</td>
        <td style="width: 2%;">:</td>
        <td style="width: 40%;"><strong>{{ strtoupper($student->name) }}</strong></td>
        <td style="width: 18%;">Kelas</td>
        <td style="width: 2%;">:</td>
        <td style="width: 20%;">{{ $schoolClass->name ?? '-' }}</td>
    </tr>
    <tr>
        <td>NIS / NISN</td>
        <td>:</td>
        <td>{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
        <td>Fase / Semester</td>
        <td>:</td>
        <td>{{ ($schoolClass->grade ?? 'X') === 'X' ? 'E' : 'F' }} / {{ $setting->semester == '1' ? '1 (Ganjil)' : '2 (Genap)' }}</td>
    </tr>
</table>

<!-- DAFTAR KEGIATAN KOKURIKULER -->
@forelse($projects as $pIdx => $project)
    @php
        $pScore = isset($cocurricularScores) ? $cocurricularScores->get($project->id) : (isset($scores) ? $scores->get($project->id) : null);
        $scoped = $pScore?->scopedDimensionsFor($project) ?? ['dimension_scores' => [], 'subdimension_scores' => []];
        $dimScores = $scoped['dimension_scores'];
        $subScores = $scoped['subdimension_scores'];
        $targetSubMap = $project->dimension_subdimensions ?? [];
    @endphp
    <div style="border: 1px solid #000; padding: 10px; margin-bottom: 14px; border-radius: 4px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #666; padding-bottom: 5px; margin-bottom: 6px;">
            <strong style="font-size: 10.5pt;">{{ $is2025 ? 'KEGIATAN' : 'PROJEK' }} {{ $pIdx + 1 }}: {{ strtoupper($project->title) }}</strong>
            <span style="font-size: 9pt; background: #eee; padding: 2px 8px; border-radius: 3px;">
                Tema: {{ $project->theme }}
                @if($project->group_name) | {{ $project->group_name }} @endif
            </span>
        </div>
        <p style="font-size: 8.5pt; text-align: justify; margin: 4px 0; color: #333;">
            {{ $project->description }}
        </p>
        @if($project->final_goal && $project->final_goal !== $project->description)
            <p style="font-size: 8.5pt; margin: 4px 0 6px 0;">
                <strong>Tujuan Akhir:</strong> {{ $project->final_goal }}
            </p>
        @endif

        <table style="width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 8px; font-size: 9pt;">
            <thead>
                <tr style="background-color: #f2f2f2;">
                    <th style="border: 1px solid #000; padding: 5px; width: {{ $is2025 ? '58%' : '52%' }}; text-align: left;">
                        {{ $is2025 ? 'Dimensi / Subdimensi Profil Lulusan' : 'Dimensi Profil Pelajar Pancasila' }}
                    </th>
                    @if($is2025)
                        <th style="border: 1px solid #000; padding: 5px; width: 14%; text-align: center;">Berkembang</th>
                        <th style="border: 1px solid #000; padding: 5px; width: 14%; text-align: center;">Cakap</th>
                        <th style="border: 1px solid #000; padding: 5px; width: 14%; text-align: center;">Mahir</th>
                    @else
                        <th style="border: 1px solid #000; padding: 5px; width: 12%; text-align: center;">MB</th>
                        <th style="border: 1px solid #000; padding: 5px; width: 12%; text-align: center;">SB</th>
                        <th style="border: 1px solid #000; padding: 5px; width: 12%; text-align: center;">BSH</th>
                        <th style="border: 1px solid #000; padding: 5px; width: 12%; text-align: center;">SAB</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($project->target_dimensions ?? [] as $dim)
                    @php
                        $rawDimVal = $dimScores[$dim] ?? null;
                        $val = $rawDimVal !== null ? \App\Models\KurnasCocurricularProject::normalizePredicate((string) $rawDimVal, $is2025) : null;
                        $subs = $targetSubMap[$dim] ?? [];
                    @endphp
                    <tr>
                        <td style="border: 1px solid #000; padding: 5px; font-weight: bold;">{{ $dim }}</td>
                        @if($is2025)
                            <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $val === 'Berkembang' ? '✓' : '' }}</td>
                            <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $val === 'Cakap' ? '✓' : '' }}</td>
                            <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $val === 'Mahir' ? '✓' : '' }}</td>
                        @else
                            <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $val === 'MB' ? '✓' : '' }}</td>
                            <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $val === 'SB' ? '✓' : '' }}</td>
                            <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $val === 'BSH' ? '✓' : '' }}</td>
                            <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $val === 'SAB' ? '✓' : '' }}</td>
                        @endif
                    </tr>
                    @foreach($subs as $subName)
                        @php
                            $rawSubVal = $subScores[$dim][$subName] ?? $val;
                            $subVal = $rawSubVal !== null ? \App\Models\KurnasCocurricularProject::normalizePredicate((string) $rawSubVal, $is2025) : null;
                        @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 5px 4px 16px; font-size: 8.5pt;">- {{ $subName }}</td>
                            @if($is2025)
                                <td style="border: 1px solid #000; text-align: center;">{{ $subVal === 'Berkembang' ? '✓' : '' }}</td>
                                <td style="border: 1px solid #000; text-align: center;">{{ $subVal === 'Cakap' ? '✓' : '' }}</td>
                                <td style="border: 1px solid #000; text-align: center;">{{ $subVal === 'Mahir' ? '✓' : '' }}</td>
                            @else
                                <td style="border: 1px solid #000; text-align: center;">{{ $subVal === 'MB' ? '✓' : '' }}</td>
                                <td style="border: 1px solid #000; text-align: center;">{{ $subVal === 'SB' ? '✓' : '' }}</td>
                                <td style="border: 1px solid #000; text-align: center;">{{ $subVal === 'BSH' ? '✓' : '' }}</td>
                                <td style="border: 1px solid #000; text-align: center;">{{ $subVal === 'SAB' ? '✓' : '' }}</td>
                            @endif
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        <div style="font-size: 8.5pt; margin-top: 4px;">
            <strong>{{ $is2025 ? 'Deskripsi Ketercapaian Profil Lulusan:' : 'Catatan Capaian / Proses:' }}</strong>
            <p style="margin: 2px 0 0 0; font-style: italic;">
                {{ $pScore?->resolveDisplayNarrative($project) ?: '-' }}
            </p>
        </div>
    </div>
@empty
    <div style="border: 1px dashed #999; padding: 25px; text-align: center; color: #666;">
        Belum ada kegiatan kokurikuler yang aktif untuk tingkat ini.
    </div>
@endforelse

<div style="font-size: 8pt; color: #555; margin-top: 5px;">
    @if($is2025)
        <em>Keterangan Predikat: Berkembang = Perlu penguatan bertahap | Cakap = Memenuhi capaian standar | Mahir = Melampaui ekspektasi dan konsisten (e-Rapor SMA 2025.1)</em>
    @else
        <em>Keterangan: MB = Mulai Berkembang | SB = Sedang Berkembang | BSH = Berkembang Sesuai Harapan | SAB = Sangat Berkembang</em>
    @endif
</div>

<!-- TANDA TANGAN (KEPALA SEKOLAH DI KIRI!) -->
<table style="width: 100%; margin-top: 20px; font-size: 9.5pt; text-align: center;">
    <tr>
        <!-- KIRI: KEPALA SEKOLAH -->
        <td style="width: 50%; vertical-align: top; position: relative;">
            <p style="margin: 0;">Mengetahui,</p>
            <p style="margin: 2px 0 0 0;">{{ $hmLabel }}</p>
            <div style="height: 55px; position: relative; margin: 2px 0;">
                @if($setting->show_signature_image)
                    @if($setting->school_stamp)
                        <img src="{{ asset('storage/'.$setting->school_stamp) }}" alt="Stempel" style="position: absolute; left: 22%; top: -6px; height: 65px; opacity: 0.85; z-index: 1;">
                    @endif
                    @if($setting->headmaster_signature)
                        <img src="{{ asset('storage/'.$setting->headmaster_signature) }}" alt="TTD Kepsek" style="position: absolute; left: 32%; top: 0; height: 55px; z-index: 2;">
                    @endif
                @endif
            </div>
            <p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $hmName }}</p>
            <p style="margin: 2px 0 0 0;">{{ $nipPrefix }} {{ $hmNip }}</p>
        </td>
        <!-- KANAN: WALI KELAS / KOORDINATOR -->
        @php
            $signer = $projects->first()?->coordinator ?? $schoolClass?->homeroomTeacher;
        @endphp
        <td style="width: 50%; vertical-align: top;">
            <p style="margin: 0;">{{ $setting->report_place ?? 'Lengkong' }}, {{ Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') }}</p>
            <p style="margin: 2px 0 55px 0;">{{ $projects->first()?->coordinator ? 'Koordinator Kokurikuler,' : 'Wali Kelas / Koordinator Kokurikuler,' }}</p>
            <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                {{ $signer?->formatted_name ?? $signer?->name ?? 'Wali Kelas / Koordinator Kokurikuler' }}
            </p>
            <p style="margin: 2px 0 0 0;">
                {{ $nipPrefix }} {{ $signer?->nip ?? '-' }}
            </p>
        </td>
    </tr>
</table>
