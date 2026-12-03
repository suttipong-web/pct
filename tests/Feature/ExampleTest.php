<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_page_is_available(): void
    {
        $this->actingAs(User::factory()->create());
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('manifest.webmanifest')
            ->assertSee('ติดตั้งแอปบนมือถือ')
            ->assertSee('ประสานมือยกหมุน')
            ->assertSee('สำหรับการสาธิตเท่านั้น')
            ->assertSee('step-heading')
            ->assertSee('step-timeline')
            ->assertSee('step-title')
            ->assertSee('step-index')
            ->assertSee('placeholder-complete')
            ->assertSee('เยี่ยมมาก')
            ->assertSee('คะแนนสุ่มสำหรับเดโมเท่านั้น')
            ->assertSee('ทำซ้ำและทำต่อเนื่อง อีก 4–5 รอบต่อเนื่องตามแผนที่ได้รับค่ะ')
            ->assertSee('ตั้งกล้องให้เห็นไหล่ ศอก และมือทั้งสองข้าง')
            ->assertDontSee('ขยับช้า ๆ ในระยะที่รู้สึกสบาย')
            ->assertDontSee('กล้องช่วยตรวจตำแหน่งแขน');
    }
}
