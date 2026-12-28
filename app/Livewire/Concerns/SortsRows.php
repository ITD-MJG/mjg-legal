<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Url;

/** Header sorting for array-backed tables; use together with PaginatesRows. */
trait SortsRows
{
    #[Url(as: 'sort', except: 'name')]
    public string $sort = 'name';

    #[Url(as: 'dir', except: 'asc')]
    public string $dir = 'asc';

    /** @return array<string, callable(array): (string|int)> Sort key per column; 'name' is required. */
    abstract protected function sortableColumns(): array;

    public function sortBy(string $column): void
    {
        if (! isset($this->sortableColumns()[$column])) {
            return;
        }

        $this->dir = $this->sort === $column && $this->dir === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->resetPage();
    }

    protected function sortRows(array $rows): array
    {
        $columns = $this->sortableColumns();
        if (! isset($columns[$this->sort])) {
            $this->sort = 'name';
        }
        if ($this->dir !== 'desc') {
            $this->dir = 'asc';
        }

        return collect($rows)
            ->sortBy($columns[$this->sort], SORT_NATURAL | SORT_FLAG_CASE, $this->dir === 'desc')
            ->values()
            ->all();
    }
}
