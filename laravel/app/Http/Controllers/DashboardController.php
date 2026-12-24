<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return view('dashboard', [
                'isAdmin' => false,
                'stats' => [
                    'Check-in today' => $user->attendance()->whereDate('date', today())->where('attended', true)->exists() ? 'Present' : 'Pending',
                    'Workouts this month' => $user->workouts()->where('date', '>=', today()->startOfMonth()->toDateString())->count(),
                    'Journal entries' => $user->journalEntries()->where('archived', false)->count(),
                ],
            ]);
        }

        return view('dashboard', [
            'isAdmin' => true,
            'stats' => [
                'Active members' => User::query()->where('role', 'user')->whereNull('disabled_at')->count(),
                'Check-ins today' => Attendance::query()->where('date', today()->toDateString())->where('attended', true)->count(),
                'POS sales today' => Sale::query()->where('created_at', '>=', today())->count(),
                'Follow-ups due' => Lead::query()->whereNotIn('stage', ['won', 'lost'])->where('follow_up_on', '<=', today()->toDateString())->count(),
            ],
            'lowStock' => Product::query()->where('active', true)->where('stock', '<=', 5)->orderBy('stock')->orderBy('name')->limit(5)->get(),
        ]);
    }
}
