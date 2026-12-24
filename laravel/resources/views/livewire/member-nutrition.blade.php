<section>
    <div class="page-heading">
        <h1>Nutrition</h1>
        <label>Date
            <input type="date" wire:model.live="date" max="{{ today()->toDateString() }}" required>
            @error('date') <span class="error" role="alert">{{ $message }}</span> @enderror
        </label>
    </div>
    @if (session('nutrition-status'))
        <p class="status" role="status">{{ session('nutrition-status') }}</p>
    @endif

    <div class="workout-grid">
        <section class="panel">
            <h2>Log a meal</h2>
            <form wire:submit="logMeal" class="fields">
                <label>Meal
                    <select wire:model="mealType" required>
                        @foreach ($mealTypes as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    @error('mealType') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <label>Food
                    <input wire:model="food" maxlength="255" required>
                    @error('food') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <div class="field-row">
                    <label>Calories (kcal)
                        <input type="number" wire:model="calories" min="0" max="100000" required>
                        @error('calories') <span class="error" role="alert">{{ $message }}</span> @enderror
                    </label>
                    @foreach (['protein' => 'Protein', 'carbs' => 'Carbs', 'fat' => 'Fat'] as $field => $label)
                        <label>{{ $label }} (g)
                            <input type="number" wire:model="{{ $field }}" min="0" max="999.99" step="0.01">
                            @error($field) <span class="error" role="alert">{{ $message }}</span> @enderror
                        </label>
                    @endforeach
                </div>
                <label>Notes
                    <textarea wire:model="notes" rows="3" maxlength="2000"></textarea>
                    @error('notes') <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
                <button type="submit">Log meal</button>
            </form>
        </section>

        <section class="panel">
            <h2>Daily totals</h2>
            <dl class="nutrition-totals">
                <div><dt>Calories</dt><dd>{{ $totals->calories ?? 0 }} kcal</dd></div>
                @foreach (['protein' => 'Protein', 'carbs' => 'Carbs', 'fat' => 'Fat'] as $field => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ rtrim(rtrim(number_format((float) ($totals->$field ?? 0), 2, '.', ''), '0'), '.') }} g</dd></div>
                @endforeach
            </dl>
            <h2>Meals</h2>
            <ul class="workout-list">
                @forelse ($meals as $meal)
                    <li wire:key="meal-{{ $meal->id }}">
                        <div class="workout-row">
                            <h3>{{ $meal->food_item }}</h3>
                            <button class="secondary" type="button" wire:click="deleteMeal({{ $meal->id }})"
                                wire:confirm="Delete this meal?" aria-label="Delete {{ $meal->food_item }}">Delete</button>
                        </div>
                        <p class="workout-details">{{ ucfirst($meal->meal_type) }} · {{ $meal->calories }} kcal
                            @if ($meal->protein !== null) · {{ $meal->protein }} g protein @endif
                            @if ($meal->carbs !== null) · {{ $meal->carbs }} g carbs @endif
                            @if ($meal->fat !== null) · {{ $meal->fat }} g fat @endif
                        </p>
                        @if (filled($meal->notes)) <p class="workout-notes">{{ $meal->notes }}</p> @endif
                    </li>
                @empty
                    <li>No meals logged for this date.</li>
                @endforelse
            </ul>
            {{ $meals->links('components.pagination') }}
        </section>
    </div>
</section>
