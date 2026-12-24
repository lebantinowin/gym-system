<?php

namespace Tests\Feature;

use App\Livewire\AdminPayments;
use App\Livewire\AdminReports;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Livewire\Livewire;

class AdminFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_cannot_access_admin_finance_pages_or_export(): void
    {
        $member = $this->account('member@example.test');

        $this->actingAs($member)->get('/admin/payments')->assertForbidden();
        $this->get('/admin/payments/export?month=2026-11')->assertForbidden();
        $this->get('/admin/reports')->assertForbidden();

        Livewire::test(AdminPayments::class)->assertForbidden();
        Livewire::test(AdminReports::class)->assertForbidden();
    }

    public function test_admin_records_a_valid_payment_for_a_member(): void
    {
        $admin = $this->account('admin@example.test', 'admin');
        $member = $this->account('member@example.test');

        $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee('Record a payment');

        Livewire::test(AdminPayments::class)
            ->set('memberId', (string) $admin->id)
            ->set('amount', '0')
            ->call('recordPayment')->assertHasErrors(['amount', 'memberId'])
            ->set('memberId', (string) $member->id)
            ->set('amount', '29.95')
            ->set('method', 'gcash')
            ->call('recordPayment')->assertHasNoErrors()->assertSee('Payment recorded.')
            ->assertSee('$29.95');

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', [
            'user_id' => $member->id, 'recorded_by' => $admin->id, 'amount' => 29.95, 'method' => 'gcash',
        ]);
    }

    public function test_reports_use_calendar_month_revenue_and_distinct_present_members(): void
    {
        $admin = $this->account('admin@example.test', 'admin');
        $present = $this->account('present@example.test', registered: '2026-10-04');
        $absent = $this->account('absent@example.test', registered: '2026-11-02');
        $future = $this->account('future@example.test', registered: '2026-12-01');

        $present->attendance()->createMany([
            ['date' => '2026-11-01', 'attended' => true],
            ['date' => '2026-11-30', 'attended' => true],
            ['date' => '2026-12-01', 'attended' => true],
        ]);
        $absent->attendance()->create(['date' => '2026-11-07', 'attended' => false]);
        $future->attendance()->create(['date' => '2026-12-01', 'attended' => true]);
        $present->workouts()->createMany([
            ['date' => '2026-11-05', 'type' => 'Cardio', 'duration' => 25],
            ['date' => '2026-12-01', 'type' => 'Yoga', 'duration' => 20],
        ]);

        $this->payment($present, '2026-10-31 23:59:59', '80.00');
        $this->payment($present, '2026-11-01 00:00:00', '30.10');
        $this->payment($absent, '2026-11-30 23:59:59', '2.05');
        $this->payment($present, '2026-12-01 00:00:00', '60.00');

        $this->actingAs($admin)->get('/admin/reports')->assertOk();

        $report = Livewire::test(AdminReports::class)->set('month', '2026-11');
        $report->assertSee('$32.15')->assertSee('50%')->assertSee('Cardio')->assertDontSee('Yoga');
        $this->assertSame([
            'revenue' => 32.15, 'payments' => 2, 'members' => 2, 'newMembers' => 1, 'activeMembers' => 1, 'activeRate' => 50.0,
        ], $report->viewData('summary'));
        $this->assertSame(2, array_sum(array_column($report->viewData('days'), 'checkIns')));
    }

    public function test_export_contains_only_the_selected_month_and_escapes_spreadsheet_formulas(): void
    {
        $admin = $this->account('admin@example.test', 'admin');
        $member = $this->account('member@example.test', name: '=1+1');
        $this->payment($member, '2026-11-10 15:00:00', '13.20');
        $this->payment($member, '2026-12-10 15:00:00', '41.99');

        $response = $this->actingAs($admin)->get('/admin/payments/export?month=2026-11')
            ->assertOk()->assertDownload('payments-2026-11.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('13.20', $csv);
        $this->assertStringNotContainsString('41.99', $csv);
    }

    private function account(
        string $email,
        string $role = 'user',
        string $registered = '2026-10-01',
        string $name = 'Gym account',
    ): User {
        $user = new User(['name' => $name, 'email' => $email, 'password' => 'test-password']);
        $user->forceFill(['role' => $role, 'created_at' => $registered])->save();

        return $user;
    }

    private function payment(User $user, string $date, string $amount): void
    {
        Payment::create(['user_id' => $user->id, 'payment_date' => $date, 'amount' => $amount, 'method' => 'cash']);
    }
}
