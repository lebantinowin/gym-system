<section>
    <div class="page-heading"><h1>Journal</h1></div>
    @if (session('journal-status'))
        <p class="status" role="status">{{ session('journal-status') }}</p>
    @endif

    <div class="workout-grid">
        <section class="panel">
            <h2>Daily entry</h2>
            <form wire:submit="save" class="fields">
                <label>Date
                    <input type="date" wire:model.live="date" required max="{{ today()->toDateString() }}">
                    @error('date') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Mood
                    <select wire:model="mood" required>
                        @foreach ($moods as $emoji => $label)
                            <option value="{{ $emoji }}">{{ $emoji }} {{ $label }}</option>
                        @endforeach
                    </select>
                    @error('mood') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <div class="field-row">
                    @foreach (['weight' => 'Weight (kg)', 'chest' => 'Chest (cm)', 'waist' => 'Waist (cm)', 'hips' => 'Hips (cm)'] as $field => $label)
                        <label>{{ $label }}
                            <input type="number" wire:model="{{ $field }}" min="0.01" max="999.99" step="0.01">
                            @error($field) <span class="error" role="alert">{{ $message }}</span> @enderror
                        </label>
                    @endforeach
                </div>
                <label>Notes
                    <textarea wire:model="notes" rows="4" maxlength="5000"></textarea>
                    @error('notes') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <button type="submit">Save entry</button>
            </form>
        </section>

        <section class="panel">
            <div class="workout-row">
                <h2>Journal history</h2>
                <label>Show
                    <select wire:model.live="filter">
                        @foreach ($filters as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <ul class="workout-list">
                @forelse ($entries as $entry)
                    <li wire:key="journal-{{ $entry->id }}">
                        <h3>{{ $entry->date->format('M j, Y') }} {{ $entry->mood }}
                            @if ($entry->starred) <span aria-label="Starred">★</span> @endif
                        </h3>
                        <div class="field-row">
                            @foreach (['weight' => ['Weight', 'kg'], 'chest' => ['Chest', 'cm'], 'waist' => ['Waist', 'cm'], 'hips' => ['Hips', 'cm']] as $field => [$label, $unit])
                                @if ($entry->$field !== null)
                                    <span>{{ $label }} {{ $entry->$field }} {{ $unit }}</span>
                                @endif
                            @endforeach
                        </div>
                        @if (filled($entry->notes)) <p class="workout-notes">{{ $entry->notes }}</p> @endif
                        <div class="entry-actions">
                            <button class="secondary" type="button" wire:click="editEntry({{ $entry->id }})">Edit</button>
                            <button class="secondary" type="button" wire:click="setStarred({{ $entry->id }}, {{ $entry->starred ? 'false' : 'true' }})">{{ $entry->starred ? 'Unstar' : 'Star' }}</button>
                            <button class="secondary" type="button" wire:click="setArchived({{ $entry->id }}, {{ $entry->archived ? 'false' : 'true' }})">{{ $entry->archived ? 'Restore' : 'Archive' }}</button>
                            <button class="secondary" type="button" wire:click="deleteEntry({{ $entry->id }})" wire:confirm="Delete this journal entry?">Delete</button>
                        </div>
                    </li>
                @empty
                    <li>No entries in this view.</li>
                @endforelse
            </ul>
            {{ $entries->links('components.pagination') }}
        </section>
    </div>
</section>
