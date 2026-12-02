<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use PDO;

class DemoRoundStore
{
    private PDO $db;

    public function __construct(string $database)
    {
        $this->db = new PDO('sqlite:'.$database, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $this->db->exec('CREATE TABLE IF NOT EXISTS demo_rounds (request_id TEXT PRIMARY KEY, patient_id TEXT NOT NULL, steps TEXT NOT NULL, completed_at TEXT NOT NULL)');
        $columns = $this->db->query('PRAGMA table_info(demo_rounds)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (! in_array('score', $columns, true)) {
            $this->db->exec('ALTER TABLE demo_rounds ADD COLUMN score INTEGER');
        }
        $this->db->exec('CREATE INDEX IF NOT EXISTS demo_rounds_completed_at ON demo_rounds (completed_at)');
        $this->db->exec('CREATE TABLE IF NOT EXISTS demo_patients (id TEXT PRIMARY KEY, name TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1)');
        $this->db->exec('CREATE TABLE IF NOT EXISTS demo_goals (patient_id TEXT NOT NULL, exercise TEXT NOT NULL, effective_date TEXT NOT NULL, goal INTEGER NOT NULL, PRIMARY KEY (patient_id, exercise, effective_date))');

        $seed = $this->db->prepare('INSERT OR IGNORE INTO demo_patients (id, name) VALUES (?, ?)');
        foreach ([
            ['demo-01', 'มะลิ ตัวอย่าง'],
            ['demo-02', 'สมชาย ตัวอย่าง'],
            ['demo-03', 'สายใจ ตัวอย่าง'],
            ['demo-04', 'วิชัย ตัวอย่าง'],
        ] as $patient) {
            $seed->execute($patient);
        }
    }

    public function patients(): array
    {
        return $this->db->query('SELECT id, name, active FROM demo_patients ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function goals(): array
    {
        return $this->db->query('SELECT patient_id, exercise, effective_date, goal FROM demo_goals ORDER BY effective_date')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function savePatient(?string $id, string $name, bool $active, array $goals): string
    {
        $id ??= 'demo-'.Str::uuid()->toString();
        $today = CarbonImmutable::now('Asia/Bangkok')->toDateString();
        $this->db->beginTransaction();
        try {
            $patient = $this->db->prepare('INSERT INTO demo_patients (id, name, active) VALUES (?, ?, ?) ON CONFLICT(id) DO UPDATE SET name = excluded.name, active = excluded.active');
            $patient->execute([$id, $name, (int) $active]);
            $goal = $this->db->prepare('INSERT INTO demo_goals (patient_id, exercise, effective_date, goal) VALUES (?, ?, ?, ?) ON CONFLICT(patient_id, exercise, effective_date) DO UPDATE SET goal = excluded.goal');
            foreach ($goals as $exercise => $value) {
                $goal->execute([$id, $exercise, $today, $value]);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        return $id;
    }

    public function record(string $id, string $patient, array $steps, int $score): void
    {
        $encodedSteps = json_encode($steps, JSON_THROW_ON_ERROR);
        $insert = $this->db->prepare('INSERT INTO demo_rounds (request_id, patient_id, steps, completed_at, score) VALUES (?, ?, ?, ?, ?) ON CONFLICT(request_id) DO NOTHING');
        $insert->execute([$id, $patient, $encodedSteps, CarbonImmutable::now('UTC')->format('Y-m-d\TH:i:s.u\Z'), $score]);

        if ($insert->rowCount() === 0) {
            $existing = $this->db->prepare('SELECT patient_id, steps, score FROM demo_rounds WHERE request_id = ?');
            $existing->execute([$id]);
            $row = $existing->fetch(PDO::FETCH_ASSOC);
            if ($row === false || $row['patient_id'] !== $patient || $row['steps'] !== $encodedSteps || (int) $row['score'] !== $score) {
                abort(409, 'Request ID already belongs to a different demo round.');
            }
        }
    }

    public function since(CarbonImmutable $start): array
    {
        $query = $this->db->prepare('SELECT patient_id, steps, completed_at, score FROM demo_rounds WHERE completed_at >= ? ORDER BY completed_at');
        $query->execute([$start->utc()->format('Y-m-d\TH:i:s.u\Z')]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
