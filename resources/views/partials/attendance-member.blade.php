<div class="flex min-w-0 items-center gap-3">
    @if($person->profile_picture && $person->profile_picture !== 'default.png')
        <img src="{{ asset('storage/'.$person->profile_picture) }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
    @else
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-sm font-bold">{{ mb_strtoupper(mb_substr($person->name, 0, 1)) }}</span>
    @endif
    <div class="min-w-0">
        <p class="truncate text-sm font-semibold text-slate-900">{{ $person->name }}</p>
        <p class="truncate text-xs text-slate-500">{{ $person->email }}</p>
    </div>
</div>
