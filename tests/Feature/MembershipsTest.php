<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\MembershipTerm;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Memberships;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipsTest extends TestCase
{
    private User $member;
    private PosItem $plan;

    protected function setUp(): void
    {
        parent::setUp();
        SystemSetting::setValue('timezone', 'Asia/Manila');
        $this->travelTo(now('UTC')->setDate(2026, 1, 31)->setTime(17, 0));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->member = User::factory()->create(['role' => 'user', 'name' => 'Morgan Brooks']);
        $this->plan = PosItem::create(['name' => 'Standard', 'price' => '1500', 'membership_days' => 30, 'icon' => 'id-card']);
    }

    public function test_configure_and_edit_pos_plans_without_auto_enrolling_existing_members(): void
    {
        $product = PosItem::create(['name' => 'Quarterly Membership', 'price' => 4200, 'icon' => 'calendar-days']);
        Livewire::test('memberships')->assertSee('No plan assigned')->call('openPlan', $product->id)
            ->assertSet('days', '90')->assertSet('price', '4200.00')
            ->set('days', '0')->set('price', '-1')->call('savePlan')->assertHasErrors(['days', 'price'])
            ->set('days', '90')->set('price', '4200')->call('savePlan')->assertHasNoErrors()
            ->call('openPlan')->set('planName', 'Weekly')->set('days', '7')->set('price', '350')
            ->call('savePlan')->assertHasNoErrors()->assertSee('Weekly');
        $this->assertSame(90, $product->refresh()->membership_days);
        $this->assertDatabaseCount('pos_items', 3);
        $this->assertDatabaseCount('membership_terms', 0);
        $this->assertDatabaseCount('sales', 0);
        Livewire::test('attendance')->call('checkInCode', $this->member->memberCode())->assertSet('payment', 'pending');
    }

    public function test_assign_and_renew_keep_the_id_snapshot_prices_and_extend_by_inclusive_days(): void
    {
        $card = $this->member->memberCode();
        $page = Livewire::test('memberships')->call('openMembership', $this->member->id)
            ->assertSet('start', '2026-02-01')->set('planId', (string) $this->plan->id)
            ->assertSee('Mar 2, 2026')->call('saveMembership')->assertHasErrors('payment')
            ->set('payment', 'GCash')->call('saveMembership')->assertHasNoErrors();
        $first = MembershipTerm::sole();
        $this->assertSame('2026-03-02', $first->ends_on);
        $this->assertSame(Sale::sole()->id, $first->sale_id);
        $this->assertDatabaseHas('sales', [
            'user_id' => auth()->id(), 'customer_id' => $this->member->id,
            'payment_method' => 'GCash', 'subtotal' => 1500,
        ]);
        $page->call('openPlan', $this->plan->id)->set('planName', 'Standard Plus')
            ->set('price', '1900')->set('days', '10')->call('savePlan')->assertHasNoErrors()
            ->call('openMembership', $this->member->id)->assertSet('start', '2026-03-03')
            ->set('payment', 'recorded')->call('saveMembership')->assertHasNoErrors();
        $this->assertDatabaseHas('membership_terms', ['plan_name' => 'Standard', 'price' => 1500, 'ends_on' => '2026-03-02']);
        $this->assertDatabaseHas('membership_terms', ['plan_name' => 'Standard Plus', 'price' => 1900, 'starts_on' => '2026-03-03', 'ends_on' => '2026-03-12', 'sale_id' => null]);
        $this->assertDatabaseCount('sales', 1);
        $this->assertSame($card, $this->member->refresh()->memberCode());
        $this->assertSame('2026-03-12', Memberships::summary($this->member, '2026-02-26')['through']);
        $this->assertFalse(Memberships::summary($this->member, '2026-02-26')['expiring']);
        $this->assertSame('Standard Plus', Memberships::summary($this->member, '2026-03-03')['name']);
    }

    public function test_check_in_suggests_covered_through_last_day_and_warns_after_expiration(): void
    {
        $card = $this->member->memberCode();
        Memberships::issue($this->member->id, Memberships::quote($this->plan), '2026-01-03', 'recorded');
        Livewire::test('memberships')->set('status', 'expiring')->assertSee('Morgan Brooks');
        Livewire::test('attendance')->call('checkInCode', $card)->assertSet('payment', 'covered')
            ->assertSee('Membership expiring soon')->call('confirmCheckIn')->assertHasNoErrors();
        $this->assertDatabaseHas('attendance', ['payment_status' => 'covered', 'date' => '2026-02-01']);
        $this->assertDatabaseCount('sales', 0);
        $this->travel(1)->day();
        Livewire::test('attendance')->call('checkInCode', $card)->assertSee('Membership expired')
            ->assertSet('payment', 'pending')->call('confirmCheckIn')->assertHasNoErrors();
        Livewire::test('memberships')->set('status', 'expired')->assertSee('Morgan Brooks')
            ->call('openMembership', $this->member->id)->assertSet('start', '2026-02-02');
        $this->assertDatabaseHas('attendance', ['payment_status' => 'pending', 'date' => '2026-02-02']);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_future_plan_and_stale_check_in_are_handled_without_creating_attendance_or_duplicate_sales(): void
    {
        $desk = Livewire::test('attendance')->call('checkIn', $this->member->id);
        $quote = Memberships::quote($this->plan);
        Memberships::issue($this->member->id, $quote, '2026-02-05', 'Cash');
        $desk->call('confirmCheckIn')->assertHasErrors('visit')
            ->call('cancelVisit')->call('checkIn', $this->member->id)
            ->assertSet('payment', 'pending')->assertSee('Membership starts later');
        Livewire::test('memberships')->set('status', 'scheduled')->assertSee('Morgan Brooks');
        $this->assertDatabaseCount('attendance', 0);
        $this->travel(4)->days();
        Livewire::test('attendance')->call('checkIn', $this->member->id)->assertSet('payment', 'covered')
            ->set('payment', 'pending')->call('confirmCheckIn')->assertHasNoErrors();
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_pos_requires_a_member_and_sells_a_mixed_cart_once(): void
    {
        $guest = User::factory()->create(['role' => 'user', 'membership_status' => 'non_member']);
        $item = PosItem::create(['name' => 'Water', 'price' => 25, 'icon' => 'package']);
        $pos = Livewire::test('pos')->call('addItem', $this->plan->id)->call('checkout')->assertHasErrors('membership')
            ->set('customerId', (string) $guest->id)->call('checkout')->assertHasErrors('membership')
            ->set('customerId', (string) $this->member->id)->assertSet('planStart', '2026-02-01')
            ->call('addItem', $this->plan->id)->assertHasErrors('cart')
            ->call('addItem', $item->id)->set('paymentMethod', 'Card')->call('checkout')->assertHasNoErrors();
        $this->assertSame('1525.00', Sale::sole()->subtotal);
        $pos->assertSee(route('receipts.show', Sale::sole()), false);
        $this->get(route('receipts.show', Sale::sole()))->assertOk()
            ->assertSee('Standard')->assertSee('Feb 1, 2026 – Mar 2, 2026')->assertSee('Water')->assertSee('PHP 1,525.00');
        $this->assertSame(Sale::sole()->id, MembershipTerm::sole()->sale_id);
        $pos->set('customerId', (string) $this->member->id)->call('addItem', $this->plan->id)
            ->assertSet('planStart', '2026-03-03')->call('checkout')->assertHasNoErrors();
        $this->assertDatabaseCount('membership_terms', 2);
        $this->assertDatabaseCount('sales', 2);
        $this->assertDatabaseCount('attendance', 0);
        $this->assertNull($guest->refresh()->memberCode());
    }

    public function test_pos_refuses_a_stale_renewal_and_unconfigured_items_still_work_as_normal_sales(): void
    {
        $other = PosItem::create(['name' => 'Monthly Membership', 'price' => 1500, 'icon' => 'id-card']);
        Livewire::test('pos')->call('addItem', $other->id)->call('checkout')->assertHasNoErrors();
        $this->assertDatabaseCount('membership_terms', 0);
        $pos = Livewire::test('pos')->call('addItem', $this->plan->id)
            ->set('customerId', (string) $this->member->id)->assertSet('planStart', '2026-02-01');
        Memberships::issue($this->member->id, Memberships::quote($this->plan), '2026-02-01', 'recorded');
        $pos->call('checkout')->assertHasErrors('membership');
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('membership_terms', 1);
        $this->get(route('memberships', ['member' => $this->member->id]))->assertOk()
            ->assertSee('Renew membership')->assertSee('Plan history (1)');
    }

    public function test_conflicts_are_rejected_before_posting_a_sale_and_soft_delete_keeps_coverage(): void
    {
        $open = fn () => Livewire::test('memberships')->call('openMembership', $this->member->id)
            ->set('planId', (string) $this->plan->id)->set('payment', 'Cash');
        $stale = $open();
        $this->plan->update(['price' => 1750]);
        $stale->call('saveMembership')->assertHasErrors('membership');
        $this->assertDatabaseCount('sales', 0);

        $second = $open();
        $open()->call('saveMembership')->assertHasNoErrors();
        $second->call('saveMembership')->assertHasErrors('membership');
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('membership_terms', 1);
        $this->plan->delete();
        $this->member->delete();
        $this->member->restore();
        $this->assertSame('active', Memberships::summary($this->member, '2026-02-01')['state']);
        $this->member->delete();
        Livewire::test('recycle-bin')->call('requestDeletion', 'user:'.$this->member->id)->call('deleteForever');
        $this->assertNull(MembershipTerm::sole()->user_id);
        $this->assertSame('1750.00', Sale::sole()->subtotal);
    }
}
