<?php

namespace App\Livewire\Concerns;

use App\Support\PerPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait PaginatesRows
{
    use WithPagination;

    #[Url(as: 'perPage', except: PerPage::DEFAULT)]
    public int $perPage = PerPage::DEFAULT;

    public function updatedPerPage(): void
    {
        $this->perPage = PerPage::normalize($this->perPage);
        $this->resetPage();
    }

    protected function paginateRows(array $rows): LengthAwarePaginator
    {
        $this->perPage = PerPage::normalize($this->perPage);
        $total = count($rows);
        $size = PerPage::size($this->perPage, $total);

        // Stay on a real page when the list shrinks.
        $lastPage = max(1, (int) ceil($total / $size));
        if ($this->getPage() > $lastPage) {
            $this->setPage($lastPage);
        }

        $page = $this->getPage();
        $items = $this->perPage === PerPage::ALL
            ? $rows
            : array_slice($rows, ($page - 1) * $size, $size);

        return new LengthAwarePaginator($items, $total, $size, $page);
    }
}
