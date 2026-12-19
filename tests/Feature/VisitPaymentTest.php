<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class VisitPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_scan_requires_confirmation_and_a_pending_visit_can_be_paid_only_once(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $desk = Livewire::test('attendance')
            ->call('checkInCode', $customer->memberCode())->assertSet('selection.mode', 'scan')
            ->call('cancelVisit')->assertSet('selection', []);
        $this->assertDatabaseCount('attendance', 0);

        $desk->call('checkInCode', $customer->memberCode())->set('amount', '125.50')
            ->call('confirmCheckIn')->assertHasNoErrors();
        $visit = Attendance::sole();
        $this->assertSame('pending', $visit->payment_status);
        $this->assertDatabaseCount('sales', 0);

        $otherDesk = Livewire::test('attendance')->call('markPaid', $visit->id);
        $desk->set('recordDate', '2000-01-01')->call('showPending')
            ->assertSet('recordDate', '')->assertSee('Mark paid')
            ->call('markPaid', $visit->id)->assertSet('amount', '125.50')
            ->set('amount', '0')->set('method', 'unspecified')->call('confirmCheckIn')
            ->assertHasErrors(['amount', 'method']);
        $this->assertDatabaseCount('sales', 0);

        $desk->set('amount', '125.50')->set('method', 'GCash')
            ->call('confirmCheckIn')->assertHasNoErrors()->assertSet('selection', []);
        $otherDesk->call('confirmCheckIn')->assertHasErrors('visit');
        $sale = Sale::sole();
        $this->assertSame($sale->id, $visit->refresh()->sale_id);
        $this->assertSame('paid', $visit->payment_status);
        $this->assertDatabaseHas('sales', [
            'user_id' => auth()->id(), 'customer_id' => $customer->id,
            'subtotal' => '125.50', 'currency' => 'PHP', 'payment_method' => 'GCash',
        ]);
        $this->assertDatabaseCount('attendance', 1);
    }

    public function test_new_non_member_can_be_registered_and_checked_in_without_an_id_or_an_amount(): void
    {
        Livewire::test('members')->call('openCreate')
            ->set('name', 'New Customer')->set('email', 'new.customer@example.test')
            ->set('membership_status', 'non_member')->call('createMember')->assertHasNoErrors();
        $guest = User::where('email', 'new.customer@example.test')->sole();
        $this->assertNull($guest->memberCode());
        $this->get(route('members', ['view' => $guest->id]))->assertOk()->assertDontSee('Print member ID');
        Livewire::test('attendance')->call('checkIn', $guest->id)->call('confirmCheckIn')
            ->assertHasNoErrors()->assertSee('Mark paid');
        $this->assertDatabaseHas('attendance', ['user_id' => $guest->id, 'payment_status' => 'pending', 'amount' => null]);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_a_non_member_needs_manual_entry_and_cannot_use_an_old_card(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $code = $customer->memberCode();
        $desk = Livewire::test('attendance')->call('checkInCode', $code);
        $customer->update(['membership_status' => 'non_member']);
        $this->assertNull($customer->memberCode());
        $this->get("/members/{$customer->id}/card")->assertNotFound();
        $this->get('/members')->assertOk()->assertDontSee($code);
        $desk->call('confirmCheckIn')->assertHasErrors('visit')
            ->call('cancelVisit')->call('checkInCode', $code)->assertHasErrors('code')
            ->set('search', $code)->assertViewHas('members', fn ($rows) => $rows->isEmpty());
        $this->assertDatabaseCount('attendance', 0);
        $desk->set('search', $customer->email)->assertSee($customer->name)
            ->call('checkIn', $customer->id)->assertSet('selection.kind', 'Non-member')
            ->set('payment', 'paid')->call('confirmCheckIn')->assertHasErrors('amount')
            ->set('amount', '99.99')->set('method', 'Card')->call('confirmCheckIn')->assertHasNoErrors()
            ->call('checkIn', $customer->id)->assertSet('duplicate', true);
        $this->assertDatabaseHas('sales', ['customer_id' => $customer->id, 'payment_method' => 'Card', 'subtotal' => '99.99']);
        $this->assertDatabaseCount('sales', 1);
        Livewire::test('reports')->set('saleSearch', $customer->email)
            ->assertViewHas('recentSales', fn ($rows) => $rows->total() === 1)->assertSee($customer->name);
    }

    public function test_walk_ins_are_manual_and_covered_visits_do_not_create_sales(): void
    {
        $desk = Livewire::test('attendance')->call('startWalkIn')
            ->call('confirmCheckIn')->assertHasErrors('walkInName')
            ->set('walkInName', 'Alex Guest')->set('payment', 'paid')->set('amount', '100')
            ->call('confirmCheckIn')->assertHasNoErrors()->call('confirmCheckIn');
        $this->assertDatabaseHas('attendance', ['walk_in_name' => 'Alex Guest', 'user_id' => null, 'sale_id' => Sale::sole()->id]);
        $this->assertDatabaseHas('sales', ['walk_in_name' => 'Alex Guest', 'customer_id' => null]);
        $desk->call('startWalkIn')->set('walkInName', 'Second guest')->call('confirmCheckIn')
            ->assertHasNoErrors()->call('markPaid', Attendance::where('payment_status', 'pending')->sole()->id)
            ->set('payment', 'covered')->call('confirmCheckIn')->assertHasNoErrors();
        $this->assertDatabaseCount('users', 1);
        $customer = User::factory()->create(['role' => 'user']);
        $desk->call('checkIn', $customer->id)->set('payment', 'covered')->call('confirmCheckIn')
            ->assertHasNoErrors()->set('recordSearch', 'Alex Guest')
            ->assertViewHas('records', fn ($rows) => $rows->total() === 1);
        $this->assertSame(2, Attendance::where('payment_status', 'covered')->whereNull('sale_id')->count());
        $this->assertDatabaseCount('sales', 1);
        $this->get('/dashboard')->assertOk();
    }

    public function test_pos_tracks_a_registered_non_member_or_walk_in_without_creating_attendance(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'membership_status' => 'non_member']);
        $item = PosItem::create(['name' => 'Water', 'price' => 25, 'icon' => 'package']);
        Livewire::test('pos')->call('addItem', $item->id)
            ->set('customerId', (string) auth()->id())->call('checkout')->assertHasErrors('customerId')
            ->set('customerId', (string) $customer->id)->set('paymentMethod', 'Card')
            ->call('checkout')->assertHasNoErrors()
            ->call('addItem', $item->id)->set('walkInName', 'Alex Guest')->call('checkout')->assertHasNoErrors();
        $this->assertDatabaseHas('sales', ['customer_id' => $customer->id, 'payment_method' => 'Card', 'walk_in_name' => null]);
        $this->assertDatabaseHas('sales', ['customer_id' => null, 'walk_in_name' => 'Alex Guest']);
        $this->assertDatabaseCount('attendance', 0);
        $this->assertDatabaseCount('sales', 2);
    }

    public function test_sales_use_the_gym_day_of_payment_even_when_the_visit_was_yesterday(): void
    {
        SystemSetting::setValue('timezone', 'Asia/Manila');
        $this->travelTo(now('UTC')->setDate(2026, 10, 31)->setTime(15, 59));
        $customer = User::factory()->create(['role' => 'user']);
        $desk = Livewire::test('attendance')->call('checkIn', $customer->id)
            ->call('confirmCheckIn')->assertHasNoErrors();
        $visit = Attendance::sole();
        $desk->call('startWalkIn')->set('walkInName', 'Earlier guest')->set('payment', 'paid')
            ->set('amount', '50')->call('confirmCheckIn')->assertHasNoErrors();
        $this->travel(2)->minutes();
        $desk->call('markPaid', $visit->id)->set('amount', '100')->call('confirmCheckIn')->assertHasNoErrors();
        $this->assertSame('2026-10-31', $visit->refresh()->date->toDateString());
        Livewire::test('reports')->assertViewHas('salesToday', 100)->assertViewHas('salesThisMonth', 100)
            ->assertViewHas('totalSales', 150)->assertSee('Nov 01, 2026 12:01 AM');
    }

    public function test_historical_visits_do_not_create_unpaid_balances_or_offer_archived_cards(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $code = $customer->memberCode();
        $visit = Attendance::create(['user_id' => $customer->id, 'date' => '2025-01-01', 'attended' => 1]);
        $customer->delete();
        Livewire::test('attendance')->set('paymentFilter', 'unknown')->assertViewHas('pendingCount', 0)
            ->assertViewHas('records', fn ($rows) => $rows->total() === 1)
            ->assertSee('Archived')->assertDontSee($code)->assertDontSee('Mark paid')
            ->call('markPaid', $visit->id)->assertHasErrors('visit');
        $this->assertDatabaseCount('sales', 0);
    }
}
