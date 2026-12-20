<?php

use App\Livewire\AdminComponent;
use App\Livewire\WithTablePagination;
use App\Models\Attendance;
use App\Models\PosItem;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Memberships;
use App\Support\VisitLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    use WithTablePagination;

    public string $search = '';
    public string $status = '';
    public string $planName = '';
    public string $days = '';
    public string $price = '';
    public string $planId = '';
    public string $start = '';
    public string $payment = '';

    #[Locked]
    public string $dialog = '';
    #[Locked]
    public ?int $memberId = null;
    #[Locked]
    public ?array $editing = null;
    #[Locked]
    public ?array $quote = null;

    public function mount(): void
    {
        if (in_array(request('status'), ['active', 'expiring'], true)) {
            $this->status = request('status');
        }
        if ($id = request()->integer('member')) {
            $this->openMembership($id);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function closeDialog(): void
    {
        $this->reset('dialog', 'memberId', 'editing', 'quote', 'planName', 'days', 'price', 'planId', 'start', 'payment');
        $this->resetErrorBag();
    }

    public function openPlan(?int $itemId = null): void
    {
        $this->closeDialog();
        $this->dialog = 'plan';
        if ($itemId) {
            $item = PosItem::findOrFail($itemId);
            $this->editing = Memberships::quote($item);
            $this->planName = $item->name;
            $this->price = $item->price;
            $this->days = (string) ($item->membership_days ?? match (strtolower($item->name)) {
                'monthly membership' => 30,
                'quarterly membership' => 90,
                default => '',
            });
        }
    }

    public function savePlan(): void
    {
        abort_unless($this->dialog === 'plan', 422);
        $this->planName = trim($this->planName);
        $this->validate([
            'planName' => ['required', 'max:100', Rule::unique('pos_items', 'name')->ignore($this->editing['id'] ?? null)],
            'days' => 'required|integer|min:1|max:3650',
            'price' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
        ], ['planName.unique' => 'This name is already in POS. Use the existing item or choose a different name.']);

        DB::transaction(function () {
            $item = $this->editing ? PosItem::lockForUpdate()->find($this->editing['id']) : new PosItem(['icon' => 'id-card']);
            if ($item?->stock_on_hand !== null) {
                throw ValidationException::withMessages(['planName' => 'Stock is tracked for this product. Choose a service or a new plan.']);
            }
            if ($this->editing && (! $item || Memberships::quote($item) !== $this->editing)) {
                throw ValidationException::withMessages(['planName' => 'This item changed. Reopen it to see the current details.']);
            }
            $item->fill(['name' => $this->planName, 'membership_days' => $this->days, 'price' => $this->price])->save();
        });
        session()->flash('success', $this->planName.' saved in Memberships and POS.');
        $this->closeDialog();
    }

    private function findMember(int $id): User
    {
        return User::where('role', 'user')->where('membership_status', 'member')
            ->with('membershipTerms')->findOrFail($id);
    }

    public function openMembership(int $id): void
    {
        $this->closeDialog();
        $member = $this->findMember($id);
        $this->memberId = $id;
        $this->dialog = 'membership';
        $this->start = Memberships::nextStart($member, Attendance::todayAtGym()->toDateString());
        $last = $member->membershipTerms->first();
        $plan = $last ? PosItem::whereNotNull('membership_days')->find($last->pos_item_id) : null;
        if ($plan) {
            $this->planId = (string) $plan->id;
            $this->quote = Memberships::quote($plan);
        }
    }

    public function updatedPlanId(): void
    {
        $this->resetErrorBag();
        $this->payment = '';
        $plan = PosItem::whereNotNull('membership_days')->find((int) $this->planId);
        $this->quote = $plan ? Memberships::quote($plan) : null;
    }

    public function saveMembership(): void
    {
        abort_unless($this->dialog === 'membership' && $this->memberId, 422);
        $this->validate([
            'planId' => 'required|integer',
            'start' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before:9990-01-01',
            'payment' => ['required', Rule::in([...VisitLedger::METHODS, 'recorded'])],
        ], ['payment.required' => 'Select how the plan was paid for.']);
        if (! $this->quote || $this->quote['id'] !== (int) $this->planId) {
            $this->addError('planId', 'Select a current plan.');
            return;
        }

        $term = Memberships::issue($this->memberId, $this->quote, $this->start, $this->payment);
        $this->closeDialog();
        if ($term->sale_id) {
            session()->flash('membershipReceipt', $term->sale_id);
        }
        session()->flash('success', $term->plan_name.' saved through '.Carbon::parse($term->ends_on)->format('M j, Y').'. '
            .($term->sale_id ? 'Sale #'.$term->sale_id.' recorded.' : 'No new sale recorded.'));
    }

    public function with(): array
    {
        $today = Attendance::todayAtGym()->toDateString();
        $members = User::where('role', 'user')->where('membership_status', 'member');
        $counts = [];
        foreach (['active', 'expiring', 'expired', 'unassigned'] as $filter) {
            $counts[$filter] = Memberships::filter(clone $members, $filter, $today)->count();
        }

        if (trim($this->search) !== '') {
            $members->matchingMember(mb_substr(trim($this->search), 0, 100));
        }
        $rows = Memberships::filter($members, $this->status, $today)
            ->with('membershipTerms')->orderBy('name')->orderBy('id')->paginate($this->perPage);
        $items = PosItem::orderBy('name')->get();
        $member = $this->memberId ? $this->findMember($this->memberId) : null;
        $end = null;
        if ($this->quote && validator(['start' => $this->start], ['start' => 'required|date_format:Y-m-d'])->passes()) {
            $end = Memberships::endDate($this->start, $this->quote['days']);
        }

        return [
            'today' => $today, 'rows' => $rows, 'counts' => $counts,
            'plans' => $items->whereNotNull('membership_days'),
            'products' => $items->whereNull('membership_days')->whereNull('stock_on_hand'),
            'member' => $member, 'end' => $end,
            'currency' => SystemSetting::getValue('currency', 'PHP'),
        ];
    }
};
?>

<div>
    <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Memberships</h1>
            <p class="mt-1 text-sm text-slate-500">Manage plans, check expiry dates and renew coverage.</p>
        </div>
        <button type="button" wire:click="openPlan" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-3 text-sm font-bold text-white">
            <x-icon name="plus" /> New plan
        </button>
    </header>
    @if(session('success'))
        <p role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }} @if(session('membershipReceipt'))<x-receipt-link class="ml-2" :sale-id="session('membershipReceipt')" />@endif</p>
    @endif
    <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach(['active' => ['Active now','badge-check','text-emerald-700 bg-emerald-50'], 'expiring' => ['Expiring within 7 days','calendar-days','text-amber-700 bg-amber-50'], 'expired' => ['Expired','circle-alert','text-rose-700 bg-rose-50'], 'unassigned' => ['No plan','id-card','text-slate-600 bg-slate-100']] as $filter => [$label,$icon,$color])
            <button type="button" wire:click="$set('status', '{{ $status === $filter ? '' : $filter }}')" aria-pressed="{{ $status === $filter ? 'true' : 'false' }}"
                    class="flex items-center justify-between gap-2 rounded-xl border bg-white p-4 text-left hover:border-blue-300 {{ $status === $filter ? 'border-blue-500 ring-1 ring-blue-500' : 'border-slate-200' }}">
                <span><span class="block text-xs font-semibold text-slate-500">{{ $label }}</span><span class="mt-1 block text-2xl font-bold">{{ $counts[$filter] }}</span></span>
                <span class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl sm:grid {{ $color }}"><x-icon :name="$icon" size="20" /></span>
            </button>
        @endforeach
    </div>

    <section class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold">Membership plans</h2>
            @if($products->isNotEmpty())
                <label class="relative flex items-center gap-2 text-xs font-semibold text-blue-700">
                    <x-icon name="package" size="16" /> Use a POS item <x-icon name="chevron-down" />
                    <select class="absolute inset-0 w-full cursor-pointer opacity-0" aria-label="Use a POS item"
                            x-data x-on:change="if ($el.value) $wire.openPlan(Number($el.value)); $el.value = ''">
                        <option value="">Choose a product</option>
                        @foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} · {{ $currency }} {{ number_format($product->price, 2) }}</option>@endforeach
                    </select>
                </label>
            @endif
        </div>
        @php $suggestions = $products->filter(fn ($p) => str_contains(strtolower($p->name), 'membership')); @endphp
        @if($plans->isEmpty())
            <p class="mt-2 text-sm text-slate-500">Set a duration on an existing POS item or create your first plan. Current members keep their IDs.</p>
        @endif
        @if($plans->isNotEmpty() || $suggestions->isNotEmpty())
            <div class="mt-4 grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
                @foreach($plans->concat($suggestions) as $plan)
                    <button type="button" wire:key="plan-{{ $plan->id }}" wire:click="openPlan({{ $plan->id }})"
                            class="flex items-center justify-between gap-3 rounded-xl border p-4 text-left hover:border-blue-300 hover:bg-blue-50/40 {{ $plan->membership_days ? 'border-slate-200 bg-slate-50' : 'border-dashed border-slate-300' }}">
                        <span class="min-w-0">
                            <span class="block break-words text-sm font-bold">{{ $plan->name }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ $currency }} {{ number_format($plan->price, 2) }} @if($plan->membership_days) · {{ $plan->membership_days }} {{ $plan->membership_days === 1 ? 'day' : 'days' }} @endif</span>
                        </span>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold text-blue-700"><x-icon name="pencil" />{{ $plan->membership_days ? 'Edit' : 'Set duration' }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    </section>

    <section class="admin-table overflow-hidden rounded-xl border border-slate-200 bg-white">
        <h2 class="table-title">Member coverage <span>{{ $rows->total() }}</span></h2>
        <div class="table-filters">
            <label class="table-field lookup">
                <span>Search members</span>
                <span class="table-input"><x-icon name="search" /><input type="search" wire:model.live.debounce.300ms="search" maxlength="100" autocomplete="off" placeholder="Name, email or member ID"></span>
            </label>
            <x-table-select field="status" label="Coverage" icon="calendar-check">
                <option value="">All members</option>
                <option value="active">Active</option>
                <option value="expiring">Next 7 days</option>
                <option value="expired">Expired</option>
                <option value="scheduled">Scheduled</option>
                <option value="unassigned">No plan</option>
            </x-table-select>
        </div>
        <div class="divide-y divide-slate-100 border-t">
            @forelse($rows as $customer)
                @php $coverage = \App\Support\Memberships::summary($customer, $today); @endphp
                <div wire:key="subscription-{{ $customer->id }}" class="grid items-center gap-4 px-5 py-4 lg:grid-cols-[1.3fr_1fr_auto]">
                    @include('partials.attendance-member', ['person' => $customer])
                    <div class="min-w-0">
                        @if($coverage)
                            @php
                                [$label, $tone] = match (true) {
                                    $coverage['state'] === 'expired' => ['Expired', 'text-rose-800 bg-rose-50'],
                                    $coverage['state'] === 'scheduled' => ['Scheduled', 'text-blue-800 bg-blue-50'],
                                    $coverage['expiring'] => ['Expiring soon', 'text-amber-800 bg-amber-50'],
                                    default => ['Active', 'text-emerald-800 bg-emerald-50'],
                                };
                            @endphp
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-full px-2 py-1 font-semibold {{ $tone }}">{{ $label }}</span>
                                <span class="break-words font-semibold">{{ $coverage['name'] }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                @if($coverage['state'] === 'scheduled') Starts {{ \Illuminate\Support\Carbon::parse($coverage['starts'])->format('M j, Y') }} · @endif
                                {{ $coverage['state'] === 'expired' ? 'Ended' : 'Through' }} {{ \Illuminate\Support\Carbon::parse($coverage['through'])->format('M j, Y') }}
                            </p>
                        @else
                            <span class="text-sm text-slate-500">No plan assigned</span>
                        @endif
                    </div>
                    <button type="button" wire:click="openMembership({{ $customer->id }})" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        <x-icon :name="$coverage ? 'rotate-ccw' : 'plus'" />{{ $coverage ? 'Renew' : 'Assign plan' }}
                    </button>
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-slate-500">No matching gym members. <a href="{{ route('members') }}" class="font-semibold text-blue-700">Manage members</a></p>
            @endforelse
        </div>
        {{ $rows->onEachSide(1)->links('partials.table-pagination') }}
    </section>
    @include('partials.membership-dialogs')
</div>
