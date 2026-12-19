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
        $attendanceTrend = collect();

        for ($offset = 6; $offset >= 0; $offset--) {
            $date = $today->copy()->subDays($offset)->toDateString();
            $attendanceTrend->push([
                'label' => $today->copy()->subDays($offset)->format('M d'),
                'value' => Attendance::presentMembers()->where('date', $date)->count(),
            ]);
        }

        $settings = \App\Models\SystemSetting::allGrouped();
        $systemColor = $settings['system_color'] ?? '#1d4ed8';

        $recentActivity = Attendance::presentMembers()->with('user:id,name,deleted_at')
            ->latest('date')->latest('id')->limit(7)->get();

        $memberProfiles = User::where('role', 'user')->get(['gender', 'birth_date', 'membership_status']);
        $maleCount = $memberProfiles->where('gender', 'male')->count();
        $femaleCount = $memberProfiles->where('gender', 'female')->count();
        $otherGenderCount = $memberProfiles->where('gender', 'other')->count();
        $unknownGenderCount = $memberProfiles->whereNull('gender')->count();
        $memberStatusCount = $memberProfiles->where('membership_status', 'member')->count();
        $nonMemberStatusCount = $memberProfiles->where('membership_status', 'non_member')->count();

        $ageGroups = ['Under 18' => 0, '18–30' => 0, '31–45' => 0, '46+' => 0, 'Unknown' => 0];
        foreach ($memberProfiles as $member) {
            if (!$member->birth_date) {
                $ageGroups['Unknown']++;
                continue;
            }
            $age = $member->birth_date->age;
            if ($age < 18) $ageGroups['Under 18']++;
            elseif ($age <= 30) $ageGroups['18–30']++;
            elseif ($age <= 45) $ageGroups['31–45']++;
            else $ageGroups['46+']++;
        }

        $genderTotal = max(1, $maleCount + $femaleCount + $otherGenderCount + $unknownGenderCount);
        $malePct = round($maleCount / $genderTotal * 100, 1);
        $femalePct = round($femaleCount / $genderTotal * 100, 1);
        $otherPct = round($otherGenderCount / $genderTotal * 100, 1);
        $genderMaleEnd = $malePct;
        $genderFemaleEnd = $malePct + $femalePct;
        $genderOtherEnd = $genderFemaleEnd + $otherPct;
        $genderGradient = "conic-gradient(#2563eb 0 {$genderMaleEnd}%, #ec4899 {$genderMaleEnd}% {$genderFemaleEnd}%, #8b5cf6 {$genderFemaleEnd}% {$genderOtherEnd}%, #cbd5e1 {$genderOtherEnd}% 100%)";

        $ageColors = ['#2563eb', '#14b8a6', '#f59e0b', '#ef4444', '#cbd5e1'];
        $ageTotal = max(1, array_sum($ageGroups));
        $ageStart = 0;
        $ageSegments = [];
        foreach (array_values($ageGroups) as $index => $count) {
            $pct = round($count / $ageTotal * 100, 1);
            $ageSegments[] = $ageColors[$index].' '.$ageStart.'% '.($ageStart + $pct).'%' ;
            $ageStart += $pct;
        }
        $ageGradient = 'conic-gradient('.implode(', ', $ageSegments).')';

        $membershipTotal = max(1, $memberStatusCount + $nonMemberStatusCount);
        $memberPct = round($memberStatusCount / $membershipTotal * 100, 1);
        $membershipGradient = "conic-gradient(#10b981 0 {$memberPct}%, #94a3b8 {$memberPct}% 100%)";

        return [
            'memberCount' => $memberProfiles->count(),
            'newMembers7Days' => User::where('role', 'user')->where('created_at', '>=', now()->subDays(7))->count(),
            'attendanceTrend' => $attendanceTrend,
            ...GymActivity::calendar($today),
            'systemColor' => $systemColor,
            'recentActivity' => $recentActivity,
            'maleCount' => $maleCount,
            'femaleCount' => $femaleCount,
            'otherGenderCount' => $otherGenderCount,
            'unknownGenderCount' => $unknownGenderCount,
            'ageGroups' => $ageGroups,
            'memberStatusCount' => $memberStatusCount,
            'nonMemberStatusCount' => $nonMemberStatusCount,
            'genderGradient' => $genderGradient,
            'ageGradient' => $ageGradient,
            'ageColors' => $ageColors,
            'membershipGradient' => $membershipGradient,
        ];
    }
};
?>

<x-live-panel>
    <div>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Operations Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Customer demographics and attendance trends.</p>
        </div>

        <div class="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center justify-between"><div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon name="users" /></div><span class="flex items-center gap-1 text-xs font-semibold text-emerald-600"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Customer profiles</span></div>
                <div class="grid grid-cols-2 divide-x divide-slate-200"><div><p class="text-sm text-slate-500">Profiles</p><p class="mt-1 text-2xl font-bold">{{ $memberCount }}</p></div><div class="pl-5"><p class="text-sm text-slate-500">New · 7 days</p><p class="mt-1 text-2xl font-bold">{{ $newMembers7Days }}</p></div></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="mb-3 text-sm font-bold text-slate-700">Customers by Gender</p>
                <div class="flex items-center gap-4"><div class="h-20 w-20 shrink-0 rounded-full" style="background:{{ $genderGradient }}"></div><div class="space-y-1 text-xs"><p class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-blue-600"></span>Male <strong class="ml-1">{{ $maleCount }}</strong></p><p class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-pink-500"></span>Female <strong class="ml-1">{{ $femaleCount }}</strong></p><p class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-violet-500"></span>Other <strong class="ml-1">{{ $otherGenderCount }}</strong></p></div></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="mb-3 text-sm font-bold text-slate-700">Customers by Age</p>
                <div class="flex items-center gap-4"><div class="h-20 w-20 shrink-0 rounded-full" style="background:{{ $ageGradient }}"></div><div class="space-y-1 text-xs">@foreach($ageGroups as $label => $count)<p class="flex items-center gap-2"><span class="h-2 w-2 rounded-full" style="background:{{ $ageColors[$loop->index] }}"></span>{{ $label }} <strong class="ml-1">{{ $count }}</strong></p>@endforeach</div></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="mb-3 text-sm font-bold text-slate-700">Membership Status</p>
                <div class="flex items-center gap-4"><div class="h-20 w-20 shrink-0 rounded-full" style="background:{{ $membershipGradient }}"></div><div class="space-y-2 text-xs"><p class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Member <strong class="ml-1">{{ $memberStatusCount }}</strong></p><p class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-slate-400"></span>Non-member <strong class="ml-1">{{ $nonMemberStatusCount }}</strong></p></div></div>
            </div>
        </div>

        @include('partials.gym-activity')

        <section class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-5 flex items-center justify-between"><h2 class="font-bold">Attendance analytics</h2><span class="text-xs text-slate-500">Last 7 days</span></div>
            <div class="flex h-36 items-end gap-3">
                @foreach($attendanceTrend as $day)
                    @php $height = $day['value'] > 0 ? max(12, min(100, $day['value'] * 12)) : 6; @endphp
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-2"><span class="text-xs font-bold text-slate-600">{{ $day['value'] }}</span><div class="w-full max-w-10 rounded-t-md bg-slate-700" style="height: {{ $height }}%"></div><span class="text-[10px] text-slate-400">{{ $day['label'] }}</span></div>
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="rounded-xl border border-slate-200 bg-white p-5 xl:col-span-2">
                <div class="mb-5 flex items-center justify-between"><h2 class="font-bold">Recent Activity</h2><a href="{{ route('attendance') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-900">View all</a></div>
                @forelse($recentActivity as $activity)
                    <div class="mb-3 flex items-center justify-between rounded-lg border border-slate-100 p-4"><div><p class="font-semibold">{{ $activity->user?->name ?? $activity->walk_in_name }}</p><p class="mt-1 text-xs text-slate-500">Checked in</p></div><span class="text-sm font-bold text-slate-600">{{ \Illuminate\Support\Carbon::parse($activity->date)->format('M d, Y') }}</span></div>
                @empty
                    <p class="rounded-lg border border-dashed p-10 text-center text-sm text-slate-400">No recent customer activity.</p>
                @endforelse
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-5 font-bold">Quick actions</h2>
                <div class="space-y-3"><a href="{{ route('members') }}" class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm font-semibold hover:bg-slate-50"><x-icon name="user-plus" class="w-5 text-slate-500" />Manage members</a><a href="{{ route('pos') }}" class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm font-semibold hover:bg-slate-50"><x-icon name="receipt-text" class="w-5 text-slate-500" />Open POS</a><a href="{{ route('attendance') }}" class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm font-semibold hover:bg-slate-50"><x-icon name="calendar-check" class="w-5 text-slate-500" />Record attendance</a></div>
            </section>
        </div>
    </div>
</x-live-panel>
