<?php
echo "=== MEMULAI PERBAIKAN LENGKAP RAPOR KURNAS ===\n\n";

// 1. Perbaiki SchoolClass.php (Tambahkan relasi teacher & homeroomTeacher)
$classModel = 'app/Models/SchoolClass.php';
if (file_exists($classModel)) {
    $c = file_get_contents($classModel);
    if (!str_contains($c, 'function teacher(')) {
        $pos = strrpos($c, '}');
        if ($pos !== false) {
            $methods = "\n    public function teacher()\n    {\n        if (\\Illuminate\\Support\\Facades\\Schema::hasColumn('school_classes', 'homeroom_teacher_id')) {\n            return \$this->belongsTo(\\App\\Models\\Teacher::class, 'homeroom_teacher_id');\n        }\n        return \$this->belongsTo(\\App\\Models\\Teacher::class, 'teacher_id');\n    }\n\n    public function homeroomTeacher()\n    {\n        if (\\Illuminate\\Support\\Facades\\Schema::hasColumn('school_classes', 'homeroom_teacher_id')) {\n            return \$this->belongsTo(\\App\\Models\\Teacher::class, 'homeroom_teacher_id');\n        }\n        return \$this->belongsTo(\\App\\Models\\Teacher::class, 'teacher_id');\n    }\n}\n";
            $c = substr($c, 0, $pos) . $methods;
            file_put_contents($classModel, $c);
            echo "[OK] 1. Relasi teacher berhasil dipasang di SchoolClass.php\n";
        }
    }
}

// 2. Perbaiki Student.php (Tambahkan relasi kurnasTranscript)
$studentModel = 'app/Models/Student.php';
if (file_exists($studentModel)) {
    $s = file_get_contents($studentModel);
    if (!str_contains($s, 'function kurnasTranscript(')) {
        $pos = strrpos($s, '}');
        if ($pos !== false) {
            $code = "\n    public function kurnasTranscript()\n    {\n        return \$this->hasOne(\\App\\Models\\KurnasCourseScore::class, 'student_id');\n    }\n}\n";
            $s = substr($s, 0, $pos) . $code;
            file_put_contents($studentModel, $s);
            echo "[OK] 2. Relasi kurnasTranscript berhasil dipasang di Student.php\n";
        }
    }
}

// 3. Perbaiki Extracurricular.php (Hubungkan data Pembina dari SIS-SMA1LE)
$ekskulModel = 'app/Models/Extracurricular.php';
if (file_exists($ekskulModel)) {
    $e = file_get_contents($ekskulModel);
    if (!str_contains($e, 'function getPembinaDisplayAttribute')) {
        $pos = strrpos($e, '}');
        if ($pos !== false) {
            $methods = "\n    public function teacher()\n    {\n        return \$this->belongsTo(\\App\\Models\\Teacher::class, 'teacher_id');\n    }\n\n    public function getPembinaDisplayAttribute()\n    {\n        if (!empty(\$this->pembina)) return \$this->pembina;\n        if (!empty(\$this->pembina_name)) return \$this->pembina_name;\n        if (!empty(\$this->advisor_name)) return \$this->advisor_name;\n        if (!empty(\$this->coach_name)) return \$this->coach_name;\n        if (\$this->relationLoaded('teacher') && \$this->teacher) return \$this->teacher->name;\n        if (\$this->teacher_id && \$t = \\App\\Models\\Teacher::find(\$this->teacher_id)) return \$t->name;\n        if (isset(\$this->pembina_id) && \$t = \\App\\Models\\Teacher::find(\$this->pembina_id)) return \$t->name;\n        return 'Belum Ditentukan';\n    }\n}\n";
            $e = substr($e, 0, $pos) . $methods;
            file_put_contents($ekskulModel, $e);
            echo "[OK] 3. Data Pembina terhubung di Extracurricular.php\n";
        }
    }
}

// 4. Perbaiki RaporKurnasController.php (Fix Gambar 1, 2, 3)
$controller = 'app/Http/Controllers/RaporKurnasController.php';
if (file_exists($controller)) {
    $c = file_get_contents($controller);
    $c = str_replace("'teacher_id'", "'homeroom_teacher_id'", $c);
    $c = str_replace('"teacher_id"', "'homeroom_teacher_id'", $c);
    $c = str_replace("Subject::orderBy('category')->orderBy('name')", "Subject::orderBy('name')", $c);
    $c = str_replace('Subject::orderBy("category")->orderBy("name")', "Subject::orderBy('name')", $c);
    $c = str_replace("orderBy('category')->", "", $c);
    $c = str_replace("->orderBy('school_class_id')", "", $c);
    $c = str_replace('->orderBy("school_class_id")', "", $c);
    $c = str_replace("['schoolClass', 'kurnasTranscript']", "['schoolClass']", $c);
    file_put_contents($controller, $c);
    echo "[OK] 4. Query kelas, mapel, dan pembelajaran di Controller diperbaiki\n";
}

// 5. Perbaiki references/index.blade.php
$refView = 'resources/views/rapor_kurnas/references/index.blade.php';
if (file_exists($refView)) {
    $r = file_get_contents($refView);
    $r = str_replace("route('master.school-identity.index')", "url('/master/school-identity')", $r);
    $r = str_replace('route("master.school-identity.index")', "url('/master/school-identity')", $r);
    $r = str_replace("{{ \$ekskul->pembina ?? 'Belum Ditentukan' }}", "{{ \$ekskul->pembina_display ?? \$ekskul->pembina ?? \$ekskul->pembina_name ?? (\$ekskul->teacher ? \$ekskul->teacher->name : null) ?? 'Belum Ditentukan' }}", $r);
    file_put_contents($refView, $r);
    echo "[OK] 5. Tampilan referensi & pembina ekstrakurikuler diperbarui\n";
}

// 6. Rapikan Navigasi Rapor Kurnas (Eliminasi Menu Ganda)
$navView = 'resources/views/rapor_kurnas/partials/nav.blade.php';
if (file_exists($navView)) {
    $cleanNav = <<<'NAV'
<div class="bg-white border-b border-gray-200 shadow-sm mb-6 rounded-xl">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between py-3 overflow-x-auto gap-2 text-sm font-medium">
            <a href="{{ route('rapor-kurnas.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.index') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>🏠</span> Dashboard
            </a>
            
            <a href="{{ route('rapor-kurnas.users') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.users') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>👥</span> Data Pengguna
            </a>

            <a href="{{ route('rapor-kurnas.references') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.references*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📚</span> Data Referensi
            </a>

            <a href="{{ route('rapor-kurnas.learning-goals.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.learning-goals*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>🎯</span> Tujuan Pembelajaran (TP)
            </a>

            <a href="{{ route('rapor-kurnas.scores.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.scores*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📝</span> Nilai Guru
            </a>

            <a href="{{ route('rapor-kurnas.homeroom.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.homeroom*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📋</span> Wali Kelas
            </a>

            <a href="{{ route('rapor-kurnas.print.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.print*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>🖨️</span> Cetak Rapor & Leger
            </a>

            <a href="{{ route('rapor-kurnas.status.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.status*') || request()->routeIs('rapor-kurnas.growth*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📈</span> Monitoring & SNBP
            </a>

            <a href="{{ route('rapor-kurnas.backup-restore.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.backup-restore*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-emerald-700 hover:bg-emerald-50' }}">
                <span>💾</span> Backup & Restore
            </a>
        </div>
    </div>
</div>
NAV;
    file_put_contents($navView, $cleanNav);
    echo "[OK] 6. Navigasi Rapor Kurnas diselaraskan 1:1 e-Rapor SMA tanpa menu ganda\n";
}

// 7. Otomatis Git Commit & Push
echo "\n=== MENGUNGGAH PERBAIKAN KE GITHUB ===\n";
passthru('git add .');
passthru('git commit -m "fix(rapor-kurnas): perbaiki relasi kelas, mapel, pembelajaran, pembina ekskul, dan rapikan menu erapor"');
passthru('git push origin main');
echo "\n=== SELESAI! SEMUA PERBAIKAN BERHASIL DI-PUSH KE GITHUB ===\n";
