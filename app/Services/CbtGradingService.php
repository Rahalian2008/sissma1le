<?php

namespace App\Services;

use App\Models\CbtAnswer;
use App\Models\CbtSession;

class CbtGradingService
{
    /**
     * Otomatis mengoreksi dan memberikan skor pada jawaban butir soal.
     */
    public function gradeAnswer(CbtAnswer $answer): void
    {
        $question = $answer->question;
        if (! $question) {
            return;
        }

        $userAns = $answer->answer;
        $correctAns = $question->correct_answer;
        $maxScore = (float) $question->score_weight;

        $isCorrect = false;
        $earnedScore = 0.0;

        switch ($question->question_type) {
            case 'multiple_choice':
                // Single string comparison (e.g. 'A')
                $userVal = is_string($userAns) ? trim($userAns) : (is_array($userAns) ? reset($userAns) : '');
                $keyVal = is_string($correctAns) ? trim($correctAns) : (is_array($correctAns) ? reset($correctAns) : '');
                if (strcasecmp((string) $userVal, (string) $keyVal) === 0 && ! empty($userVal)) {
                    $isCorrect = true;
                    $earnedScore = $maxScore;
                }
                break;

            case 'complex_multiple_choice':
                // Multi-select array comparison (e.g. ['A', 'C'])
                $userArr = is_array($userAns) ? array_map('strval', $userAns) : (empty($userAns) ? [] : [strval($userAns)]);
                $keyArr = is_array($correctAns) ? array_map('strval', $correctAns) : (empty($correctAns) ? [] : [strval($correctAns)]);

                sort($userArr);
                sort($keyArr);

                if (! empty($keyArr) && $userArr === $keyArr) {
                    $isCorrect = true;
                    $earnedScore = $maxScore;
                } elseif (! empty($keyArr) && ! empty($userArr)) {
                    // Partial scoring: hitung irisan jawaban benar dikurangi jawaban salah
                    $correctPicks = count(array_intersect($userArr, $keyArr));
                    $wrongPicks = count(array_diff($userArr, $keyArr));
                    $netRatio = max(0, ($correctPicks - ($wrongPicks * 0.5)) / count($keyArr));
                    $earnedScore = round($netRatio * $maxScore, 2);
                    $isCorrect = $earnedScore >= ($maxScore * 0.5);
                }
                break;

            case 'true_false':
                // Dukung format list of objects: [{'id': 'S1', 'is_true': true}] maupun key-value: ['0' => 'true', '1' => 'false']
                $userMap = [];
                if (is_array($userAns)) {
                    foreach (array_values($userAns) as $pos => $item) {
                        if (is_array($item) && isset($item['id'])) {
                            $userMap[(string) $item['id']] = filter_var($item['is_true'] ?? false, FILTER_VALIDATE_BOOLEAN);
                        }
                    }
                    foreach ($userAns as $k => $item) {
                        $boolVal = filter_var(is_array($item) ? ($item['is_true'] ?? false) : $item, FILTER_VALIDATE_BOOLEAN);
                        $userMap[(string) $k] = $boolVal;
                        if (is_numeric($k)) {
                            $userMap['S'.((int) $k + 1)] = $boolVal;
                        }
                    }
                }

                $keyMap = [];
                if (is_array($correctAns)) {
                    foreach ($correctAns as $k => $item) {
                        if (is_array($item) && isset($item['id'])) {
                            $keyMap[(string) $item['id']] = filter_var($item['is_true'] ?? false, FILTER_VALIDATE_BOOLEAN);
                        } else {
                            $keyMap[(string) $k] = filter_var(is_array($item) ? ($item['is_true'] ?? false) : $item, FILTER_VALIDATE_BOOLEAN);
                        }
                    }
                }

                if (! empty($keyMap)) {
                    $matched = 0;
                    foreach ($keyMap as $sid => $expectedBool) {
                        if (array_key_exists((string) $sid, $userMap) && $userMap[(string) $sid] === $expectedBool) {
                            $matched++;
                        }
                    }
                    $ratio = $matched / count($keyMap);
                    $earnedScore = round($ratio * $maxScore, 2);
                    $isCorrect = $matched === count($keyMap);
                }
                break;

            case 'matching':
                // Dukung format [{'premise_id': 1, 'response_id': 'A'}] dan format index-text {'0': 'Jawaban Teks'} dari player
                $responseTextById = [];
                $opts = $question->options;
                if (is_array($opts) && isset($opts['responses']) && is_array($opts['responses'])) {
                    foreach ($opts['responses'] as $rItem) {
                        if (is_array($rItem) && isset($rItem['id'])) {
                            $responseTextById[strtoupper((string) $rItem['id'])] = trim((string) ($rItem['text'] ?? ''));
                        }
                    }
                }

                $userPairs = [];
                if (is_array($userAns)) {
                    foreach ($userAns as $k => $p) {
                        if (is_array($p) && isset($p['premise_id'])) {
                            $userPairs[(int) $p['premise_id']] = trim((string) ($p['response_id'] ?? ''));
                        } elseif (is_numeric($k)) {
                            $userPairs[(int) $k + 1] = trim((string) $p);
                        }
                    }
                }

                $keyPairs = [];
                if (is_array($correctAns)) {
                    foreach ($correctAns as $k => $p) {
                        if (is_array($p) && isset($p['premise_id'])) {
                            $keyPairs[(int) $p['premise_id']] = trim((string) ($p['response_id'] ?? ''));
                        } elseif (is_numeric($k)) {
                            $keyPairs[(int) $k + 1] = trim((string) $p);
                        }
                    }
                }

                if (! empty($keyPairs)) {
                    $matched = 0;
                    foreach ($keyPairs as $pid => $expectedResp) {
                        if (! isset($userPairs[$pid]) || empty($expectedResp)) {
                            continue;
                        }
                        $actual = $userPairs[$pid];
                        $expectedText = $responseTextById[strtoupper($expectedResp)] ?? null;
                        if (
                            strcasecmp($actual, $expectedResp) === 0
                            || ($expectedText !== null && $expectedText !== '' && strcasecmp($actual, $expectedText) === 0)
                        ) {
                            $matched++;
                        }
                    }
                    $ratio = $matched / count($keyPairs);
                    $earnedScore = round($ratio * $maxScore, 2);
                    $isCorrect = $matched === count($keyPairs);
                }
                break;

            case 'short_answer':
                $answer->loadMissing('question.exam');
                $exam = $question->exam;
                $bounds = $exam ? $exam->getAiScoreScaleBounds() : ['min' => 1, 'max' => 10];
                $rawStudent = is_array($userAns) ? (string) reset($userAns) : (string) $userAns;
                $rawTeacher = is_array($correctAns) ? implode(', ', $correctAns) : (string) $correctAns;

                $eval = app(CbtAiService::class)->evaluateSubjectiveLocalFallback(
                    $rawStudent,
                    $rawTeacher,
                    $bounds['min'],
                    $bounds['max'],
                    'short_answer'
                );

                $earnedScore = round(($eval['score'] / $bounds['max']) * $maxScore, 2);
                $isCorrect = $eval['score'] >= ($bounds['max'] * 0.5);

                $answer->update([
                    'is_correct' => $isCorrect,
                    'score_earned' => $earnedScore,
                    'ai_raw_score' => $eval['score'],
                    'ai_score_min' => $bounds['min'],
                    'ai_score_max' => $bounds['max'],
                    'ai_analysis' => $eval['analysis'],
                    'graded_by_ai' => true,
                    'ai_graded_at' => now(),
                ]);

                return;

            case 'essay':
            default:
                // Esai dinilai melalui AI atau koreksi manual guru
                return;
        }

        $answer->update([
            'is_correct' => $isCorrect,
            'score_earned' => $earnedScore,
        ]);
    }

    /**
     * Analisa & beri nilai AI secara batch untuk seluruh soal Isian Singkat & Esai dalam satu sesi ujian.
     */
    public function gradeSessionSubjectiveWithAi(CbtSession $session, bool $allowRemoteApi = true, bool $forceRegrade = false): int
    {
        $exam = $session->exam()->with('questions')->first();
        if (! $exam) {
            return 0;
        }

        $subjectiveQuestions = $exam->questions
            ->whereIn('question_type', ['short_answer', 'essay'])
            ->values();

        if ($subjectiveQuestions->isEmpty()) {
            return 0;
        }

        foreach ($subjectiveQuestions as $q) {
            $existing = $session->answers()->where('cbt_exam_question_id', $q->id)->first();
            if (! $existing) {
                $session->answers()->create([
                    'cbt_exam_question_id' => $q->id,
                    'answer' => '',
                    'answered_at' => now(),
                ]);
            }
        }

        $answersToGrade = $session->answers()
            ->with('question.exam')
            ->whereIn('cbt_exam_question_id', $subjectiveQuestions->pluck('id')->all())
            ->get()
            ->filter(function (CbtAnswer $ans) use ($forceRegrade): bool {
                if ($forceRegrade) {
                    return true;
                }

                // Jangan menimpa nilai manual guru jika sebelumnya sudah dikoreksi manual
                if (! $ans->graded_by_ai && $ans->is_correct !== null && $ans->question?->question_type === 'essay') {
                    return false;
                }

                return ! $ans->graded_by_ai || $ans->ai_raw_score === null || $ans->question?->question_type === 'short_answer';
            })
            ->values();

        if ($answersToGrade->isEmpty()) {
            return 0;
        }

        $evaluations = app(CbtAiService::class)->gradeSubjectiveAnswersBatch($exam, $answersToGrade, $allowRemoteApi);
        $gradedCount = 0;

        foreach ($answersToGrade as $ans) {
            if (! isset($evaluations[$ans->id])) {
                continue;
            }
            $ev = $evaluations[$ans->id];
            $maxWeight = (float) ($ans->question?->score_weight ?? 1.0);
            $scaleMax = max(1, (int) $ev['max']);
            $rawScore = max((int) $ev['min'], min($scaleMax, (int) $ev['score']));
            $earnedScore = round(($rawScore / $scaleMax) * $maxWeight, 2);

            $ans->update([
                'score_earned' => $earnedScore,
                'is_correct' => $rawScore >= ($scaleMax * 0.5),
                'ai_raw_score' => $rawScore,
                'ai_score_min' => (int) $ev['min'],
                'ai_score_max' => $scaleMax,
                'ai_analysis' => $ev['analysis'],
                'graded_by_ai' => true,
                'ai_graded_at' => now(),
            ]);
            $gradedCount++;
        }

        return $gradedCount;
    }

    /**
     * Hitung rekap nilai akhir untuk sesi ujian siswa.
     */
    public function recalculateSession(CbtSession $session): void
    {
        $exam = $session->exam;
        if (! $exam) {
            return;
        }

        $questions = $exam->questions;
        $maxPossibleScore = (float) $questions->sum('score_weight');
        if ($maxPossibleScore <= 0) {
            $maxPossibleScore = max(1.0, (float) $questions->count());
        }

        // Otomatis koreksi seluruh jawaban objektif (pertahankan nilai AI / manual pada esai)
        $answers = $session->answers()->with('question')->get();
        foreach ($answers as $ans) {
            if ($ans->question && $ans->question->question_type !== 'essay') {
                if ($ans->question->question_type === 'short_answer' && $ans->graded_by_ai && $ans->ai_raw_score !== null) {
                    continue;
                }
                $this->gradeAnswer($ans);
            }
        }

        // Reload jawaban setelah dihitung
        $freshAnswers = $session->answers()->with('question')->get();
        $totalScoreEarned = (float) $freshAnswers->sum('score_earned');

        // Nilai skala 0 - 100
        $finalGrade = round(($totalScoreEarned / $maxPossibleScore) * 100, 2);
        $finalGrade = min(100.0, max(0.0, $finalGrade));

        // Cek apakah semua soal esai sudah dinilai (AI atau guru)
        $hasUnevaluatedEssay = $questions->where('question_type', 'essay')->count() > 0 &&
            $freshAnswers->filter(fn ($a) => $a->question?->question_type === 'essay' && $a->is_correct === null && ! $a->graded_by_ai)->count() > 0;

        $session->update([
            'total_score' => $totalScoreEarned,
            'max_possible_score' => $maxPossibleScore,
            'final_grade' => $finalGrade,
            'is_graded' => ! $hasUnevaluatedEssay,
            'graded_at' => now(),
        ]);
    }
}
