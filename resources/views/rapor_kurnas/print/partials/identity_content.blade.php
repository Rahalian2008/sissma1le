@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $father = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'ayah' || strtolower((string) $p->relation_type) === 'father');
    $mother = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'ibu' || strtolower((string) $p->relation_type) === 'mother');
    $guardian = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'wali' || strtolower((string) $p->relation_type) === 'guardian');

    $fatherName = $father?->name ?? ($student->father_name ?? '-');
    $motherName = $mother?->name ?? ($student->mother_name ?? '-');
    $parentAddress = $father?->address ?: ($mother?->address ?: ($student->address ?? '-'));
    $parentPhone = $father?->phone ?: ($mother?->phone ?: ($student->phone ?? '-'));
    $admissionDateFormatted = $student->admission_date
        ? \Carbon\Carbon::parse($student->admission_date)->translatedFormat('d F Y')
        : ($setting->report_date ? \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') : now()->translatedFormat('d F Y'));
    $birthDateFormatted = $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-';
    $genderLabel = in_array(strtoupper((string) $student->gender), ['L', 'LAKI-LAKI'], true) ? 'Laki-laki' : 'Perempuan';
    $ksSignatureUrl = ($setting->show_signature_image ?? true) && ! empty($setting->headmaster_signature)
        ? asset('storage/'.$setting->headmaster_signature)
        : null;
    $stampUrl = ($setting->show_signature_image ?? true) && ! empty($setting->school_stamp)
        ? asset('storage/'.$setting->school_stamp)
        : null;
@endphp

<!-- HALAMAN 1 PELENGKAP RAPOR: IDENTITAS SEKOLAH (Standar e-Rapor SMA 2025.1) -->
<div style="padding: 6mm 4mm;">
    <div style="text-align: center; margin-bottom: 14px;">
        <div style="font-size: 13pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px;">
            IDENTITAS SEKOLAH
        </div>
        <div style="font-size: 11pt; font-weight: 700; text-transform: uppercase; margin-top: 2px;">
            {{ strtoupper($schoolName) }}
        </div>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 10.5pt; border: none; line-height: 1.65;">
        <tr>
            <td style="width: 34%; border: none; padding: 3px 4px; vertical-align: top;">1. Nama Sekolah</td>
            <td style="width: 3%; border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px; font-weight: 700;">{{ $schoolName }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">2. NPSN</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->npsn ?? '20202265' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">3. NIS / NSS / NDS</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->nss ?? '301020613045' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">4. Alamat Sekolah</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->address ?? ($school['school_address'] ?? '-') }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">5. Kode Pos</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->postal_code ?? '43174' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">6. Kelurahan / Desa</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->village ?? ($school['school_village'] ?? 'Tegalega') }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">7. Kecamatan</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->district ?? 'Kecamatan Lengkong' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">8. Kabupaten / Kota</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->city ?? 'Kabupaten Sukabumi' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">9. Provinsi</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->province ?? 'Jawa Barat' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">10. Website</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->website ?? 'https://sman1lengkong.school' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">11. E-mail</td>
            <td style="border: none; padding: 3px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 3px 4px;">{{ $identity->email ?? 'sman1lengkong@gmail.com' }}</td>
        </tr>
    </table>
</div>

<div style="page-break-before: always;"></div>

<!-- HALAMAN 2 PELENGKAP RAPOR: KETERANGAN TENTANG DIRI PESERTA DIDIK (17 BUTIR RESMI e-RAPOR SMA) -->
<div style="padding: 4mm;">
    <div style="text-align: center; margin-bottom: 12px;">
        <div style="font-size: 12.5pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.3px;">
            KETERANGAN TENTANG DIRI PESERTA DIDIK
        </div>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 10pt; border: none; line-height: 1.45;">
        <tr>
            <td style="width: 38%; border: none; padding: 2px 4px;">1. Nama Peserta Didik (Lengkap)</td>
            <td style="width: 3%; border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px; font-weight: 700; text-transform: uppercase;">{{ $student->name }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">2. Nomor Induk / NISN</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">3. Tempat, Tanggal Lahir</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->birth_place ?? '-' }}, {{ $birthDateFormatted }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">4. Jenis Kelamin</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $genderLabel }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">5. Agama</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->religion ?? 'Islam' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">6. Status dalam Keluarga</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->living_with ?: 'Anak Kandung' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">7. Anak ke</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->child_order ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; vertical-align: top;">8. Alamat Peserta Didik</td>
            <td style="border: none; padding: 2px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->address ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">9. Nomor Telepon Rumah / HP</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->phone ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">10. Sekolah Asal</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->school_origin ?: ($student->previous_school ?? '-') }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">11. Diterima di sekolah ini</td>
            <td style="border: none; padding: 2px 4px;"></td>
            <td style="border: none; padding: 2px 4px;"></td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">a. Di kelas</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $student->admission_class ?: 'X' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">b. Pada tanggal</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $admissionDateFormatted }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">12. Nama Orang Tua</td>
            <td style="border: none; padding: 2px 4px;"></td>
            <td style="border: none; padding: 2px 4px;"></td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">a. Ayah</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $fatherName }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">b. Ibu</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $motherName }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; vertical-align: top;">13. Alamat Orang Tua</td>
            <td style="border: none; padding: 2px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $parentAddress }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">Nomor Telepon Rumah / HP</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $parentPhone }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">14. Pekerjaan Orang Tua</td>
            <td style="border: none; padding: 2px 4px;"></td>
            <td style="border: none; padding: 2px 4px;"></td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">a. Ayah</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $father?->occupation ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">b. Ibu</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $mother?->occupation ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">15. Nama Wali Peserta Didik</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $guardian?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; vertical-align: top;">16. Alamat Wali Peserta Didik</td>
            <td style="border: none; padding: 2px 4px; vertical-align: top;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $guardian?->address ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px; padding-left: 20px;">Nomor Telepon Rumah / HP</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $guardian?->phone ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border: none; padding: 2px 4px;">17. Pekerjaan Wali Peserta Didik</td>
            <td style="border: none; padding: 2px 4px;">:</td>
            <td style="border: none; padding: 2px 4px;">{{ $guardian?->occupation ?? '-' }}</td>
        </tr>
    </table>

    <!-- Pas Foto 3x4 & TTD Kepala Sekolah (Standar e-Rapor SMA 2025.1) -->
    <table style="width: 100%; border-collapse: collapse; border: none; margin-top: 18px; font-size: 10pt;">
        <tr>
            <td style="width: 48%; border: none; vertical-align: top; padding-left: 36px;">
                <div style="width: 3cm; height: 4cm; border: 1px solid #000; display: flex; align-items: center; justify-content: center; overflow: hidden; text-align: center;">
                    @if(!empty($student->photo))
                        <img src="{{ asset('storage/'.$student->photo) }}" alt="Pas Foto {{ $student->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <span style="font-size: 9pt; line-height: 1.4;">Pas Foto<br>3 × 4 cm</span>
                    @endif
                </div>
            </td>
            <td style="width: 52%; border: none; vertical-align: top;">
                <div>{{ $setting->report_place ?? 'Sukabumi' }}, {{ $admissionDateFormatted }}</div>
                <div>{{ $setting->headmaster_label ?? 'Kepala Sekolah,' }}</div>
                <div style="position: relative; height: 64px; margin: 4px 0;">
                    @if($stampUrl)
                        <img src="{{ $stampUrl }}" alt="Stempel" style="position: absolute; left: -12px; top: -4px; height: 62px; opacity: 0.85;">
                    @endif
                    @if($ksSignatureUrl)
                        <img src="{{ $ksSignatureUrl }}" alt="TTD Kepala Sekolah" style="position: relative; height: 58px; object-fit: contain;">
                    @endif
                </div>
                <div style="font-weight: 700; text-decoration: underline;">
                    {{ $setting->headmaster_name ?? ($identity->headmaster_name ?? '-') }}
                </div>
                <div>
                    {{ $setting->nip_label ?? 'NIP.' }} {{ $setting->headmaster_nip ?? ($identity->headmaster_nip ?? '-') }}
                </div>
            </td>
        </tr>
    </table>
</div>
