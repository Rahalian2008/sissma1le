<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sesi Ujian Selesai - {{ $exam->title }}</title>
    <link rel="icon" type="image/png" href="{{ $schoolFaviconUrl ?? asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex items-center justify-center p-6 antialiased font-sans bg-slate-950 text-white">
    <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-7 text-center space-y-5 shadow-2xl">
        <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center mx-auto text-3xl font-black">
            ✓
        </div>

        <div class="space-y-1.5">
            <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-black uppercase tracking-wider">
                Ujian Selesai &amp; Ditutup
            </span>
            <h1 class="text-xl font-black text-white mt-2">{{ $exam->title }}</h1>
            <p class="text-xs text-slate-400">
                Jawaban peserta <strong>{{ $student->name }}</strong> ({{ $student->nis }}) telah terkirim dan tersimpan aman di server.
            </p>
        </div>

        <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 text-xs text-slate-300 leading-relaxed">
            Halaman soal ujian telah ditutup dan dibersihkan dari layar. Jika browser menahan penutupan tab otomatis, Anda dapat menekan tombol di bawah.
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
            <button type="button" onclick="attemptCloseWindow()" class="flex-1 py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition cursor-pointer">
                Tutup Aplikasi Ujian
            </button>
            <a href="{{ route('cbt.student.index') }}" class="flex-1 py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition border border-slate-700">
                Ke Portal Ujian
            </a>
        </div>
    </div>

    <script>
        function attemptCloseWindow() {
            try {
                if (document.fullscreenElement && document.exitFullscreen) {
                    document.exitFullscreen().catch(function () {});
                }
            } catch (e) {}
            try {
                if (window.opener && !window.opener.closed) {
                    window.opener.location.reload();
                }
            } catch (e) {}
            try { window.close(); } catch (e) {}
        }

        document.addEventListener('DOMContentLoaded', function () {
            try {
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', window.location.href);
                }
            } catch (e) {}
            attemptCloseWindow();
            setTimeout(attemptCloseWindow, 250);
        });
    </script>
</body>
</html>
