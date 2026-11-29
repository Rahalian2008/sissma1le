<?php
echo "=== MEMULAI PERBAIKAN OTOMATIS SIS-SMA1LE ===\n";

// 1. Perbaiki RaporKurnasController.php (homeroom_teacher_id & kurnasTranscript)
$controllerPath = 'app/Http/Controllers/RaporKurnasController.php';
if (file_exists($controllerPath)) {
    $c = file_get_contents($controllerPath);
    $c = str_replace("'teacher_id'", "'homeroom_teacher_id'", $c);
    $c = str_replace('"teacher_id"', "'homeroom_teacher_id'", $c);
    $c = str_replace("['schoolClass', 'kurnasTranscript']", "['schoolClass']", $c);
    $c = str_replace("'kurnasTranscript',", "", $c);
    $c = str_replace(", 'kurnasTranscript'", "", $c);
    file_put_contents($controllerPath, $c);
    echo "[SUKSES 1/3] RaporKurnasController.php berhasil diperbaiki.\n";
}

// 2. Perbaiki references/index.blade.php (route identity)
$refPath = 'resources/views/rapor_kurnas/references/index.blade.php';
if (file_exists($refPath)) {
    $r = file_get_contents($refPath);
    $r = str_replace("route('master.school-identity.index')", "url('/master/school-identity')", $r);
    $r = str_replace('route("master.school-identity.index")', "url('/master/school-identity')", $r);
    file_put_contents($refPath, $r);
    echo "[SUKSES 2/3] references/index.blade.php berhasil diperbaiki.\n";
}

// 3. Tambahkan kurnasTranscript ke Student.php
$studentPath = 'app/Models/Student.php';
if (file_exists($studentPath)) {
    $s = file_get_contents($studentPath);
    if (!str_contains($s, 'function kurnasTranscript')) {
        $pos = strrpos($s, '}');
        if ($pos !== false) {
            $code = "\n    public function kurnasTranscript()\n    {\n        return \$this->hasOne(\\App\\Models\\KurnasCourseScore::class, 'student_id');\n    }\n}\n";
            $s = substr($s, 0, $pos) . $code;
            file_put_contents($studentPath, $s);
            echo "[SUKSES 3/3] Student.php berhasil ditambahkan relasi kurnasTranscript.\n";
        }
    } else {
        echo "[INFO] Relasi kurnasTranscript sudah terpasang di Student.php.\n";
    }
}

// 4. Otomatis Git Add, Commit, dan Push ke GitHub
echo "Mengunggah perbaikan ke GitHub...\n";
passthru('git add .');
passthru('git commit -m "fix: selesaikan bug homeroom_teacher_id, route identity, dan kurnasTranscript"');
passthru('git push origin main');
echo "=== SELESAI! PERBAIKAN BERHASIL DI-PUSH KE GITHUB ===\n";
