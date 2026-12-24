<section>
    <div class="page-heading"><h1>CRM Pipeline</h1><a class="button secondary" href="{{ route('admin.members') }}">Member directory</a></div>
    @if (session('crm-status')) <p class="status" role="status">{{ session('crm-status') }}</p> @endif
    <div class="summary-grid pipeline">
        @foreach ($stages as $key => $label)
            <button class="stat-card" type="button" wire:click="$set('filter', '{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}">
                <span>{{ $label }}</span><strong>{{ $counts[$key] ?? 0 }}</strong>
            </button>
        @endforeach
    </div>

    <div class="workout-grid">
        <section class="panel">
            <h2>{{ $leadId ? 'Edit lead' : 'Add lead' }}</h2>
            <form wire:submit="save" class="fields">
                @foreach (['name' => ['Name', 'text'], 'email' => ['Email', 'email'], 'phone' => ['Phone', 'tel'], 'source' => ['Source', 'text'], 'memberEmail' => ['Link to member email (optional)', 'email']] as $field => [$label, $type])
                    <label>{{ $label }}
                        <input type="{{ $type }}" wire:model="{{ $field }}" @required($field === 'name')>
                        @error($field) <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                @endforeach
                <div class="field-row">
                    <label>Stage
                        <select wire:model="stage">
                            @foreach ($stages as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                        </select>
                        @error('stage') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Next follow-up
                        <input type="date" wire:model="followUp">
                        @error('followUp') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                </div>
                <label>Contact note
                    <textarea wire:model="note" rows="3" maxlength="2000"></textarea>
                    @error('note') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <div class="entry-actions">
                    <button type="submit">Save lead</button>
                    @if ($leadId) <button type="button" class="secondary" wire:click="clearForm">New lead</button> @endif
                </div>
            </form>

            @if ($activity)
                <div class="section-gap">
                    <h2>Activity</h2>
                    <ul class="workout-list">
                        @forelse ($activity as $entry)
                            <li wire:key="activity-{{ $entry->id }}">
                                <strong>{{ $entry->event }}</strong>
                                <p class="workout-details">{{ $entry->author?->name ?? 'Former staff' }} · {{ $entry->created_at->format('M j, Y H:i') }}</p>
                                @if ($entry->note) <p class="workout-notes">{{ $entry->note }}</p> @endif
                            </li>
                        @empty
                            <li>No activity recorded.</li>
                        @endforelse
                    </ul>
                </div>
            @endif
        </section>

        <section class="panel table-wrap">
            <h2>Leads</h2>
            <div class="field-row">
                <label>Search <input type="search" wire:model.live.debounce.300ms="search" placeholder="Name, email, or phone"></label>
                <label>Show
                    <select wire:model.live="filter">
                        <option value="all">All leads</option>
                        <option value="due">Follow-ups due</option>
                        @foreach ($stages as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </label>
            </div>
            <table>
                <thead><tr><th scope="col">Lead</th><th scope="col">Stage</th><th scope="col">Follow-up</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr wire:key="lead-{{ $lead->id }}">
                            <td><strong>{{ $lead->name }}</strong><br><small>{{ $lead->email ?? $lead->phone }}</small>
                                @if ($lead->member)<br><small>Member: {{ $lead->member->name }}</small>@endif
                            </td>
                            <td>{{ $stages[$lead->stage] }}</td>
                            <td>{{ $lead->follow_up_on?->format('M j, Y') ?? '—' }}</td>
                            <td><button type="button" class="secondary" wire:click="editLead({{ $lead->id }})" aria-label="Edit {{ $lead->name }}">Edit</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No leads match this view.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $leads->links('components.pagination') }}
        </section>
    </div>
</section>
