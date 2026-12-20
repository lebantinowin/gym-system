<?php

use App\Models\SystemSetting;
use App\Livewire\AdminComponent;
use Livewire\WithFileUploads;

new class extends AdminComponent
{
    use WithFileUploads;

    public string $system_name = 'Warzone Gym';
    public string $system_color = '#1d4ed8';
    public string $currency = 'PHP';
    public string $timezone = 'Asia/Manila';
    public string $address = '';
    public string $phone = '';
    public string $email = '';
    public string $receipt_footer = 'Thank you for training with us.';
    public $logo;

    public function mount(): void
    {
        $settings = SystemSetting::allGrouped();
        $this->system_name = $settings['system_name'] ?? 'Warzone Gym';
        $this->system_color = $settings['system_color'] ?? '#1d4ed8';
        $this->currency = $settings['currency'] ?? 'PHP';
        $this->timezone = $settings['timezone'] ?? 'Asia/Manila';
        $this->address = $settings['address'] ?? '';
        $this->phone = $settings['phone'] ?? '';
        $this->email = $settings['email'] ?? '';
        $this->receipt_footer = $settings['receipt_footer'] ?? 'Thank you for training with us.';
    }

    public function save(): mixed
    {
        $this->validate([
            'system_name' => 'required|string|max:100',
            'system_color' => 'required|regex:/^#[0-9A-Fa-f]{6}$/',
            'currency' => 'required|string|max:10',
            'timezone' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'receipt_footer' => 'nullable|string|max:255',
            'logo' => 'nullable|image|max:2048',
        ]);

        $path = null;
        if ($this->logo) {
            $path = $this->logo->store('branding', 'public');
            if (! $path) {
                $this->addError('logo', 'Could not save the logo. The previous logo is still in use.');
                return null;
            }
        }

        foreach ([
            'system_name' => $this->system_name,
            'system_color' => $this->system_color,
            'currency' => $this->currency,
            'timezone' => $this->timezone,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'receipt_footer' => $this->receipt_footer,
        ] as $key => $value) {
            SystemSetting::setValue($key, $value);
        }

        if ($path) {
            SystemSetting::setValue('system_logo', $path);
        }

        session()->flash('success', 'System settings saved successfully.');

        return redirect()->route('admin.settings');
    }
};
?>

<x-live-panel>
    <div>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Site Administration</h1>
            <p class="mt-1 text-sm text-slate-500">Configure branding, business details, and POS defaults.</p>
        </div>

        @if(session('success'))
            <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
        @endif

        <form wire:submit="save" class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2">
                <h2 class="mb-5 text-lg font-bold">Brand and system</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div><label class="mb-2 block text-sm font-semibold">System name</label><input wire:model="system_name" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
                    <div><label class="mb-2 block text-sm font-semibold">System color</label><div class="flex gap-2"><input type="color" wire:model="system_color" class="h-11 w-14 rounded border border-slate-300 p-1"><input wire:model="system_color" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5"></div></div>
                    <div><label class="mb-2 block text-sm font-semibold">Currency</label><select wire:model="currency" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"><option>PHP</option><option>USD</option><option>EUR</option><option>JPY</option></select></div>
                    <div><label class="mb-2 block text-sm font-semibold">Timezone</label><select wire:model="timezone" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"><option>Asia/Manila</option><option>UTC</option><option>America/New_York</option><option>Europe/London</option></select></div>
                    <div class="sm:col-span-2">
                        <label for="system-logo" class="mb-2 block text-sm font-semibold">System logo</label>
                        <input id="system-logo" type="file" wire:model="logo" accept="image/*" aria-describedby="logo-hint"
                               class="block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:font-semibold">
                        <p id="logo-hint" class="mt-2 text-xs text-slate-500">Used in the sidebar, browser tab, sign-in page, member IDs and receipts. A square image works best. Maximum 2 MB.</p>
                        @error('logo')<p role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="mb-5 text-lg font-bold">Business information</h2>
                <div class="space-y-4">
                    <div><label class="mb-2 block text-sm font-semibold">Address</label><textarea wire:model="address" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></textarea></div>
                    <div><label class="mb-2 block text-sm font-semibold">Phone</label><input wire:model="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
                    <div><label class="mb-2 block text-sm font-semibold">Email</label><input type="email" wire:model="email" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
                    <div><label class="mb-2 block text-sm font-semibold">Receipt footer</label><textarea wire:model="receipt_footer" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></textarea></div>
                </div>
            </section>

            <div class="lg:col-span-3 flex justify-end">
                <button type="submit" wire:loading.attr="disabled" wire:target="save,logo" class="flex min-w-32 items-center justify-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800 disabled:cursor-wait disabled:opacity-70">
                    <span wire:loading.remove wire:target="save">Save settings</span>
                    <span wire:loading wire:target="save" class="flex items-center gap-2"><span class="gms-spinner h-4 w-4 rounded-full border-2 border-white/30 border-t-white"></span>Saving...</span>
                </button>
            </div>
        </form>
    </div>
</x-live-panel>
