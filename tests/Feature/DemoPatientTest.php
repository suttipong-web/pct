<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoExercises;
use App\Support\DemoReports;
use App\Support\DemoRoundStore;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDO;
use Tests\TestCase;

class DemoPatientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 12:00:00', 'Asia/Bangkok'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_create_update_and_deactivate_demo_patient_with_individual_goals(): void
    {
        $goals = array_fill_keys(array_keys(DemoExercises::ALL), 2);
        $goals['clasp'] = 3;
        $goals['shoulder'] = 4;
        $response = $this->post('/patients', [
            'name' => 'ผู้ทดสอบ ตัวอย่าง',
            'room' => 'A-12',
            'rfid_code' => 'PCT-TEST-01',
            'goals' => $goals,
        ]);
        $patient = app(DemoReports::class)->patients()->firstWhere('name', 'ผู้ทดสอบ ตัวอย่าง');
        $response->assertRedirect(route('patients.edit', $patient['id']));
        $storedPatient = collect(app(DemoRoundStore::class)->patients())->firstWhere('id', $patient['id']);
        $this->assertSame('A-12', $storedPatient['room']);
        $this->assertSame('PCT-TEST-01', $storedPatient['rfid_code']);
        $this->assertSame(3, $patient['today']['goal']);
        $this->assertSame(4, app(DemoReports::class)->patients('shoulder')->firstWhere('id', $patient['id'])['today']['goal']);
        $this->assertNull(app(DemoReports::class)->patients('shoulder')->firstWhere('id', $patient['id'])['today']['count']);
        $this->get('/patients/'.$patient['id'].'/edit')->assertOk()->assertSee('ข้อมูลการเข้าสู่ระบบ')->assertSee('ยังไม่ได้ตั้งค่าบัญชี');
        $this->get('/patients')->assertOk()->assertSee('บัญชีเข้าสู่ระบบ')->assertSee('ยังไม่ตั้งค่า');
        $this->get('/')->assertSee('ผู้ทดสอบ ตัวอย่าง');
        $this->get('/reports/'.$patient['id'].'?exercise=shoulder')->assertOk()->assertSee('จับไหล่ยก')->assertSee('/ 4 รอบ');

        $this->put('/patients/'.$patient['id'], [
            'name' => 'แก้ไข ตัวอย่าง',
            'room' => 'B-05',
            'rfid_code' => 'PCT-TEST-01',
            'active' => '0',
            'goals' => $goals,
        ])->assertRedirect();
        $this->get('/')->assertDontSee('แก้ไข ตัวอย่าง');
        $this->get('/reports/'.$patient['id'])->assertOk()->assertSee('แก้ไข ตัวอย่าง')->assertSee('ปิดใช้งาน');
        $this->postJson('/demo-rounds', [
            'patient_id' => $patient['id'], 'request_id' => str_repeat('c', 32),
            'steps' => array_fill(0, 5, 'manual'), 'score' => 90,
        ])->assertUnprocessable();
    }

    public function test_patient_rfid_codes_must_be_unique(): void
    {
        $goals = array_fill_keys(array_keys(DemoExercises::ALL), 2);
        $this->post('/patients', [
            'name' => 'คนที่หนึ่ง',
            'room' => '101',
            'rfid_code' => 'PCT-DEMO-01',
            'goals' => $goals,
        ])->assertSessionHasErrors('rfid_code');
    }

    public function test_goal_change_applies_today_without_rewriting_past_or_other_patients(): void
    {
        $goals = array_fill_keys(array_keys(DemoExercises::ALL), 2);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-02 12:00:00', 'Asia/Bangkok'));
        $goals['clasp'] = 3;
        $this->put('/patients/demo-01', [
            'name' => 'มะลิ ตัวอย่าง',
            'room' => '101',
            'rfid_code' => 'PCT-DEMO-01',
            'active' => '1',
            'goals' => $goals,
        ])->assertRedirect();
        $patient = app(DemoReports::class)->patients()->firstWhere('id', 'demo-01');
        $this->assertSame(3, $patient['today']['goal']);
        $this->assertSame('below', $patient['today']['status']);
        $this->assertSame(2, $patient['days'][5]['goal']);
        $this->assertSame('below', $patient['days'][5]['status']);
        $this->assertSame(2, app(DemoReports::class)->patients()->firstWhere('id', 'demo-02')['today']['goal']);
        $this->assertSame(2, app(DemoReports::class)->patients('shoulder')->firstWhere('id', 'demo-01')['today']['goal']);

        $goals['clasp'] = 1;
        $this->put('/patients/demo-01', [
            'name' => 'มะลิ ตัวอย่าง',
            'room' => '101',
            'rfid_code' => 'PCT-DEMO-01',
            'active' => '1',
            'goals' => $goals,
        ])->assertRedirect();
        $patient = app(DemoReports::class)->patients()->firstWhere('id', 'demo-01');
        $this->assertSame('met', $patient['today']['status']);
        $this->assertSame(2, $patient['days'][5]['goal']);
    }

    public function test_invalid_patient_and_goal_data_are_rejected(): void
    {
        $goals = array_fill_keys(array_keys(DemoExercises::ALL), 2);
        $goals['clasp'] = 0;
        $this->post('/patients', ['name' => '', 'goals' => $goals])->assertSessionHasErrors(['name', 'goals.clasp']);
        $this->put('/patients/not-found', ['name' => 'test', 'active' => '1', 'goals' => $goals])->assertNotFound();
        $this->get('/reports?exercise=invalid')->assertSessionHasErrors('exercise');
    }

    public function test_existing_round_database_is_preserved_when_patient_tables_are_added(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'pct-demo-');
        try {
            $db = new PDO('sqlite:'.$path);
            $db->exec('CREATE TABLE demo_rounds (request_id TEXT PRIMARY KEY, patient_id TEXT NOT NULL, steps TEXT NOT NULL, completed_at TEXT NOT NULL)');
            $db->exec("INSERT INTO demo_rounds VALUES ('old', 'demo-03', '[\"manual\"]', '2026-12-01T04:00:00.000000Z')");
            $db = null;
            $store = new DemoRoundStore($path);
            $this->assertCount(1, $store->since(CarbonImmutable::parse('2026-12-01', 'Asia/Bangkok')));
            $this->assertNull($store->since(CarbonImmutable::parse('2026-12-01', 'Asia/Bangkok'))[0]['score']);
            $this->assertCount(4, $store->patients());
            $id = $store->savePatient(null, 'ผู้ทดสอบ ตัวอย่าง', true, ['clasp' => 3]);
            unset($store);
            $reopened = new DemoRoundStore($path);
            $this->assertSame('ผู้ทดสอบ ตัวอย่าง', collect($reopened->patients())->firstWhere('id', $id)['name']);
            $this->assertEquals(3, collect($reopened->goals())->firstWhere('patient_id', $id)['goal']);
            $this->assertCount(1, $reopened->since(CarbonImmutable::parse('2026-12-01', 'Asia/Bangkok')));
            unset($reopened);
        } finally {
            unlink($path);
        }
    }
}
