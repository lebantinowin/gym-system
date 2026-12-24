<?php

namespace App\Livewire;

use App\Models\Attendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class MemberAttendance extends Component
{
    use WithPagination;

    public function checkIn(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'user', 403);

        Attendance::upsert([
            ['user_id' => $user->id, 'date' => today()->toDateString(), 'attended' => true],
        ], ['user_id', 'date'], ['attended']);

        $this->resetPage();
        session()->flash('status', 'Your check-in is recorded.');
    }

    public function render(): View
    {
        $user = Auth::user();
        abort_unless($user, 403);

        return view('livewire.member-attendance', [
            'canCheckIn' => $user->role === 'user',
            'records' => $user->attendance()->orderByDesc('date')->simplePaginate(15),
        ])->layout('layouts.app');
    }
}
