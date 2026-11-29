<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'grade',
        'major',
        'academic_year_id',
        'homeroom_teacher_id',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'class_id');
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class, 'class_id');
    }

    public function cbtExams(): BelongsToMany
    {
        return $this->belongsToMany(CbtExam::class, 'cbt_exam_classes', 'school_class_id', 'cbt_exam_id');
    }

    public function teacher()
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('school_classes', 'homeroom_teacher_id')) {
            return $this->belongsTo(\App\Models\Teacher::class, 'homeroom_teacher_id');
        }
        return $this->belongsTo(\App\Models\Teacher::class, 'teacher_id');
    }

    public function homeroomTeacher()
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('school_classes', 'homeroom_teacher_id')) {
            return $this->belongsTo(\App\Models\Teacher::class, 'homeroom_teacher_id');
        }
        return $this->belongsTo(\App\Models\Teacher::class, 'teacher_id');
    }
}
