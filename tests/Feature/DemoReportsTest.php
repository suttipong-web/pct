<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoReports;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoReportsTest extends TestCase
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

    public function test_report_distinguishes_below_goal_from_missing_data(): void
    {
        $patients = app(DemoReports::class)->patients()->keyBy('id');

        $this->assertSame('met', $patients['demo-01']['today']['status']);
        $this->assertSame('below', $patients['demo-02']['today']['status']);
        $this->assertNull($patients['demo-03']['today']['count']);
        $this->assertSame('unknown', $patients['demo-03']['today']['status']);
        $this->assertSame(0, $patients['demo-04']['today']['count']);
        $this->assertSame('below', $patients['demo-04']['today']['status']);
        $this->assertSame(10, $patients['demo-01']['total']);
        $this->assertSame(6, $patients['demo-01']['recorded_days']);
        $this->assertSame(4, $patients['demo-01']['met_days']);

        $this->get('/reports')->assertOk()->assertSee('ข้อมูลสมมติ')->assertSee('ไม่มีข้อมูล')->assertSee('ยังไม่ครบ');
    }

    public function test_search_filters_fictional_name_or_id_and_no_result(): void
    {
        $this->get('/reports?q='.urlencode('มะลิ'))
            ->assertOk()->assertSee('มะลิ ตัวอย่าง')->assertDontSee('สมชาย ตัวอย่าง');
        $this->get('/reports?q=DEMO-02')
            ->assertOk()->assertSee('สมชาย ตัวอย่าง')->assertDontSee('มะลิ ตัวอย่าง');
        $this->get('/reports?q=notfound')
            ->assertOk()->assertSee('ไม่พบผู้ป่วยตัวอย่างที่ตรงกับคำค้น');
        $this->get('/reports?q[]=bad')->assertSessionHasErrors('q');
    }

    public function test_detail_lists_seven_days_and_only_existing_rounds(): void
    {
        $this->get('/reports/demo-01')
            ->assertOk()->assertSee('มะลิ ตัวอย่าง')->assertSee('สรุปรายวัน')
            ->assertSee('รายละเอียดรายการฝึก')->assertSee('ไม่มีข้อมูล')
            ->assertSee('01/12/2026')->assertSee('25/11/2026');
        $this->get('/reports/invalid')->assertNotFound();

        $patient = app(DemoReports::class)->patients()->firstWhere('id', 'demo-01');
        $this->assertCount(7, $patient['days']);
        $this->assertSame(10, $patient['days']->sum(fn ($day) => count($day['events'])));
        foreach ($patient['days']->last()['events'] as $event) {
            $this->assertTrue($event['time']->lessThanOrEqualTo(CarbonImmutable::now('Asia/Bangkok')));
        }
    }

    public function test_completed_round_is_recorded_for_selected_demo_patient_and_is_idempotent(): void
    {
        $payload = [
            'patient_id' => 'demo-03',
            'request_id' => str_repeat('a', 32),
            'steps' => ['camera', 'manual', 'camera', 'manual', 'camera'],
            'score' => 92,
        ];
        $this->postJson('/demo-rounds', $payload)->assertOk()->assertJson(['saved' => true]);
        $this->postJson('/demo-rounds', $payload)->assertOk();

        $patient = app(DemoReports::class)->patients()->firstWhere('id', 'demo-03');
        $this->assertSame(1, $patient['today']['count']);
        $this->assertSame('below', $patient['today']['status']);
        $this->assertSame('ผลทดสอบ', $patient['today']['events'][0]['kind']);
        $this->assertSame('ยืนยันเอง 2 ขั้น', $patient['today']['events'][0]['source']);
        $this->assertSame(92, $patient['today']['events'][0]['score']);
        $this->assertSame(92, $patient['score_average']);
        $this->assertSame(92, $patient['last_score']);
        $this->assertSame(2, app(DemoReports::class)->patients()->firstWhere('id', 'demo-01')['today']['count']);
        $this->get('/reports/demo-03')->assertOk()
            ->assertSee('ผลทดสอบ')->assertSee('ยืนยันเอง 2 ขั้น')
            ->assertSee('92 / 100')->assertSee('คะแนนเฉลี่ย 7 วัน');
        $this->get('/reports')->assertOk()->assertSee('คะแนนล่าสุด')->assertSee('92 / 100');

        $payload['patient_id'] = 'demo-01';
        $this->postJson('/demo-rounds', $payload)->assertStatus(409);
        $this->assertSame(2, app(DemoReports::class)->patients()->firstWhere('id', 'demo-01')['today']['count']);
        $payload['patient_id'] = 'demo-03';
        $payload['score'] = 93;
        $this->postJson('/demo-rounds', $payload)->assertStatus(409);
    }

    public function test_round_requires_fictional_patient_and_five_valid_steps(): void
    {
        $payload = ['patient_id' => 'real-person', 'request_id' => str_repeat('b', 32), 'steps' => array_fill(0, 5, 'camera'), 'score' => 90];
        $this->postJson('/demo-rounds', $payload)->assertUnprocessable()->assertJsonValidationErrors('patient_id');
        $payload['patient_id'] = 'demo-01';
        $payload['steps'] = ['camera', 'manual'];
        $this->postJson('/demo-rounds', $payload)->assertUnprocessable()->assertJsonValidationErrors('steps');
        $payload['steps'] = ['camera', 'camera', 'camera', 'manual', 'unknown'];
        $this->postJson('/demo-rounds', $payload)->assertUnprocessable()->assertJsonValidationErrors('steps.4');
        $payload['steps'] = array_fill(0, 5, 'camera');
        $payload['request_id'] = 'invalid';
        $this->postJson('/demo-rounds', $payload)->assertUnprocessable()->assertJsonValidationErrors('request_id');
        $payload['request_id'] = str_repeat('b', 32);
        $payload['score'] = 84;
        $this->postJson('/demo-rounds', $payload)->assertUnprocessable()->assertJsonValidationErrors('score');
        $payload['score'] = 100;
        $this->postJson('/demo-rounds', $payload)->assertUnprocessable()->assertJsonValidationErrors('score');
    }
}
