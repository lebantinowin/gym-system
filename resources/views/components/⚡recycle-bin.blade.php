<?php

use App\Livewire\AdminComponent;
use App\Models\Attendance;
use App\Models\SystemSetting;
use App\Support\RecycleBin;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    public array $selected = [];

    #[Locked]
    public array $deletion = [];

    public function restoreMember(int $id): void
    {
        $this->restore('user', $id);
    }

    public function restoreItem(int $id): void
    {
        $this->restore('item', $id);
    }

    private function restore(string $type, int $id): void
    {
        $row = RecycleBin::query($type)->findOrFail($id);
        if (RecycleBin::deadline($row->deleted_at, RecycleBin::graceUntil())->isPast()) {
            $this->addError('selection', 'This entry has passed its recovery deadline.');
            return;
        }
        $row->restore();
        $this->selected = array_values(array_diff($this->selected, ["$type:$id"]));
        $this->deletion = [];
        session()->flash('success', $row->name.' restored.');
    }

    private function entries()
    {
        $grace = RecycleBin::graceUntil();
        $entries = collect();
        foreach (['user', 'item'] as $type) {
            foreach (RecycleBin::query($type)->get() as $row) {
                $entries->put($type.':'.$row->id, [
                    'id' => $row->id, 'type' => $type, 'name' => $row->name,
                    'detail' => $type === 'user' ? $row->email : number_format($row->price, 2),
                    'deleted' => $row->getRawOriginal('deleted_at'),
                    'deadline' => RecycleBin::deadline($row->deleted_at, $grace),
                ]);
            }
        }
        return $entries->sortBy('deleted');
    }

    public function toggleAll(): void
    {
        $keys = $this->entries()->keys()->all();
        $this->selected = array_diff($keys, $this->selected) ? $keys : [];
    }

    public function requestDeletion(?string $key = null): void
    {
        $this->resetErrorBag();
        $this->deletion = [];
        $keys = $key !== null ? [$key] : $this->selected;
        $entries = $this->entries()->only($keys);
        if ($entries->isEmpty() || $entries->count() !== count($keys)) {
            $this->addError('selection', 'Select entries that are still in the recycle bin.');
            return;
        }
        $this->deletion = $entries->map(fn ($entry) => array_intersect_key(
            $entry, array_flip(['type', 'id', 'name', 'deleted'])
        ))->all();
    }

    public function cancelDeletion(): void
    {
        $this->deletion = [];
    }

    public function deleteForever(): void
    {
        $removed = 0;
        foreach ($this->deletion as $entry) {
            $removed += (int) RecycleBin::remove($entry['type'], $entry['id'], $entry['deleted']);
        }
        $this->selected = array_values(array_diff($this->selected, array_keys($this->deletion)));
        $this->deletion = [];
        session()->flash('success', $removed === 1 ? '1 entry permanently deleted.' : "$removed entries permanently deleted.");
    }

    public function with(): array
    {
        $entries = $this->entries();
        return [
            'entries' => $entries,
            'allSelected' => $entries->isNotEmpty() && ! array_diff($entries->keys()->all(), $this->selected),
            'timezone' => Attendance::todayAtGym()->timezone,
            'currency' => SystemSetting::getValue('currency', 'PHP'),
        ];
    }
};
?>

<div>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Recycle Bin</h1>
        <p class="mt-1 text-sm text-slate-500">Each entry is kept for 30 days from deletion. Restore it before its deadline or delete it permanently now.</p>
    </div>
    @if(session('success'))<p role="status" class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</p>@endif
    @error('selection')<p role="alert" class="mb-4 text-sm text-red-700">{{ $message }}</p>@enderror
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b bg-slate-50 px-5 py-4 text-sm">
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex cursor-pointer items-center gap-3 font-semibold">
                    <input type="checkbox" wire:click="toggleAll" wire:loading.attr="disabled" wire:target="toggleAll,selected"
                           wire:key="select-all-{{ $allSelected ? 'all' : ($selected ? 'some' : 'none') }}"
                           @checked($allSelected) @disabled($entries->isEmpty())
                           @if($selected && ! $allSelected) x-data x-init="$el.indeterminate = true" @endif
                           class="h-4 w-4 accent-blue-700">
                    Select all
                </label>
                <span class="text-slate-500">{{ count($selected) }} of {{ $entries->count() }} selected</span>
            </div>
            <button type="button" wire:click="requestDeletion" @disabled(!$selected) class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 font-semibold text-red-700 hover:bg-red-50 disabled:opacity-50">
                <x-icon name="trash-2" /> Delete selected
            </button>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($entries as $key => $entry)
                @php
                    $deadline = $entry['deadline']->copy()->timezone($timezone);
                    $days = max(0, (int) ceil(now()->diffInSeconds($deadline, false) / 86400));
                    $profile = $entry['type'] === 'user';
                @endphp
                <div wire:key="trash-{{ $key }}" class="flex flex-wrap items-center gap-4 px-5 py-4">
                    <label class="flex min-w-0 flex-[2_1_230px] cursor-pointer items-center gap-3">
                        <input type="checkbox" value="{{ $key }}" wire:model.live="selected" aria-label="Select {{ $entry['name'] }}" class="h-4 w-4 shrink-0 accent-blue-700">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-600">
                            <x-icon :name="$profile ? 'circle-user-round' : 'package'" size="20" />
                        </span>
                        <span class="min-w-0">
                            <span class="block break-words text-sm font-semibold">{{ $entry['name'] }}</span>
                            <span class="block break-words text-xs text-slate-500">{{ $profile ? 'Profile' : 'POS item · '.$currency }} · {{ $entry['detail'] }}</span>
                        </span>
                    </label>
                    <div class="flex-[1_1_200px] text-xs">
                        <p class="font-semibold {{ $days <= 3 ? 'text-red-700' : 'text-slate-700' }}">{{ $days === 1 ? '1 day left' : $days.' days left' }}</p>
                        <p class="mt-1 text-slate-500">Deletes {{ $deadline->format('M j, Y · g:i A') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold">
                        <button type="button" wire:click="{{ $profile ? 'restoreMember' : 'restoreItem' }}({{ $entry['id'] }})" class="rounded-lg border border-slate-200 px-3 py-2.5 text-slate-700 hover:bg-slate-50">
                            <x-icon name="rotate-ccw" class="mr-1" /> Restore
                        </button>
                        <button type="button" wire:click="requestDeletion('{{ $key }}')" class="rounded-lg border border-red-200 px-3 py-2.5 text-red-700 hover:bg-red-50">
                            <x-icon name="trash-2" class="mr-1" /> Delete forever
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-slate-500"><x-icon name="trash-2" size="28" /><p class="mt-3 text-sm">The recycle bin is empty.</p></div>
            @endforelse
        </div>
    </section>

    @if($deletion)
        <dialog wire:ignore.self class="account-dialog" x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelDeletion()" aria-labelledby="delete-title">
            <div class="space-y-4 p-6">
                <div class="grid h-12 w-12 place-items-center rounded-xl bg-red-50 text-red-700"><x-icon name="trash-2" size="23" /></div>
                <h2 id="delete-title" class="text-lg font-bold">Permanently delete {{ count($deletion) }} {{ count($deletion) === 1 ? 'entry' : 'entries' }}?</h2>
                <ul class="max-h-44 space-y-1 overflow-y-auto rounded-lg bg-slate-50 p-3 text-sm font-medium">
                    @foreach($deletion as $entry)
                        <li class="break-words">{{ $entry['name'] }} · {{ $entry['type'] === 'item' ? 'POS item' : 'Profile' }}</li>
                    @endforeach
                </ul>
                <p class="text-sm leading-6 text-slate-600">This cannot be undone. @if(collect($deletion)->contains('type', 'user')) Selected profiles and their related personal data will be removed. Attendance and sales history will be kept. @else Existing sales will be kept. @endif</p>
                <div class="flex gap-3 text-sm font-bold">
                    <button type="button" autofocus wire:click="cancelDeletion" class="flex-1 rounded-lg border px-3 py-3">Cancel</button>
                    <button type="button" wire:click="deleteForever" wire:loading.attr="disabled" class="flex-1 rounded-lg bg-red-700 px-3 py-3 text-white">Delete forever</button>
                </div>
            </div>
        </dialog>
    @endif
</div>
