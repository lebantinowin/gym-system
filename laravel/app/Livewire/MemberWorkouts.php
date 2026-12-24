<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class MemberWorkouts extends Component
{
    use WithPagination;

    private const TYPES = ['Upper Body', 'Lower Body', 'Cardio', 'Full Body', 'HIIT', 'Yoga', 'Other'];
    private const MOODS = ['😊' => 'Good', '😁' => 'Great', '😐' => 'Okay', '😠' => 'Frustrated'];

    public string $type = '';
    public ?string $duration = null;
    public ?string $calories = null;
    public ?string $mood = null;
    public ?string $notes = null;

    public function logWorkout(): void
    {
        $data = $this->validate([
            'type' => ['required', Rule::in(self::TYPES)],
            'duration' => ['required', 'integer', 'between:1,1440'],
            'calories' => ['nullable', 'integer', 'between:0,100000'],
            'mood' => ['nullable', Rule::in(array_keys(self::MOODS))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Auth::user()->workouts()->create([
            'date' => today()->toDateString(),
            'type' => $data['type'],
            'duration' => $data['duration'],
            'calories_burned' => $data['calories'] === '' ? null : $data['calories'],
            'mood' => $data['mood'] ?: null,
            'notes' => filled($data['notes']) ? trim($data['notes']) : null,
        ]);

        $this->reset('type', 'duration', 'calories', 'mood', 'notes');
        $this->resetPage();
        session()->flash('workout-status', 'Workout logged.');
    }

    public function deleteWorkout(int $id): void
    {
        $deleted = Auth::user()->workouts()->whereKey($id)->delete();
        abort_unless($deleted, 404);

        $this->resetPage();
        session()->flash('workout-status', 'Workout deleted.');
    }

    public function render(): View
    {
        return view('livewire.member-workouts', [
            'types' => self::TYPES,
            'moods' => self::MOODS,
            'workouts' => Auth::user()->workouts()->orderByDesc('date')->orderByDesc('id')->simplePaginate(15),
        ])->layout('layouts.app');
    }
}
