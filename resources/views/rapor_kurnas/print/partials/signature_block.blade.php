@php
    $showImg = (bool) ($setting->show_signature_image ?? true);
    $ksPos = $setting->headmaster_signature_position ?? 'left_parallel';
    $ksRawLabel = trim((string) ($setting->headmaster_label ?? 'Kepala Sekolah,'));
    $ksLabel = str_contains(strtolower($ksRawLabel), 'kepala sekolah') ? $ksRawLabel : ($ksRawLabel ? $ksRawLabel.' / Kepala Sekolah,' : 'Kepala Sekolah,');
    $nipLabel = $setting->nip_label ?? 'NIP.';
    $ksName = $setting->headmaster_name ?? ($identity->headmaster_name ?? '-');
    $ksNip = $setting->headmaster_nip ?? ($identity->headmaster_nip ?? '-');
    $ksSigUrl = $showImg && ! empty($setting->headmaster_signature) ? asset('storage/'.$setting->headmaster_signature) : null;
    $stampUrl = $showImg && ! empty($setting->school_stamp) ? asset('storage/'.$setting->school_stamp) : null;

    $walas = $schoolClass?->homeroomTeacher ?? null;
    $showWalasName = (bool) ($setting->show_homeroom_name ?? true);
    $walasName = $showWalasName && $walas?->name ? $walas->name : '...........................................';
    $walasNip = $showWalasName ? ($walas?->nip ?: ($walas?->nuptk ?? '-')) : '.......................';
    $walasSigUrl = $showImg && ! empty($walas?->signature_path) ? asset('storage/'.$walas->signature_path) : null;

    $reportPlace = $setting->report_place ?? 'Sukabumi';
    $formattedDate = $displayDate ?? ($setting->report_date ? \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') : now()->translatedFormat('d F Y'));
    $includeParent = $showParent ?? true;
    $includeHomeroom = $showHomeroom ?? true;
@endphp

<div style="page-break-inside: avoid; margin-top: 14px; font-size: 9.5pt;">
    @if($ksPos === 'bottom_center')
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                @if($includeParent)
                    <td style="width: 50%; border: none; vertical-align: top; padding-left: 16px;">
                        <div>Orang Tua / Wali Murid,</div>
                        <div style="height: 56px;"></div>
                        <div><u>..........................................</u></div>
                    </td>
                @endif
                @if($includeHomeroom)
                    <td style="width: {{ $includeParent ? '50%' : '100%' }}; border: none; vertical-align: top; padding-left: {{ $includeParent ? '60px' : '310px' }};">
                        <div>{{ $reportPlace }}, {{ $formattedDate }}</div>
                        <div>Wali Kelas,</div>
                        <div style="height: 56px; display: flex; align-items: flex-end;">
                            @if($walasSigUrl)
                                <img src="{{ $walasSigUrl }}" alt="TTD Wali Kelas" style="max-height: 52px; object-fit: contain;">
                            @endif
                        </div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $walasName }}</div>
                        <div>{{ $nipLabel }} {{ $walasNip }}</div>
                    </td>
                @endif
            </tr>
        </table>

        <div style="text-align: center; margin-top: 14px;">
            <div>Mengetahui,</div>
            <div>{{ $ksLabel }}</div>
            <div style="position: relative; display: inline-block; min-width: 180px; height: 58px; margin: 2px auto;">
                @if($stampUrl)
                    <img src="{{ $stampUrl }}" alt="Stempel Sekolah" style="position: absolute; left: 8px; top: -4px; height: 56px; opacity: 0.85;">
                @endif
                @if($ksSigUrl)
                    <img src="{{ $ksSigUrl }}" alt="TTD Kepala Sekolah" style="position: relative; height: 54px; object-fit: contain; margin: 0 auto;">
                @endif
            </div>
            <div style="font-weight: 700; text-decoration: underline;">{{ $ksName }}</div>
            <div>{{ $nipLabel }} {{ $ksNip }}</div>
        </div>
    @else
        <!-- Format Resmi e-Rapor SMA 2025.1: Kepala Sekolah KIRI (Mengetahui), Wali Kelas KANAN, Ortu di bawah / tengah -->
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td style="width: {{ $includeParent ? '34%' : '52%' }}; border: none; vertical-align: top;">
                    <div>Mengetahui,</div>
                    <div>{{ $ksLabel }}</div>
                    <div style="position: relative; height: 58px; margin: 2px 0;">
                        @if($stampUrl)
                            <img src="{{ $stampUrl }}" alt="Stempel Sekolah" style="position: absolute; left: -8px; top: -4px; height: 56px; opacity: 0.85;">
                        @endif
                        @if($ksSigUrl)
                            <img src="{{ $ksSigUrl }}" alt="TTD Kepala Sekolah" style="position: relative; height: 54px; object-fit: contain;">
                        @endif
                    </div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $ksName }}</div>
                    <div>{{ $nipLabel }} {{ $ksNip }}</div>
                </td>

                @if($includeParent)
                    <td style="width: 30%; border: none; vertical-align: top; padding-left: 12px;">
                        <div>Orang Tua / Wali Murid,</div>
                        <div style="height: 58px;"></div>
                        <div><u>..................................</u></div>
                    </td>
                @endif

                @if($includeHomeroom)
                    <td style="width: {{ $includeParent ? '36%' : '48%' }}; border: none; vertical-align: top; padding-left: 14px;">
                        <div>{{ $reportPlace }}, {{ $formattedDate }}</div>
                        <div>Wali Kelas,</div>
                        <div style="height: 58px; display: flex; align-items: flex-end;">
                            @if($walasSigUrl)
                                <img src="{{ $walasSigUrl }}" alt="TTD Wali Kelas" style="max-height: 52px; object-fit: contain;">
                            @endif
                        </div>
                        <div style="font-weight: 700; text-decoration: underline;">{{ $walasName }}</div>
                        <div>{{ $nipLabel }} {{ $walasNip }}</div>
                    </td>
                @endif
            </tr>
        </table>
    @endif
</div>
