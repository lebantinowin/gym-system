<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\RecycleBin;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentDeskTest extends TestCase
{
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        SystemSetting::setValue('timezone', 'Asia/Manila');
        $this->travelTo(now('UTC')->setDate(2026, 1, 31)->setTime(17, 0));
        $this->actingAs(User::factory()->create(['role' => 'admin', 'name' => 'Admin Lee']));
        $this->member = User::factory()->create(['role' => 'user', 'name' => 'Morgan Brooks']);
    }

    private function visit(int $day, ?string $amount = '100.25', array $attributes = []): Attendance
    {
        return Attendance::create($attributes + [
            'user_id' => $this->member->id, 'date' => sprintf('2026-01-%02d', $day),
            'attended' => 1, 'payment_status' => 'pending', 'currency' => 'PHP', 'amount' => $amount,
        ]);
    }

    public function test_collect_selected_visits_once_with_missing_prices_and_leave_the_rest_pending(): void
    {
        SystemSetting::setValue('system_name', 'North Gym');
        SystemSetting::setValue('receipt_footer', 'See you tomorrow');
        $first = $this->visit(1);
        $second = $this->visit(2, null);
        $later = $this->visit(3, '40');
        $this->visit(4, null, ['payment_status' => 'covered']);
        $this->visit(5, null, ['payment_status' => null]);
        $this->visit(6, '2222', ['attended' => 0]);
        $desk = Livewire::test('payments')->assertSet('perPage', 10)
            ->assertSee('3 pending visits')->assertSee('PHP 140.25')->assertSee('1 amount needed')
            ->call('reviewBalance', $first->id)->assertSee('Enter missing amounts')
            ->call('toggleAll')->assertSet('selected', [])->call('recordPayment')->assertHasErrors(['selected', 'method'])
            ->call('toggleAll')->set('method', 'GCash')
            ->set('selected', [(string) $first->id, (string) $second->id])
            ->call('recordPayment')->assertHasErrors('amounts.'.$second->id)
            ->set('amounts.'.$second->id, '25.999')->call('recordPayment')->assertHasErrors('amounts.'.$second->id)
            ->set('amounts.'.$second->id, '25.85')->set('amounts.'.$first->id, '1')
            ->assertSee('PHP 126.10')->call('recordPayment')->assertHasNoErrors()->assertSet('review', [])
            ->assertSee('1 pending visit')->assertSee('PHP 40.00');
        $sale = Sale::sole();
        $desk->assertSee(route('receipts.show', $sale), false);
        $this->assertSame('126.10', $sale->subtotal);
        $this->assertSame('GCash', $sale->payment_method);
        $this->assertSame($this->member->id, $sale->customer_id);
        $this->assertSame([$first->id, $second->id], $sale->visits()->orderBy('id')->pluck('id')->all());
        $this->assertSame('paid', $first->refresh()->payment_status);
        $this->assertSame('25.85', $second->refresh()->amount);
        $this->assertSame('pending', $later->refresh()->payment_status);
        $this->assertNull($later->sale_id);
        SystemSetting::setValue('system_name', 'Renamed Gym');
        SystemSetting::setValue('receipt_footer', 'Updated footer');
        $this->get(route('receipts.show', $sale))->assertOk()->assertSee('Print receipt')
            ->assertSee('North Gym')->assertDontSee('Renamed Gym')->assertSee('See you tomorrow')->assertDontSee('Updated footer')
            ->assertSee('Feb 1, 2026')->assertSee('Admin Lee')->assertSee('Morgan Brooks')
            ->assertSeeInOrder(['Gym visit · 2026-01-01', '100.25', 'Gym visit · 2026-01-02', '25.85', 'PHP 126.10'])
            ->assertDontSee('Gym visit · 2026-01-03');
        $this->get('/reports')->assertOk()->assertSee(route('receipts.show', $sale), false);
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_stale_review_cannot_create_even_a_partial_sale_or_repeat_a_collection(): void
    {
        $first = $this->visit(1);
        $second = $this->visit(2);
        $desk = Livewire::test('payments')->call('reviewBalance', $first->id)->set('method', 'Card');
        $single = Livewire::test('attendance')->call('markPaid', $second->id);
        $second->update(['amount' => '101']);
        $single->call('confirmCheckIn')->assertHasErrors('visit');
        $desk->call('recordPayment')->assertHasErrors('balance');
        $this->assertDatabaseCount('sales', 0);
        $desk->call('reviewBalance', $first->id)->set('method', 'Card');
        Livewire::test('attendance')->call('markPaid', $second->id)
            ->call('confirmCheckIn')->assertHasNoErrors()->assertSee('View and print receipt');
        $desk->call('recordPayment')->assertHasErrors('balance');
        $this->assertSame('pending', $first->refresh()->payment_status);
        $this->assertNull($first->sale_id);
        $this->assertSame('101.00', Sale::sole()->subtotal);
        Livewire::test('payments')->call('reviewBalance', $second->id)->assertHasErrors('balance');
    }

    public function test_never_merge_different_currencies_profiles_or_same_named_walk_ins(): void
    {
        $first = $this->visit(1);
        $usd = $this->visit(2, '8', ['currency' => 'USD']);
        $other = User::factory()->create(['role' => 'user', 'membership_status' => 'non_member', 'name' => $this->member->name]);
        $another = $this->visit(2, '12', ['user_id' => $other->id]);
        $guest = $this->visit(3, '99', ['user_id' => null, 'walk_in_name' => 'Alex']);
        $this->visit(3, '55', ['user_id' => null, 'walk_in_name' => 'Alex']);
        $page = Livewire::test('payments')->assertSee('USD 8.00')->assertSee('PHP 266.25')
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 5)
            ->set('search', $other->email)->assertViewHas('rows', fn ($rows) => $rows->total() === 1)
            ->set('search', $this->member->memberCode())->assertViewHas('rows', fn ($rows) => $rows->total() === 2)
            ->call('clearFilters')->call('reviewBalance', $first->id)->assertSet('selected', [(string) $first->id]);
        foreach ([$usd, $another, $guest, $first] as $foreign) {
            $page->set('method', 'Cash')->set('selected', [(string) $first->id, (string) $foreign->id])
                ->call('recordPayment')->assertHasErrors();
        }
        $this->assertDatabaseCount('sales', 0);
        $page->call('reviewBalance', $guest->id)->assertSet('selected', [(string) $guest->id])
            ->set('method', 'Cash')->call('recordPayment')->assertHasNoErrors();
        $this->assertSame('Alex', Sale::sole()->walk_in_name);
        $this->assertSame('99.00', Sale::sole()->subtotal);
        $this->assertSame(4, Attendance::where('payment_status', 'pending')->count());
    }

    public function test_overflow_does_not_post_a_partial_payment_or_change_visit_amounts(): void
    {
        $first = $this->visit(1, '9999999999.99');
        $other = $this->visit(2, null);
        Livewire::test('payments')->call('reviewBalance', $first->id)
            ->set('method', 'Cash')->set('amounts.'.$other->id, '0.01')
            ->call('recordPayment')->assertHasErrors('balance');
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(2, Attendance::where('payment_status', 'pending')->whereNull('sale_id')->count());
        $this->assertNull($other->refresh()->amount);
    }

    public function test_history_includes_all_sale_sources_with_receipts_and_gym_day_filters(): void
    {
        $item = PosItem::create(['name' => 'Protein drink', 'price' => 35, 'icon' => 'package']);
        $plan = PosItem::create(['name' => 'Weekly plan', 'price' => 350, 'icon' => 'id-card', 'membership_days' => 7]);
        Livewire::test('pos')->set('walkInName', 'Taylor')->call('addItem', $item->id)->call('addItem', $item->id)
            ->call('checkout')->assertHasNoErrors()->assertSee('View and print receipt');
        $pos = Sale::sole();
        $this->get(route('receipts.show', $pos))->assertOk()->assertSee('Taylor')->assertSee('2 × 35.00')->assertSee('PHP 70.00');
        Livewire::test('memberships')->call('openMembership', $this->member->id)->set('planId', (string) $plan->id)
            ->set('payment', 'Card')->call('saveMembership')->assertHasNoErrors()->assertSee('View and print receipt');
        $membership = Sale::latest('id')->first();
        $this->get(route('receipts.show', $membership))->assertOk()->assertSee('Feb 1, 2026 – Feb 7, 2026');
        Livewire::test('attendance')->call('checkIn', $this->member->id)->set('payment', 'covered')
            ->call('confirmCheckIn')->assertHasNoErrors();
        $this->travel(1)->day();
        Livewire::test('attendance')->call('startWalkIn')->set('walkInName', 'Jordan')
            ->set('payment', 'paid')->set('amount', '250')->call('confirmCheckIn')->assertHasNoErrors();
        $this->assertDatabaseCount('sales', 3);
        Livewire::withQueryParams(['tab' => 'history'])->test('payments')
            ->assertSee('Weekly plan')->assertSee('Protein drink')->assertSee('Jordan')
            ->set('date', '2026-02-01')->assertSee('Weekly plan')->assertSee('Taylor')->assertDontSee('Jordan')
            ->set('type', 'pos')->assertSee('Protein drink')->assertDontSee('Weekly plan')
            ->set('type', 'membership')->assertSee('Weekly plan')->assertDontSee('Taylor')
            ->call('clearFilters')->set('type', 'visits')->assertSee('Jordan')->assertDontSee('Weekly plan')
            ->call('clearFilters')->set('search', $membership->receiptNumber())->assertSee('Weekly plan')->assertDontSee('Taylor');
        Livewire::withQueryParams(['tab' => 'history', 'customer' => $this->member->id])->test('payments')
            ->assertSee('Weekly plan')->assertDontSee('Taylor')->assertDontSee('Jordan');
    }

    public function test_receipt_access_and_customer_erasure_also_apply_to_old_sales(): void
    {
        $sale = Sale::create([
            'customer_id' => $this->member->id, 'description' => 'Older sale', 'items' => [],
            'currency' => 'PHP', 'subtotal' => '125', 'payment_method' => 'Cash',
        ]);
        Sale::whereKey($sale->id)->update(['receipt_details' => null]);
        SystemSetting::setValue('system_name', 'Current gym');
        $url = route('receipts.show', $sale);
        $this->get($url)->assertOk()->assertSee('Current gym')->assertSee('Older sale')->assertSee('PHP 125.00');
        $this->member->delete();
        $this->assertTrue(RecycleBin::remove('user', $this->member->id, $this->member->getRawOriginal('deleted_at')));
        $this->get($url)->assertOk()->assertSee('Deleted customer')->assertDontSee('Morgan Brooks');
        $this->get('/receipts/99999')->assertNotFound();
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'user']))->get($url)->assertRedirect(route('login'));
    }
}
