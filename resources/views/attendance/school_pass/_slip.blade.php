@php
    $permitItem = $slip['permit'];
    $firstStudent = $slip['firstStudent'];
    $homeroomTeacher = $slip['homeroomTeacher'];
    $resolvedPicketOfficerName = $slip['resolvedPicketOfficerName'] ?? 'Petugas Piket';
    $resolvedPicketOfficerNip = $slip['resolvedPicketOfficerNip'] ?? '-';
    $permitDate = \Carbon\Carbon::parse($permitItem->date);
    $studentsList = $permitItem->students;
@endphp

<div class="permit-slip-half-a4">
    <div class="slip-top">
        <!-- Kop Surat Resmi (Skala Ringkas ½ A4) -->
        <div class="half-a4-kop">
            <x-print-kop :school="$school" />
        </div>

        <!-- Judul Dokumen (Tanpa Nomor Surat Sesuai Ketentuan) -->
        <div class="title-block">
            <h3>SURAT IZIN KELUAR LINGKUNGAN SEKOLAH (SEMENTARA)</h3>
        </div>

        <!-- Tabel Siswa Ringkas -->
        <table class="table-students">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 41%;">Nama Lengkap Siswa</th>
                    <th style="width: 24%;">NIS / NISN</th>
                    <th style="width: 22%;">Kelas</th>
                    <th style="width: 8%;">L/P</th>
                </tr>
            </thead>
            <tbody>
                @foreach($studentsList->take(4) as $idx => $st)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ strtoupper($st->name) }}</strong></td>
                        <td style="text-align: center;">{{ $st->nis ?: '-' }} / {{ $st->nisn ?: '-' }}</td>
                        <td style="text-align: center;">{{ $st->schoolClass?->name ?? '-' }}</td>
                        <td style="text-align: center;">{{ $st->gender === 'L' ? 'L' : ($st->gender === 'P' ? 'P' : '-') }}</td>
                    </tr>
                @endforeach
                @if($studentsList->count() > 4)
                    <tr>
                        <td colspan="5" style="text-align: center; font-style: italic; font-size: 7.5pt;">
                            + {{ $studentsList->count() - 4 }} siswa lainnya: {{ $studentsList->slice(4)->pluck('name')->implode(', ') }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- Rincian Izin 2 Kolom Ringkas -->
        @php
            $formattedOutTime = strlen((string) $permitItem->out_time) >= 5 ? substr((string) $permitItem->out_time, 0, 5) : $permitItem->out_time;
            $formattedBackTime = $permitItem->expected_back_time
                ? (strlen((string) $permitItem->expected_back_time) >= 5 ? substr((string) $permitItem->expected_back_time, 0, 5) : $permitItem->expected_back_time)
                : null;
            $formattedActualBackTime = $permitItem->actual_back_time
                ? (strlen((string) $permitItem->actual_back_time) >= 5 ? substr((string) $permitItem->actual_back_time, 0, 5) : $permitItem->actual_back_time)
                : null;
        @endphp
        <div class="info-box">
            <table class="meta-table" style="margin: 0;">
                <tr>
                    <td class="label">Hari, Tanggal</td>
                    <td class="colon">:</td>
                    <td style="width: 31%;"><strong>{{ $permitDate->translatedFormat('l, d M Y') }}</strong></td>
                    <td class="label" style="width: 16%;">Waktu Keluar</td>
                    <td class="colon">:</td>
                    <td><strong>{{ $formattedOutTime }} WIB</strong> @if($formattedBackTime) (Kembali: {{ $formattedBackTime }} WIB) @endif</td>
                </tr>
                <tr>
                    <td class="label">Keperluan / Tujuan</td>
                    <td class="colon">:</td>
                    <td colspan="4">
                        <strong>{{ $permitItem->purpose }}</strong>
                        @if($permitItem->destination) &bull; Lokasi: <strong>{{ $permitItem->destination }}</strong> @endif
                        @if($permitItem->accompanied_by) &bull; Pendamping: {{ $permitItem->accompanied_by }} @endif
                    </td>
                </tr>
                <tr>
                    <td class="label">Rincian Urusan</td>
                    <td class="colon">:</td>
                    <td colspan="4">
                        {{ $permitItem->reason }} &mdash;
                        @if($permitItem->is_returning)
                            <span style="color: #047857; font-weight: bold;">[WAJIB KEMBALI] Melapor ke Pos Satpam &amp; Piket saat tiba.</span>
                        @else
                            <span>Diizinkan tidak kembali ke sekolah (Dispensasi resmi).</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <div style="font-size: 7.6pt; color: #333; margin: 3px 0 4px 0; line-height: 1.2;">
            <strong>Ketentuan:</strong> Wajib berseragam rapi, menunjukkan surat ini ke Pos Satpam saat keluar &amp; masuk, serta tidak singgah ke lokasi di luar tujuan.
        </div>
    </div>

    <div class="slip-bottom">
        <!-- Tanda Tangan 3 Pihak -->
        <table class="signatures">
            <tr>
                <td>
                    &nbsp;<br>
                    Pemohon (Siswa),
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $firstStudent?->name ?? 'Perwakilan Siswa' }}</div>
                    <div class="sig-title">NIS: {{ $firstStudent?->nis ?? '-' }}</div>
                </td>
                <td>
                    &nbsp;<br>
                    Wali Kelas {{ $firstStudent?->schoolClass?->name ?? '' }},
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $homeroomTeacher?->name ?? '( ........................... )' }}</div>
                    <div class="sig-title">NIP/NUPTK: {{ $homeroomTeacher?->nip ?? '-' }}</div>
                </td>
                <td>
                    {{ $school->city ?? 'Lengkong' }}, {{ $permitDate->translatedFormat('d M Y') }}<br>
                    Petugas Piket ({{ $permitDate->translatedFormat('l') }}),
                    <div class="sig-space">
                        @if($permitItem->status !== 'PENDING')
                            <div class="watermark-valid">&#10003; RESMI TERVERIFIKASI</div>
                        @endif
                    </div>
                    <div class="sig-name">{{ $resolvedPicketOfficerName }}</div>
                    <div class="sig-title">NIP/NUPTK: {{ $resolvedPicketOfficerNip }}</div>
                </td>
            </tr>
        </table>

        <!-- Lembar Kontrol Pos Satpam Gerbang -->
        <table class="pos-security-table">
            <thead>
                <tr>
                    <th colspan="5" style="text-align: left; background: #e2e8f0; font-size: 7pt; padding: 1.5px 4px;">
                        LEMBAR KONTROL POS PENJAGAAN SATPAM / GERBANG SEKOLAH:
                    </th>
                </tr>
                <tr>
                    <th style="width: 18%;">Jam Keluar</th>
                    <th style="width: 24%;">Paraf Satpam Keluar</th>
                    <th style="width: 20%;">Jam Kembali</th>
                    <th style="width: 24%;">Paraf Satpam Masuk</th>
                    <th style="width: 14%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $formattedOutTime }} WIB</td>
                    <td>( ...................... )</td>
                    <td>
                        @if($formattedActualBackTime)
                            <strong>{{ $formattedActualBackTime }} WIB</strong>
                        @else
                            ..... : ..... WIB
                        @endif
                    </td>
                    <td>( ...................... )</td>
                    <td style="font-size: 6.8pt; color: #475569;">
                        {{ $permitItem->actual_back_time ? 'Telah Kembali' : 'Di Luar' }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
