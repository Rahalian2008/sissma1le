@extends('layouts.app')

@section('title', 'Laporan Aktivitas & Frekuensi Masuk Pengguna')

@section('content')
@php
    $badgeTone = static function (string $color): string {
        return match ($color) {
            'emerald' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
            'indigo' => 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border-indigo-500/25',
            'violet' => 'bg-violet-500/10 text-violet-700 dark:text-violet-300 border-violet-500/25',
            'cyan' => 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300 border-cyan-500/25',
            'blue' => 'bg-blue-500/10 text-blue-700 dark:text-blue-300 border-blue-500/25',
            'teal' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300 border-teal-500/25',
            'amber' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/25',
            'fuchsia' => 'bg-fuchsia-500/10 text-fuchsia-700 dark:text-fuchsia-300 border-fuchsia-500/25',
            'sky' => 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/25',
            default => 'bg-slate-500/10 text-slate-700 dark:text-slate-300 border-slate-500/25',
        };
    };
@endphp

<div class="space-y-6 max-w-7xl 2xl:max-w-[1600px] 3xl:max-w-[1880px] mx-auto">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl flex flex-col lg:flex-row lg:items-center justify-between gap-6 border border-white/10">
        <div class="space-y-2">
            <span class="inline-flex items-center gap-2 px-3 py-1 bg-white/10 rounded-full text-xs font-semibold text-emerald-300 border border-white/10">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                MONITORING FREKUENSI MASUK &amp; DIMENSI AKTIVITAS PENGGUNA
            </span>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Laporan Aktivitas &amp; Frekuensi Akses Pengguna</h1>
            <p class="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed">
                Monitoring Frekuensi Masuk Sistem yang akurat (login manual, 2FA, dan sesi otomatis <em>Ingat Saya</em>) yang dipisahkan dari aktivitas kerja nyata di tiap modul, dilengkapi rincian pekerjaan pengguna.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('reports.print_user_activity', request()->query()) }}" target="_blank"
                class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-lg transition inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Laporan Resmi (A4 / F4)</span>
            </a>
            <a href="{{ route('reports.index') }}"
                class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-xs border border-white/15 transition inline-flex items-center gap-2">
                <span>Pusat Laporan</span>
            </a>
        </div>
    </div>

    <!-- Statistik Cards (Terfilter Sesuai Kategori & Periode) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Frekuensi Masuk (Login)</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">Akurat</span>
            </div>
            <div class="mt-2 text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">
                {{ number_format($stats['total_logins'], 0, ',', '.') }} <span class="text-sm font-semibold text-slate-500">Kali</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                Manual / 2FA: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($stats['total_direct_logins'], 0, ',', '.') }}</strong>
                &bull; Ingat Saya: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($stats['total_remember_logins'], 0, ',', '.') }}</strong>
            </p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Aktivitas Kerja Sistem</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20">Non-Login</span>
            </div>
            <div class="mt-2 text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">
                {{ number_format($stats['total_activities'], 0, ',', '.') }} <span class="text-sm font-semibold text-slate-500">Aksi</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                Hanya menghitung aksi nyata pada modul (tidak tercampur log login/logout).
            </p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pengguna Masuk Periode Ini</span>
                @if($stats['users_action_without_login'] > 0)
                    <a href="{{ route('reports.user_activity', array_merge(request()->query(), ['activity_status' => 'no_login_with_actions'])) }}"
                        class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 hover:bg-amber-500/25 transition"
                        title="Lihat akun yang memiliki aktivitas tanpa login baru di periode ini">
                        {{ $stats['users_action_without_login'] }} Sesi Lanjutan
                    </a>
                @endif
            </div>
            <div class="mt-2 text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">
                {{ number_format($stats['total_users_logged_in'], 0, ',', '.') }}
                <span class="text-sm font-semibold text-slate-500">/ {{ number_format($stats['total_users_filtered'], 0, ',', '.') }} Akun</span>
            </div>
            <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                Akun yang tercatat masuk pada filter aktif saat ini.
            </p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Populasi Akun Sekolah</span>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-2">
                    <div class="text-sm font-black text-indigo-600 dark:text-indigo-400">{{ number_format($stats['guru_count'], 0, ',', '.') }}</div>
                    <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Guru</div>
                </div>
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-2">
                    <div class="text-sm font-black text-amber-600 dark:text-amber-400">{{ number_format($stats['staff_count'], 0, ',', '.') }}</div>
                    <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Tendik/Adm</div>
                </div>
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 p-2">
                    <div class="text-sm font-black text-emerald-600 dark:text-emerald-400">{{ number_format($stats['siswa_count'], 0, ',', '.') }}</div>
                    <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Siswa</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Role Sub-Tabs -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-3 text-xs font-bold">
            @php
                $tabs = [
                    'all' => 'Semua Pengguna',
                    'guru' => 'Tenaga Pendidik / Guru',
                    'administrasi' => 'Tenaga Kependidikan & Administrasi',
                    'siswa' => 'Peserta Didik / Siswa',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a href="{{ route('reports.user_activity', array_merge(request()->except('page'), ['role' => $key])) }}"
                    class="px-3.5 py-2 rounded-xl transition {{ $roleCategory === $key ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('reports.user_activity') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="hidden" name="role" value="{{ $roleCategory }}">

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Cari Nama / NIP / NISN / Username</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Ketik nama, username, atau email..."
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Status &amp; Urutan</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <select name="activity_status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-2 text-xs text-slate-900 dark:text-white focus:border-indigo-500 focus:outline-none">
                        <option value="all" {{ $activityFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="logged_in" {{ $activityFilter === 'logged_in' ? 'selected' : '' }}>Pernah Login</option>
                        <option value="no_login_with_actions" {{ $activityFilter === 'no_login_with_actions' ? 'selected' : '' }}>0 Login + Ada Aksi</option>
                        <option value="never_accessed" {{ $activityFilter === 'never_accessed' ? 'selected' : '' }}>Belum Pernah</option>
                    </select>
                    <select name="sort" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-2 text-xs text-slate-900 dark:text-white focus:border-indigo-500 focus:outline-none">
                        <option value="login_desc" {{ $sort === 'login_desc' ? 'selected' : '' }}>Login Terbanyak</option>
                        <option value="activity_desc" {{ $sort === 'activity_desc' ? 'selected' : '' }}>Aksi Terbanyak</option>
                        <option value="recent_desc" {{ $sort === 'recent_desc' ? 'selected' : '' }}>Baru Aktif</option>
                        <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Nama A-Z</option>
                    </select>
                </div>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="grow px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs transition cursor-pointer">
                    Terapkan Filter
                </button>
                <a href="{{ route('reports.user_activity', ['role' => $roleCategory]) }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-xs transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Keterangan Akurasi Penghitungan -->
    <div class="bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/60 rounded-2xl p-4 text-xs text-sky-900 dark:text-sky-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <svg class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Penjelasan Akurasi Data Login vs Aktivitas Kerja</span>
            </div>
            <p class="leading-relaxed text-sky-800 dark:text-sky-300">
                <strong>Frekuensi Login</strong> mencakup Login Manual, Login 2FA, dan pemulihan sesi otomatis <em>Ingat Saya (Remember Me)</em>. Jika masih ada akun lama/terfilter dengan <strong>0 Login tetapi memiliki Aksi</strong>, kolom status akan menampilkan penyebab pastinya (misalnya: <em>Simulasi Switch Role Admin</em>, <em>Login sebelum tanggal filter</em>, atau <em>Sesi Cookie Ingat Saya</em>).
            </p>
        </div>
    </div>

    <!-- Tabel Rekapitulasi Pengguna -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold w-12">No</th>
                        <th class="px-4 py-3 text-left font-bold">Pengguna &amp; Peran</th>
                        <th class="px-4 py-3 text-center font-bold">Frekuensi Masuk (Login)</th>
                        <th class="px-4 py-3 text-left font-bold">Aktivitas Kerja &amp; Dimensi Modul</th>
                        <th class="px-4 py-3 text-left font-bold">Aktivitas Terakhir</th>
                        <th class="px-4 py-3 text-right font-bold">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                    @forelse($users as $index => $u)
                        @php
                            $rowInsight = $insights[$u->id] ?? ['dimensions' => [], 'has_prior_login' => false];
                            $isGuru = $u->teacher || in_array($u->role, ['guru', 'wali_kelas', 'pembina_ekstra', 'koordinator_keagamaan', 'bk'], true);
                            $isSiswa = $u->student || in_array($u->role, ['siswa', 'sekretaris_kelas', 'sekretaris_ekstra'], true);
                            $catLabel = $isGuru ? 'Guru' : ($isSiswa ? 'Siswa' : 'Administrasi');

                            $lastSys = $u->lastSystemActionAudit ?: $u->lastActivityAudit;
                            $lastPresented = $lastSys ? \App\Services\AuditLogPresenterService::present($lastSys) : null;

                            $zeroLoginReason = null;
                            if ($u->login_count === 0 && ($u->total_activities_count > 0 || $u->admin_switch_count > 0)) {
                                if ($u->admin_switch_count > 0 && $u->total_activities_count === 0) {
                                    $zeroLoginReason = 'Aksi via Switch Role Admin';
                                } elseif ($u->admin_switch_count > 0) {
                                    $zeroLoginReason = 'Sesi Switch Role Admin ('.$u->admin_switch_count.'x)';
                                } elseif ($rowInsight['has_prior_login']) {
                                    $zeroLoginReason = 'Login sebelum filter tanggal';
                                } elseif (! empty($u->remember_token)) {
                                    $zeroLoginReason = 'Sesi Cookie Ingat Saya lama';
                                } else {
                                    $zeroLoginReason = 'Sesi aktif sebelumnya';
                                }
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-3.5 text-slate-500 font-semibold">
                                {{ $users->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $u->name }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span>{{ $u->username }}</span>
                                    <span>&bull;</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold">
                                        {{ $catLabel }} ({{ strtoupper(str_replace('_', ' ', $u->role)) }})
                                    </span>
                                    @if($u->student?->schoolClass)
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-semibold">
                                            {{ $u->student->schoolClass->name }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold {{ $u->login_count > 0 ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }}">
                                    {{ $u->login_count }} Kali
                                </span>
                                @if($u->remember_login_count > 0)
                                    <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        {{ $u->direct_login_count }} manual &bull; {{ $u->remember_login_count }} ingat saya
                                    </div>
                                @endif
                                @if($zeroLoginReason)
                                    <div class="mt-1 inline-block px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-800 dark:text-amber-300 text-[10px] font-semibold">
                                        {{ $zeroLoginReason }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold {{ $u->total_activities_count > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400' }}">
                                        {{ $u->total_activities_count }} Aksi Kerja
                                    </span>
                                    @if($u->admin_switch_count > 0)
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-purple-500/10 text-purple-700 dark:text-purple-300 font-semibold">
                                            +{{ $u->admin_switch_count }} Switch Admin
                                        </span>
                                    @endif
                                </div>
                                @if($rowInsight['dimensions'] !== [])
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        @foreach($rowInsight['dimensions'] as $dimBadge)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-bold {{ $badgeTone($dimBadge['color']) }}">
                                                <span>{{ $dimBadge['short'] }}</span>
                                                <span class="opacity-80">({{ $dimBadge['count'] }})</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="mt-1 text-[11px] text-slate-400 italic">Belum ada aktivitas modul tercatat</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                @if($u->lastLoginAudit)
                                    <div class="text-[11px] text-slate-700 dark:text-slate-200 font-semibold">
                                        Masuk: {{ $u->lastLoginAudit->created_at->format('d M Y, H:i') }} WIB
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400 italic">Masuk: Belum Pernah</div>
                                @endif
                                @if($lastPresented && $lastSys)
                                    <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400 truncate max-w-xs" title="{{ $lastPresented['summary'] }}">
                                        Terakhir: <span class="font-medium text-slate-700 dark:text-slate-300">{{ $lastPresented['title'] }}</span>
                                        ({{ $lastSys->created_at->format('d/m H:i') }})
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('reports.user_activity_detail', array_filter(['user' => $u->id, 'start_date' => $startDate, 'end_date' => $endDate])) }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600/10 hover:bg-indigo-600 text-indigo-700 dark:text-indigo-300 hover:text-white font-bold text-xs transition">
                                    <span>Rincian &amp; Dimensi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                                Tidak ada data pengguna yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 dark:border-slate-800">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
