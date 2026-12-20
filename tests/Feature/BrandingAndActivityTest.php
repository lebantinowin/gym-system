<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\GymActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BrandingAndActivityTest extends TestCase
{
    public function test_saved_logo_is_used_by_the_sidebar_and_browser_including_the_login_and_id_pages(): void
    {
        Storage::fake('public');
        $this->get('/login')->assertOk()->assertSee('rel="icon" href="'.asset('gym-icon.svg').'"', false);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        SystemSetting::setValue('system_logo', 'branding/previous.png');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        Livewire::test('admin.settings')->set('logo', UploadedFile::fake()->createWithContent('logo.png', $png))
            ->call('save')->assertHasNoErrors()->assertRedirect(route('admin.settings'));
        $path = SystemSetting::getValue('system_logo');
        Storage::disk('public')->assertExists($path);
        $url = asset('storage/'.$path);
        $icon = 'rel="icon" href="'.$url.'"';

        $this->get('/members')->assertOk()->assertSee($icon, false)->assertSee('<img src="'.$url.'"', false)
            ->assertDontSee('branding/previous.png')->assertSee('admin-tables.css?v=');
        $member = User::factory()->create(['role' => 'user']);
        $this->get(route('members.card', $member))->assertOk()->assertSee($icon, false);
        auth()->logout();
        $this->get('/login')->assertOk()->assertSee($icon, false);
    }

    public function test_heatmap_counts_only_actual_check_ins_with_or_without_payment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        SystemSetting::setValue('timezone', 'Asia/Manila');
        $this->travelTo(now('UTC')->setDate(2026, 1, 7)->setTime(19, 30));
        $member = User::factory()->create(['role' => 'user']);
        $absent = User::factory()->create(['role' => 'user']);
        $day = '2026-01-08';
        Attendance::create(['user_id' => $member->id, 'date' => $day, 'attended' => 1, 'payment_status' => 'pending']);
        Attendance::create(['walk_in_name' => 'Guest', 'date' => $day, 'attended' => 1, 'payment_status' => 'covered']);
        Attendance::create(['user_id' => $absent->id, 'date' => $day, 'attended' => 0]);
        Attendance::create(['user_id' => $admin->id, 'date' => $day, 'attended' => 1]);
        Sale::create(['description' => 'Item', 'items' => [], 'subtotal' => 50, 'payment_method' => 'Cash']);

        foreach (['dashboard', 'admin.dashboard'] as $component) {
            Livewire::test($component)->assertSee('Jan 08, 2026 · 2 check-ins')
                ->assertSee('Jan 07, 2026 · 0 check-ins')->assertSee('1–5')->assertSee('30+')
                ->assertViewHas('gymActivity', fn ($days) => $days->sum('count') === 2);
        }
    }

    public function test_calendar_details_only_load_the_selected_days_check_ins_with_their_current_payment_status(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        SystemSetting::setValue('timezone', 'Asia/Manila');
        $this->travelTo(now('UTC')->setDate(2026, 1, 7)->setTime(19, 30));
        $member = User::factory()->create(['role' => 'user', 'name' => 'Morgan Member']);
        $guest = User::factory()->create(['role' => 'user', 'membership_status' => 'non_member', 'name' => 'Sam Guest']);
        $today = '2026-01-08';
        $visit = Attendance::create(['user_id' => $member->id, 'date' => $today, 'attended' => 1, 'payment_status' => 'pending', 'currency' => 'PHP']);
        Attendance::create(['user_id' => $guest->id, 'date' => $today, 'attended' => 1, 'payment_status' => 'covered']);
        Attendance::create(['walk_in_name' => 'Legacy Guest', 'date' => $today, 'attended' => 1]);
        Attendance::create(['walk_in_name' => 'No Show', 'date' => $today, 'attended' => 0]);
        Attendance::create(['walk_in_name' => 'Yesterday Guest', 'date' => '2026-01-07', 'attended' => 1]);
        for ($i = 1; $i <= 32; $i++) {
            Attendance::create(['walk_in_name' => "Drop-in $i", 'date' => $today, 'attended' => 1, 'payment_status' => 'paid']);
        }

        $this->get('/dashboard')->assertOk()->assertSee('aria-haspopup="dialog" data-date="2026-01-08"', false)
            ->assertSee('Jan 08, 2026 · 35 check-ins');
        $details = Livewire::test('activity-details')->assertDontSee('Legacy Guest')
            ->dispatch('show-gym-check-ins', date: $today)->assertSee('Thursday, January 8, 2026')
            ->assertViewHas('records', fn ($records) => $records->count() === 35)
            ->assertSeeInOrder(['Drop-in 32', 'Paid', 'Legacy Guest', 'Not recorded', 'Sam Guest', 'Non-member', 'Covered', 'Morgan Member', 'Pending'])
            ->assertDontSee('No Show')->assertDontSee('Yesterday Guest')
            ->call('closeDay')->assertSet('date', null)->assertDontSee('Morgan Member')
            ->dispatch('show-gym-check-ins', date: '2026-01-07')->assertSee('Yesterday Guest')->assertDontSee('Sam Guest')
            ->dispatch('show-gym-check-ins', date: '2026-01-06')->assertSee('No check-ins on this date.')->assertDontSee('Yesterday Guest');

        Livewire::test('attendance')->call('markPaid', $visit->id)->set('amount', '120.50')->set('method', 'GCash')
            ->call('confirmCheckIn')->assertHasNoErrors();
        $details->dispatch('show-gym-check-ins', date: $today)->assertSee('PHP 120.50')->assertSee('GCash')->assertDontSee('Pending');
        $this->assertDatabaseCount('attendance', 37);
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_calendar_details_require_an_admin_and_valid_calendar_date(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));
        Livewire::test('activity-details')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test('activity-details')->dispatch('show-gym-check-ins', date: '2026-02-30')->assertStatus(422);
        Livewire::test('activity-details')->dispatch('show-gym-check-ins', date: '2000-01-01')->assertStatus(422);
    }

    public function test_heatmap_uses_a_fixed_scale_with_distinct_empty_days(): void
    {
        $this->assertSame(0.0, GymActivity::opacity(0));
        $this->assertGreaterThan(0, GymActivity::opacity(1));
        $this->assertSame(GymActivity::opacity(1), GymActivity::opacity(5));
        for ($count = 6; $count <= 30; $count++) {
            $this->assertGreaterThan(GymActivity::opacity($count - 1), GymActivity::opacity($count));
        }
        $this->assertSame(1.0, GymActivity::opacity(30));
        $this->assertSame(GymActivity::opacity(30), GymActivity::opacity(100));
    }
}
