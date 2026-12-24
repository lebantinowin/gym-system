@props(['route', 'icon'])

@php
    $label = trim((string) $slot);
    $current = request()->routeIs($route) || ($route === 'admin.pos' && request()->routeIs('admin.pos.receipt'));
@endphp

<a class="nav-link" href="{{ route($route) }}" aria-label="{{ $label }}" title="{{ $label }}" @if ($current) aria-current="page" @endif>
    <span class="nav-icon" aria-hidden="true">{{ $icon }}</span><span class="nav-label">{{ $slot }}</span>
</a>
