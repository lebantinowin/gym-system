@props(['name', 'size' => '1.15em'])
<svg {{ $attributes->class('lucide') }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" focusable="false">
    <use href="{{ asset('vendor/lucide/icons.svg') }}#{{ $name }}"/>
</svg>
