<x-layouts.app>
    <section>
        <div class="page-heading">
            <div><h1>Dashboard</h1><p>{{ today()->format('l, F j, Y') }}</p></div>
            @if ($isAdmin)
                <a class="button" href="{{ route('admin.pos') }}">Open register</a>
            @else
                <a class="button" href="{{ route('attendance') }}">Go to attendance</a>
            @endif
        </div>

        <dl class="summary-grid">
            @foreach ($stats as $label => $value)
                <div class="stat-card"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>

        @if ($isAdmin)
            <div class="workout-grid">
                <section class="panel">
                    <div class="workout-row"><h2>Low stock</h2><a href="{{ route('admin.pos.inventory') }}">Inventory</a></div>
                    <ul class="workout-list">
                        @forelse ($lowStock as $product)
                            <li class="workout-row"><span>{{ $product->name }}</span><strong>{{ $product->stock }} left</strong></li>
                        @empty
                            <li>No active products at or below 5 units.</li>
                        @endforelse
                    </ul>
                </section>
                <section class="panel fields">
                    <h2>Operations</h2>
                    <a href="{{ route('admin.crm') }}">Review CRM pipeline</a>
                    <a href="{{ route('admin.members') }}">Manage member accounts</a>
                    <a href="{{ route('admin.reports') }}">View monthly reports</a>
                </section>
            </div>
        @else
            <section class="panel fields">
                <h2>My gym</h2>
                <a href="{{ route('workouts') }}">Log a workout</a>
                <a href="{{ route('journal') }}">Open journal</a>
                <a href="{{ route('nutrition') }}">Log a meal</a>
            </section>
        @endif
    </section>
</x-layouts.app>
