@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $cityName = $identity->city ?? 'KABUPATEN SUKABUMI';
    $provinceName = $identity->province ?? 'JAWA BARAT';
@endphp

<div style="min-height: 248mm; display: flex; flex-direction: column; justify-content: space-between; text-align: center; padding: 14mm 10mm 10mm 10mm; box-sizing: border-box;">
    <!-- Logo Tut Wuri Handayani & Judul Sampul Standar e-Rapor SMA 2025.1 -->
    <div style="margin-top: 8mm;">
        <img src="{{ asset('images/logo-tutwuri.png') }}"
             onerror="this.onerror=null; this.src='{{ asset('images/logo-tutwuri.svg') }}';"
             alt="Logo Tut Wuri Handayani"
             style="width: 112px; height: 112px; object-fit: contain; margin: 0 auto 14mm auto; display: block;">

        <div style="font-size: 20pt; font-weight: 800; letter-spacing: 1px; line-height: 1.4; text-transform: uppercase;">
            RAPOR<br>
            PESERTA DIDIK<br>
            SEKOLAH MENENGAH ATAS<br>
            (SMA)
        </div>
    </div>

    <!-- Kotak Nama & NISN/NIS Peserta Didik -->
    <div style="width: 82%; margin: 14mm auto;">
        <div style="font-size: 11pt; font-weight: 600; margin-bottom: 6px;">
            Nama Peserta Didik:
        </div>
        <div style="border: 1.5px solid #000; padding: 10px 14px; font-size: 13pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 18px;">
            {{ $student->name }}
        </div>

        <div style="font-size: 11pt; font-weight: 600; margin-bottom: 6px;">
            NISN / NIS:
        </div>
        <div style="border: 1.5px solid #000; padding: 8px 14px; font-size: 12pt; font-weight: 700; letter-spacing: 0.5px;">
            {{ $student->nisn ?? '-' }} / {{ $student->nis ?? '-' }}
        </div>
    </div>

    <!-- Footer Resmi Kementerian -->
    <div style="margin-bottom: 4mm;">
        <div style="font-size: 10pt; font-weight: 700; margin-bottom: 12px; text-transform: uppercase;">
            {{ strtoupper($schoolName) }}<br>
            <span style="font-size: 9pt; font-weight: 600;">{{ strtoupper($cityName) }} — {{ strtoupper($provinceName) }}</span>
        </div>

        <div style="font-size: 12.5pt; font-weight: 800; letter-spacing: 0.4px; line-height: 1.45; text-transform: uppercase;">
            KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH<br>
            REPUBLIK INDONESIA
        </div>
    </div>
</div>
