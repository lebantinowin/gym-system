@props(['label', 'field', 'icon'])
<label {{ $attributes->class('table-field') }}>
    <span>{{ $label }}</span>
    <span class="table-input">
        <x-icon :name="$icon" />
        <select wire:model.live="{{ $field }}" aria-label="{{ $label }}">{{ $slot }}</select>
        <x-icon name="chevron-down" />
    </span>
</label>
