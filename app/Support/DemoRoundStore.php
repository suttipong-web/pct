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
        $this->db->exec('CREATE TABLE IF NOT EXISTS demo_patients (id TEXT PRIMARY KEY, name TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, room TEXT, rfid_code TEXT)');
        $patientColumns = $this->db->query('PRAGMA table_info(demo_patients)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (! in_array('room', $patientColumns, true)) {
            $this->db->exec('ALTER TABLE demo_patients ADD COLUMN room TEXT');
        }
        if (! in_array('rfid_code', $patientColumns, true)) {
            $this->db->exec('ALTER TABLE demo_patients ADD COLUMN rfid_code TEXT');
        }
        $this->db->exec("UPDATE demo_patients SET room = CASE id WHEN 'demo-01' THEN '101' WHEN 'demo-02' THEN '102' WHEN 'demo-03' THEN '103' WHEN 'demo-04' THEN '104' ELSE 'ไม่ระบุ' END WHERE room IS NULL OR room = ''");
        $this->db->exec("UPDATE demo_patients SET rfid_code = 'PCT-' || upper(id) WHERE rfid_code IS NULL OR rfid_code = ''");
        $this->db->exec('CREATE UNIQUE INDEX IF NOT EXISTS demo_patients_rfid_code ON demo_patients (rfid_code COLLATE NOCASE)');
        $this->db->exec('CREATE TABLE IF NOT EXISTS demo_goals (patient_id TEXT NOT NULL, exercise TEXT NOT NULL, effective_date TEXT NOT NULL, goal INTEGER NOT NULL, PRIMARY KEY (patient_id, exercise, effective_date))');
        $this->db->exec('CREATE TABLE IF NOT EXISTS walking_events (id INTEGER PRIMARY KEY AUTOINCREMENT, patient_id TEXT NOT NULL, rfid_code TEXT NOT NULL, checkpoint INTEGER NOT NULL CHECK (checkpoint IN (1, 2)), detected_at TEXT NOT NULL, source TEXT NOT NULL)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS walking_events_detected_at ON walking_events (detected_at)');

        $seed = $this->db->prepare('INSERT OR IGNORE INTO demo_patients (id, name, room, rfid_code) VALUES (?, ?, ?, ?)');
        foreach ([
            ['demo-01', 'มะลิ ตัวอย่าง', '101', 'PCT-DEMO-01'],
            ['demo-02', 'สมชาย ตัวอย่าง', '102', 'PCT-DEMO-02'],
            ['demo-03', 'สายใจ ตัวอย่าง', '103', 'PCT-DEMO-03'],
            ['demo-04', 'วิชัย ตัวอย่าง', '104', 'PCT-DEMO-04'],
        ] as $patient) {
            $seed->execute($patient);
        }
    }

    public function patients(): array
    {
        return $this->db->query('SELECT id, name, active, room, rfid_code FROM demo_patients ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function goals(): array
    {
        return $this->db->query('SELECT patient_id, exercise, effective_date, goal FROM demo_goals ORDER BY effective_date')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function rfidCodeInUse(string $rfidCode, ?string $exceptId = null): bool
    {
        $query = $this->db->prepare('SELECT 1 FROM demo_patients WHERE rfid_code = ? COLLATE NOCASE AND id != COALESCE(?, \'\') LIMIT 1');
        $query->execute([$rfidCode, $exceptId]);

        return $query->fetchColumn() !== false;
    }

    public function savePatient(?string $id, string $name, bool $active, array $goals, string $room = 'ไม่ระบุ', string $rfidCode = ''): string
    {
        $id ??= 'demo-'.Str::uuid()->toString();
        $rfidCode = $rfidCode !== '' ? $rfidCode : 'PCT-'.strtoupper($id);
        $today = CarbonImmutable::now('Asia/Bangkok')->toDateString();
        $this->db->beginTransaction();
        try {
            $patient = $this->db->prepare('INSERT INTO demo_patients (id, name, active, room, rfid_code) VALUES (?, ?, ?, ?, ?) ON CONFLICT(id) DO UPDATE SET name = excluded.name, active = excluded.active, room = excluded.room, rfid_code = excluded.rfid_code');
            $patient->execute([$id, $name, (int) $active, $room, $rfidCode]);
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

    public function recordWalkingCheckpointByCode(
        string $rfidCode,
        int $checkpoint,
        string $source = 'reader',
        ?CarbonImmutable $detectedAt = null
    ): void {
        $patient = $this->db->prepare('SELECT id, rfid_code FROM demo_patients WHERE rfid_code = ? COLLATE NOCASE AND active = 1');
        $patient->execute([$rfidCode]);
        $matched = $patient->fetch(PDO::FETCH_ASSOC);
        abort_if($matched === false, 404, 'No active patient matches this RFID code.');

        $event = $this->db->prepare('INSERT INTO walking_events (patient_id, rfid_code, checkpoint, detected_at, source) VALUES (?, ?, ?, ?, ?)');
        $event->execute([
            $matched['id'],
            $matched['rfid_code'],
            $checkpoint,
            ($detectedAt ?? CarbonImmutable::now('UTC'))->utc()->format('Y-m-d\TH:i:s.u\Z'),
            $source,
        ]);
    }

    public function walkingEventsSince(CarbonImmutable $start): array
    {
        $query = $this->db->prepare('SELECT patient_id, rfid_code, checkpoint, detected_at, source FROM walking_events WHERE detected_at >= ? ORDER BY id');
        $query->execute([$start->utc()->format('Y-m-d\TH:i:s.u\Z')]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
