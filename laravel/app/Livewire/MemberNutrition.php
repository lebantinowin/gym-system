<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class MemberNutrition extends Component
{
    use WithPagination;

    private const MEAL_TYPES = ['breakfast', 'lunch', 'dinner', 'snack'];

    public string $date = '';
    public string $mealType = 'snack';
    public string $food = '';
    public ?string $calories = null;
    public ?string $protein = null;
    public ?string $carbs = null;
    public ?string $fat = null;
    public ?string $notes = null;

    public function mount(): void
    {
        $this->date = today()->toDateString();
    }

    public function updatedDate(): void
    {
        $this->resetPage();
    }

    public function logMeal(): void
    {
        $this->food = trim($this->food);
        $nutrient = ['nullable', 'numeric', 'decimal:0,2', 'between:0,999.99'];
        $data = $this->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'mealType' => ['required', Rule::in(self::MEAL_TYPES)],
            'food' => ['required', 'string', 'max:255'],
            'calories' => ['required', 'integer', 'between:0,100000'],
            'protein' => $nutrient,
            'carbs' => $nutrient,
            'fat' => $nutrient,
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Auth::user()->nutritionLogs()->create([
            'date' => $data['date'],
            'meal_type' => $data['mealType'],
            'food_item' => $data['food'],
            'calories' => $data['calories'],
            'protein' => filled($data['protein']) ? $data['protein'] : null,
            'carbs' => filled($data['carbs']) ? $data['carbs'] : null,
            'fat' => filled($data['fat']) ? $data['fat'] : null,
            'notes' => filled($data['notes']) ? trim($data['notes']) : null,
        ]);

        $this->reset('food', 'calories', 'protein', 'carbs', 'fat', 'notes');
        $this->resetPage();
        session()->flash('nutrition-status', 'Meal logged.');
    }

    public function deleteMeal(int $id): void
    {
        $deleted = Auth::user()->nutritionLogs()->whereKey($id)->delete();
        abort_unless($deleted, 404);

        $this->resetPage();
        session()->flash('nutrition-status', 'Meal deleted.');
    }

    public function render(): View
    {
        $date = validator(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']]);
        $meals = Auth::user()->nutritionLogs();
        $meals->where('date', $date->passes() ? $this->date : null);
        $totals = (clone $meals)->selectRaw(
            'SUM(calories) as calories, SUM(protein) as protein, SUM(carbs) as carbs, SUM(fat) as fat'
        )->toBase()->first();

        return view('livewire.member-nutrition', [
            'mealTypes' => self::MEAL_TYPES,
            'totals' => $totals,
            'meals' => $meals->orderBy('id')->simplePaginate(15),
        ])->layout('layouts.app');
    }
}
