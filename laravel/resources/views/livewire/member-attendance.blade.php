<section>
    <div class="page-heading">
        <div>
            <h1>My attendance</h1>
            <p>{{ today()->format('l, F j, Y') }}</p>
        </div>
        @if ($canCheckIn)
            <button type="button" wire:click="checkIn" wire:loading.attr="disabled" wire:target="checkIn">
                Check in today
            </button>
        @endif
    </div>
    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif
    <div class="panel">
        <h2>Attendance history</h2>
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($records as $record)
                    <tr wire:key="member-attendance-{{ $record->id }}">
                        <td><time datetime="{{ $record->date->toDateString() }}">{{ $record->date->format('M j, Y') }}</time></td>
                        <td>{{ $record->attended === null ? 'Unrecorded' : ($record->attended ? 'Present' : 'Absent') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2">No attendance records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $records->links('components.pagination') }}
    </div>
</section>
