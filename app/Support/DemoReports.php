<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DemoReports
{
    public const DAILY_GOAL = 2;

    public function __construct(private DemoRoundStore $store) {}

    public function patients(string $exercise = DemoExercises::FIRST): Collection
    {
        $today = CarbonImmutable::now('Asia/Bangkok');
        $savedRounds = $exercise === DemoExercises::FIRST
            ? collect($this->store->since($today->startOfDay()->subDays(6))) : collect();
        $goals = collect($this->store->goals())->where('exercise', $exercise);
        $samples = [
            'demo-01' => [2, 1, null, 3, 2, 0, 2],
            'demo-02' => [1, 2, 2, null, 1, 2, 1],
            'demo-03' => [null, 1, 2, 2, 1, 3, null],
            'demo-04' => [2, 2, 2, 1, 2, 2, 0],
        ];

        return collect($this->store->patients())->map(function (array $sample) use ($today, $savedRounds, $samples, $exercise, $goals) {
            $counts = $exercise === DemoExercises::FIRST ? ($samples[$sample['id']] ?? array_fill(0, 7, null)) : array_fill(0, 7, null);
            $patientGoals = $goals->where('patient_id', $sample['id']);
            $days = collect($counts)->map(function (?int $count, int $index) use ($today, $savedRounds, $sample, $patientGoals) {
                $date = $today->startOfDay()->subDays(6 - $index);
                $events = [];
                $goal = (int) ($patientGoals->filter(fn ($row) => $row['effective_date'] <= $date->toDateString())->last()['goal'] ?? self::DAILY_GOAL);

                if ($count !== null) {
                    for ($round = 0; $round < $count; $round++) {
                        $time = $date->addHours(8 + 2 * $round)->addMinutes(15);
                        if ($time->greaterThan($today)) {
                            continue;
                        }
                        $events[] = [
                            'time' => $time,
                            'source' => $round % 2 === 0 ? 'กล้องช่วยตรวจ' : 'ยืนยันเองบางขั้น',
                            'kind' => 'ข้อมูลจำลอง',
                            'score' => null,
                        ];
                    }
                    $count = count($events);
                }

                foreach ($savedRounds->where('patient_id', $sample['id']) as $saved) {
                    $time = CarbonImmutable::parse($saved['completed_at'])->setTimezone('Asia/Bangkok');
                    if (! $time->isSameDay($date)) {
                        continue;
                    }
                    $steps = json_decode($saved['steps'], true, 512, JSON_THROW_ON_ERROR);
                    $manual = count(array_filter($steps, fn ($step) => $step === 'manual'));
                    $events[] = [
                        'time' => $time,
                        'source' => $manual === 0 ? 'กล้องช่วยตรวจทุกขั้น' : "ยืนยันเอง $manual ขั้น",
                        'kind' => 'ผลทดสอบ',
                        'score' => $saved['score'] === null ? null : (int) $saved['score'],
                    ];
                    $count = ($count ?? 0) + 1;
                }
                usort($events, fn (array $a, array $b) => $a['time'] <=> $b['time']);

                return [
                    'date' => $date,
                    'count' => $count,
                    'goal' => $goal,
                    'status' => $this->status($count, $goal),
                    'events' => $events,
                ];
            });
            $scoredEvents = $days->flatMap(fn (array $day) => $day['events'])
                ->filter(fn (array $event) => $event['score'] !== null);
            $scores = $scoredEvents->pluck('score');
            $lastScoredEvent = $scoredEvents->sortByDesc('time')->first();

            return [
                'id' => $sample['id'],
                'name' => $sample['name'],
                'active' => (bool) $sample['active'],
                'days' => $days,
                'today' => $days->last(),
                'total' => $days->sum(fn (array $day) => $day['count'] ?? 0),
                'met_days' => $days->where('status', 'met')->count(),
                'recorded_days' => $days->whereNotNull('count')->count(),
                'last_event' => $days->reverse()->flatMap(fn (array $day) => array_reverse($day['events']))->first(),
                'score_average' => $scores->isEmpty() ? null : (int) round($scores->avg()),
                'score_count' => $scores->count(),
                'last_score' => $lastScoredEvent['score'] ?? null,
            ];
        });
    }

    private function status(?int $count, int $goal): string
    {
        if ($count === null) {
            return 'unknown';
        }

        return $count >= $goal ? 'met' : 'below';
    }
}
