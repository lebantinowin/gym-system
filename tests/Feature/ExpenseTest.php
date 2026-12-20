<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Inventory;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SystemSetting::setValue('timezone', 'Asia/Manila');
        $this->travelTo(now('UTC')->setDate(2026, 1, 31)->setTime(17, 0));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_expenses_validate_and_void_without_erasing_the_record_or_double_adjusting_profit(): void
    {
        $desk = Livewire::test('expenses')->call('newExpense')->assertSet('spentOn', '2026-02-01')
            ->set('category', 'invalid')->set('spentOn', '2026-02-02')->set('description', ' ')
            ->set('amount', '10.123')->set('method', 'invalid')->call('saveExpense')
            ->assertHasErrors(['category', 'spentOn', 'description', 'amount', 'method'])
            ->set('category', 'Maintenance')->set('description', 'Cable replacement')
            ->set('method', 'Bank transfer')->set('spentOn', '2026-02-01')
            ->set('amount', '0')->call('saveExpense')->assertHasErrors('amount')
            ->set('amount', '150.05')->call('saveExpense')->assertHasNoErrors()->assertSee('PHP -150.05')
            ->call('saveExpense');
        $expense = Expense::sole();
        $this->assertSame(auth()->id(), $expense->recorded_by);
        $this->assertSame('PHP', $expense->currency);
        $second = Livewire::test('expenses')->call('reviewVoid', $expense->id);
        $desk->call('reviewVoid', $expense->id)->set('reason', ' ')->call('voidExpense')->assertHasErrors('reason')
            ->set('reason', 'Duplicate entry')->call('voidExpense')->assertHasNoErrors()
            ->assertViewHas('totals', fn ($figures) => $figures['net'] === 0)
            ->assertDontSee('Cable replacement')->set('status', 'voided')
            ->assertSee('Cable replacement')->assertSee('Duplicate entry');
        $second->set('reason', 'Second reason')->call('voidExpense')->assertHasErrors('entry');
        $this->assertSame('Duplicate entry', $expense->refresh()->void_reason);
        $this->assertSame(auth()->id(), $expense->voided_by);
        $this->assertSame('150.05', $expense->amount);
        $this->assertDatabaseCount('expenses', 1);
    }

    public function test_profit_matches_reports_in_gym_timezone_by_currency_with_saved_unit_cost_and_pending_visits(): void
    {
        $item = PosItem::create(['name' => 'Towel', 'price' => '35.50']);
        Inventory::adjust(Inventory::snapshot($item->refresh()), 'opening', ['quantity' => 10, 'unitCost' => '10.05', 'threshold' => 2]);
        Livewire::test('pos')->call('addItem', $item->id)->call('addItem', $item->id)->call('checkout')->assertHasNoErrors();
        Livewire::test('attendance')->call('startWalkIn')->set('walkInName', 'Unpaid guest')
            ->set('amount', '225.50')->call('confirmCheckIn')->assertHasNoErrors();
        Sale::create(['description' => 'USD sale', 'items' => [], 'subtotal' => 555, 'currency' => 'USD']);
        $earlier = Sale::create(['description' => 'Last month', 'items' => [], 'subtotal' => 35, 'currency' => 'PHP']);
        $earlier->created_at = now()->subHours(2);
        $earlier->save();

        $page = Livewire::test('expenses')->call('newExpense')->set('category', 'Supplies')
            ->set('description', 'Soap')->set('amount', '8.25')->call('saveExpense')->assertHasNoErrors();
        $expected = ['revenue' => 7100, 'cost' => 2010, 'expenses' => 825, 'net' => 4265];
        $page->assertViewHas('totals', $expected)->assertSee('PHP 42.65')
            ->set('filter', 'Rent')->assertDontSee('Soap')->assertViewHas('totals', $expected)
            ->set('period', 'last')->assertViewHas('totals', fn ($figures) => $figures['net'] === 3500)
            ->set('from', '2026-03-01')->assertSee('valid dates')
            ->set('period', 'today')->set('currency', 'USD')->assertSee('USD 555.00')
            ->assertViewHas('totals', fn ($figures) => $figures['net'] === 55500);
        Livewire::test('reports')->assertViewHas('month', $expected)->assertSee('PHP 42.65')->assertDontSee('USD sale')
            ->set('reportCurrency', 'USD')->assertSee('USD sale')->assertViewHas('totalSales', fn ($total) => (int) $total === 555);
    }

    public function test_search_pagination_backdated_entries_and_currency_changes(): void
    {
        for ($i = 0; $i < 12; $i++) {
            Expense::create([
                'entry_token' => Str::uuid(), 'recorded_by' => auth()->id(), 'description' => 'Repair '.$i,
                'category' => 'Maintenance', 'amount' => '2.50', 'currency' => 'PHP',
                'payment_method' => 'Card', 'spent_on' => '2026-02-01',
            ]);
        }
        $page = Livewire::test('expenses')->assertViewHas('rows', fn ($rows) => $rows->count() === 10)
            ->call('nextPage')->assertViewHas('rows', fn ($rows) => $rows->count() === 2)
            ->set('search', 'Repair 11')->assertViewHas('rows', fn ($rows) => $rows->total() === 1 && $rows->currentPage() === 1)
            ->call('newExpense')->set('category', 'Electricity')->set('description', 'Power bill')
            ->set('spentOn', '2026-01-16')->set('amount', '321')->call('saveExpense')
            ->assertHasNoErrors()->assertSee('Power bill')->assertSet('from', '2026-01-16')
            ->assertViewHas('totals', fn ($figures) => $figures['net'] === -32100)
            ->call('newExpense')->set('category', 'Rent')->set('description', 'Unit rent')->set('amount', '111');
        SystemSetting::setValue('currency', 'USD');
        $page->call('saveExpense')->assertHasErrors('amount');
        $this->assertDatabaseCount('expenses', 13);
    }
}
