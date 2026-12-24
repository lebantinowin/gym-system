<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Livewire\AdminMembers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

class AdminMembersTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_creation_and_search_require_an_active_admin(): void
    {
        $admin = $this->account('Owner', 'admin@example.test', 'admin');
        $member = $this->account('Member', 'member@example.test');
        $form = [
            'name' => 'New Starter', 'email' => 'starter@example.test', 'role' => 'admin',
            'password' => 'walk-to-the-gym', 'password_confirmation' => 'walk-to-the-gym',
        ];

        $this->actingAs($member)->get('/admin/members')->assertForbidden();
        $this->post('/admin/members', $form)->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');

        $this->actingAs($admin)->get('/admin/members')->assertOk();
        $this->post('/admin/members', $form)->assertRedirect(route('admin.members'));

        $new = User::where('email', 'starter@example.test')->sole();
        $this->assertSame('user', $new->role);
        $this->assertTrue(Hash::check($form['password'], $new->password));
        $this->from('/admin/members')->post('/admin/members', $form)
            ->assertSessionHasErrorsIn('newMember', ['email']);

        Livewire::test(AdminMembers::class)->set('search', 'starter@example.test')
            ->assertSee('New Starter')->assertDontSee('member@example.test')
            ->call('editMember', $new->id)
            ->set('name', 'Updated Starter')->call('saveMember')->assertHasNoErrors();
        $this->assertSame('Updated Starter', $new->fresh()->name);
    }

    public function test_admin_can_promote_and_deactivate_other_accounts_but_not_their_own(): void
    {
        $admin = $this->account('Owner', 'admin@example.test', 'admin');
        $member = $this->account('Member', 'member@example.test');
        $member->attendance()->create(['date' => today(), 'attended' => true]);

        $this->actingAs($admin);
        Livewire::test(AdminMembers::class)->call('setRole', $admin->id, 'user')->assertForbidden();
        Livewire::test(AdminMembers::class)->call('setDisabled', $admin->id, true)->assertForbidden();

        $directory = Livewire::test(AdminMembers::class);
        $directory->call('setRole', $member->id, 'admin')->assertHasNoErrors();
        $this->assertTrue($member->fresh()->isAdmin());
        $directory->call('setRole', $member->id, 'user')->call('setDisabled', $member->id, true)
            ->call('setDisabled', $member->id, true)->set('filter', 'disabled')->assertSee($member->email);
        $this->assertNotNull($member->fresh()->disabled_at);
        $this->assertSame(1, $member->fresh()->access_version);
        $this->assertDatabaseHas('attendance', ['user_id' => $member->id]);
        $directory->call('setDisabled', $member->id, false)->assertDontSee($member->email);
        $this->assertNull($member->fresh()->disabled_at);
        $this->assertSame(1, $member->fresh()->access_version);
    }

    public function test_disabled_accounts_cannot_log_in_and_restoration_does_not_revive_old_sessions(): void
    {
        $member = $this->account('Member', 'member@example.test');
        $credentials = ['email' => $member->email, 'password' => 'test-password'];
        $member->forceFill(['disabled_at' => now(), 'access_version' => 1])->save();

        $this->from('/login')->post('/login', $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $member->forceFill(['disabled_at' => null])->save();
        $this->actingAs($member)->withSession([EnsureAccountIsActive::SESSION_KEY => 0])
            ->get('/attendance')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', $credentials)->assertRedirect('/dashboard');
        $this->get('/attendance')->assertOk();
        $this->assertNotNull($member->fresh()->last_login);
    }

    private function account(string $name, string $email, string $role = 'user'): User
    {
        $user = new User(compact('name', 'email') + ['password' => 'test-password']);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
