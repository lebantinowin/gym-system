<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('access-admin', static fn (User $user): bool => $user->isAdmin());
        Livewire::addPersistentMiddleware([EnsureAccountIsActive::class]);
    }
}
