<?php
$f = 'app/Models/SchoolClass.php';
$c = file_get_contents($f);

// Ganti deklarasi ganda menjadi alias teacher() yang aman
$search = "public function homeroomTeacher()\n    {\n        if (\\Illuminate\\Support\\Facades\\Schema::hasColumn('school_classes', 'homeroom_teacher_id')) {\n            return \$this->belongsTo(\\App\\Models\\Teacher::class, 'homeroom_teacher_id');\n        }\n        return \$this->belongsTo(\\App\\Models\\Teacher::class, 'teacher_id');\n    }";
$replace = "public function teacher()\n    {\n        return \$this->homeroomTeacher();\n    }";

$c = str_replace($search, $replace, $c);
file_put_contents($f, $c);
echo "[OK] Duplikasi fungsi homeroomTeacher() berhasil dihapus!\n";

echo "Mengunggah ke GitHub...\n";
passthru('git add .');
passthru('git commit -m "fix: bersihkan duplikasi homeroomTeacher di SchoolClass"');
passthru('git push origin main');
echo "=== SELESAI! PERBAIKAN TELAH DI-PUSH KE GITHUB ===\n";
