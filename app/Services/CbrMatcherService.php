<?php

namespace App\Services;

use App\Models\CdsCase;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

class CbrMatcherService
{
    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function match(array $features, array $config): array
    {
        if (! (bool) ($config['enabled'] ?? false)) {
            return [
                'enabled' => false,
                'result' => null,
                'top_similarity' => null,
                'supporting_count' => 0,
                'approved_case_count' => 0,
            ];
        }

        $cases = $this->approvedCases($config);
        $approvedCaseCount = (clone $cases)->count();

        if ($approvedCaseCount < (int) ($config['min_approved_cases'] ?? 30)) {
            return [
                'enabled' => false,
                'result' => null,
                'top_similarity' => null,
                'supporting_count' => 0,
                'approved_case_count' => $approvedCaseCount,
            ];
        }

        $weights = $config['weights'] ?? [];
        $k = max(1, (int) ($config['k'] ?? 5));
        $similarityMin = (float) ($config['similarity_min'] ?? 0.80);
        $neighbors = $cases
            ->get(['features', 'outcome'])
            ->map(function (CdsCase $case) use ($features, $weights): array {
                $distanceSquared = 0.0;

                foreach ($weights as $key => $weight) {
                    $current = (float) ($features[$key] ?? 0);
                    $candidate = (float) ($case->features[$key] ?? 0);
                    $distanceSquared += (float) $weight * (($current - $candidate) ** 2);
                }

                return [
                    'similarity' => max(0.0, 1 - sqrt($distanceSquared)),
                    'outcome' => $case->outcome,
                ];
            })
            ->sortByDesc('similarity')
            ->take($k)
            ->values();

        $supporting = $neighbors
            ->filter(fn (array $neighbor): bool => $neighbor['similarity'] >= $similarityMin
                && $neighbor['outcome'] === 'PERLU_PERHATIAN')
            ->count();
        $risk = $supporting >= (int) ($config['min_supporting'] ?? 3);

        return [
            'enabled' => true,
            'result' => $risk ? 'RISIKO' : 'TIDAK_RISIKO',
            'top_similarity' => $neighbors->first()['similarity'] ?? null,
            'supporting_count' => $supporting,
            'approved_case_count' => $approvedCaseCount,
        ];
    }

    /**
     * @param  array<string, mixed>  $evaluation
     * @param  array<int, array<string, mixed>|object|null>  $timeline
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function evaluate(array $evaluation, array $timeline, array $config): array
    {
        if (! (bool) ($config['enabled'] ?? false)) {
            $evaluation['cbr'] = $this->disabledResult('disabled');

            return $evaluation;
        }

        try {
            $cbr = $this->match($this->featureVector($timeline, $config), $config);
        } catch (Throwable $exception) {
            Log::warning('CBR matching failed; retaining the RBR evaluation.', [
                'exception' => $exception::class,
            ]);
            $evaluation['cbr'] = array_merge($this->disabledResult('matcher_unavailable'), [
                'error' => 'matcher_unavailable',
            ]);

            return $evaluation;
        }

        $evaluation['cbr'] = array_merge($cbr, ['applied' => false]);

        if (
            $evaluation['final_level'] !== 'PERHATIAN_MANDIRI'
            || $cbr['result'] !== 'RISIKO'
        ) {
            return $evaluation;
        }

        $derived = $evaluation['derived_features'] ?? [];
        $eligibleTypes = [];

        if (
            ($evaluation['fatigue_level'] ?? null) === 'PERHATIAN_MANDIRI'
            && ($derived['fatigue_minimum_evidence'] ?? false)
        ) {
            $eligibleTypes[] = 'FATIGUE';
        }

        if (
            ($evaluation['gastric_level'] ?? null) === 'PERHATIAN_MANDIRI'
            && ($derived['gastric_specific_complaint_today'] ?? false)
        ) {
            $eligibleTypes[] = 'GASTRIC';
        }

        if (count($eligibleTypes) !== 1) {
            $evaluation['cbr']['promotion_blocked_reason'] = $eligibleTypes === []
                ? 'minimum_evidence_missing'
                : 'risk_group_ambiguous';

            return $evaluation;
        }

        $type = $eligibleTypes[0];
        $evaluation['final_level'] = 'PERLU_PERHATIAN';
        $evaluation['rules_triggered'][] = 'CBR-01';
        $reason = 'Pola 7 hari menyerupai kasus yang telah ditinjau dokter; CBR hanya pendukung skrining.';
        $evaluation['reasons'][] = $reason;
        $evaluation['alerts'][] = [
            'type' => $type,
            'title' => $type === 'GASTRIC'
                ? 'Risiko Gangguan Asam Lambung / Maag'
                : 'Risiko Kelelahan Ekstrem & Burnout',
            'score' => $type === 'GASTRIC'
                ? $evaluation['gastric_score']
                : $evaluation['fatigue_score'],
            'rule_ids' => ['CBR-01'],
            'reasons' => [$reason],
        ];
        $evaluation['cbr']['applied'] = true;

        return $evaluation;
    }

    /**
     * @param  array<int, array<string, mixed>|object>  $timeline
     * @param  array<string, mixed>  $config
     * @return array<string, float>
     */
    public function featureVector(array $timeline, array $config): array
    {
        $days = array_values(array_filter(
            $timeline,
            static fn (mixed $day): bool => $day !== null
        ));
        $days = $this->sevenCalendarDays($days);
        $count = count($days);

        if ($count === 0) {
            return [
                'avg_sleep' => 0.0,
                'max_sleep_streak' => 0.0,
                'avg_meal_freq' => 0.0,
                'trigger_day_ratio' => 0.0,
                'late_eating_ratio' => 0.0,
                'avg_stress' => 0.0,
                'gastric_complaint_ratio' => 0.0,
                'avg_freshness' => 0.0,
            ];
        }

        $sleep = [];
        $meals = [];
        $stress = array_map(fn ($day): float => (float) $this->value($day, 'stress_level', 2), $days);
        $freshness = array_map(fn ($day): float => (float) $this->value($day, 'freshness', 4), $days);
        $triggerDays = 0;
        $lateEatingDays = 0;
        $gastricComplaintDays = 0;
        $streak = 0;
        $maxStreak = 0;
        $previousDate = null;
        foreach ($days as $day) {
            $sleepHours = (float) $this->value($day, 'sleep_hours', 7.5);
            $sleep[] = $sleepHours;
            $dailyFlags = $this->listValue($this->value($day, 'daily_flags', []));
            if (! in_array('puasa', $dailyFlags, true)) {
                $meals[] = (float) $this->value($day, 'meal_freq', 3);
            }

            $currentDate = $this->dateValue($day);
            if (
                $currentDate !== null
                && $previousDate !== null
                && $previousDate->diffInDays($currentDate) > 1
            ) {
                $streak = 0;
            }
            $streak = $sleepHours < 6 ? $streak + 1 : 0;
            $maxStreak = max($maxStreak, $streak);
            $previousDate = $currentDate;

            $foods = $this->listValue($this->value($day, 'food_categories', []));
            $complaints = $this->listValue($this->value($day, 'complaints', []));
            $gastric = $config['gastric_complaints'] ?? [];

            if (
                array_intersect($foods, $config['trigger_foods'] ?? []) !== []
                || array_intersect($dailyFlags, $config['trigger_flags'] ?? []) !== []
            ) {
                $triggerDays++;
            }

            $lateEating = $this->value($day, 'late_eating_hours');
            if ($lateEating !== null && (float) $lateEating < 2) {
                $lateEatingDays++;
            }

            if (array_intersect($complaints, $gastric) !== []) {
                $gastricComplaintDays++;
            }
        }

        $averageMealFrequency = $meals === [] ? 1.5 : array_sum($meals) / count($meals);

        return [
            'avg_sleep' => 1 - min(array_sum($sleep) / $count, 9) / 9,
            'max_sleep_streak' => min(1.0, $maxStreak / 7),
            'avg_meal_freq' => (float) (1 - min($averageMealFrequency, 3) / 3),
            'trigger_day_ratio' => (float) ($triggerDays / $count),
            'late_eating_ratio' => (float) ($lateEatingDays / $count),
            'avg_stress' => min(1.0, max(0.0, (array_sum($stress) / $count - 1) / 4)),
            'gastric_complaint_ratio' => (float) ($gastricComplaintDays / $count),
            'avg_freshness' => min(1.0, max(0.0, 1 - (array_sum($freshness) / $count - 1) / 4)),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return Builder<CdsCase>
     */
    private function approvedCases(array $config): Builder
    {
        $query = CdsCase::query()->where('status', 'approved');

        if (! (($config['demo_mode'] ?? false) && ($config['include_synthetic_cases'] ?? false))) {
            $query->where('source', 'consultation');
        }

        return $query;
    }

    /**
     * @param  array<int, array<string, mixed>|object>  $days
     * @return array<int, array<string, mixed>|object>
     */
    private function sevenCalendarDays(array $days): array
    {
        if ($days === []) {
            return [];
        }

        foreach ($days as $day) {
            if ($this->dateValue($day) === null) {
                return array_slice($days, -7);
            }
        }

        usort($days, function (array|object $left, array|object $right): int {
            $leftDate = $this->dateValue($left);
            $rightDate = $this->dateValue($right);

            return $leftDate->getTimestamp() <=> $rightDate->getTimestamp();
        });

        $lastDate = $this->dateValue($days[array_key_last($days)]);
        $firstDate = $lastDate->copy()->subDays(6);

        return array_values(array_filter(
            $days,
            function (array|object $day) use ($firstDate, $lastDate): bool {
                $date = $this->dateValue($day);

                return $date !== null && $date >= $firstDate && $date <= $lastDate;
            }
        ));
    }

    private function dateValue(array|object $record): ?Carbon
    {
        $date = $this->value($record, 'date');

        return $date === null ? null : Carbon::parse($date)->startOfDay();
    }

    /**
     * @return array<string, mixed>
     */
    private function disabledResult(string $reason): array
    {
        return [
            'enabled' => false,
            'result' => null,
            'top_similarity' => null,
            'supporting_count' => 0,
            'approved_case_count' => 0,
            'applied' => false,
            'disabled_reason' => $reason,
        ];
    }

    private function value(array|object $record, string $key, mixed $default = null): mixed
    {
        if (is_array($record)) {
            return $record[$key] ?? $default;
        }

        return $record->{$key} ?? $default;
    }

    private function listValue(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return [$value];
        }

        return [];
    }
}
