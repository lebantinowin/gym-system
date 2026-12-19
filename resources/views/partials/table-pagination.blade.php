<div class="table-footer">
    <div class="table-count">
        <label class="table-size">
            Rows per page
            <span class="table-input">
                <select wire:model.live.number="perPage" aria-label="Rows per page">
                    @foreach($this->pageSizes() as $size)
                        <option value="{{ $size }}" @selected($paginator->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" />
            </span>
        </label>
        <span aria-live="polite" aria-atomic="true">
            <strong>{{ number_format($paginator->firstItem() ?? 0) }}–{{ number_format($paginator->lastItem() ?? 0) }}</strong>
            of {{ number_format($paginator->total()) }}
        </span>
    </div>
    <nav class="table-pages" aria-label="Table pages" x-data
         x-on:click="if ($event.target.closest('button:enabled')) $el.closest('section').scrollIntoView({block:'start'})">
        <button type="button" wire:click="previousPage" aria-label="Previous page" title="Previous page" @disabled($paginator->onFirstPage())>
            <x-icon name="chevron-left" />
        </button>
        <span class="page-summary">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @foreach($elements as $element)
            @if(is_string($element))
                <span aria-hidden="true" class="page-gap">…</span>
            @else
                @foreach($element as $number => $url)
                    <button type="button" class="page-number" aria-label="Page {{ $number }}" wire:key="page-{{ $number }}"
                            @if($number === $paginator->currentPage()) aria-current="page" disabled
                            @else wire:click="gotoPage({{ $number }})" @endif>{{ $number }}</button>
                @endforeach
            @endif
        @endforeach
        <button type="button" wire:click="nextPage" aria-label="Next page" title="Next page" @disabled(! $paginator->hasMorePages())>
            <x-icon name="chevron-right" />
        </button>
    </nav>
</div>
