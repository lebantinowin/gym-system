<?php

namespace App\Livewire;

use App\Models\Attendance;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use App\Models\Workout;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class AdminReports extends Component
{
    public string $month = '';

    public function mount(): void
    {
        $this->month = today()->format('Y-m');
    }

    public function render(): View
    {
        Gate::authorize('access-admin');

        $validMonth = validator(['month' => $this->month], ['month' => ['required', 'date_format:Y-m']])->passes();

        if (! $validMonth) {
            return view('livewire.admin-reports', ['summary' => null])->layout('layouts.app');
        }

        $start = CarbonImmutable::createFromFormat('!Y-m', $this->month);
        $end = $start->addMonth();
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        $payments = Payment::query()->inMonth($start)->selectRaw('COUNT(*) as total, SUM(amount) as revenue')->first();
        $members = User::query()->where('role', 'user')->where(function ($query) use ($end): void {
            $query->where('created_at', '<', $end)->orWhereNull('created_at');
        });
        $memberTotal = (clone $members)->count();
        $newMembers = (clone $members)->where('created_at', '>=', $start)->count();

        $attendance = Attendance::query()->whereIn('user_id', $members->select('id'))
            ->where('date', '>=', $startDate)->where('date', '<', $endDate)->where('attended', true);
        $activeMembers = (clone $attendance)->distinct()->count('user_id');
        $attendanceByDay = $attendance->groupBy('date')->selectRaw('date, COUNT(*) as total')->toBase()->pluck('total', 'date');

        $workouts = Workout::query()->where('date', '>=', $startDate)->where('date', '<', $endDate);
        $workoutsByDay = (clone $workouts)->selectRaw('date, COUNT(*) as total')->groupBy('date')->toBase()->pluck('total', 'date');
        $topWorkouts = $workouts->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')->orderByDesc('total')->orderBy('type')->limit(5)->toBase()->get();

        $days = [];
        for ($day = $start; $day->lt($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $days[] = ['date' => $day, 'checkIns' => $attendanceByDay[$date] ?? 0, 'workouts' => $workoutsByDay[$date] ?? 0];
        }

        return view('livewire.admin-reports', [
            'summary' => [
                'revenue' => $payments->revenue ?? 0,
                'payments' => $payments->total,
                'members' => $memberTotal,
                'newMembers' => $newMembers,
                'activeMembers' => $activeMembers,
                'activeRate' => $memberTotal > 0 ? round($activeMembers * 100 / $memberTotal, 1) : 0,
            ],
            'posTotals' => Sale::query()->where('created_at', '>=', $start)->where('created_at', '<', $end)
                ->selectRaw('currency, COUNT(*) as sales, SUM(total_cents) as total')
                ->groupBy('currency')->orderBy('currency')->toBase()->get(),
            'days' => $days,
            'topWorkouts' => $topWorkouts,
        ])->layout('layouts.app');
    }
}
