<?php

namespace Tests\Feature;

use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class AccessTest extends TestCase
{
    private const ADMIN_PATHS = [
        '/dashboard', '/members', '/memberships', '/attendance', '/payments', '/inventory', '/expenses', '/reports', '/pos', '/recycle-bin',
        '/profile', '/notifications', '/admin/settings', '/admin/users',
    ];

    public function test_only_admin_sign_in_is_public(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $login = $this->get('/login')->assertOk()->assertSee('Admin sign in');
        $this->assertMatchesRegularExpression('/<main[^>]*>.*?<div [^>]*wire:id=/s', $login->getContent());
        foreach (self::ADMIN_PATHS as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_member_pages_are_removed_even_for_admins(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['/register', '/workouts', '/journal', '/chat'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/dashboard')->assertOk()->assertSee('Gym Activity')
            ->assertDontSee('Workouts')->assertDontSee('Journal')->assertDontSee('Coach')
            ->assertDontSee('Workout analytics')->assertSee('activity-tooltip', false);
    }

    public function test_member_credentials_cannot_sign_in_and_old_sessions_are_closed(): void
    {
        $member = User::factory()->create(['role' => 'user']);
        Livewire::test('auth.login')
            ->set('email', $member->email)->set('password', 'password')
            ->call('login')->assertHasErrors('email');
        $this->assertGuest();
        $this->assertNull($member->refresh()->last_login);

        foreach (self::ADMIN_PATHS as $uri) {
            $this->actingAs($member)->get($uri)->assertRedirect(route('login'));
            $this->assertGuest();
        }
        $this->actingAs($member)->post(route('members.update', $member), [])->assertForbidden();
    }

    public function test_admin_pages_render_after_migration(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/dashboard')->assertOk()->assertSee('Operations Dashboard');
        foreach (self::ADMIN_PATHS as $uri) {
            $page = $this->get($uri)->assertOk();
            $this->assertMatchesRegularExpression('/<main[^>]*>.*?<div [^>]*wire:id=/s', $page->getContent(), $uri);
        }
    }

    public function test_management_components_check_roles_independently_of_routes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));
        foreach (['members', 'memberships', 'pos', 'payments', 'inventory', 'expenses', 'reports', 'recycle-bin', 'admin.settings', 'dashboard', 'admin.dashboard', 'profile', 'attendance', 'notifications'] as $name) {
            Livewire::test($name)->assertForbidden();
        }
    }

    public function test_role_is_checked_again_before_livewire_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($admin);
        $page = Livewire::test('members')->call('confirmDelete', $user->id);
        $this->actingAs($user);
        $page->call('deleteMember')->assertForbidden();
        $this->assertNotSoftDeleted($user);
    }

    public function test_sidebar_controls_use_local_lucide_icons_in_a_dark_theme(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        \App\Models\SystemSetting::setValue('system_color', '#090b12');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('id="welcomeModal"', false)
            ->assertSee('aria-label="Sign out"', false)->assertSee('aria-label="Collapse sidebar"', false)
            ->assertSee('vendor/lucide/icons.svg#log-out')->assertSee('vendor/lucide/icons.svg#chevron-left')
            ->assertDontSee('font-awesome')->assertDontSee('fa-solid');
    }

    public function test_saved_product_icons_remain_compatible_when_editing_other_details(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $item = \App\Models\PosItem::create(['name' => 'Training', 'price' => 200, 'icon' => 'fa-person-running']);
        Livewire::test('pos')->assertSee('icons.svg#activity')
            ->call('openEditItem', $item->id)->assertSet('itemIcon', 'activity')
            ->set('itemName', 'Training session')->call('saveItem')->assertHasNoErrors();
        $this->assertSame('fa-person-running', $item->refresh()->icon);
        $this->assertSame('Training session', $item->name);
    }

    public function test_sign_in_updates_last_login_and_preserves_the_creation_date(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'created_at' => now()->subMonth()->startOfSecond(), 'remember_token' => null]);
        $original = $user->created_at;
        Livewire::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'password')
            ->set('remember', true)
            ->call('login')->assertHasNoErrors()->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk()->assertSee('id="welcomeModal"', false)
            ->assertSee('Welcome back, '.$user->name.'!')->assertSee('Continue to dashboard');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('id="welcomeModal"', false);
        $this->assertNotNull($user->refresh()->last_login);
        $this->assertNotEmpty($user->remember_token);
        $this->assertTrue($original->equalTo($user->created_at));
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
