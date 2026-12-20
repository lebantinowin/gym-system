<?php

namespace Tests\Feature;

use App\Models\MembershipTerm;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Inventory;
use App\Support\Profit;
use App\Support\RecycleBin;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    private PosItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->item = PosItem::create(['name' => 'Water bottle', 'price' => '40.25', 'icon' => 'cup-soda']);
    }

    private function start(int $count = 3): void
    {
        Livewire::test('inventory')->call('openStock', $this->item->id)
            ->set('quantity', (string) $count)->set('unitCost', '12.30')->set('threshold', '2')
            ->call('saveStock')->assertHasNoErrors();
    }

    public function test_untracked_products_keep_selling_and_opening_counts_are_never_backdated(): void
    {
        Livewire::test('inventory')->assertSee('Untracked')->assertSee('Track stock');
        Livewire::test('pos')->call('addItem', $this->item->id)->call('checkout')->assertHasNoErrors();
        $this->assertNull($this->item->refresh()->stock_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->start();
        $this->assertSame(3, $this->item->refresh()->stock_on_hand);
        $this->assertSame('opening', StockMovement::sole()->kind);
        $this->assertSame(0, Profit::summary(today(), today(), 'PHP')['cost']);
        $migration = require database_path('migrations/2026_12_20_000003_add_inventory_and_expenses.php');
        $migration->up();
        $this->assertSame('40.25', Sale::sole()->subtotal);
        $this->assertSame(3, $this->item->refresh()->stock_on_hand);
    }

    public function test_sales_deduct_the_cart_once_and_cost_history_survives_product_deletion(): void
    {
        $this->start();
        $id = $this->item->id;
        $pos = Livewire::test('pos')->call('addItem', $id)->call('addItem', $id)
            ->call('checkout')->assertHasNoErrors()->assertSee('Low stock · 1 left');
        $sale = Sale::sole();
        $this->assertSame('80.50', $sale->subtotal);
        $this->assertSame(1, $this->item->refresh()->stock_on_hand);
        $this->assertDatabaseHas('stock_movements', [
            'sale_id' => $sale->id, 'pos_item_id' => $id, 'quantity_change' => -2, 'balance' => 1,
            'recorded_by' => auth()->id(), 'kind' => 'sale',
        ]);
        Livewire::test('inventory')->set('filter', 'low')->assertSee('Water bottle')
            ->set('filter', 'out')->assertDontSee('Water bottle')->call('clearFilters')
            ->call('openStock', $id)->set('kind', 'settings')->set('unitCost', '19.00')->call('saveStock')->assertHasNoErrors();
        $pos->call('addItem', $id)->call('addItem', $id)->assertHasErrors('cart')
            ->call('checkout')->assertHasNoErrors()->assertSee('Out of stock')
            ->call('addItem', $id)->assertHasErrors('cart')->assertSet('cart', []);
        $this->assertSame(0, $this->item->refresh()->stock_on_hand);
        $this->item->delete();
        $this->assertTrue(RecycleBin::remove('item', $id, $this->item->getRawOriginal('deleted_at')));
        $summary = Profit::summary(today(), today(), 'PHP');
        $this->assertSame(4360, $summary['cost']);
        $this->assertSame(7715, $summary['net']);
        Livewire::withQueryParams(['tab' => 'history'])->test('inventory')
            ->set('filter', 'sale')->assertViewHas('rows', fn ($rows) => $rows->total() === 2)
            ->assertSee('Water bottle')->assertSee(route('receipts.show', $sale), false);
    }

    public function test_stale_mixed_cart_rolls_back_stock_membership_and_receipt(): void
    {
        $this->start(1);
        $extra = PosItem::create(['name' => 'Towel', 'price' => '20']);
        Inventory::adjust(Inventory::snapshot($extra->refresh()), 'opening', ['quantity' => 4, 'unitCost' => '10', 'threshold' => 1]);
        $plan = PosItem::create(['name' => 'Weekly', 'price' => '300', 'membership_days' => 7]);
        $member = User::factory()->create(['role' => 'user']);
        $pos = Livewire::test('pos')->set('customerId', (string) $member->id)
            ->call('addItem', $plan->id)->call('addItem', $extra->id)->call('addItem', $this->item->id);
        Livewire::test('pos')->call('addItem', $this->item->id)->call('checkout')->assertHasNoErrors();
        $pos->call('checkout')->assertHasErrors('cart');
        $this->assertSame(4, $extra->refresh()->stock_on_hand);
        $this->assertSame(0, $this->item->refresh()->stock_on_hand);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('membership_terms', 0);
        $this->assertSame(1, StockMovement::where('kind', 'sale')->count());
        $pos->call('removeItem', 2)->call('checkout')->assertHasNoErrors();
        $this->assertSame(3, $extra->refresh()->stock_on_hand);
        $this->assertSame($extra->id, StockMovement::where('sale_id', MembershipTerm::sole()->sale_id)->sole()->pos_item_id);
        $this->assertNull($plan->refresh()->stock_on_hand);
    }

    public function test_adjustment_validation_stale_counts_and_tracking_controls(): void
    {
        $id = $this->item->id;
        $page = Livewire::test('inventory')->call('openStock', $id)->set('quantity', '-2')
            ->set('unitCost', '-1')->set('threshold', '-1')->call('saveStock')
            ->assertHasErrors(['quantity', 'unitCost', 'threshold']);
        $this->start();
        $page->set('quantity', '5')->set('unitCost', '1')->set('threshold', '1')
            ->call('saveStock')->assertHasErrors('stock');
        $page->call('openStock', $id)->set('quantity', '2')->call('saveStock')->assertHasNoErrors();
        $this->assertSame(5, $this->item->refresh()->stock_on_hand);
        $page->call('openStock', $id)->set('kind', 'stop')->set('note', 'Review')->call('saveStock')->assertHasErrors('stock')
            ->set('kind', 'count')->set('quantity', '0')->set('note', ' ')->call('saveStock')->assertHasErrors('note')
            ->set('note', 'Damaged items')->call('saveStock')->assertHasNoErrors()
            ->call('openStock', $id)->set('kind', 'stop')->set('note', 'Discontinued')->call('saveStock')->assertHasNoErrors();
        $this->assertNull($this->item->refresh()->stock_on_hand);
        $this->assertDatabaseHas('stock_movements', ['quantity_change' => -5, 'note' => 'Damaged items']);
        $this->assertDatabaseHas('stock_movements', ['kind' => 'stop', 'balance' => null]);
    }

    public function test_currency_changes_and_plan_conversion_cannot_bypass_tracking(): void
    {
        $id = $this->item->id;
        $membership = Livewire::test('memberships')->call('openPlan', $id)->set('days', '10');
        $this->start();
        $membership->call('savePlan')->assertHasErrors('planName');
        $this->assertNull($this->item->refresh()->membership_days);
        $pos = Livewire::test('pos')->call('addItem', $id);
        SystemSetting::setValue('currency', 'USD');
        $pos->call('checkout')->assertHasErrors('cart')->call('removeItem', 0)
            ->call('addItem', $id)->call('checkout')->assertHasErrors('cart');
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(3, $this->item->refresh()->stock_on_hand);
        Livewire::test('inventory')->call('openStock', $id)->assertSet('unitCost', '')
            ->set('unitCost', '1.55')->call('saveStock')->assertHasNoErrors();
        $pos->call('checkout')->assertHasNoErrors();
        $this->assertSame('USD', Sale::sole()->currency);
        $this->assertSame(155, Profit::summary(today(), today(), 'USD')['cost']);
    }
}
