<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAdminTest extends TestCase
{
    use RefreshDatabase;

    private function player(array $attrs = []): User
    {
        static $n = 0;
        $n++;

        $u = User::create(['name' => "P$n", 'email' => "p$n@example.com"]);
        $u->forceFill($attrs)->save();

        return $u;
    }

    public function test_profile_requires_login_and_updates_name(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $u = $this->player();
        $this->actingAs($u)->get('/profile')->assertOk()->assertSee($u->email);
        $this->actingAs($u)->patch('/profile', ['name' => 'New Name'])->assertRedirect();
        $this->assertSame('New Name', $u->fresh()->name);
    }

    public function test_user_can_delete_own_account_with_confirmation(): void
    {
        $u = $this->player();
        $this->actingAs($u)->delete('/profile', ['confirm' => 'nope'])->assertSessionHasErrors('confirm');
        $this->actingAs($u)->delete('/profile', ['confirm' => 'DELETE'])->assertRedirect(route('play'));
        $this->assertModelMissing($u);
        $this->assertGuest();
    }

    public function test_admin_area_is_forbidden_to_players(): void
    {
        $this->actingAs($this->player())->get('/admin')->assertForbidden();
        $this->actingAs($this->player())->get('/admin/users')->assertForbidden();
    }

    public function test_admin_sees_dashboard_searches_and_manages_users(): void
    {
        $admin = $this->player(['is_admin' => true]);
        $target = $this->player(['name' => 'Zelda']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Players');
        $this->actingAs($admin)->get('/admin/users?q=Zelda')->assertOk()->assertSee('Zelda')->assertDontSee($admin->email);

        $this->actingAs($admin)->post("/admin/users/{$target->id}/admin");
        $this->assertTrue($target->fresh()->is_admin);

        $this->actingAs($admin)->delete("/admin/users/{$target->id}");
        $this->assertModelMissing($target);
    }

    public function test_admin_cannot_demote_or_delete_self(): void
    {
        $admin = $this->player(['is_admin' => true]);
        $this->actingAs($admin)->post("/admin/users/{$admin->id}/admin")->assertStatus(422);
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertStatus(422);
        $this->assertTrue($admin->fresh()->is_admin);
    }

    public function test_make_admin_command(): void
    {
        $u = $this->player();
        $this->artisan('user:admin', ['email' => $u->email])->assertSuccessful();
        $this->assertTrue($u->fresh()->is_admin);
    }
}
