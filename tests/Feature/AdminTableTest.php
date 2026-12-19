<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Sale;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_all_tables_start_at_ten_and_support_navigation_and_size_changes(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $member = User::factory()->create(['role' => 'user', 'name' => sprintf('Member %02d', $i)]);
            Attendance::create(['user_id' => $member->id, 'date' => '2026-01-05', 'attended' => 1]);
            Sale::create(['description' => 'Day pass '.$i, 'items' => [], 'subtotal' => $i, 'payment_method' => 'Cash']);
        }

        foreach (['members' => 'members', 'attendance' => 'records', 'reports' => 'recentSales'] as $component => $key) {
            Livewire::test($component)
                ->assertSet('perPage', 10)
                ->assertViewHas($key, fn ($rows) => $rows->count() === 10 && $rows->total() === 12)
                ->assertSee('Rows per page')->assertSee('1–10')
                ->call('nextPage')->assertSee('11–12')
                ->assertViewHas($key, fn ($rows) => $rows->count() === 2 && $rows->currentPage() === 2)
                ->call('previousPage')->assertSee('1–10')
                ->call('gotoPage', 2)->set('perPage', 5)->assertSee('1–5')
                ->set('perPage', 25)->assertSee('1–12')
                ->set('perPage', 999)->assertSet('perPage', 10)->assertSee('1–10');
        }
    }

    public function test_status_sort_and_history_search_reset_pagination_without_changing_check_in(): void
    {
        $members = User::factory()->count(11)->create(['role' => 'user', 'membership_status' => 'member']);
        $visitor = User::factory()->create(['role' => 'user', 'membership_status' => 'non_member', 'name' => 'Terry Guest']);
        foreach ($members->push($visitor) as $member) {
            Attendance::create(['user_id' => $member->id, 'date' => '2026-02-02', 'attended' => 1]);
        }

        Livewire::test('members')->call('nextPage')->set('status', 'non_member')
            ->assertSee('Terry Guest')->assertSee('1–1')
            ->set('sortField', 'id')->set('sortDirection', 'desc')
            ->set('status', '')->assertViewHas('members', fn ($rows) => $rows->first()->is($visitor))
            ->set('search', 'Missing member')->assertSee('0–0')
            ->call('clearFilters')->assertSet('status', '')->assertSet('sortField', 'name')
            ->assertSet('sortDirection', 'asc')->assertSee('1–10');

        Livewire::test('attendance')->set('search', 'Terry')->call('nextPage')
            ->set('recordSearch', $members->first()->memberCode())->assertSee('1–1')->assertSet('search', 'Terry')
            ->set('recordDate', '2026-02-03')->assertSee('No check-ins match your filters.')
            ->set('recordDate', '2026-02-02')->assertSee('1–1')
            ->set('recordSearch', $visitor->email)->assertSee('1–1');
        $this->assertDatabaseCount('attendance', 12);
    }

    public function test_sales_search_and_sort_do_not_filter_report_totals(): void
    {
        $first = Sale::create(['description' => 'Pass', 'items' => [], 'subtotal' => 25, 'payment_method' => 'Card']);
        Sale::create(['description' => 'Monthly membership', 'items' => [], 'subtotal' => 400, 'payment_method' => 'Cash']);
        Livewire::test('reports')->set('saleOrder', 'low')
            ->assertViewHas('recentSales', fn ($rows) => $rows->first()->is($first))
            ->set('saleSearch', '#'.sprintf('%06d', $first->id))->assertSee('Pass')->assertDontSee('Monthly membership')
            ->set('saleSearch', 'Cash')->assertSee('Monthly membership')->assertSee('1–1')
            ->assertViewHas('transactionCount', 2)->assertViewHas('totalSales', fn ($total) => (int) $total === 425);
    }

    public function test_member_ids_launch_an_on_demand_preview_from_both_tables_and_member_details(): void
    {
        $member = User::factory()->create(['role' => 'user', 'name' => 'Adriana de la Cruz']);
        Attendance::create(['user_id' => $member->id, 'date' => '2026-02-04', 'attended' => 1]);

        foreach (['members', 'attendance'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('<dialog id="member-card-preview"', false)
                ->assertSee('data-member-card aria-haspopup="dialog"', false)->assertSee(route('members.card', $member))
                ->assertDontSee('data:image/svg+xml;base64,', false);
        }
        $view = $this->get(route('members', ['view' => $member->id]));
        $this->assertSame(2, substr_count($view->getContent(), 'data-member-card aria-haspopup="dialog"'));
        $this->get(route('members.card', $member))->assertOk()
            ->assertSee('data-member-id')->assertSee('AC')->assertSee('Print ID')
            ->assertSee('Both sides on one sheet')->assertSee('85.6mm')->assertSee('54mm');
    }
}
