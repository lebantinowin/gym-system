<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\PosItem;
use App\Models\Sale;
use App\Models\SystemSetting;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class RecycleBinTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_mixed_selection_must_be_confirmed_and_preserves_receipts(): void
    {
        $person = User::factory()->create(['role' => 'user']);
        Livewire::test('attendance')->call('checkIn', $person->id)->set('payment', 'paid')
            ->set('amount', '123.45')->call('confirmCheckIn')->assertHasNoErrors();
        $person->delete();
        $item = PosItem::create(['name' => 'Water', 'price' => 50, 'icon' => 'package']);
        $item->delete();
        $keep = User::factory()->create(['role' => 'user']);
        $keep->delete();

        $bin = Livewire::test('recycle-bin')->assertSee('30 days left')
            ->call('toggleAll')->assertCount('selected', 3)
            ->call('toggleAll')->assertSet('selected', [])
            ->set('selected', ["user:$person->id", "item:$item->id"])
            ->call('requestDeletion')->assertCount('deletion', 2)
            ->call('cancelDeletion')->call('deleteForever');
        $this->assertSoftDeleted($person);
        $this->assertSoftDeleted($item);
        $bin->call('requestDeletion')->call('deleteForever')->assertSet('selected', []);
        $this->assertModelMissing($person);
        $this->assertModelMissing($item);
        $this->assertSoftDeleted($keep);
        $this->assertDatabaseHas('sales', ['customer_id' => null, 'subtotal' => '123.45']);
        $this->assertDatabaseHas('attendance', ['user_id' => null, 'sale_id' => Sale::sole()->id, 'payment_status' => 'paid']);
        $this->assertSame(1, Attendance::presentMembers()->count());
        Livewire::test('pos');
        $this->assertDatabaseCount('pos_items', 0);
    }

    public function test_single_deletion_rechecks_restore_and_rejects_active_or_admin_accounts(): void
    {
        $person = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->delete();
        $bin = Livewire::test('recycle-bin')->call('requestDeletion', "user:$admin->id")->assertHasErrors('selection')
            ->call('requestDeletion', "user:$person->id")->assertHasErrors('selection');
        $person->delete();
        $bin->call('requestDeletion', "user:$person->id")->assertCount('deletion', 1);
        Livewire::test('recycle-bin')->call('restoreMember', $person->id);
        $bin->call('deleteForever');
        $this->assertNotSoftDeleted($person);
        $person->refresh()->delete();
        $bin->call('requestDeletion', "user:$person->id")->call('deleteForever');
        $this->assertModelMissing($person);
        $this->assertSoftDeleted($admin);
    }

    public function test_expiry_uses_each_deletion_time_and_restarts_after_restore(): void
    {
        $this->freezeSecond();
        $person = User::factory()->create(['role' => 'user']);
        $person->delete();
        $item = PosItem::create(['name' => 'Water', 'price' => 50, 'icon' => 'package']);
        $item->delete();
        $this->travel(7)->days();
        $item->restore();
        $item->delete();
        $this->travel(22)->days();
        $this->artisan('gym:purge-trash')->assertSuccessful();
        $this->assertSoftDeleted($person);
        $this->travel(1)->day();
        $this->artisan('gym:purge-trash')->assertSuccessful();
        $this->assertModelMissing($person);
        $this->assertSoftDeleted($item);
        $this->travel(7)->days();
        $this->get('/recycle-bin')->assertOk();
        $this->assertModelMissing($item);
    }

    public function test_preexisting_trash_keeps_the_full_upgrade_grace_period(): void
    {
        $person = User::factory()->create(['role' => 'user']);
        $person->delete();
        $this->travel(60)->days();
        SystemSetting::setValue('trash_grace_until', now()->addDays(30)->toDateTimeString());
        $this->artisan('gym:purge-trash')->assertSuccessful();
        $this->assertSoftDeleted($person);
        $this->travel(30)->days();
        $this->artisan('gym:purge-trash')->assertSuccessful();
        $this->assertModelMissing($person);
    }
}
