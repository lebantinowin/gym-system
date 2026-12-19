<?php

use App\Models\Notification;
use App\Models\Attendance;
use App\Models\User;
use App\Livewire\AdminComponent;

new class extends AdminComponent
{
    public function markAllRead(): void
    {
        Notification::where('user_id', auth()->id())->update(['is_read' => 1]);
        session()->flash('success', 'All notifications marked as read.');
    }

    public function with(): array
    {
        $stored = Notification::where('user_id', auth()->id())->latest('created_at')->get();
        $reminders = [];
        $todayAttendance = Attendance::presentMembers()->where('date', Attendance::todayAtGym()->toDateString())->count();
        $newMembers = User::where('role', 'user')->where('created_at', '>=', now()->subDays(7))->count();

        $reminders[] = ['type' => 'analytics', 'title' => 'Today’s attendance', 'message' => $todayAttendance.' members checked in today.', 'icon' => 'calendar-check', 'time' => 'Live'];
        $reminders[] = ['type' => 'analytics', 'title' => 'Member growth', 'message' => $newMembers.' new members joined in the last 7 days.', 'icon' => 'user-plus', 'time' => '7 days'];

        return ['notifications' => $stored, 'reminders' => $reminders];
    }
};
?>

<x-live-panel>
    <div>
        <div class="mb-6 flex items-center justify-between"><div><h1 class="text-2xl font-bold text-slate-900">Notifications</h1><p class="mt-1 text-sm text-slate-500">Reminders and operational updates.</p></div><button wire:click="markAllRead" wire:loading.attr="disabled" wire:target="markAllRead" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Mark all read</button></div>

        @if(session('success'))<div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>@endif

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="space-y-3 lg:col-span-2">
                <h2 class="mb-2 font-bold">Reminders & analytics</h2>
                @foreach($reminders as $reminder)
                    <div class="flex items-start gap-4 rounded-xl border border-slate-200 bg-white p-4"><div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$reminder['icon']" /></div><div class="min-w-0 flex-1"><div class="flex justify-between gap-3"><p class="font-bold text-slate-900">{{ $reminder['title'] }}</p><span class="text-xs text-slate-400">{{ $reminder['time'] }}</span></div><p class="mt-1 text-sm text-slate-600">{{ $reminder['message'] }}</p></div></div>
                @endforeach
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-4 font-bold">Saved notifications</h2>
                @forelse($notifications as $notification)
                    <div class="mb-3 rounded-xl border p-4 {{ $notification->is_read ? '' : 'border-blue-200 bg-blue-50/40' }}"><p class="font-bold text-sm">{{ $notification->title }}</p><p class="mt-1 text-xs text-slate-600">{{ $notification->message }}</p></div>
                @empty
                    <p class="rounded-lg border border-dashed p-6 text-center text-sm text-slate-400">No saved notifications.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-live-panel>
