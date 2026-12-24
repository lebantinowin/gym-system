<?php

namespace Tests\Feature;

use App\Livewire\AdminAttendance;
use App\Livewire\MemberAttendance;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Livewire\Livewire;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_signs_in_and_can_check_in_only_once_per_day(): void
    {
        $member = $this->user('member@example.test');
        $this->get('/attendance')->assertRedirect('/login');
        $this->post('/login', ['email' => $member->email, 'password' => 'test-password'])
            ->assertRedirect('/attendance');
        $this->get('/attendance')->assertOk()->assertSee('Check in today');

        Livewire::test(MemberAttendance::class)->call('checkIn')->call('checkIn')->assertSee('Present');

        $this->assertDatabaseCount('attendance', 1);
        $this->assertDatabaseHas('attendance', [
            'user_id' => $member->id,
            'date' => today()->toDateString(),
            'attended' => 1,
        ]);

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/attendance')->assertRedirect('/login');
    }

    public function test_admin_sees_members_and_can_filter_the_roster(): void
    {
        $admin = $this->user('admin@example.test', 'admin');
        $member = $this->user('member@example.test');
        Attendance::create(['user_id' => $member->id, 'date' => '2026-11-20', 'attended' => true]);

        $this->actingAs($admin)->get('/admin/attendance')->assertOk()->assertSee($member->email);

        Livewire::test(AdminAttendance::class)
            ->set('date', '2026-11-19')->assertDontSee($member->email)
            ->set('date', '2026-11-20')->assertSee($member->email);
    }

    public function test_members_cannot_access_the_admin_roster_or_each_others_history(): void
    {
        $member = $this->user('member@example.test');
        $other = $this->user('other@example.test');
        Attendance::create(['user_id' => $other->id, 'date' => '2026-11-20', 'attended' => true]);

        $this->actingAs($member)->get('/admin/attendance')->assertForbidden();
        Livewire::test(AdminAttendance::class)->assertForbidden();
        $this->get('/attendance')->assertDontSee('Nov 20, 2026');
    }

    private function user(string $email, string $role = 'user'): User
    {
        $user = new User(['name' => $email, 'email' => $email, 'password' => 'test-password']);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
