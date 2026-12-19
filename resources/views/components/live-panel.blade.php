<div>
    {{ $slot }}

    <div wire:loading.flex.delay.shortest style="display:none" class="fixed inset-0 z-100 flex items-center justify-center bg-slate-950/15 backdrop-blur-[1px]">
        <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-2xl">
            <span class="gms-spinner h-5 w-5 rounded-full border-2 border-slate-200 border-t-slate-700"></span>
            <div><p class="text-sm font-bold text-slate-900">Processing</p><p class="text-xs text-slate-500">Please wait...</p></div>
        </div>
    </div>
</div>
