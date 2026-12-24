<section>
    <div class="page-heading"><h1>Workout log</h1></div>

    @if (session('workout-status'))
        <p class="status" role="status">{{ session('workout-status') }}</p>
    @endif

    <div class="workout-grid">
        <section class="panel">
            <h2>Log a workout</h2>
            <form wire:submit="logWorkout" class="fields">
                <label>Workout type
                    <select wire:model="type" required>
                        <option value="">Choose a type</option>
                        @foreach ($types as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('type') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <div class="field-row">
                    <label>Minutes
                        <input type="number" wire:model="duration" min="1" max="1440" required>
                        @error('duration') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Calories
                        <input type="number" wire:model="calories" min="0" max="100000">
                        @error('calories') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                </div>
                <label>Mood
                    <select wire:model="mood">
                        <option value="">Optional</option>
                        @foreach ($moods as $emoji => $label)
                            <option value="{{ $emoji }}">{{ $emoji }} {{ $label }}</option>
                        @endforeach
                    </select>
                    @error('mood') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Notes
                    <textarea wire:model="notes" rows="3" maxlength="2000"></textarea>
                    @error('notes') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <button type="submit">Log workout</button>
            </form>
        </section>

        <section class="panel table-wrap">
            <h2>Workout history</h2>
            <ul class="workout-list">
                @forelse ($workouts as $workout)
                    <li wire:key="workout-{{ $workout->id }}">
                        <div class="workout-row">
                            <h3>{{ $workout->type }} {{ $workout->mood }}</h3>
                            <button class="secondary" type="button"
                                wire:click="deleteWorkout({{ $workout->id }})"
                                wire:confirm="Delete this workout?"
                                aria-label="Delete {{ $workout->type }} workout from {{ $workout->date->format('M j, Y') }}">
                                Delete
                            </button>
                        </div>
                        <p class="workout-details">
                            <time datetime="{{ $workout->date->toDateString() }}">{{ $workout->date->format('M j, Y') }}</time>
                            · {{ $workout->duration }} min
                            @if ($workout->calories_burned !== null) · {{ $workout->calories_burned }} kcal @endif
                        </p>
                        @if (filled($workout->notes)) <p class="workout-notes">{{ $workout->notes }}</p> @endif
                    </li>
                @empty
                    <li>No workouts logged yet.</li>
                @endforelse
            </ul>
            {{ $workouts->links('components.pagination') }}
        </section>
    </div>
</section>
