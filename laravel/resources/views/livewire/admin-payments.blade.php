<section>
    <div class="page-heading"><h1>Payments</h1></div>

    @if (session('payments-status'))
        <p class="status" role="status">{{ session('payments-status') }}</p>
    @endif

    <div class="workout-grid">
        <section class="panel">
            <h2>Record a payment</h2>
            <form wire:submit="recordPayment" class="fields">
                <label>Find a member
                    <input type="search" wire:model.live.debounce.300ms="memberSearch" placeholder="Name or email" maxlength="100">
                </label>
                <label>Member
                    <select wire:model="memberId" required>
                        <option value="">Choose a member</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->email }})</option>
                        @endforeach
                    </select>
                    @if ($members->isEmpty()) <span>No members match your search.</span> @endif
                    @error('memberId') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Amount ($)
                    <input type="number" wire:model="amount" min="0.01" max="99999999.99" step="0.01" required>
                    @error('amount') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Method
                    <select wire:model="method" required>
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('method') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Payment date
                    <input type="date" wire:model="paymentDate" max="{{ today()->toDateString() }}" required>
                    @error('paymentDate') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <button type="submit">Record payment</button>
            </form>
        </section>

        <section class="panel table-wrap">
            <div class="page-heading">
                <h2>Payment history</h2>
                @if ($validMonth)
                    <a href="{{ route('admin.payments.export', ['month' => $month]) }}">Download CSV</a>
                @endif
                <label>Month
                    <input type="month" wire:model.live="month">
                </label>
            </div>
            @if (! $validMonth && $month !== '')
                <p class="error" role="alert">Enter a valid month.</p>
            @endif
            <table>
                <thead><tr><th scope="col">Date</th><th scope="col">Member</th><th scope="col">Method</th><th scope="col">Amount</th></tr></thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr wire:key="payment-{{ $payment->id }}">
                            <td><time datetime="{{ $payment->payment_date->toDateString() }}">{{ $payment->payment_date->format('M j, Y') }}</time></td>
                            <td>{{ $payment->member->name }}</td>
                            <td>{{ $payment->methodLabel() }}</td>
                            <td>${{ number_format((float) $payment->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No payments in this view.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $payments->links('components.pagination') }}
        </section>
    </div>
</section>
