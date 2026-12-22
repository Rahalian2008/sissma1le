@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $schoolAddress = $identity->address ?? ($school['school_address'] ?? 'Jl. Raya Tegalega Kec. Lengkong Kab. Sukabumi');
    $grade = $schoolClass->grade ?? 'X';
    $fase = $grade === 'X' ? 'E' : 'F';
    $semesterNum = (int) $setting->semester;
    $semesterLabel = ($setting->semester_ordinal ?: $semesterNum).' ('.($semesterNum % 2 === 1 ? 'Ganjil' : 'Genap').')';
    $yearLabel = $setting->academicYear->name ?? '2025/2026';

    $scoreMap = $scores
        ->filter(fn ($sc) => $sc->courseClass?->subject_id)
        ->sortBy(fn ($sc): int => $sc->score !== null ? 1 : 0)
        ->keyBy(fn ($sc) => $sc->courseClass->subject_id);
    $combinedSubjects = $combinedSubjects ?? collect();
    $combinedSourceIds = $combinedSubjects
        ->flatMap(fn ($cb) => is_array($cb->source_subject_ids) ? $cb->source_subject_ids : [])
        ->unique()
        ->values();
    $groupedSubjects = $subjectGroups->groupBy('group_type');
    $usesKokurikuler2025 = $setting->usesKokurikuler2025();
    $predicateLabels = \App\Models\KurnasCocurricularProject::PREDICATE_LABELS;
    $ekskulPrefix = $usesKokurikuler2025 ? 'C.' : 'B.';
    $attendancePrefix = $usesKokurikuler2025 ? 'D.' : 'C.';
    $notesPrefix = $usesKokurikuler2025 ? 'E.' : 'D.';
@endphp

<div>
    <!-- Judul Dokumen Rapor Resmi Kemendikdasmen -->
    <div style="text-align: center; margin-bottom: 10px;">
        <div style="font-size: 12pt; font-weight: 800; letter-spacing: 0.4px; text-transform: uppercase;">
            LAPORAN HASIL BELAJAR (RAPOR)
        </div>
    </div>

    <!-- Identitas Singkat 2 Kolom Standar e-Rapor SMA 2025.1 -->
    <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 12px; border: none;">
        <tr>
            <td style="width: 17%; border: none; padding: 2px 3px;">Nama Peserta Didik</td>
            <td style="width: 2%; border: none; padding: 2px 2px;">:</td>
            <td style="width: 39%; border: none; padding: 2px 3px; font-weight: 700; text-transform: uppercase;">{{ $student->name }}</td>
            <td style="width: 16%; border: none; padding: 2px 3px;">Kelas</td>
            <td style="width: 2%; border: none; padding: 2px 2px;">:</td>
            <td style="width: 24%; border: none; padding: 2px 3px; font-weight: 700;">{{ $schoolClass->name ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 3px;">NIS / NISN</td>
            <td style="border: none; padding: 2px 2px;">:</td>
            <td style="border: none; padding: 2px 3px;">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
            <td style="border: none; padding: 2px 3px;">Fase</td>
            <td style="border: none; padding: 2px 2px;">:</td>
            <td style="border: none; padding: 2px 3px;">{{ $fase }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 3px;">Sekolah</td>
            <td style="border: none; padding: 2px 2px;">:</td>
            <td style="border: none; padding: 2px 3px; font-weight: 700;">{{ strtoupper($schoolName) }}</td>
            <td style="border: none; padding: 2px 3px;">Semester</td>
            <td style="border: none; padding: 2px 2px;">:</td>
            <td style="border: none; padding: 2px 3px;">{{ $semesterLabel }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 3px; vertical-align: top;">Alamat</td>
            <td style="border: none; padding: 2px 2px; vertical-align: top;">:</td>
            <td style="border: none; padding: 2px 3px; vertical-align: top;">{{ $schoolAddress }}</td>
            <td style="border: none; padding: 2px 3px; vertical-align: top;">Tahun Pelajaran</td>
            <td style="border: none; padding: 2px 2px; vertical-align: top;">:</td>
            <td style="border: none; padding: 2px 3px; vertical-align: top;">{{ $yearLabel }}</td>
        </tr>
    </table>

    <!-- A. NILAI AKADEMIK / INTRAKURIKULER -->
    <div style="font-weight: 700; font-size: 10pt; margin: 8px 0 4px 0;">
        A. Nilai Akademik
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 12px;">
        <thead>
            <tr style="background-color: #f1f5f9;">
                <th style="width: 34px; border: 1px solid #000; padding: 6px 4px; text-align: center;">No</th>
                <th style="width: 28%; border: 1px solid #000; padding: 6px 8px; text-align: left;">Mata Pelajaran</th>
                <th style="width: 62px; border: 1px solid #000; padding: 6px 4px; text-align: center;">Nilai Akhir</th>
                <th style="border: 1px solid #000; padding: 6px 8px; text-align: left;">Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            @php
                $no = 1;
                $renderedCombined = false;
            @endphp
            @forelse($groupedSubjects as $groupType => $groups)
                @php
                    $hasNonCombinedRow = $groups->contains(fn ($sg) => ! $combinedSourceIds->contains($sg->subject_id));
                @endphp
                @if($hasNonCombinedRow || (! $renderedCombined && $combinedSubjects->isNotEmpty()))
                    <tr>
                        <td colspan="4" style="border: 1px solid #000; padding: 5px 8px; font-weight: 700; background-color: #f8fafc;">
                            {{ $setting->subjectGroupName((string) $groupType) }}
                        </td>
                    </tr>

                    @if(! $renderedCombined && $combinedSubjects->isNotEmpty())
                        @php $renderedCombined = true; @endphp
                        @foreach($combinedSubjects as $cb)
                            @php
                                $srcIds = is_array($cb->source_subject_ids) ? $cb->source_subject_ids : [];
                                $cbScores = $scores->filter(fn ($sc) => in_array($sc->courseClass->subject_id ?? 0, $srcIds, true));
                                $validNumeric = $cbScores->whereNotNull('score');
                                $cbAvg = $validNumeric->isNotEmpty() ? round((float) $validNumeric->avg('score')) : null;
                                $cbDesc = $cbScores
                                    ->filter(fn ($sc) => filled($sc->full_description))
                                    ->map(fn ($sc) => ($sc->courseClass->subject->name ?? '').': '.$sc->full_description)
                                    ->implode("\n");
                            @endphp
                            <tr>
                                <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;">{{ $no++ }}</td>
                                <td style="border: 1px solid #000; padding: 5px 8px; vertical-align: top; font-weight: 600;">{{ $cb->combined_name }}</td>
                                <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top; font-weight: 700;">{{ $cbAvg !== null ? number_format($cbAvg, 0) : '-' }}</td>
                                <td style="border: 1px solid #000; padding: 5px 8px; vertical-align: top; text-align: justify;">{!! nl2br(e($cbDesc ?: '-')) !!}</td>
                            </tr>
                        @endforeach
                    @endif

                    @foreach($groups as $sg)
                        @if($combinedSourceIds->contains($sg->subject_id))
                            @continue
                        @endif
                        @php $sc = $scoreMap->get($sg->subject_id); @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;">{{ $no++ }}</td>
                            <td style="border: 1px solid #000; padding: 5px 8px; vertical-align: top;">{{ $sg->resolvedName() }}</td>
                            <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top; font-weight: 700;">
                                {{ $sc && $sc->score !== null ? number_format((float) $sc->score, 0) : '-' }}
                            </td>
                            <td style="border: 1px solid #000; padding: 5px 8px; vertical-align: top; text-align: justify;">
                                {!! nl2br(e($sc?->full_description ?: '-')) !!}
                            </td>
                        </tr>
                    @endforeach
                @endif
            @empty
                <tr>
                    <td colspan="4" style="border: 1px solid #000; padding: 8px; text-align: center;">
                        Belum ada data nilai mata pelajaran untuk semester ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- B. KOKURIKULER TERINTEGRASI (PPA 2025 / e-Rapor SMA Versi 2025.1) -->
    @if($usesKokurikuler2025)
        <div style="page-break-inside: avoid; margin-bottom: 12px;">
            <div style="font-weight: 700; font-size: 10pt; margin-bottom: 4px;">
                B. Kokurikuler (Dimensi Profil Lulusan — PPA 2025)
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 9pt;">
                <thead>
                    <tr style="background-color: #f1f5f9;">
                        <th style="width: 34px; border: 1px solid #000; padding: 5px 4px; text-align: center;">No</th>
                        <th style="width: 34%; border: 1px solid #000; padding: 5px 8px; text-align: left;">Tema &amp; Kegiatan Kokurikuler</th>
                        <th style="border: 1px solid #000; padding: 5px 8px; text-align: left;">Capaian Dimensi Profil Lulusan &amp; Catatan Proses</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($projects ?? collect() as $pIdx => $proj)
                        @php
                            $cScore = ($cocurricularScores ?? collect())->get($proj->id);
                            $scoped = $cScore?->scopedDimensionsFor($proj) ?? ['dimension_scores' => [], 'subdimension_scores' => []];
                            $dimScores = $scoped['dimension_scores'];
                            $subScores = $scoped['subdimension_scores'];
                            $subMap = is_array($proj->dimension_subdimensions) ? $proj->dimension_subdimensions : [];
                        @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;">{{ $pIdx + 1 }}</td>
                            <td style="border: 1px solid #000; padding: 5px 8px; vertical-align: top;">
                                <div style="font-weight: 700;">{{ $proj->theme }}</div>
                                <div style="margin-top: 2px;">{{ $proj->title }}</div>
                                @if($proj->final_goal || $proj->description)
                                    <div style="font-size: 8pt; color: #334155; margin-top: 3px;">
                                        <strong>Tujuan:</strong> {{ $proj->final_goal ?: $proj->description }}
                                    </div>
                                @endif
                            </td>
                            <td style="border: 1px solid #000; padding: 5px 8px; vertical-align: top; line-height: 1.4;">
                                @php
                                    $narrativeText = $cScore?->resolveDisplayNarrative($proj);
                                @endphp
                                @if(!empty($narrativeText))
                                    <div style="text-align: justify; margin-bottom: 4px;">
                                        {{ $narrativeText }}
                                    </div>
                                @endif
                                @if($cScore && ! empty($dimScores))
                                    <div style="font-size: 8.5pt; color: #1e293b; border-top: 1px dashed #cbd5e1; padding-top: 3px;">
                                        @foreach($proj->target_dimensions ?? [] as $dim)
                                            @if(isset($dimScores[$dim]))
                                                @php
                                                    $predCode = \App\Models\KurnasCocurricularProject::normalizePredicate((string) $dimScores[$dim], true);
                                                @endphp
                                                <div style="margin-bottom: 2px;">
                                                    <strong>• {{ $dim }}:</strong> {{ $predCode }}
                                                    @if(!empty($subMap[$dim]))
                                                        <span style="color: #475569;">
                                                            (@foreach($subMap[$dim] as $sIdx => $subName){{ $sIdx > 0 ? '; ' : '' }}{{ $subName }}: {{ \App\Models\KurnasCocurricularProject::normalizePredicate((string) ($subScores[$dim][$subName] ?? $predCode), true) }}@endforeach)
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @elseif(empty($narrativeText))
                                    <span style="color: #64748b; font-style: italic;">Belum dinilai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td style="border: 1px solid #000; padding: 5px 4px; text-align: center;">-</td>
                            <td style="border: 1px solid #000; padding: 5px 8px;">-</td>
                            <td style="border: 1px solid #000; padding: 5px 8px; font-style: italic;">Belum ada kegiatan kokurikuler tercatat pada semester ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <!-- EKSTRAKURIKULER -->
    <div style="page-break-inside: avoid; margin-bottom: 12px;">
        <div style="font-weight: 700; font-size: 10pt; margin-bottom: 4px;">
            {{ $ekskulPrefix }} Ekstrakurikuler
        </div>
        <table style="width: 100%; border-collapse: collapse; font-size: 9pt;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th style="width: 34px; border: 1px solid #000; padding: 5px 4px; text-align: center;">No</th>
                    <th style="width: 32%; border: 1px solid #000; padding: 5px 8px; text-align: left;">Kegiatan Ekstrakurikuler</th>
                    <th style="width: 16%; border: 1px solid #000; padding: 5px 4px; text-align: center;">Predikat</th>
                    <th style="border: 1px solid #000; padding: 5px 8px; text-align: left;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($extracurriculars as $exIdx => $ex)
                    <tr>
                        <td style="border: 1px solid #000; padding: 5px 4px; text-align: center;">{{ $exIdx + 1 }}</td>
                        <td style="border: 1px solid #000; padding: 5px 8px;">{{ $ex->extracurricular->name ?? '-' }}</td>
                        <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; font-weight: 700;">{{ $ex->predicate ?? '-' }}</td>
                        <td style="border: 1px solid #000; padding: 5px 8px;">{{ $ex->description ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td style="border: 1px solid #000; padding: 5px 4px; text-align: center;">-</td>
                        <td style="border: 1px solid #000; padding: 5px 8px;">-</td>
                        <td style="border: 1px solid #000; padding: 5px 4px; text-align: center;">-</td>
                        <td style="border: 1px solid #000; padding: 5px 8px;">-</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- KETIDAKHADIRAN & CATATAN WALI KELAS + TANGGAPAN ORTU -->
    <div style="page-break-inside: avoid;">
        <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 10px;">
            <tr>
                <td style="width: 38%; border: none; vertical-align: top; padding-right: 10px;">
                    <div style="font-weight: 700; font-size: 10pt; margin-bottom: 4px;">{{ $attendancePrefix }} Ketidakhadiran</div>
                    <table style="width: 100%; border-collapse: collapse; font-size: 9pt;">
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 8px;">Sakit</td>
                            <td style="width: 36%; border: 1px solid #000; padding: 4px 8px; text-align: center;">{{ $homeroom->sick ?? 0 }} hari</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 8px;">Izin</td>
                            <td style="border: 1px solid #000; padding: 4px 8px; text-align: center;">{{ $homeroom->permission ?? 0 }} hari</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 8px;">Tanpa Keterangan</td>
                            <td style="border: 1px solid #000; padding: 4px 8px; text-align: center;">{{ $homeroom->absent ?? 0 }} hari</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 62%; border: none; vertical-align: top;">
                    <div style="font-weight: 700; font-size: 10pt; margin-bottom: 4px;">{{ $notesPrefix }} Catatan Wali Kelas</div>
                    <div style="border: 1px solid #000; padding: 7px 10px; min-height: 58px; font-size: 9pt; text-align: justify;">
                        {!! nl2br(e($homeroom?->note ?? '')) !!}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Tanggapan Orang Tua / Wali (Selalu Ada Sesuai Standar e-Rapor SMA 2025.1) -->
        <div style="margin-bottom: 10px;">
            <div style="font-weight: 700; font-size: 10pt; margin-bottom: 4px;">Tanggapan Orang Tua / Wali Murid</div>
            <div style="border: 1px solid #000; padding: 6px 10px; min-height: 44px; font-size: 9pt;">
                {{ $homeroom?->parent_response ?? $homeroom?->parent_note ?? '' }}
            </div>
        </div>

        @php $promoStatus = $homeroom?->status_promotion ?? $homeroom?->promotion_status ?? null; @endphp
        @if($semesterNum % 2 === 0 && !empty($promoStatus))
            <div style="border: 1.5px solid #000; padding: 6px 10px; font-size: 9.5pt; margin-bottom: 10px;">
                <strong>Keputusan:</strong> Berdasarkan pencapaian seluruh kompetensi pada tahun pelajaran ini, peserta didik dinyatakan
                <strong>{{ strtoupper($promoStatus) }}</strong>.
            </div>
        @endif
    </div>

    <!-- BLOK TANDA TANGAN RESMI -->
    @include('rapor_kurnas.print.partials.signature_block', [
        'setting' => $setting,
        'identity' => $identity,
        'schoolClass' => $schoolClass,
    ])
</div>
