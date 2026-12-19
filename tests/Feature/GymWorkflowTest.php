<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Notification;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class GymWorkflowTest extends TestCase
{
    public function test_admin_can_check_in_a_member_once_per_day(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $member = User::factory()->create(['role' => 'user']);
        Livewire::test('attendance')
            ->set('memberId', $member->id)->call('checkIn')->call('confirmCheckIn')->assertHasNoErrors()
            ->set('memberId', $member->id)->call('checkIn')->assertHasNoErrors()
            ->assertSee('1 checked in today');
        $this->assertDatabaseCount('attendance', 1);
        $this->assertDatabaseHas('attendance', ['user_id' => $member->id, 'attended' => 1]);
        $this->get('/dashboard')->assertOk()->assertSee(Attendance::todayAtGym()->format('M d, Y').' · 1 check-in');
    }

    public function test_check_in_rejects_admins_and_archived_members(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $deleted = User::factory()->create(['role' => 'user']);
        $deleted->delete();
        Livewire::test('attendance')
            ->set('memberId', $admin->id)->call('checkIn')->assertHasErrors('memberId')
            ->set('memberId', $deleted->id)->call('checkIn')->assertHasErrors('memberId');
        $this->assertDatabaseCount('attendance', 0);
    }

    public function test_notifications_are_scoped_to_the_current_admin(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);
        foreach ([$user, $other] as $recipient) {
            Notification::create(['user_id' => $recipient->id, 'title' => 'Visit', 'message' => 'Check in']);
        }
        Livewire::test('notifications')->call('markAllRead');
        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'is_read' => 1]);
        $this->assertDatabaseHas('notifications', ['user_id' => $other->id, 'is_read' => 0]);
    }

    public function test_member_update_preserves_omitted_fields_and_cannot_target_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'user', 'weight' => 75.25, 'profile_picture' => 'existing.jpg']);
        $original = $member->password;
        $this->actingAs($admin);
        $this->get(route('members', ['edit' => $member->id]))->assertOk()->assertSee('75.25');
        $data = ['name' => 'New Name', 'email' => $member->email, 'membership_status' => 'non_member', 'password' => '', 'role' => 'admin'];
        $this->post(route('members.update', $admin), $data)->assertNotFound();
        $this->post(route('members.update', $member), $data)->assertRedirect(route('members'));
        $member->refresh();
        $this->assertSame('New Name', $member->name);
        $this->assertSame('user', $member->role);
        $this->assertSame('non_member', $member->membership_status);
        $this->assertSame('75.25', $member->weight);
        $this->assertSame('existing.jpg', $member->profile_picture);
        $this->assertSame($original, $member->password);

        $data['password'] = 'Updated test password';
        $this->post(route('members.update', $member), $data)->assertRedirect(route('members'));
        $this->assertSame($original, $member->refresh()->password);
    }

    public function test_deleting_and_restoring_a_member_retains_their_history(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $member = User::factory()->create(['role' => 'user']);
        $attendance = Attendance::create(['user_id' => $member->id, 'date' => today(), 'attended' => 1]);
        Livewire::test('members')->call('confirmDelete', $member->id)->call('deleteMember');
        $this->assertSoftDeleted($member);
        Livewire::test('recycle-bin')->call('restoreMember', $member->id);
        $this->assertNotSoftDeleted($member);
        $this->assertTrue($member->attendances()->sole()->is($attendance));
    }

    public function test_the_pos_checks_current_prices_and_preserves_sales_on_product_deletion(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $item = PosItem::create(['name' => 'Day pass', 'price' => 250, 'icon' => 'ticket']);
        $pos = Livewire::test('pos')->call('addItem', $item->id);
        $item->update(['price' => 275]);
        $pos->call('checkout')->assertHasErrors('cart');
        $this->assertDatabaseCount('sales', 0);
        $pos->call('addItem', $item->id)->call('addItem', $item->id)->call('checkout');
        $pos->call('confirmDeleteItem', $item->id)->call('deleteItem');
        $this->assertSoftDeleted($item);
        $this->assertSame('550.00', Sale::sole()->subtotal);
        $this->assertSame('Day pass', Sale::sole()->items[0]['name']);
        Livewire::test('recycle-bin')->call('restoreItem', $item->id);
        $this->assertNotSoftDeleted($item);
    }

    public function test_new_members_are_present_in_profiles_and_recent_member_analytics(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test('members')->call('openCreate')
            ->set('name', 'Test Member')->set('email', 'test-member@example.test')
            ->set('birth_date', '1995-12-31')
            ->call('createMember')->assertHasNoErrors()->assertSee('Test Member');

        $user = User::where('email', 'test-member@example.test')->sole();
        $this->assertSame('user', $user->role);
        $this->assertNotNull($user->created_at);
        $this->get(route('members', ['view' => $user->id]))->assertOk()->assertSee('Dec 31, 1995');
        Livewire::test('dashboard')->assertViewHas('newMembers7Days', 1);
    }
}
