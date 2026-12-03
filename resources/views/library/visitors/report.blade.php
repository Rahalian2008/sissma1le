@extends('layouts.app')

@section('title', 'Laporan Buku Tamu Pengunjung Perpustakaan')

@section('content')
<div class="space-y-6">
    <!-- Sub-Navigasi Perpustakaan Terpadu -->
    @include('library.partials.nav')

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-xs">
        <div>
            <div class="text-xs font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-1">Laporan & Rekapitulasi</div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                <span>📊 Laporan Buku Tamu Pengunjung</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Laporan kunjungan perpustakaan dengan filter kustom periode: Harian, Mingguan, Bulanan, dan Rentang Tanggal Bebas.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('library.guest_book.index') }}" target="_blank" 
               class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-300 font-bold text-xs transition flex items-center gap-1.5">
                <span>🖥️ Buka Kiosk Tamu</span>
            </a>
            
            <a href="{{ route('library.reports.visitors_print', request()->query()) }}" target="_blank" 
               class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm shadow-md transition flex items-center gap-2">
                <span>🖨️ Cetak Laporan &amp; Grafik (A4)</span>
            </a>
        </div>
    </div>

    <!-- Filter Periode Kustom (Harian, Mingguan, Bulanan, Rentang Bebas) -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-xs">
        <form action="{{ route('library.reports.visitors') }}" method="GET" class="space-y-4">
            
            <!-- 1. Pilihan Jenis Periode -->
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase mb-2">Pilih Jenis Periode Laporan</label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="daily" {{ $period === 'daily' ? 'checked' : '' }} onchange="switchPeriodMode('daily')" class="peer sr-only">
                        <div class="p-3 rounded-2xl border-2 border-slate-200 dark:border-slate-700 text-center transition peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 dark:peer-checked:bg-indigo-950/40 peer-checked:text-indigo-600 dark:peer-checked:text-indigo-400 font-bold text-xs">
                            <div class="text-base mb-0.5">📅</div>
                            <div>Harian</div>
                            <div class="text-[10px] text-slate-400 font-normal">Per Tanggal</div>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="weekly" {{ $period === 'weekly' ? 'checked' : '' }} onchange="switchPeriodMode('weekly')" class="peer sr-only">
                        <div class="p-3 rounded-2xl border-2 border-slate-200 dark:border-slate-700 text-center transition peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 dark:peer-checked:bg-indigo-950/40 peer-checked:text-indigo-600 dark:peer-checked:text-indigo-400 font-bold text-xs">
                            <div class="text-base mb-0.5">📆</div>
                            <div>Mingguan</div>
                            <div class="text-[10px] text-slate-400 font-normal">7 Hari / Pekan</div>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="monthly" {{ $period === 'monthly' ? 'checked' : '' }} onchange="switchPeriodMode('monthly')" class="peer sr-only">
                        <div class="p-3 rounded-2xl border-2 border-slate-200 dark:border-slate-700 text-center transition peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 dark:peer-checked:bg-indigo-950/40 peer-checked:text-indigo-600 dark:peer-checked:text-indigo-400 font-bold text-xs">
                            <div class="text-base mb-0.5">📊</div>
                            <div>Bulanan</div>
                            <div class="text-[10px] text-slate-400 font-normal">Per Bulan & Tahun</div>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="custom" {{ $period === 'custom' ? 'checked' : '' }} onchange="switchPeriodMode('custom')" class="peer sr-only">
                        <div class="p-3 rounded-2xl border-2 border-slate-200 dark:border-slate-700 text-center transition peer-checked:border-indigo-600 peer-checked:bg-indigo-50/70 dark:peer-checked:bg-indigo-950/40 peer-checked:text-indigo-600 dark:peer-checked:text-indigo-400 font-bold text-xs">
                            <div class="text-base mb-0.5">⚙️</div>
                            <div>Rentang Bebas</div>
                            <div class="text-[10px] text-slate-400 font-normal">Mulai s/d Selesai</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2. Kotak Filter Tanggal Sesuai Periode -->
            <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-200/80 dark:border-slate-700/80">
                
                <!-- Periode Harian -->
                <div id="period-box-daily" class="{{ $period === 'daily' ? '' : 'hidden' }}">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Tanggal Kunjungan</label>
                    <input type="date" name="date" value="{{ $date }}" class="w-full sm:w-64 px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white font-semibold">
                </div>

                <!-- Periode Mingguan -->
                <div id="period-box-weekly" class="{{ $period === 'weekly' ? '' : 'hidden' }}">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Salah Satu Tanggal di Pekan Tersebut</label>
                    <input type="date" name="week_date" value="{{ $weekDate }}" class="w-full sm:w-64 px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white font-semibold">
                </div>

                <!-- Periode Bulanan -->
                <div id="period-box-monthly" class="{{ $period === 'monthly' ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-md">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Bulan</label>
                        <select name="month" class="w-full px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::createFromDate(2026, $m, 1)->translatedFormat('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Tahun</label>
                        <select name="year" class="w-full px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white">
                            @for($y = date('Y') + 1; $y >= 2023; $y--)
                                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <!-- Periode Rentang Bebas -->
                <div id="period-box-custom" class="{{ $period === 'custom' ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-lg">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tanggal Mulai</label>
                        <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tanggal Selesai</label>
                        <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white font-semibold">
                    </div>
                </div>
            </div>

            <!-- 3. Filter Tambahan: Tipe Pengunjung, Keperluan & Pencarian -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tipe Pengunjung</label>
                    <select name="visitor_type" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white">
                        <option value="all" {{ $visitorType === 'all' ? 'selected' : '' }}>Semua Tipe Pengunjung</option>
                        <option value="siswa" {{ $visitorType === 'siswa' ? 'selected' : '' }}>Siswa / Siswi</option>
                        <option value="guru" {{ $visitorType === 'guru' ? 'selected' : '' }}>Guru / Tenaga Pendidik</option>
                        <option value="umum" {{ $visitorType === 'umum' ? 'selected' : '' }}>Pengunjung Umum / Luar</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Keperluan Kunjungan</label>
                    <select name="purpose" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white font-semibold">
                        <option value="all" {{ $purpose === 'all' ? 'selected' : '' }}>Semua Keperluan (Keseluruhan)</option>
                        @foreach(\App\Models\LibraryVisitor::purposeDefinitions() as $pKey => $pMeta)
                            <option value="{{ $pKey }}" {{ $purpose === $pKey ? 'selected' : '' }}>
                                {{ $pMeta['icon'] }} {{ $pMeta['label'] }}
                            </option>
                        @endforeach
                        <option value="{{ \App\Models\LibraryVisitor::PURPOSE_OTHER }}" {{ $purpose === \App\Models\LibraryVisitor::PURPOSE_OTHER ? 'selected' : '' }}>
                            📌 Lainnya
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Cari Kata Kunci</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama, NISN, NIP, kelas..." 
                           class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl outline-none text-slate-900 dark:text-white">
                </div>
            </div>

            <!-- Pilihan Cepat Filter Keperluan (1 Klik untuk Grafik & Rekap) -->
            <div class="pt-1">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Filter Cepat Keperluan Kunjungan (Langsung Perbarui Grafik):</div>
                <div class="flex flex-wrap gap-1.5">
                    @php
                        $baseFilterParams = request()->except(['page', 'purpose']);
                    @endphp
                    <a href="{{ route('library.reports.visitors', array_merge($baseFilterParams, ['purpose' => 'all'])) }}"
                       class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition {{ $purpose === 'all' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-indigo-400' }}">
                        Semua Keperluan
                    </a>
                    @foreach(\App\Models\LibraryVisitor::purposeDefinitions() as $pKey => $pMeta)
                        <a href="{{ route('library.reports.visitors', array_merge($baseFilterParams, ['purpose' => $pKey])) }}"
                           class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition flex items-center gap-1 {{ $purpose === $pKey ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-indigo-400' }}">
                            <span>{{ $pMeta['icon'] }}</span>
                            <span>{{ $pMeta['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="text-xs font-bold text-indigo-600 dark:text-indigo-400">
                    Filter Aktif: {{ $periodLabel }} &bull; {{ $purposeLabelDisplay }}
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('library.reports.visitors') }}" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        Reset Filter
                    </a>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-md transition cursor-pointer">
                        🔍 Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Ringkasan Statistik Laporan -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Kunjungan</div>
            <div class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-1">{{ number_format($totalVisitors) }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $purposeLabelDisplay }}</div>
        </div>

        <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kunjungan Siswa</div>
            <div class="text-2xl sm:text-3xl font-black text-cyan-600 mt-1">{{ number_format($studentVisitors) }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $totalVisitors > 0 ? round(($studentVisitors / $totalVisitors) * 100, 1) : 0 }}% dari total</div>
        </div>

        <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kunjungan Guru / Tendik</div>
            <div class="text-2xl sm:text-3xl font-black text-emerald-600 mt-1">{{ number_format($teacherVisitors) }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $totalVisitors > 0 ? round(($teacherVisitors / $totalVisitors) * 100, 1) : 0 }}% dari total</div>
        </div>

        <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pengunjung Umum</div>
            <div class="text-2xl sm:text-3xl font-black text-purple-600 mt-1">{{ number_format($generalVisitors) }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $totalVisitors > 0 ? round(($generalVisitors / $totalVisitors) * 100, 1) : 0 }}% dari total</div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- GRAFIK PERBANDINGAN 4 HORIZON & TREN + DIAGRAM KEPERLUAN     -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Grafik Tren Kunjungan (2/3 Lebar) -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                            {{ $purposeLabelDisplay }}
                        </span>
                        @if($trendChart['peak'])
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                Puncak: {{ $trendChart['peak']['label'] }} ({{ $trendChart['peak']['count'] }} org)
                            </span>
                        @endif
                    </div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white mt-1">{{ $trendChart['title'] }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $trendChart['subtitle'] }}</p>
                </div>

                <div class="text-left sm:text-right shrink-0">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Rata-rata / Interval</div>
                    <div class="text-lg font-black text-slate-900 dark:text-white tabular-nums">{{ $trendChart['average'] }} <span class="text-xs font-semibold text-slate-400">org</span></div>
                </div>
            </div>

            <!-- Vector SVG Bar Chart (Crisp di Layar & PDF) -->
            @php
                $buckets = $trendChart['buckets'];
                $bucketCount = max(1, count($buckets));
                $svgWidth = max(680, $bucketCount * 28);
                $svgHeight = 230;
                $padLeft = 38;
                $padRight = 14;
                $padTop = 24;
                $padBottom = 38;
                $plotW = $svgWidth - $padLeft - $padRight;
                $plotH = $svgHeight - $padTop - $padBottom;
                $slotW = $plotW / $bucketCount;
                $barW = min(38, max(8, $slotW * 0.62));
                $maxVal = max(1, (int) ($trendChart['max'] ?? 1));
            @endphp
            <div class="overflow-x-auto pb-1">
                <svg viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}" class="w-full h-56 select-none" style="min-width: 540px;" role="img" aria-label="{{ $trendChart['title'] }}">
                    <defs>
                        <linearGradient id="visitorBarGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#4f46e5" />
                            <stop offset="100%" stop-color="#06b6d4" />
                        </linearGradient>
                    </defs>

                    @for($g = 0; $g <= 4; $g++)
                        @php
                            $gy = $padTop + ($plotH * (1 - ($g / 4)));
                            $tickVal = round(($maxVal * $g) / 4, $maxVal < 4 ? 1 : 0);
                        @endphp
                        <line x1="{{ $padLeft }}" y1="{{ $gy }}" x2="{{ $svgWidth - $padRight }}" y2="{{ $gy }}"
                              stroke="#cbd5e1" stroke-opacity="0.45" stroke-dasharray="{{ $g === 0 ? '0' : '4 3' }}" stroke-width="1" />
                        <text x="{{ $padLeft - 6 }}" y="{{ $gy + 3.5 }}" text-anchor="end" fill="#64748b" font-size="10" font-family="system-ui, sans-serif">{{ $tickVal }}</text>
                    @endfor

                    @foreach($buckets as $bIdx => $b)
                        @php
                            $bx = $padLeft + ($bIdx * $slotW) + (($slotW - $barW) / 2);
                            $bh = $b['count'] > 0 ? max(4, ($b['count'] / $maxVal) * $plotH) : 0;
                            $by = $padTop + $plotH - $bh;
                            $cx = $padLeft + ($bIdx * $slotW) + ($slotW / 2);
                            $isPeakBar = $trendChart['peak'] && $b['count'] === $trendChart['peak']['count'] && $b['count'] > 0;
                        @endphp
                        <g>
                            <title>{{ $b['full_label'] }}: {{ $b['count'] }} pengunjung (Siswa: {{ $b['siswa'] }}, Guru: {{ $b['guru'] }}, Umum: {{ $b['umum'] }})</title>
                            @if($bh > 0)
                                <rect x="{{ round($bx, 2) }}" y="{{ round($by, 2) }}" width="{{ round($barW, 2) }}" height="{{ round($bh, 2) }}" rx="4"
                                      fill="{{ $isPeakBar ? '#059669' : 'url(#visitorBarGrad)' }}" />
                                <text x="{{ round($cx, 2) }}" y="{{ round($by - 5, 2) }}" text-anchor="middle"
                                      fill="{{ $isPeakBar ? '#059669' : '#4f46e5' }}" font-size="10.5" font-weight="800" font-family="system-ui, sans-serif">
                                    {{ $b['count'] }}
                                </text>
                            @else
                                <rect x="{{ round($bx, 2) }}" y="{{ round($padTop + $plotH - 2, 2) }}" width="{{ round($barW, 2) }}" height="2" rx="1" fill="#cbd5e1" fill-opacity="0.55" />
                            @endif

                            <text x="{{ round($cx, 2) }}" y="{{ $svgHeight - 16 }}" text-anchor="middle" fill="#64748b"
                                  font-size="{{ $bucketCount > 20 ? '9' : '10' }}" font-weight="600" font-family="system-ui, sans-serif">
                                {{ $b['short_label'] }}
                            </text>
                        </g>
                    @endforeach
                </svg>
            </div>

            <!-- Rekap Mingguan Otomatis saat Mode Bulanan -->
            @if(!empty($monthlyWeeklyBreakdown))
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rekap Kunjungan Per Minggu ({{ $periodLabel }})</div>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        @foreach($monthlyWeeklyBreakdown as $mw)
                            <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700/70">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-bold text-slate-700 dark:text-slate-200">{{ $mw['label'] }}</span>
                                    <span class="font-black text-indigo-600 dark:text-indigo-400">{{ $mw['count'] }}</span>
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $mw['range'] }}</div>
                                <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 mt-1.5 overflow-hidden">
                                    <div class="h-full rounded-full bg-indigo-500" style="width: {{ $mw['pct'] }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Ringkasan Grafik 4 Horizon Waktu (Harian vs Mingguan vs Bulanan vs Rentang) -->
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        Perbandingan Skala Waktu ({{ $purposeLabelDisplay }})
                    </span>
                    <span class="text-[11px] text-slate-400">Klik kartu untuk beralih mode grafik</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach($horizonSummary as $h)
                        @php
                            $switchUrl = route('library.reports.visitors', array_merge(request()->except(['page', 'period']), ['period' => $h['key']]));
                        @endphp
                        <a href="{{ $switchUrl }}"
                           class="p-3 rounded-2xl border transition block {{ $h['is_active'] ? 'bg-indigo-50/70 dark:bg-indigo-950/40 border-indigo-400 dark:border-indigo-700 shadow-xs' : 'bg-slate-50/80 dark:bg-slate-800/50 border-slate-200/80 dark:border-slate-700/80 hover:border-indigo-300' }}">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">{{ $h['title'] }}</span>
                                <span class="text-base font-black tabular-nums" style="color: {{ $h['color'] }};">{{ number_format($h['count']) }}</span>
                            </div>
                            <div class="text-[10px] text-slate-400 truncate mt-0.5">{{ $h['sublabel'] }}</div>
                            <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 mt-2 overflow-hidden">
                                <div class="h-full rounded-full" style="width: {{ $h['count'] > 0 ? max(6, $h['pct']) : 0 }}%; background-color: {{ $h['color'] }};"></div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Diagram Donat & Batang Keperluan Kunjungan (1/3 Lebar) -->
        <div class="lg:col-span-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xs flex flex-col justify-between gap-4">
            <div>
                <div class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Diagram Komposisi</div>
                <h3 class="text-base font-black text-slate-900 dark:text-white">Keperluan Kunjungan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Rekap semua tujuan kunjungan pada {{ $periodLabel }}</p>
            </div>

            <!-- SVG Donut Diagram -->
            <div class="flex items-center justify-center py-1">
                <div class="relative w-40 h-40 flex items-center justify-center">
                    <svg viewBox="0 0 140 140" class="w-40 h-40 -rotate-90" role="img" aria-label="Diagram Keperluan Kunjungan">
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#e2e8f0" stroke-opacity="0.4" stroke-width="18" />
                        @foreach($purposeDiagram['donut_segments'] as $seg)
                            <circle cx="70" cy="70" r="54" fill="none"
                                    stroke="{{ $seg['color'] }}"
                                    stroke-width="18"
                                    stroke-dasharray="{{ $seg['dasharray'] }}"
                                    stroke-dashoffset="{{ $seg['dashoffset'] }}">
                                <title>{{ $seg['label'] }}: {{ $seg['count'] }} ({{ $seg['pct'] }}%)</title>
                            </circle>
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
                        <div class="text-2xl font-black text-slate-900 dark:text-white tabular-nums">{{ number_format($purposeDiagram['total']) }}</div>
                        <div class="text-[10px] font-bold uppercase text-slate-400">Total Kunjungan</div>
                    </div>
                </div>
            </div>

            <!-- Daftar 6 Keperluan + Progress Bars (Klik untuk filter rincian) -->
            <div class="space-y-2.5">
                @foreach($purposeDiagram['rows'] as $row)
                    @php
                        $rowUrl = route('library.reports.visitors', array_merge(request()->except(['page', 'purpose']), [
                            'purpose' => $row['is_selected'] ? 'all' : $row['key'],
                        ]));
                    @endphp
                    <a href="{{ $rowUrl }}"
                       class="block p-2.5 rounded-2xl border transition {{ $row['is_selected'] ? 'bg-indigo-50 dark:bg-indigo-950/50 border-indigo-400 dark:border-indigo-700' : 'bg-slate-50/80 dark:bg-slate-800/50 border-slate-200/70 dark:border-slate-800 hover:border-indigo-300' }}">
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-bold text-slate-700 dark:text-slate-200 truncate flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $row['color'] }};"></span>
                                <span>{{ $row['icon'] }} {{ $row['label'] }}</span>
                            </span>
                            <span class="font-black text-slate-900 dark:text-white tabular-nums shrink-0">
                                {{ $row['count'] }} <span class="text-[10px] font-semibold text-slate-400">({{ $row['pct'] }}%)</span>
                            </span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 mt-1.5 overflow-hidden">
                            <div class="h-full rounded-full transition-all" style="width: {{ $row['pct'] }}%; background-color: {{ $row['color'] }};"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Tabel Data Pengunjung -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl overflow-hidden shadow-xs">
        <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                    Daftar Rincian Pengunjung Perpustakaan
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Menampilkan data sesuai filter: {{ $periodLabel }}</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                Total: {{ $visitors->total() }} Data
            </span>
        </div>

        @if($visitors->isEmpty())
            <div class="p-12 text-center text-slate-400">
                <div class="text-4xl mb-2">📭</div>
                <div class="text-sm font-semibold">Tidak ada riwayat pengunjung pada periode ini.</div>
                <div class="text-xs mt-1 text-slate-500">Coba ubah filter periode atau kata kunci pencarian.</div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-slate-500 font-extrabold uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-12">No</th>
                            <th class="px-4 py-3.5">Waktu Kunjungan</th>
                            <th class="px-4 py-3.5">Nama Pengunjung</th>
                            <th class="px-4 py-3.5">Identitas (NISN / NIP)</th>
                            <th class="px-4 py-3.5">Kategori & Kelas</th>
                            <th class="px-4 py-3.5">Keperluan Kunjungan</th>
                            <th class="px-4 py-3.5">Catatan / Rating</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @php $no = $visitors->firstItem(); @endphp
                        @foreach($visitors as $v)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                <td class="px-4 py-3.5 text-center text-slate-400 font-bold">{{ $no++ }}</td>
                                <td class="px-4 py-3.5 font-mono text-slate-600 dark:text-slate-300">
                                    <div class="font-bold">{{ $v->visited_at ? $v->visited_at->format('d/m/Y') : '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $v->visited_at ? $v->visited_at->format('H:i') : '-' }} WIB</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $v->name }}</div>
                                    @if($v->member)
                                        <div class="text-[10px] text-indigo-500 font-mono">{{ $v->member->member_code }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-mono text-slate-500">
                                    {{ $v->identity_number ?: '-' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $v->visitor_type === 'siswa' ? 'bg-cyan-500/15 text-cyan-600' : ($v->visitor_type === 'guru' ? 'bg-emerald-500/15 text-emerald-600' : 'bg-purple-500/15 text-purple-600') }}">
                                        {{ $v->visitor_type }}
                                    </span>
                                    <div class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">{{ $v->class_or_institution ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/60">
                                        {{ $v->purpose }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-slate-500 max-w-xs truncate">
                                    {{ $v->notes ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $visitors->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    function switchPeriodMode(mode) {
        ['daily', 'weekly', 'monthly', 'custom'].forEach(m => {
            const el = document.getElementById(`period-box-${m}`);
            if (el) {
                if (m === mode) {
                    el.classList.remove('hidden');
                } else {
                    el.classList.add('hidden');
                }
            }
        });
    }
</script>
@endsection

