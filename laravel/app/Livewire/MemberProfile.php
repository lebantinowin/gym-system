<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class MemberProfile extends Component
{
    public string $name = '';
    public string $email = '';
    public ?string $goal = null;
    public ?string $weight = null;
    public ?string $height = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->goal = $user->fitness_goal;
        $this->weight = $user->weight;
        $this->height = $user->height;
    }

    public function save(): void
    {
        $user = Auth::user();
        $this->name = trim($this->name);
        $this->email = trim($this->email);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            'goal' => ['nullable', 'string', 'max:2000'],
            'weight' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,999.99'],
            'height' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,999.99'],
        ]);

        try {
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'fitness_goal' => filled($data['goal']) ? trim($data['goal']) : null,
                'weight' => filled($data['weight']) ? $data['weight'] : null,
                'height' => filled($data['height']) ? $data['height'] : null,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            $this->addError('email', 'This email is already in use.');

            return;
        }

        session()->flash('profile-status', 'Profile saved.');
    }

    public function render(): View
    {
        return view('livewire.member-profile')->layout('layouts.app');
    }
}
