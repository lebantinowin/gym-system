<?php

namespace Tests\Feature;

use App\Actions\CheckoutSale;
use App\Livewire\AdminCrm;
use App\Livewire\AdminInventory;
use App\Livewire\AdminRegister;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

class GymOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_see_their_dashboard_but_cannot_use_admin_tools(): void
    {
        $member = $this->account('member@example.test');
        $this->actingAs($member)->get('/dashboard')->assertOk()->assertSee('Workouts this month')->assertDontSee('Open register');

        foreach (['/admin/pos', '/admin/pos/inventory', '/admin/crm', '/admin/site'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put('/admin/site', ['name' => 'Unauthorized'])->assertForbidden();
    }

    public function test_admin_can_add_inventory_record_a_member_sale_and_open_its_receipt(): void
    {
        $admin = $this->account('admin@example.test', 'admin');
        $member = $this->account('member@example.test');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Point of Sale');

        Livewire::test(AdminInventory::class)
            ->set('sku', 'water-01')->set('name', 'Water')->set('price', '2.35')->set('quantity', '10')
            ->call('save')->assertHasNoErrors()->assertSee('Product saved.');

        $product = Product::query()->sole();
        $this->assertSame('WATER-01', $product->sku);
        $this->assertSame(235, $product->price_cents);

        Livewire::test(AdminRegister::class)->call('add', $product->id)->call('add', $product->id)
            ->set('memberEmail', $member->email)->call('checkout')->assertHasNoErrors();

        $sale = Sale::query()->sole();
        $this->assertSame($member->id, $sale->member_id);
        $this->assertSame(470, $sale->total_cents);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'sku' => 'WATER-01', 'quantity' => 2, 'unit_price_cents' => 235]);
        $this->get(route('admin.pos.receipt', $sale))->assertOk()->assertSee('Receipt #'.$sale->id)->assertSee('USD 4.70');
        $this->get('/admin/reports')->assertOk()->assertSee('Point-of-sale totals')->assertSee('4.70');
    }

    public function test_checkout_retry_does_not_reduce_stock_twice_and_a_failed_cart_rolls_back(): void
    {
        $admin = $this->account('admin@example.test', 'admin');
        $one = Product::create(['name' => 'Water', 'sku' => 'WATER', 'price_cents' => 235, 'stock' => 10, 'active' => true]);
        $two = Product::create(['name' => 'Towel', 'sku' => 'TOWEL', 'price_cents' => 995, 'stock' => 0, 'active' => true]);
        $action = app(CheckoutSale::class);
        $cart = [$one->id => ['price' => 235, 'quantity' => 2]];
        $token = (string) Str::uuid();
        $sale = $action->handle($token, $admin, null, 'cash', 'USD', $cart);
        $this->assertSame($sale->id, $action->handle($token, $admin, null, 'cash', 'USD', $cart)->id);
        $this->assertSame(8, $one->fresh()->stock);

        try {
            $action->handle((string) Str::uuid(), $admin, null, 'cash', 'USD', $cart + [$two->id => ['price' => 995, 'quantity' => 1]]);
            $this->fail('Checkout accepted unavailable stock.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cart', $exception->errors());
        }

        $this->assertSame(8, $one->fresh()->stock);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_items', 1);
    }

    public function test_crm_tracks_stage_changes_notes_and_due_followups(): void
    {
        $admin = $this->account('admin@example.test', 'admin');
        $member = $this->account('member@example.test');
        $this->actingAs($admin)->get('/admin/crm')->assertOk();

        $crm = Livewire::test(AdminCrm::class)->set('name', 'New Prospect')->set('email', 'prospect@example.test')
            ->set('memberEmail', $member->email)->set('followUp', today()->toDateString())->set('note', 'Asked about a trial')
            ->call('save')->assertHasNoErrors()->set('filter', 'due')->assertSee('New Prospect');

        $lead = Lead::query()->sole();
        $this->assertSame($member->id, $lead->member_id);
        $crm->call('editLead', $lead->id)->set('stage', 'won')->set('note', 'Joined on site')
            ->call('save')->assertHasNoErrors()->assertSee('Joined on site')->assertSee('New → Won');
        $this->assertSame('won', $lead->fresh()->stage);
        $this->assertDatabaseCount('lead_activities', 2);
    }

    public function test_logo_and_site_settings_apply_to_the_public_login(): void
    {
        Storage::fake('local');
        $admin = $this->account('admin@example.test', 'admin');
        $this->actingAs($admin)->get('/admin/site')->assertOk()->assertSee('Site Administration');

        $settings = ['name' => 'Iron Harbor Gym', 'accent_color' => '#8300ab', 'sidebar_color' => '#f6ecd2', 'currency' => 'PHP'];
        $this->put('/admin/site', $settings + ['logo' => UploadedFile::fake()->image('logo.png', 64, 64)])
            ->assertRedirect(route('admin.site'))->assertSessionHasNoErrors();

        $brand = SiteSetting::current();
        Storage::disk('local')->assertExists($brand->logo_path);
        $this->get('/brand/logo')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Iron Harbor Gym')->assertSee('#8300ab');
    }

    private function account(string $email, string $role = 'user'): User
    {
        $user = new User(['name' => $email, 'email' => $email, 'password' => 'test-password']);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
