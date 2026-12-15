<?php

namespace App\Services;

use App\Models\CdsCase;

class CbrMatcherService
{
    /**
     * @param  array<string, mixed>  $config
     * @return array{enabled: bool, result: string|null, top_similarity: float|null, supporting_count: int, approved_case_count: int}
     */
    public function match(array $features, array $config): array
    {
        $approvedCaseCount = CdsCase::query()
            ->where('status', 'approved')
            ->count();
        $enabled = (bool) ($config['enabled'] ?? false)
            && $approvedCaseCount >= (int) ($config['min_approved_cases'] ?? 30);

        if (! $enabled) {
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
        $neighbors = CdsCase::query()
            ->where('status', 'approved')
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
     * @param  array<int, array<string, mixed>|object>  $timeline
     * @return array<string, float>
     */
    public function featureVector(array $timeline): array
    {
        $days = array_values(array_filter($timeline, static fn (mixed $day): bool => $day !== null));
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

        $sleep = array_map(fn ($day): float => (float) $this->value($day, 'sleep_hours', 7.5), $days);
        $meals = array_map(fn ($day): float => (float) $this->value($day, 'meal_freq', 3), $days);
        $stress = array_map(fn ($day): float => (float) $this->value($day, 'stress_level', 2), $days);
        $freshness = array_map(fn ($day): float => (float) $this->value($day, 'freshness', 4), $days);
        $triggerDays = 0;
        $lateEatingDays = 0;
        $gastricComplaintDays = 0;
        $streak = 0;
        $maxStreak = 0;

        foreach ($days as $day) {
            $sleepHours = (float) $this->value($day, 'sleep_hours', 7.5);
            $streak = $sleepHours < 6 ? $streak + 1 : 0;
            $maxStreak = max($maxStreak, $streak);

            $foods = $this->listValue($this->value($day, 'food_categories', []));
            $flags = $this->listValue($this->value($day, 'daily_flags', []));
            $complaints = $this->listValue($this->value($day, 'complaints', []));
            $specific = array_intersect($complaints, ['perih', 'heartburn', 'regurgitasi', 'cepat_kenyang']);
            $gastric = array_intersect($complaints, ['perih', 'heartburn', 'regurgitasi', 'cepat_kenyang', 'mual', 'kembung']);

            if ($specific !== [] && (
                array_intersect($foods, ['Pedas', 'Asam', 'High-Caffeine', 'Alkohol']) !== []
                || array_intersect($flags, ['porsi_besar', 'rebahan', 'merokok', 'nsaid']) !== []
            )) {
                $triggerDays++;
            }

            $lateEating = $this->value($day, 'late_eating_hours');
            if ($lateEating !== null && (float) $lateEating < 2) {
                $lateEatingDays++;
            }

            if ($gastric !== []) {
                $gastricComplaintDays++;
            }
        }

        return [
            'avg_sleep' => min(1.0, array_sum($sleep) / $count / 10),
            'max_sleep_streak' => min(1.0, $maxStreak / 7),
            'avg_meal_freq' => min(1.0, array_sum($meals) / $count / 5),
            'trigger_day_ratio' => $triggerDays / $count,
            'late_eating_ratio' => $lateEatingDays / $count,
            'avg_stress' => min(1.0, max(0.0, (array_sum($stress) / $count - 1) / 4)),
            'gastric_complaint_ratio' => $gastricComplaintDays / $count,
            'avg_freshness' => min(1.0, max(0.0, 1 - (array_sum($freshness) / $count - 1) / 4)),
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
