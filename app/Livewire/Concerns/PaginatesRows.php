<?php

namespace App\Livewire\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait PaginatesRows
{
    use WithPagination;

    #[Url(as: 'perPage', except: 15)]
    public int $perPage = 15;

    public function updatedPaginatesRows(string $property): void
    {
        if (in_array($property, ['q', 'filter', 'company_id', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    protected function paginateRows(array $rows): LengthAwarePaginator
    {
        if (! in_array($this->perPage, [15, 25, 50, 100], true)) {
            $this->perPage = 15;
        }

        // Stay on a real page when the list shrinks.
        $lastPage = max(1, (int) ceil(count($rows) / $this->perPage));
        if ($this->getPage() > $lastPage) {
            $this->setPage($lastPage);
        }

        return new LengthAwarePaginator(
            array_slice($rows, ($this->getPage() - 1) * $this->perPage, $this->perPage),
            count($rows),
            $this->perPage,
            $this->getPage()
        );
    }
}
