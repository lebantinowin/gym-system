<?php

namespace App\Livewire;

use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AdminPayments extends Component
{
    use WithPagination;

    #[Locked]
    public string $submissionId;

    public string $memberId = '';
    public string $memberSearch = '';
    public string $amount = '';
    public string $method = 'cash';
    public string $paymentDate = '';
    public string $month = '';

    public function mount(): void
    {
        $this->submissionId = (string) Str::uuid();
        $this->paymentDate = today()->toDateString();
        $this->month = today()->format('Y-m');
    }

    public function updatedMonth(): void
    {
        $this->resetPage();
    }

    public function recordPayment(): void
    {
        Gate::authorize('access-admin');

        $data = $this->validate([
            'memberId' => ['required', 'integer', Rule::exists(User::class, 'id')->where('role', 'user')],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,99999999.99'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'paymentDate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $payment = Payment::firstOrCreate(
            ['submission_id' => $this->submissionId],
            [
                'user_id' => $data['memberId'],
                'recorded_by' => Auth::id(),
                'amount' => $data['amount'],
                'method' => $data['method'],
                'payment_date' => $data['paymentDate'] === today()->toDateString() ? now() : $data['paymentDate'].' 00:00:00',
            ],
        );

        $this->month = $payment->payment_date->format('Y-m');
        $this->submissionId = (string) Str::uuid();
        $this->reset('memberId', 'amount');
        $this->resetPage();
        session()->flash('payments-status', $payment->wasRecentlyCreated ? 'Payment recorded.' : 'This payment was already recorded.');
    }

    public function render(): View
    {
        Gate::authorize('access-admin');

        $validMonth = validator(['month' => $this->month], ['month' => ['required', 'date_format:Y-m']])->passes();
        $history = Payment::query()->with('member:id,name,email')->latest('payment_date')->orderByDesc('id');

        if ($validMonth) {
            $history->inMonth(CarbonImmutable::createFromFormat('!Y-m', $this->month));
        } elseif ($this->month !== '') {
            $history->whereRaw('1 = 0');
        }

        $search = trim(mb_substr($this->memberSearch, 0, 100));
        $members = User::query()->where('role', 'user')->orderBy('name')->orderBy('id');

        if ($search !== '') {
            $members->where(function ($query) use ($search): void {
                $query->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%')
                    ->orWhere('id', $this->memberId ?: null);
            });
        }

        return view('livewire.admin-payments', [
            'members' => $members->limit(50)->get(['id', 'name', 'email']),
            'payments' => $history->simplePaginate(20),
            'validMonth' => $validMonth,
            'methods' => Payment::METHODS,
        ])->layout('layouts.app');
    }
}
