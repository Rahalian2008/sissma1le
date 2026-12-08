@php
    $el = $slip['earlyLeave'];
    $homeroomTeacher = $slip['homeroomTeacher'];
    $resolvedPicketOfficerName = $slip['resolvedPicketOfficerName'] ?? 'Petugas Piket';
    $resolvedPicketOfficerNip = $slip['resolvedPicketOfficerNip'] ?? '-';
    $elDate = \Carbon\Carbon::parse($el->date);
@endphp

<div class="permit-slip-half-a4">
    <div class="slip-top">
        <!-- Kop Surat Resmi (Skala Ringkas ½ A4) -->
        <div class="half-a4-kop">
            <x-print-kop :school="$school" />
        </div>

        <!-- Judul Surat (Tanpa Nomor Surat Sesuai Ketentuan) -->
        <div class="title-block">
            <h3>SURAT IZIN PULANG CEPAT</h3>
        </div>

        <p style="text-align: justify; margin: 4px 0 5px 0; text-indent: 22px; font-size: 9pt; line-height: 1.32;">
            Menerangkan dengan sebenarnya bahwa siswa yang tercantum di bawah ini:
        </p>

        <!-- Biodata Ringkas 2 Kolom agar hemat ruang vertikal (pas ½ A4) -->
        <table class="meta-table">
            <tr>
                <td class="label">Nama Lengkap Siswa</td>
                <td class="colon">:</td>
                <td class="value"><strong>{{ strtoupper($el->student?->name ?? '-') }}</strong></td>
                <td class="label" style="width: 14%;">Kelas</td>
                <td class="colon">:</td>
                <td style="width: 24%;"><strong>{{ $el->student?->schoolClass?->name ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="label">NIS / NISN</td>
                <td class="colon">:</td>
                <td class="value">{{ $el->student?->nis ?? '-' }} / {{ $el->student?->nisn ?? '-' }}</td>
                <td class="label" style="width: 14%;">Jenis Kelamin</td>
                <td class="colon">:</td>
                <td>{{ $el->student?->gender === 'L' ? 'Laki-laki' : ($el->student?->gender === 'P' ? 'Perempuan' : '-') }}</td>
            </tr>
        </table>

        <div class="info-box">
            <table class="meta-table" style="margin: 0;">
                <tr>
                    <td class="label">Hari, Tanggal</td>
                    <td class="colon">:</td>
                    <td style="width: 34%;"><strong>{{ $elDate->translatedFormat('l, d F Y') }}</strong></td>
                    <td class="label" style="width: 16%;">Jam Pulang</td>
                    <td class="colon">:</td>
                    <td><strong style="color: #b45309;">Pukul {{ $el->leave_time }} WIB</strong></td>
                </tr>
                <tr>
                    <td class="label">Kategori Alasan</td>
                    <td class="colon">:</td>
                    <td colspan="4"><strong>{{ $el->reason_category }}</strong> &mdash; {{ $el->reason }}</td>
                </tr>
                @if($el->pickup_name)
                    <tr>
                        <td class="label">Nama Penjemput</td>
                        <td class="colon">:</td>
                        <td colspan="4">
                            <strong>{{ $el->pickup_name }}</strong>
                            ({{ $el->pickup_relationship ?? 'Keluarga' }})
                            @if($el->pickup_phone) &bull; Telp: {{ $el->pickup_phone }} @endif
                        </td>
                    </tr>
                @endif
            </table>
        </div>

        <p style="text-align: justify; margin: 5px 0 8px 0; text-indent: 22px; font-size: 9pt; line-height: 1.35;">
            Demikian surat izin pulang cepat ini diberikan untuk dipergunakan sebagaimana mestinya sebagai dokumen resmi sekolah.
        </p>
    </div>

    <div class="slip-bottom">
        <!-- Tanda Tangan 4 Pihak -->
        <table class="signatures">
            <tr>
                <td>
                    &nbsp;<br>
                    Pemohon (Siswa),
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $el->student?->name ?? 'Siswa' }}</div>
                    <div class="sig-title">NIS: {{ $el->student?->nis ?? '-' }}</div>
                </td>
                <td>
                    &nbsp;<br>
                    Orang Tua / Wali Siswa,
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $el->pickup_name ?: ($el->student?->parent_name ?: '( ........................... )') }}</div>
                    <div class="sig-title">{{ $el->pickup_relationship ?: 'Orang Tua / Wali' }}</div>
                </td>
                <td>
                    &nbsp;<br>
                    Wali Kelas {{ $el->student?->schoolClass?->name ?? '' }},
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $homeroomTeacher?->name ?? '( ........................... )' }}</div>
                    <div class="sig-title">NIP/NUPTK: {{ $homeroomTeacher?->nip ?? '-' }}</div>
                </td>
                <td>
                    {{ $school->city ?? 'Lengkong' }}, {{ $elDate->translatedFormat('d M Y') }}<br>
                    Petugas Piket ({{ $elDate->translatedFormat('l') }}),
                    <div class="sig-space">
                        @if($el->status === 'APPROVED')
                            <div class="watermark-valid">&#10003; DIVERIFIKASI</div>
                        @endif
                    </div>
                    <div class="sig-name">{{ $resolvedPicketOfficerName }}</div>
                    <div class="sig-title">NIP/NUPTK: {{ $resolvedPicketOfficerNip }}</div>
                </td>
            </tr>
        </table>

        <!-- Arsip & Pemeriksaan Pos Satpam Ringkas -->
        <div class="bottom-notes-grid">
            <div class="school-archive-alert">
                <strong>&#128204; CATATAN PENTING ARSIP KETERTIBAN SEKOLAH:</strong>
                Surat ini <strong>wajib ditandatangani oleh Orang Tua/Wali Siswa</strong> dan <strong>dikembalikan ke sekolah</strong> pada hari berikutnya.
            </div>
            <div class="pos-security-note">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                    <div>
                        <strong>POS SATPAM:</strong> Verifikasi surat &amp; penjemput sebelum gerbang dibuka.<br>
                        Kode: <code>{{ $el->qr_code_token ? substr($el->qr_code_token, 0, 12) : substr(md5((string) $el->id), 0, 12) }}</code>
                    </div>
                    <div style="text-align: center; min-width: 110px; border-left: 1px dashed #94a3b8; padding-left: 6px;">
                        Paraf Satpam:<br><br>( .................... )
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
