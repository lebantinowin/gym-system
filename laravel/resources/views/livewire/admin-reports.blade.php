<section>
    <div class="page-heading">
        <h1>Reports</h1>
        <label>Month
            <input type="month" wire:model.live="month" required>
        </label>
    </div>

    @if ($summary === null)
        <p class="error" role="alert">Enter a valid month.</p>
    @else
        <section class="panel">
            <h2>Monthly summary</h2>
            <dl class="nutrition-totals">
                <div><dt>Membership revenue</dt><dd>${{ number_format((float) $summary['revenue'], 2) }}</dd></div>
                <div><dt>Recorded payments</dt><dd>{{ $summary['payments'] }}</dd></div>
                <div><dt>Members</dt><dd>{{ $summary['members'] }}</dd></div>
                <div><dt>New members</dt><dd>{{ $summary['newMembers'] }}</dd></div>
                <div><dt>Members who checked in</dt><dd>{{ $summary['activeMembers'] }}</dd></div>
                <div><dt>Member check-in rate</dt><dd>{{ $summary['activeRate'] }}%</dd></div>
            </dl>
            <p>The check-in rate counts members with at least one present check-in during the selected month.</p>
        </section>

        <section class="panel section-gap">
            <h2>Point-of-sale totals</h2>
            <table>
                <thead><tr><th scope="col">Currency</th><th scope="col">Sales</th><th scope="col">Revenue</th></tr></thead>
                <tbody>
                    @forelse ($posTotals as $total)
                        <tr><td>{{ $total->currency }}</td><td>{{ $total->sales }}</td><td>{{ number_format($total->total / 100, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="3">No POS sales in this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <div class="workout-grid section-gap">
            <section class="panel">
                <h2>Most logged workouts</h2>
                <table>
                    <thead><tr><th scope="col">Type</th><th scope="col">Workouts</th></tr></thead>
                    <tbody>
                        @forelse ($topWorkouts as $workout)
                            <tr><td>{{ $workout->type }}</td><td>{{ $workout->total }}</td></tr>
                        @empty
                            <tr><td colspan="2">No workouts in this month.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="panel table-wrap">
                <h2>Daily activity</h2>
                <table>
                    <thead><tr><th scope="col">Date</th><th scope="col">Check-ins</th><th scope="col">Workouts</th></tr></thead>
                    <tbody>
                        @foreach ($days as $day)
                            <tr>
                                <td><time datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->format('M j') }}</time></td>
                                <td>{{ $day['checkIns'] }}</td><td>{{ $day['workouts'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>
    @endif
</section>
