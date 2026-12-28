<?php

namespace App\Livewire\Concerns;

/** Row checkboxes for bulk actions; the selection never outlives the rows on screen. */
trait SelectsRows
{
    /** @var array<int, string> */
    public array $selected = [];

    /** @param  array<int, int|string>  $ids  Selectable ids on the current page. */
    public function toggleSelectAll(array $ids): void
    {
        $ids = array_map('strval', $ids);
        $this->selected = array_diff($ids, $this->selected) === [] ? [] : $ids;
    }

    /** @param  array<int, int|string>  $ids  Selectable ids on the current page. */
    protected function pruneSelection(array $ids): void
    {
        $this->selected = array_values(array_intersect(array_map('strval', $ids), $this->selected));
    }
}
