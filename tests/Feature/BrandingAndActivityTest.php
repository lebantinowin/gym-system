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
