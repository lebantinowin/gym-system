<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\MemberCode;
use Livewire\Livewire;
use Tests\TestCase;

class MemberCardTest extends TestCase
{
    public function test_member_number_is_stable_unique_and_rejects_typos(): void
    {
        $one = User::factory()->create(['role' => 'user']);
        $two = User::factory()->create(['role' => 'user']);
        $code = $one->memberCode();

        $this->assertNotSame($code, $two->memberCode());
        $this->assertSame($one->id, MemberCode::parse(strtolower($code)));
        $this->assertSame($one->id, MemberCode::parse(str_replace('-', '', substr($code, 4))));
        $this->assertNull(MemberCode::parse('GYM-000001-02'));
        $this->assertNull(MemberCode::parse('GYM-000000-00'));
        $this->assertNull(MemberCode::parse('GYM-000100-03X'));
        $one->update(['name' => 'Changed']);
        $one->delete();
        $one->restore();
        $this->assertSame($code, $one->refresh()->memberCode());
    }

    public function test_print_preview_is_admin_only_and_includes_both_sides_and_the_local_qr(): void
    {
        $member = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('members.card', $member);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($member)->get($url)->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('members.card', $admin))->assertNotFound();
        $this->get(route('members'))->assertSee($url)->assertSee($member->memberCode());
        $this->get(route('members', ['view' => $member->id]))->assertSee('Print member ID');
        $this->get($url)->assertOk()->assertSee('Front')->assertSee('Back')->assertSee($member->name)
            ->assertSee($member->memberCode())->assertSee('data:image/svg+xml;base64,', false)
            ->assertDontSee($member->email)->assertSee('break-before:page', false);
        $member->delete();
        $this->get($url)->assertNotFound();
    }

    public function test_scanner_uses_a_focused_keyboard_input_and_no_camera(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('attendance'))->assertOk()
            ->assertSee('wire:submit="checkInCode"', false)->assertSee('autofocus', false)
            ->assertSee('QR reader')->assertDontSee('getUserMedia')->assertDontSee('<video', false)
            ->assertDontSee('jsQR.js')->assertDontSee('attendance-scanner.js');

        $member = User::factory()->create(['role' => 'user']);
        Livewire::test('attendance')->set('code', $member->memberCode()."\r\n")->call('checkInCode')->call('confirmCheckIn')
            ->assertDispatched('check-in-processed')->assertSet('code', '')->assertSee('checked in successfully')
            ->set('code', $member->memberCode())->call('checkInCode')->assertSee('already checked in');
        $this->assertDatabaseCount('attendance', 1);
    }

    public function test_search_finds_members_by_name_or_email_and_excludes_admins_and_archived_members(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Maya Manager']);
        $this->actingAs($admin);
        $member = User::factory()->create(['role' => 'user', 'name' => 'Maya Cruz', 'email' => 'gymcheck@example.test']);
        $other = User::factory()->create(['role' => 'user', 'name' => 'Maya Smith']);
        $other->delete();

        Livewire::test('attendance')->set('search', 'Maya')
            ->assertSee($member->email)->assertDontSee($other->email)
            ->assertViewHas('members', fn ($members) => $members->modelKeys() === [$member->id])
            ->set('search', 'gymcheck@')->assertSee($member->name)
            ->call('checkIn', $member->id)->call('confirmCheckIn')->assertHasNoErrors()->assertSet('search', '')
            ->assertSee('Maya Cruz checked in successfully.');
        $this->assertDatabaseHas('attendance', ['user_id' => $member->id, 'attended' => 1]);
    }

    public function test_qr_and_manual_entry_share_duplicate_and_access_checks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $member = User::factory()->create(['role' => 'user']);
        $page = Livewire::test('attendance')
            ->call('checkInCode', MemberCode::format($admin->id))->assertHasErrors('code')
            ->set('code', 'MALFORMED')->call('checkInCode')->assertHasErrors('code');
        $this->assertDatabaseCount('attendance', 0);
        $page->call('checkInCode', $member->memberCode())->call('confirmCheckIn')->assertHasNoErrors()->assertSet('duplicate', false)
            ->set('code', str_replace('-', ' ', strtolower($member->memberCode())))
            ->call('checkInCode')->assertHasNoErrors()->assertSet('duplicate', true)->assertSee('already checked in');
        $this->assertDatabaseCount('attendance', 1);
        $member->delete();
        $page->call('checkInCode', $member->memberCode())->assertHasErrors('code');
    }

    public function test_date_filter_paginates_and_check_in_uses_the_gym_date_not_the_filter(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        SystemSetting::setValue('timezone', 'Asia/Manila');
        $this->travelTo(now('UTC')->setDate(2026, 1, 7)->setTime(19, 30));
        $member = User::factory()->create(['role' => 'user']);
        for ($i = 1; $i <= 17; $i++) {
            Attendance::create(['user_id' => $member->id, 'date' => sprintf('2025-12-%02d', $i), 'attended' => 1]);
        }
        Livewire::test('attendance')->call('nextPage')->assertSee('Dec 1, 2025')
            ->set('recordDate', '2025-12-16')->assertSee('Dec 16, 2025')->assertDontSee('Dec 1, 2025')
            ->call('checkIn', $member->id)->call('confirmCheckIn')->assertSee('1 checked in today')
            ->set('recordDate', '2025-12-30')->assertSee('No check-ins on this date.')
            ->set('recordDate', '')->assertSee('Jan 8, 2026');
        $this->assertDatabaseHas('attendance', ['user_id' => $member->id, 'date' => '2026-01-08']);
    }
}
