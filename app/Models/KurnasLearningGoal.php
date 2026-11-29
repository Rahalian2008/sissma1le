<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KurnasLearningGoal extends Model
{
    use HasFactory;

    protected $table = 'kurnas_learning_goals';

    protected $fillable = [
        'subject_id',
        'teacher_id',
        'fase',
        'grade',
        'semester',
        'code',
        'description',
        'competency_summary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
