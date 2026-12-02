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
            ->assertSee('ประสานมือยกหมุน')
            ->assertSee('สำหรับการสาธิตเท่านั้น')
            ->assertSee('instruction-heading')
            ->assertSee('instruction-content')
            ->assertSee('pose-example')
            ->assertSee('ภาพตัวอย่างท่า');
    }
}
