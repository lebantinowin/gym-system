<?php

use App\Models\Attendance;
use App\Models\User;
use App\Support\GymActivity;
use App\Livewire\AdminComponent;

new class extends AdminComponent
{
    public function with(): array
    {
        $today = Attendance::todayAtGym();
        $settings = \App\Models\SystemSetting::allGrouped();

        return [
            'memberCount' => User::where('role', 'user')->count(),
            'todayAttendance' => Attendance::presentMembers()->where('date', $today->toDateString())->count(),
            'users' => User::where('role', 'user')->latest('id')->take(8)->get(),
            ...GymActivity::calendar($today),
            'systemColor' => $settings['system_color'] ?? '#1d4ed8',
        ];
    }
};
?>

<x-live-panel>
    <div class="mb-6 flex items-end justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Admin Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Gym operations and system overview.</p>
        </div>
        <a href="{{ route('admin.settings') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
            <x-icon name="sliders-horizontal" class="mr-2" />Site administration
        </a>
    </div>

    <div class="mb-6 grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Customer profiles</p>
            <p class="mt-2 text-3xl font-bold">{{ $memberCount }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Today's attendance</p>
            <p class="mt-2 text-3xl font-bold">{{ $todayAttendance }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">System status</p>
            <p class="mt-2 text-lg font-bold text-emerald-700">Operational</p>
        </div>
    </div>

    @include('partials.gym-activity')

    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="mb-5 font-bold">Recent customers</h2>
        @forelse($users as $user)
            <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-3">
                <div><p class="font-semibold">{{ $user->name }}</p><p class="text-xs text-slate-500">{{ $user->email }}</p></div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $user->canUseCard() ? 'Member' : 'Non-member' }}</span>
            </div>
        @empty
            <p class="rounded-lg border border-dashed p-8 text-center text-sm text-slate-400">No profiles registered.</p>
        @endforelse
    </section>
</x-live-panel>
