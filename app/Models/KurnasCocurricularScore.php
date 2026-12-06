<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KurnasCocurricularScore extends Model
{
    use HasFactory;

    protected $table = 'kurnas_cocurricular_scores';

    protected $fillable = [
        'project_id',
        'student_id',
        'dimension_scores',
        'subdimension_scores',
        'process_notes',
    ];

    protected function casts(): array
    {
        return [
            'dimension_scores' => 'array',
            'subdimension_scores' => 'array',
        ];
    }

    public function getSummaryPredicateAttribute(): string
    {
        $rank = ['MB' => 1, 'SB' => 2, 'BSH' => 3, 'SAB' => 4];
        $labels = KurnasCocurricularProject::PREDICATE_LABELS;
        $values = array_values($this->dimension_scores ?? []);

        if (empty($values)) {
            return $labels['BSH'];
        }

        $bestCode = 'BSH';
        $bestScore = 0;
        foreach ($values as $code) {
            $weight = $rank[$code] ?? 0;
            if ($weight >= $bestScore) {
                $bestScore = $weight;
                $bestCode = $code;
            }
        }

        return $labels[$bestCode] ?? $labels['BSH'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(KurnasCocurricularProject::class, 'project_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
