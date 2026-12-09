<?php

namespace App\Mz\Services;

use App\Mz\Support\Num;
use Illuminate\Support\Facades\DB;

/**
 * Single authoritative grading engine for Education course outcomes, report cards,
 * student score sheets, and Mezmur selection academic inputs.
 *
 * Core invariants:
 * - Lesson reading never generates academic marks.
 * - Practice quizzes do not count unless explicitly linked to an assessment.
 * - Retake policy defaults to 'manual' (explicitly configured; 'highest' available when approved).
 */
final class AcademicGradingEngine
{
    public const RETAKE_MANUAL = 'manual';
    public const RETAKE_HIGHEST = 'highest';

    /**
     * Calculate a student's course average from `edu_scores` for the given assessments.
     *
     * @param  iterable<object>  $assessments
     * @return array{percent: float, result: string, graded_count: int, total_count: int}
     */
    public static function calculateCourseOutcome(
        int $courseId,
        int $userId,
        int $attempt,
        iterable $assessments,
        float $totalWeight,
        float $passMark,
        bool $publishedOnly = true,
        string $missingPolicy = 'incomplete'
    ): array {
        $items = is_array($assessments) ? $assessments : iterator_to_array($assessments);
        if (empty($items)) {
            return ['percent' => 0.00, 'result' => 'incomplete', 'graded_count' => 0, 'total_count' => 0];
        }

        $statuses = $publishedOnly ? ['published'] : EduMarks::FINAL;
        $allGraded = true;
        $weightedSum = 0.0;
        $gradedWeightSum = 0.0;
        $unweightedSum = 0.0;
        $unweightedCount = 0;

        foreach ($items as $a) {
            $score = DB::table('edu_scores')
                ->where('assessment_id', $a->id)
                ->where('user_id', $userId)
                ->whereIn('status', $statuses)
                ->where(function ($q) use ($attempt) {
                    if ($attempt === 1) {
                        $q->whereNull('attempt')->orWhere('attempt', 1);
                    } else {
                        $q->where('attempt', $attempt);
                    }
                })
                ->first();

            $w = Num::n($a->weight ?? 0);
            $max = Num::n($a->max_score ?? 0);

            if (! $score || $score->score === null) {
                $allGraded = false;
                if ($missingPolicy === 'zero') {
                    $gradedWeightSum += $w;
                    $unweightedCount++;
                }
                continue;
            }

            $s = Num::n($score->score);
            if ($max > 0) {
                $pct = ($s / $max) * 100.0;
                $weightedSum += ($s / $max) * $w;
                $unweightedSum += $pct;
                $unweightedCount++;
            }
            $gradedWeightSum += $w;
        }

        if ($missingPolicy === 'incomplete' && ! $allGraded) {
            return ['percent' => 0.00, 'result' => 'incomplete', 'graded_count' => $unweightedCount, 'total_count' => count($items)];
        }

        $denomWeight = $missingPolicy === 'exclude' ? $gradedWeightSum : $totalWeight;
        $finalPercent = $denomWeight > 0
            ? round(($weightedSum / $denomWeight) * 100, 2)
            : ($unweightedCount > 0 ? round($unweightedSum / $unweightedCount, 2) : 0.00);

        $result = $finalPercent >= $passMark ? 'passed' : 'failed';

        return [
            'percent' => $finalPercent,
            'result' => $result,
            'graded_count' => $unweightedCount,
            'total_count' => count($items),
        ];
    }

    /**
     * Resolve which finalized outcome counts when retakes exist.
     * Supports 'manual' (current approved policy) or 'highest' (configurable when approved).
     */
    public static function resolveEffectiveOutcome(array $outcomes, string $retakePolicy = self::RETAKE_MANUAL): ?object
    {
        $finalized = array_values(array_filter($outcomes, fn ($o) => ($o->status ?? '') === 'finalized'));
        if (empty($finalized)) {
            return null;
        }

        if ($retakePolicy === self::RETAKE_HIGHEST) {
            usort($finalized, fn ($a, $b) => ((float) ($b->percent ?? $b->score_percent ?? 0)) <=> ((float) ($a->percent ?? $a->score_percent ?? 0)));
            return $finalized[0];
        }

        foreach ($finalized as $o) {
            if (! empty($o->counts_for_progression)) {
                return $o;
            }
        }
        return $finalized[0];
    }
}
