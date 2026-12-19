<?php

namespace App\Livewire;

use Livewire\Component;

abstract class AdminComponent extends Component
{
    // Livewire boots the component on initial and subsequent requests.
    final public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }
}
