<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_must_sign_in_to_use_the_application_and_no_registration_is_available(): void
    {
        $this->get('/login')->assertOk()->assertSee('manifest.webmanifest')->assertSee('ติดตั้งแอปบนมือถือ');
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/reports')->assertRedirect(route('login'));
        $this->post('/demo-rounds', [])->assertRedirect(route('login'));
        $this->get('/register')->assertNotFound();
    }

    public function test_staff_can_sign_in_and_sign_out_with_a_rotated_session(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);
        $this->withSession(['url.intended' => route('reports.index')]);
        $oldSessionId = $this->app['session']->driver()->getId();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery',
        ])->assertRedirect(route('reports.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, $this->app['session']->driver()->getId());
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invalid_credentials_and_inactive_accounts_are_rejected(): void
    {
        $activeUser = User::factory()->create(['password' => 'correct-horse-battery']);
        $this->from(route('login'))->post(route('login'), [
            'email' => $activeUser->email,
            'password' => 'incorrect',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $inactiveUser = User::factory()->create([
            'password' => 'correct-horse-battery',
            'is_active' => false,
        ]);
        $this->from(route('login'))->post(route('login'), [
            'email' => $inactiveUser->email,
            'password' => 'correct-horse-battery',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_routes_are_restricted_to_active_administrators(): void
    {
        $staff = User::factory()->create();
        $this->assertTrue($staff->is_active);
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('จัดการบัญชีผู้ใช้');

        $admin->update(['is_active' => false]);
        $this->actingAs($admin)->get('/reports')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_cannot_disable_or_demote_themselves_and_can_disable_other_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'staff',
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $secondAdmin = User::factory()->create(['role' => 'admin']);
        $this->put(route('admin.users.update', $secondAdmin), [
            'name' => $secondAdmin->name,
            'email' => $secondAdmin->email,
            'role' => 'staff',
            'is_active' => '0',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertFalse($secondAdmin->fresh()->is_active);
    }

    public function test_admin_can_create_staff_accounts_with_hashed_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'เจ้าหน้าที่ทดสอบ',
            'email' => '  STAFF@EXAMPLE.COM ',
            'role' => 'staff',
            'password' => 'secure-password-123',
            'password_confirmation' => 'secure-password-123',
        ])->assertRedirect(route('admin.users.index'));

        $staff = User::query()->where('email', 'staff@example.com')->firstOrFail();
        $this->assertSame('staff', $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertNotSame('secure-password-123', $staff->password);
        $this->assertTrue(password_verify('secure-password-123', $staff->password));
    }
}
