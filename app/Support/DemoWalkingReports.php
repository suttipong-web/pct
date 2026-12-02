<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class DemoWalkingReports
{
    public function __construct(private DemoRoundStore $store) {}

    public function dashboard(): array
    {
        $today = CarbonImmutable::now('Asia/Bangkok');
        $events = $this->store->walkingEventsSince($today->startOfDay());
        $pending = [];
        $rounds = [];

        foreach ($events as $event) {
            $event['time'] = CarbonImmutable::parse($event['detected_at'])->setTimezone('Asia/Bangkok');
            if ((int) $event['checkpoint'] === 1) {
                $pending[$event['patient_id']] = $event;
                continue;
            }

            $start = $pending[$event['patient_id']] ?? null;
            if ($start === null) {
                continue;
            }

            $seconds = max(0, $event['time']->getTimestamp() - $start['time']->getTimestamp());
            $rounds[] = [
                'patient_id' => $event['patient_id'],
                'rfid_code' => $event['rfid_code'],
                'start_time' => $start['time'],
                'end_time' => $event['time'],
                'duration_seconds' => $seconds,
                'source' => $event['source'] === 'demo' || $start['source'] === 'demo' ? 'จำลองเดโม' : 'RFID Reader',
            ];
            unset($pending[$event['patient_id']]);
        }

        $patients = collect($this->store->patients())
            ->where('active', true)
            ->map(function (array $patient) use ($rounds, $pending) {
                $patientRounds = collect($rounds)
                    ->where('patient_id', $patient['id'])
                    ->sortByDesc('end_time')
                    ->values();
                $lastDetection = $pending[$patient['id']] ?? null;

                return $patient + [
                    'rounds_today' => $patientRounds->count(),
                    'seconds_today' => (int) $patientRounds->sum('duration_seconds'),
                    'average_seconds' => $patientRounds->isEmpty()
                        ? null
                        : (int) round($patientRounds->avg('duration_seconds')),
                    'walking' => $lastDetection !== null,
                    'last_detection' => $lastDetection['time'] ?? null,
                ];
            })
            ->values();

        $recentRounds = collect($rounds)->sortByDesc('end_time')->take(20)->values();

        return [
            'today' => $today,
            'patients' => $patients,
            'rounds' => $recentRounds,
            'round_count' => count($rounds),
            'total_seconds' => (int) collect($rounds)->sum('duration_seconds'),
            'walking_count' => count($pending),
        ];
    }
}
