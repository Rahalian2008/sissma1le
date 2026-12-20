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
     * Cek apakah dua nama dimensi merujuk pada dimensi Profil Lulusan yang sama.
     */
    public static function dimensionMatches(string $candidate, string $target): bool
    {
        $norm = static function (string $val): string {
            $s = mb_strtolower(trim($val));
            $s = str_replace(['&', '  '], [' dan ', ' '], $s);
            $s = preg_replace('/[^\pL\pN\s]+/u', ' ', $s) ?? $s;

            return trim(preg_replace('/\s+/', ' ', $s) ?? $s);
        };

        $a = $norm($candidate);
        $b = $norm($target);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        if (mb_strlen($a) >= 6 && mb_strlen($b) >= 6 && (str_contains($a, $b) || str_contains($b, $a))) {
            return true;
        }

        $synonyms = [
            'keimanan' => ['keimanan', 'tuhan', 'ketakwaan', 'bertakwa'],
            'kewargaan' => ['kewargaan', 'berkebinekaan'],
            'penalaran_kritis' => ['penalaran kritis', 'bernalar kritis'],
            'kreativitas' => ['kreativitas', 'kreatif'],
            'kemandirian' => ['kemandirian', 'mandiri'],
            'kolaborasi' => ['kolaborasi', 'gotong royong'],
            'komunikasi' => ['komunikasi', 'komunikatif'],
            'kesehatan' => ['kesehatan', 'sehat', 'jasmani'],
        ];

        foreach ($synonyms as $aliases) {
            $hitA = false;
            $hitB = false;
            foreach ($aliases as $alias) {
                if (str_contains($a, $alias)) {
                    $hitA = true;
                }
                if (str_contains($b, $alias)) {
                    $hitB = true;
                }
            }
            if ($hitA && $hitB) {
                return true;
            }
        }

        return false;
    }

    /**
     * Saring dimensi dan subdimensi skor agar hanya mencakup dimensi target milik kegiatan terkait.
     *
     * @param  array<string, mixed>  $dimensionScores
     * @param  array<string, mixed>  $subdimensionScores
     * @return array{dimension_scores: array<string, mixed>, subdimension_scores: array<string, array<string, mixed>>}
     */
    public static function filterDimensionsForProject(
        array $dimensionScores,
        array $subdimensionScores,
        ?KurnasCocurricularProject $project = null
    ): array {
        $targets = array_values(array_filter(array_map('strval', (array) ($project?->target_dimensions ?? []))));
        if (empty($targets)) {
            return [
                'dimension_scores' => $dimensionScores,
                'subdimension_scores' => $subdimensionScores,
            ];
        }

        $targetSubMap = is_array($project?->dimension_subdimensions) ? $project->dimension_subdimensions : [];
        $filteredDims = [];
        $filteredSubs = [];

        foreach ($targets as $targetDim) {
            foreach ($dimensionScores as $dimKey => $val) {
                if (self::dimensionMatches((string) $dimKey, $targetDim)) {
                    $filteredDims[$targetDim] = $val;
                    if (! isset($filteredDims[(string) $dimKey]) && (string) $dimKey !== $targetDim) {
                        // Keep canonical target key cleanly; caller resolves via target_dimensions
                    }
                    break;
                }
            }

            foreach ($subdimensionScores as $dimKey => $subs) {
                if (! is_array($subs) || ! self::dimensionMatches((string) $dimKey, $targetDim)) {
                    continue;
                }
                $allowedSubs = array_values(array_filter(array_map('strval', (array) ($targetSubMap[$targetDim] ?? []))));
                if (! empty($allowedSubs)) {
                    $matchedSubs = [];
                    foreach ($subs as $subName => $pred) {
                        foreach ($allowedSubs as $allowedSub) {
                            if (mb_strtolower(trim((string) $subName)) === mb_strtolower(trim($allowedSub))) {
                                $matchedSubs[$allowedSub] = $pred;
                                break;
                            }
                        }
                    }
                    if (! empty($matchedSubs)) {
                        $filteredSubs[$targetDim] = $matchedSubs;
                    }
                } else {
                    $filteredSubs[$targetDim] = $subs;
                }
                break;
            }
        }

        return [
            'dimension_scores' => $filteredDims,
            'subdimension_scores' => $filteredSubs,
        ];
    }

    /**
     * Ambil dimensi & subdimensi yang relevan khusus untuk proyek/kegiatan ini.
     *
     * @return array{dimension_scores: array<string, mixed>, subdimension_scores: array<string, array<string, mixed>>}
     */
    public function scopedDimensionsFor(?KurnasCocurricularProject $project = null): array
    {
        $proj = $project ?? $this->project;

        return self::filterDimensionsForProject(
            is_array($this->dimension_scores) ? $this->dimension_scores : [],
            is_array($this->subdimension_scores) ? $this->subdimension_scores : [],
            $proj
        );
    }

    /**
     * Pisahkan dan selaraskan teks deskripsi e-Rapor agar khusus memuat nama kegiatan serta dimensi milik proyek terkait.
     *
     * @param  array<string, mixed>  $scopedDims
     * @param  array<string, array<string, mixed>>  $scopedSubs
     */
    public static function scopeNarrativeForProject(
        ?string $rawNarrative,
        ?KurnasCocurricularProject $project = null,
        array $scopedDims = [],
        array $scopedSubs = []
    ): string {
        $raw = trim((string) ($rawNarrative ?? ''));
        if ($raw === '') {
            return '';
        }

        $projTitle = trim((string) ($project?->title ?: $project?->theme ?: ''));
        $targets = array_values(array_filter(array_map('strval', (array) ($project?->target_dimensions ?? []))));

        $working = $raw;
        if ($projTitle !== '' && preg_match('/melalui\s+kegiatan\s+kokurikuler\s+([^\.!?\n]+)/iu', $working, $leadMatch)) {
            $activityListStr = trim($leadMatch[1]);
            if (mb_strtolower($activityListStr) !== mb_strtolower($projTitle)) {
                $working = preg_replace(
                    '/(melalui\s+kegiatan\s+kokurikuler\s+)([^\.!?\n]+)/iu',
                    '$1'.$projTitle,
                    $working,
                    1
                ) ?? $working;
            }
        }

        if (! empty($targets) && preg_match_all('/Pada\s+dimensi\s+([^,]+),\s*(?:ananda|peserta\s+didik)\s+[^.]+\.?/iu', $working, $clauseMatches, PREG_SET_ORDER)) {
            $keptClauses = [];
            foreach ($clauseMatches as $cm) {
                $clauseDim = trim($cm[1]);
                $belongsToProject = false;
                foreach ($targets as $targetDim) {
                    if (self::dimensionMatches($clauseDim, $targetDim)) {
                        $belongsToProject = true;
                        break;
                    }
                }
                if ($belongsToProject) {
                    $clauseText = trim($cm[0]);
                    if (! str_ends_with($clauseText, '.')) {
                        $clauseText .= '.';
                    }
                    $keptClauses[] = $clauseText;
                }
            }

            $firstClausePos = mb_stripos($working, 'Pada dimensi ');
            $introPart = $firstClausePos !== false ? trim(mb_substr($working, 0, $firstClausePos)) : '';
            if ($introPart !== '' && ! str_ends_with($introPart, '.')) {
                $introPart .= '.';
            }

            if (! empty($keptClauses)) {
                return trim($introPart.' '.implode(' ', $keptClauses));
            }

            if (! empty($scopedDims) || ! empty($scopedSubs)) {
                $tempScore = new self([
                    'dimension_scores' => $scopedDims,
                    'subdimension_scores' => $scopedSubs,
                ]);
                $fallbackNarrative = $tempScore->buildAutoNarrative($project);
                if ($fallbackNarrative !== '') {
                    return $fallbackNarrative;
                }
            }

            return $introPart !== '' ? $introPart : $working;
        }

        return $working;
    }

    /**
     * Selesaikan narasi capaian yang ditampilkan khusus untuk kegiatan kokurikuler ini.
     */
    public function resolveDisplayNarrative(?KurnasCocurricularProject $project = null): string
    {
        $proj = $project ?? $this->project;
        $scoped = $this->scopedDimensionsFor($proj);
        $raw = trim((string) ($this->generated_description ?: ($this->process_notes ?: '')));

        if ($raw === '') {
            return $this->buildAutoNarrative($proj);
        }

        return self::scopeNarrativeForProject(
            $raw,
            $proj,
            $scoped['dimension_scores'],
            $scoped['subdimension_scores']
        );
    }

    /**
     * Hasilkan narasi deskripsi Kokurikuler resmi ala e-Rapor SMA v2025.1.
     */
    public function buildAutoNarrative(?KurnasCocurricularProject $project = null): string
    {
        $proj = $project ?? $this->project;
        $title = trim((string) ($proj?->title ?: $proj?->theme ?: 'Kokurikuler'));
        $scoped = $this->scopedDimensionsFor($proj);
        $dimMap = $scoped['dimension_scores'];
        $subMap = $scoped['subdimension_scores'];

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
