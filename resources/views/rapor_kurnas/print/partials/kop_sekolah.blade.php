@php
    $kopPercent = max(40, min(100, (int) ($kopWidthPct ?? ($setting->skl_kop_percentage ?? 100))));
    $customKopUrl = isset($setting) ? $setting->resolvedKopImageUrl($identity ?? null) : null;
    $pemdaLogoUrl = isset($setting) ? $setting->resolvedPemdaLogoUrl($identity ?? null) : asset('images/logo-jabar.png');
    $schoolLogoUrl = isset($setting) ? $setting->resolvedSchoolLogoUrl($identity ?? null) : asset('images/logo-sma1.png');
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $provinceName = $identity->province ?? ($school['school_province'] ?? 'JAWA BARAT');
    $branchOffice = $identity->branch_office ?? 'CABANG DINAS PENDIDIKAN WILAYAH V';
    $schoolAddress = $identity->address ?? ($school['school_address'] ?? 'Jalan Raya Tegalega, Kecamatan Lengkong, Kabupaten Sukabumi');
    $postalCode = $identity->postal_code ?? '43174';
    $schoolEmail = $identity->email ?? 'sman1lengkong@gmail.com';
    $schoolWeb = $identity->website ?? 'https://sman1lengkong.school';
    $drawDoubleRule = $showDoubleBorder ?? true;
@endphp

<div style="width: {{ $kopPercent }}%; margin: 0 auto {{ $drawDoubleRule ? '10px' : '4px' }} auto;">
    @if($customKopUrl)
        <div style="text-align: center;">
            <img src="{{ $customKopUrl }}" alt="Kop Sekolah" style="width: 100%; max-height: 118px; object-fit: contain; display: block; margin: 0 auto;">
        </div>
    @else
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td style="width: 72px; text-align: left; vertical-align: middle; border: none; padding: 0;">
                    <img src="{{ $pemdaLogoUrl }}" alt="Logo Pemda" style="width: 64px; height: 70px; object-fit: contain;">
                </td>
                <td style="text-align: center; vertical-align: middle; border: none; padding: 0 6px; line-height: 1.25;">
                    <div style="font-size: 9.5pt; font-weight: bold; text-transform: uppercase;">
                        PEMERINTAH DAERAH PROVINSI {{ strtoupper($provinceName) }}
                    </div>
                    <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase;">
                        DINAS PENDIDIKAN
                    </div>
                    <div style="font-size: 10pt; font-weight: bold; text-transform: uppercase;">
                        {{ strtoupper($branchOffice) }}
                    </div>
                    <div style="font-size: 13pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.3px; margin-top: 1px;">
                        {{ strtoupper($schoolName) }}
                    </div>
                    <div style="font-size: 8.5pt; margin-top: 2px;">
                        {{ $schoolAddress }}@if($postalCode && ! str_contains($schoolAddress, $postalCode)) Kode Pos {{ $postalCode }}@endif
                    </div>
                    <div style="font-size: 8pt;">
                        Pos-el: {{ $schoolEmail }} &nbsp;&nbsp; Laman: {{ $schoolWeb }}
                    </div>
                </td>
                <td style="width: 72px; text-align: right; vertical-align: middle; border: none; padding: 0;">
                    <img src="{{ $schoolLogoUrl }}" alt="Logo Sekolah" style="width: 64px; height: 70px; object-fit: contain;">
                </td>
            </tr>
        </table>
    @endif

    @if($drawDoubleRule)
        <div style="border-top: 2.5px solid #000; border-bottom: 1px solid #000; height: 2px; margin-top: 5px;"></div>
    @endif
</div>
