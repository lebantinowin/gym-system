@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        <button type="button" class="secondary" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage())>Previous</button>
        <button type="button" class="secondary" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages())>Next</button>
    </nav>
@endif
