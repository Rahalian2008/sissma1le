<!-- KETERANGAN PINDAH SEKOLAH (KELUAR) -->
<div style="padding: 4mm;">
    <div style="text-align: center; margin-bottom: 10px;">
        <div style="font-size: 12pt; font-weight: 800; text-transform: uppercase;">
            KETERANGAN PINDAH SEKOLAH
        </div>
    </div>

    <div style="font-size: 10pt; margin-bottom: 6px;">
        Nama Peserta Didik : <strong>{{ $student->name }}</strong>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt;">
        <thead>
            <tr>
                <th colspan="4" style="border: 1px solid #000; padding: 5px; text-align: center; font-weight: 700; text-transform: uppercase;">
                    KELUAR
                </th>
            </tr>
            <tr>
                <th style="width: 16%; border: 1px solid #000; padding: 5px; text-align: center;">Tanggal</th>
                <th style="width: 16%; border: 1px solid #000; padding: 5px; text-align: center;">Kelas yang<br>Ditinggalkan</th>
                <th style="width: 30%; border: 1px solid #000; padding: 5px; text-align: center;">Sebab-sebab Keluar atau<br>Atas Permintaan (Tertulis)</th>
                <th style="width: 38%; border: 1px solid #000; padding: 5px; text-align: center;">Tanda Tangan Kepala Sekolah,<br>Stempel Sekolah, dan Tanda Tangan<br>Orang Tua / Wali</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < 3; $i++)
                <tr>
                    <td style="border: 1px solid #000; height: 115px; vertical-align: top; padding: 6px;"></td>
                    <td style="border: 1px solid #000; height: 115px; vertical-align: top; padding: 6px;"></td>
                    <td style="border: 1px solid #000; height: 115px; vertical-align: top; padding: 6px;"></td>
                    <td style="border: 1px solid #000; height: 115px; vertical-align: top; padding: 6px 8px; font-size: 8.5pt; line-height: 1.4;">
                        <div>.........................., .................. 20....</div>
                        <div>Kepala Sekolah,</div>
                        <div style="height: 36px;"></div>
                        <div><u>..........................................</u><br>NIP.</div>
                        <div style="margin-top: 8px;">Orang Tua / Wali,</div>
                        <div style="height: 24px;"></div>
                        <div><u>..........................................</u></div>
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>
</div>

<div style="page-break-before: always;"></div>

<!-- KETERANGAN PINDAH SEKOLAH (MASUK) -->
<div style="padding: 4mm;">
    <div style="text-align: center; margin-bottom: 10px;">
        <div style="font-size: 12pt; font-weight: 800; text-transform: uppercase;">
            KETERANGAN PINDAH SEKOLAH
        </div>
    </div>

    <div style="font-size: 10pt; margin-bottom: 6px;">
        Nama Peserta Didik : <strong>{{ $student->name }}</strong>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt;">
        <thead>
            <tr>
                <th style="width: 7%; border: 1px solid #000; padding: 5px; text-align: center;">NO</th>
                <th colspan="3" style="border: 1px solid #000; padding: 5px; text-align: center; font-weight: 700; text-transform: uppercase;">
                    MASUK
                </th>
            </tr>
        </thead>
        <tbody>
            @for($i = 1; $i <= 3; $i++)
                <tr>
                    <td style="border: 1px solid #000; text-align: center; vertical-align: top; padding: 8px 4px; font-weight: 700;">
                        {{ $i }}
                    </td>
                    <td style="width: 34%; border: 1px solid #000; vertical-align: top; padding: 6px 8px; line-height: 1.75;">
                        1. Nama Siswa<br>
                        2. Nomor Induk<br>
                        3. Nama Sekolah Asal<br>
                        4. Tanggal Masuk<br>
                        5. Di Kelas<br>
                        6. Tahun Pelajaran
                    </td>
                    <td style="width: 30%; border: 1px solid #000; vertical-align: top; padding: 6px 8px; line-height: 1.75;">
                        : .....................................<br>
                        : .....................................<br>
                        : .....................................<br>
                        : .....................................<br>
                        : .....................................<br>
                        : .....................................
                    </td>
                    <td style="width: 29%; border: 1px solid #000; vertical-align: top; padding: 6px 8px; font-size: 8.5pt; line-height: 1.45;">
                        <div>.........................., .................. 20....</div>
                        <div>Kepala Sekolah,</div>
                        <div style="height: 48px;"></div>
                        <div><u>........................................</u></div>
                        <div>NIP.</div>
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>
</div>
