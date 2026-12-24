<?php

namespace App\Livewire;

use App\Models\Attendance;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class AdminAttendance extends Component
{
    use WithPagination;

    public string $date = '';

    public function updatedDate(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('access-admin');

        $invalidDate = validator(['date' => $this->date], ['date' => ['nullable', 'date_format:Y-m-d']])->fails();
        $records = Attendance::query()->with('user:id,name,email')->orderByDesc('date')->orderByDesc('id');

        if ($invalidDate) {
            $records->whereRaw('1 = 0');
        } elseif ($this->date !== '') {
            $records->where('date', $this->date);
        }

        return view('livewire.admin-attendance', [
            'records' => $records->simplePaginate(20),
            'invalidDate' => $invalidDate,
        ])->layout('layouts.app');
    }
}
