<?php

namespace App\Services;

use App\Models\AlertState;
use App\Models\AuditLog;
use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CdsEvaluationUpdaterService
{
    public function __construct(
        private readonly CdsEvaluatorService $evaluator,
        private readonly AlertPolicyService $alertPolicy,
        private readonly CbrMatcherService $cbrMatcher
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function update(
        User $user,
        HabitLog $habitLog,
        ?array $weeklyCheckin,
        Request $request
    ): array {
        $today = Carbon::parse($habitLog->date);
        $history = HabitLog::query()
            ->where('user_id', $user->id)
            ->whereDate('date', '<', $today->toDateString())
            ->orderByDesc('date')
            ->take(7)
            ->get();
        $evaluation = $this->evaluator->evaluate(
            array_merge($habitLog->toArray(), ['date' => $today->toDateString()]),
            $history->all(),
            $user->profile,
            $weeklyCheckin
        );
        $timeline = array_merge(
            array_reverse($history->take(6)->all()),
            [$habitLog]
        );
        $evaluation = $this->applyCbr($evaluation, $timeline);

        DB::transaction(function () use ($user, $habitLog, $today, $evaluation, $request): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            foreach (['FATIGUE', 'GASTRIC'] as $type) {
                AlertState::firstOrCreate([
                    'user_id' => $user->id,
                    'type' => $type,
                ]);
            }

            $states = AlertState::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->get()
                ->mapWithKeys(fn (AlertState $state): array => [$state->type => $state->getAttributes()])
                ->all();
            $decision = $this->alertPolicy->decide(
                $evaluation,
                $states,
                $this->ticketContext($user, $today),
                $today,
                $this->shownSafetyFlagsToday($user, $today)
            );
            $evaluation['ui'] = $decision['ui'];
            $evaluation['cooldown_suppressed'] = $decision['cooldown_suppressed'];

            foreach ($decision['next_alert_states'] as $type => $state) {
                AlertState::updateOrCreate(
                    ['user_id' => $user->id, 'type' => $type],
                    $state
                );
            }

            $cdsEvaluation = CdsEvaluation::updateOrCreate(
                ['habit_log_id' => $habitLog->id],
                [
                    'user_id' => $user->id,
                    'date' => $today->toDateString(),
                    'final_level' => $evaluation['final_level'],
                    'fatigue_score' => $evaluation['fatigue_score'],
                    'fatigue_level' => $evaluation['fatigue_level'],
                    'gastric_score' => $evaluation['gastric_score'],
                    'gastric_level' => $evaluation['gastric_level'],
                    'alerts' => $evaluation['alerts'],
                    'rule_ids' => $evaluation['rules_triggered'],
                    'reasons' => $evaluation['reasons'],
                    'cbr_result' => $evaluation['cbr'],
                    'safety' => $evaluation['safety'],
                    'ui' => array_merge($evaluation['ui'], ['safety_screen' => false]),
                    'acute_hint' => $evaluation['acute_hint'],
                    'weekly_level' => $evaluation['weekly_level'],
                    'rules_version' => $evaluation['rules_version'],
                    'cooldown_suppressed' => $evaluation['cooldown_suppressed'],
                ]
            );

            if ($evaluation['safety']['triggered']) {
                AuditLog::create([
                    'actor_id' => $user->id,
                    'action' => 'SAFETY_RED_FLAG_TRIGGERED',
                    'object_type' => 'cds_evaluations',
                    'object_id' => $cdsEvaluation->id,
                    'details' => [
                        'date' => $today->toDateString(),
                        'red_flags' => $evaluation['safety']['red_flags'],
                        'urgency' => $evaluation['safety']['urgency'],
                        'rules_version' => $evaluation['rules_version'],
                        'safety_screen_displayed' => $evaluation['ui']['safety_screen'],
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }

            if ($evaluation['final_level'] === 'PERLU_PERHATIAN') {
                AuditLog::create([
                    'actor_id' => $user->id,
                    'action' => 'CDS_EVALUATION_RISK_TRIGGERED',
                    'object_type' => 'cds_evaluations',
                    'object_id' => $cdsEvaluation->id,
                    'details' => [
                        'date' => $today->toDateString(),
                        'final_level' => $evaluation['final_level'],
                        'fatigue_score' => $evaluation['fatigue_score'],
                        'gastric_score' => $evaluation['gastric_score'],
                        'rules_triggered' => $evaluation['rules_triggered'],
                        'alerts_count' => count($evaluation['alerts']),
                        'safety' => $evaluation['safety'],
                        'acute_hint' => $evaluation['acute_hint'],
                        'cooldown_suppressed' => $evaluation['cooldown_suppressed'],
                        'cbr' => $evaluation['cbr'],
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }
        });

        return $evaluation;
    }

    /**
     * @param  array<string, mixed>  $evaluation
     * @param  array<int, array<string, mixed>|object>  $timeline
     * @return array<string, mixed>
     */
    private function applyCbr(array $evaluation, array $timeline): array
    {
        $cbr = $this->cbrMatcher->match(
            $this->cbrMatcher->featureVector($timeline),
            $this->evaluator->cbrConfig()
        );
        $evaluation['cbr'] = $cbr;

        if (
            $evaluation['final_level'] !== 'PERHATIAN_MANDIRI'
            || $cbr['result'] !== 'RISIKO'
        ) {
            return $evaluation;
        }

        $evaluation['final_level'] = 'PERLU_PERHATIAN';
        $evaluation['rules_triggered'][] = 'CBR-01';
        $evaluation['reasons'][] = 'Pola 7 hari menyerupai kasus berisiko yang telah disetujui.';
        $type = $this->levelValue($evaluation['gastric_level']) >= $this->levelValue($evaluation['fatigue_level'])
            ? 'GASTRIC'
            : 'FATIGUE';
        $evaluation['alerts'][] = [
            'type' => $type,
            'title' => $type === 'GASTRIC'
                ? 'Risiko Gangguan Asam Lambung / Maag'
                : 'Risiko Kelelahan Ekstrem & Burnout',
            'score' => $type === 'GASTRIC'
                ? $evaluation['gastric_score']
                : $evaluation['fatigue_score'],
            'rule_ids' => ['CBR-01'],
            'reasons' => ['Pola 7 hari menyerupai kasus berisiko yang telah disetujui.'],
        ];

        return $evaluation;
    }

    private function levelValue(string $level): int
    {
        return match ($level) {
            'PERHATIAN_MANDIRI' => 1,
            'PERLU_PERHATIAN' => 2,
            default => 0,
        };
    }

    /**
     * @return array{active_types: array<string>, suppressed_until: array<string, string>}
     */
    private function ticketContext(User $user, Carbon $today): array
    {
        $days = $this->alertPolicy->consultationSuppressionDaysAfterClose();
        $tickets = ConsultTicket::query()
            ->with('evaluation:id,alerts')
            ->where('student_id', $user->id)
            ->where(function ($query) use ($today, $days): void {
                $query->whereIn('status', ['requested', 'accepted', 'active'])
                    ->orWhere(function ($query) use ($today, $days): void {
                        $query->where('status', 'closed')
                            ->where('closed_at', '>=', $today->copy()->subDays($days)->startOfDay());
                    });
            })
            ->get(['id', 'evaluation_id', 'source', 'status', 'closed_at']);
        $activeTypes = [];
        $suppressedUntil = [];

        foreach ($tickets as $ticket) {
            $types = $ticket->source === 'menu'
                ? ['FATIGUE', 'GASTRIC']
                : collect($ticket->evaluation?->alerts ?? [])
                    ->pluck('type')
                    ->filter(fn (mixed $type): bool => in_array($type, ['FATIGUE', 'GASTRIC'], true))
                    ->values()
                    ->all();

            if ($ticket->status !== 'closed') {
                $activeTypes = array_merge($activeTypes, $types);

                continue;
            }

            $until = $ticket->closed_at->copy()->addDays($days)->toDateString();
            foreach ($types as $type) {
                if (! isset($suppressedUntil[$type]) || $until > $suppressedUntil[$type]) {
                    $suppressedUntil[$type] = $until;
                }
            }
        }

        return [
            'active_types' => array_values(array_unique($activeTypes)),
            'suppressed_until' => $suppressedUntil,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function shownSafetyFlagsToday(User $user, Carbon $today): array
    {
        return AuditLog::query()
            ->where('actor_id', $user->id)
            ->where('action', 'SAFETY_RED_FLAG_TRIGGERED')
            ->whereBetween('created_at', [
                $today->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->get(['details'])
            ->filter(fn (AuditLog $log): bool => ($log->details['safety_screen_displayed'] ?? false) === true)
            ->flatMap(fn (AuditLog $log): array => $log->details['red_flags'] ?? [])
            ->filter(fn (mixed $flag): bool => is_string($flag))
            ->unique()
            ->values()
            ->all();
    }
}
