<section>
    <div class="page-heading">
        <h1>Attendance roster</h1>
        <label>Date
            <input type="date" wire:model.live="date">
        </label>
    </div>
    @if ($invalidDate)
        <p class="error" role="alert">Enter a valid date.</p>
    @endif
    <div class="panel table-wrap">
        <table>
            <thead><tr><th scope="col">Member</th><th scope="col">Date</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($records as $record)
                    <tr wire:key="admin-attendance-{{ $record->id }}">
                        <td><strong>{{ $record->user->name }}</strong><br><span>{{ $record->user->email }}</span></td>
                        <td><time datetime="{{ $record->date->toDateString() }}">{{ $record->date->format('M j, Y') }}</time></td>
                        <td>{{ $record->attended === null ? 'Unrecorded' : ($record->attended ? 'Present' : 'Absent') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No attendance records match this date.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $records->links('components.pagination') }}
    </div>
</section>
