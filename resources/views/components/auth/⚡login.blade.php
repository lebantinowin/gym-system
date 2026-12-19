<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;
    public string $credentialError = '';

    public function updatedEmail(): void
    {
        $this->credentialError = '';
        $this->resetErrorBag('email');
    }

    public function updatedPassword(): void
    {
        $this->credentialError = '';
        $this->resetErrorBag('password');
    }

    public function login(): mixed
    {
        $credentials = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email address is required.',
            'email.email' => 'Enter a valid email address.',
            'password.required' => 'Password is required.',
        ]);

        $this->credentialError = '';

        if (! Auth::attempt($credentials + ['role' => 'admin'], $this->remember)) {
            $this->credentialError = 'The email or password is incorrect.';
            $this->addError('email', 'Invalid credentials');
            $this->addError('password', 'Invalid credentials');
            return null;
        }

        session()->regenerate();
        session()->put('show_welcome', true);
        Auth::user()->forceFill(['last_login' => now()])->saveQuietly();

        return redirect()->route('dashboard');
    }
};
?>

@php
    $settings = [];
    try { $settings = \App\Models\SystemSetting::allGrouped(); } catch (Throwable $e) {}
    $systemName = $settings['system_name'] ?? 'Gym Management System';
    $systemColor = $settings['system_color'] ?? '#1d4ed8';
    $systemLogo = $settings['system_logo'] ?? '';
@endphp

<div>
    <div class="grid min-h-screen lg:grid-cols-[1fr_480px]">
        <section class="hidden flex-col justify-between p-12 text-white lg:flex" style="background-color: {{ $systemColor }}">
            <div class="flex items-center gap-3">
                @if($systemLogo)<img src="{{ asset('storage/'.$systemLogo) }}" class="h-11 w-11 rounded-lg object-contain" alt="Logo">
                @else<div class="flex h-11 w-11 items-center justify-center rounded-lg bg-white shadow-sm ring-1 ring-slate-200"><x-icon name="dumbbell" style="color:{{ $systemColor }}" /></div>@endif
                <div><p class="font-bold">{{ $systemName }}</p><p class="text-xs text-slate-400">GMS · POS · CRM</p></div>
            </div>
            <div class="max-w-xl">
                <p class="mb-4 text-sm font-semibold uppercase tracking-[0.2em] text-slate-400">Operations platform</p>
                <h1 class="text-4xl font-bold leading-tight">Manage members, attendance, and sales.</h1>
                <p class="mt-5 max-w-lg text-base leading-7 text-slate-300">A focused workspace for gym administration and day-to-day operations.</p>
            </div>
            <p class="text-xs text-slate-500">&copy; {{ date('Y') }} {{ $systemName }}</p>
        </section>

        <section class="flex items-center justify-center bg-white px-6 py-12">
            <div class="w-full max-w-sm">
                <div class="mb-8">
                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-lg bg-white shadow-sm ring-1 ring-slate-200 lg:hidden"><x-icon name="dumbbell" style="color:{{ $systemColor }}" /></div>
                    <h2 class="text-2xl font-bold text-slate-900">Admin sign in</h2>
                    <p class="mt-2 text-sm text-slate-500">Enter your administrator account details to continue.</p>
                </div>

                <form id="loginForm" wire:submit="login" class="space-y-5" aria-describedby="loginError">
                    @if($credentialError)
                        <div id="loginError" role="alert" class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            <x-icon name="circle-alert" class="mt-0.5" />
                            <span class="font-semibold">{{ $credentialError }}</span>
                        </div>
                    @endif
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                        <div class="relative">
                            <input type="email" wire:model="email" autocomplete="email" class="w-full rounded-lg border px-3.5 py-3 pr-10 text-sm outline-none focus:ring-2 {{ $errors->has('email') ? 'border-red-400 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-slate-500 focus:ring-slate-100' }}" placeholder="name@company.com">
                            @error('email')<x-icon name="circle-alert" class="absolute right-3 top-1/2 -translate-y-1/2 text-red-500" />@enderror
                        </div>
                        @error('email') <p class="mt-2 flex items-center gap-2 text-sm font-medium text-red-600"><x-icon name="circle-alert" />{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                        <div class="relative" x-data="{ showPassword: false }">
                            <input id="loginPassword" :type="showPassword ? 'text' : 'password'" wire:model="password" autocomplete="current-password" class="w-full rounded-lg border px-3.5 py-3 pr-11 text-sm outline-none focus:ring-2 {{ $errors->has('password') ? 'border-red-400 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-slate-500 focus:ring-slate-100' }}" placeholder="Enter password">
                            @error('password')<x-icon name="circle-alert" class="absolute right-11 top-1/2 -translate-y-1/2 text-red-500" />@enderror
                            <button type="button" @click="showPassword = !showPassword" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700" :aria-label="showPassword ? 'Hide password' : 'Show password'" :title="showPassword ? 'Hide password' : 'Show password'">
                                <x-icon name="eye" x-show="!showPassword" /><x-icon name="eye-off" x-show="showPassword" style="display:none" />
                            </button>
                        </div>
                        @error('password') <p class="mt-2 flex items-center gap-2 text-sm font-medium text-red-600"><x-icon name="circle-alert" />{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="remember" class="rounded border-slate-300"> Keep me signed in</label>
                    <button id="signInButton" type="submit" wire:loading.attr="disabled" wire:target="login" class="w-full rounded-lg px-4 py-3 text-sm font-bold text-white disabled:cursor-wait disabled:opacity-75" style="background:{{ $systemColor }}">
                        <span id="signInIdle" wire:loading.remove wire:target="login" class="inline-flex items-center justify-center gap-2">Sign in</span>
                        <span id="signInLoading" wire:loading.flex wire:target="login" class="items-center justify-center gap-2" aria-live="polite"><x-icon name="loader-circle" class="animate-spin text-sm" /><span>Signing in...</span></span>
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-slate-400">Authorized personnel only</p>
            </div>
        </section>
    </div>
</div>
