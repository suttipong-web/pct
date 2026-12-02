<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoRoundStore;
use App\Support\DemoWalkingReports;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalkingDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-02 12:00:00', 'Asia/Bangkok'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_lists_room_rfid_and_walk_summary(): void
    {
        $this->get('/walking')->assertOk()
            ->assertSee('แดชบอร์ดตรวจจับการเดิน')
            ->assertSee('PCT-DEMO-01')
            ->assertSee('ห้อง 101')
            ->assertSee('ยังไม่เชื่อมต่อ RFID Reader');

        $this->post('/walking/simulate', [
            'patient_id' => 'demo-01',
            'duration_seconds' => 125,
        ])->assertRedirect(route('walking.index'));

        $dashboard = app(DemoWalkingReports::class)->dashboard();
        $this->assertSame(1, $dashboard['round_count']);
        $this->assertSame(125, $dashboard['total_seconds']);
        $this->assertSame(0, $dashboard['walking_count']);
        $this->assertSame(1, $dashboard['patients']->firstWhere('id', 'demo-01')['rounds_today']);
        $this->get('/walking')->assertOk()->assertSee('2 นาที 5 วินาที')->assertSee('จำลองเดโม');

        $this->post('/walking/simulate', [
            'patient_id' => 'demo-01',
            'duration_seconds' => 65,
        ])->assertRedirect(route('walking.index'));

        $dashboard = app(DemoWalkingReports::class)->dashboard();
        $this->assertSame(2, $dashboard['round_count']);
        $this->assertSame(190, $dashboard['total_seconds']);
        $this->assertSame(95, $dashboard['patients']->firstWhere('id', 'demo-01')['average_seconds']);
    }

    public function test_reader_events_count_only_ordered_checkpoint_pairs(): void
    {
        $store = app(DemoRoundStore::class);
        $rfidCode = collect($store->patients())->firstWhere('id', 'demo-02')['rfid_code'];
        $now = CarbonImmutable::now('Asia/Bangkok');

        $store->recordWalkingCheckpointByCode($rfidCode, 2, 'reader', $now->subSeconds(80));
        $store->recordWalkingCheckpointByCode($rfidCode, 1, 'reader', $now->subSeconds(40));
        $store->recordWalkingCheckpointByCode($rfidCode, 2, 'reader', $now);
        $store->recordWalkingCheckpointByCode($rfidCode, 1, 'reader', $now->addSecond());

        $dashboard = app(DemoWalkingReports::class)->dashboard();
        $patient = $dashboard['patients']->firstWhere('id', 'demo-02');
        $this->assertSame(1, $patient['rounds_today']);
        $this->assertSame(40, $patient['seconds_today']);
        $this->assertTrue($patient['walking']);
        $this->assertSame(1, $dashboard['walking_count']);
        $this->assertSame('RFID Reader', $dashboard['rounds']->first()['source']);
    }

    public function test_demo_walk_rejects_inactive_patients_and_invalid_durations(): void
    {
        $this->post('/walking/simulate', [
            'patient_id' => 'unknown',
            'duration_seconds' => 60,
        ])->assertSessionHasErrors('patient_id');

        $this->post('/walking/simulate', [
            'patient_id' => 'demo-01',
            'duration_seconds' => 4,
        ])->assertSessionHasErrors('duration_seconds');
    }
}
