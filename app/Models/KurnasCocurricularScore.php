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
        'generated_description',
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
        $rank = [
            'MB' => 1,
            'SB' => 2,
            'BSH' => 3,
            'SAB' => 4,
            '1' => 1,
            'Berkembang' => 1,
            '2' => 3,
            'Cakap' => 3,
            '3' => 4,
            'Mahir' => 4,
        ];
        $labels = array_merge(
            KurnasCocurricularProject::PREDICATE_LABELS,
            KurnasCocurricularProject::COCURRICULAR_2025_PREDICATES,
            ['1' => 'Berkembang', '2' => 'Cakap', '3' => 'Mahir']
        );
        $values = array_values($this->dimension_scores ?? []);

        if (empty($values)) {
            $subValues = [];
            foreach (($this->subdimension_scores ?? []) as $subs) {
                if (is_array($subs)) {
                    foreach ($subs as $v) {
                        $subValues[] = $v;
                    }
                }
            }
            $values = $subValues;
        }

        if (empty($values)) {
            return 'Cakap';
        }

        $bestCode = 'Cakap';
        $bestScore = 0;
        foreach ($values as $code) {
            $codeStr = (string) $code;
            $weight = $rank[$codeStr] ?? 0;
            if ($weight >= $bestScore) {
                $bestScore = $weight;
                $bestCode = $codeStr;
            }
        }

        return $labels[$bestCode] ?? $bestCode;
    }

    /**
     * Hasilkan narasi deskripsi Kokurikuler resmi ala e-Rapor SMA v2025.1.
     */
    public function buildAutoNarrative(?KurnasCocurricularProject $project = null): string
    {
        $proj = $project ?? $this->project;
        $title = trim((string) ($proj?->title ?: $proj?->theme ?: 'Kokurikuler'));
        $dimMap = is_array($this->dimension_scores) ? $this->dimension_scores : [];
        $subMap = is_array($this->subdimension_scores) ? $this->subdimension_scores : [];

        $clauses = [];
        $weights = [];
        $rankMap = ['Berkembang' => 1, 'Cakap' => 2, 'Mahir' => 3];

        $allDims = array_unique(array_merge(array_keys($dimMap), array_keys($subMap)));
        foreach ($allDims as $dim) {
            $subs = $subMap[$dim] ?? null;
            if (is_array($subs) && ! empty($subs)) {
                $groupedByLevel = [];
                foreach ($subs as $subName => $rawLevel) {
                    $norm = KurnasCocurricularProject::normalizePredicate((string) $rawLevel, true);
                    $weights[] = $rankMap[$norm] ?? 2;
                    $groupedByLevel[$norm][] = (string) $subName;
                }
                $subParts = [];
                foreach ($groupedByLevel as $level => $subNames) {
                    $subParts[] = strtolower($level).' dalam subdimensi '.implode(', ', $subNames);
                }
                $clauses[] = "Pada dimensi {$dim}, ananda ".implode(' serta ', $subParts).'.';
            } elseif (isset($dimMap[$dim]) && $dimMap[$dim] !== '') {
                $norm = KurnasCocurricularProject::normalizePredicate((string) $dimMap[$dim], true);
                $weights[] = $rankMap[$norm] ?? 2;
                $clauses[] = "Pada dimensi {$dim}, ananda menunjukkan capaian ".strtolower($norm).'.';
            }
        }

        if (empty($clauses)) {
            return '';
        }

        $avg = count($weights) > 0 ? array_sum($weights) / count($weights) : 2.0;
        $overall = match (true) {
            $avg >= 2.5 => 'sangat baik (Mahir)',
            $avg >= 1.5 => 'baik (Cakap)',
            default => 'berkembang (Berkembang)',
        };

        $lead = "Pada semester ini, ananda menunjukkan capaian yang {$overall} dalam penguatan profil lulusan, yang ditunjukkan melalui kegiatan kokurikuler {$title}.";

        return $lead.' '.implode(' ', $clauses);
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
