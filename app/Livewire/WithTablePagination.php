<?php

namespace App\Livewire;

use Livewire\WithPagination;

trait WithTablePagination
{
    use WithPagination;

    public int $perPage = 10;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::pageSizes(), true)) {
            $this->reset('perPage');
        }

        $this->resetPage();
    }

    protected static function pageSizes(): array
    {
        return [5, 10, 25, 50];
    }
}
