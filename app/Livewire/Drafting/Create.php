<?php

namespace App\Livewire\Drafting;

use App\Livewire\Documents\Create as CreateDocument;
use Livewire\Attributes\Title;

/** The "Tambah Dokumen" flow with the type fixed to drafting / review. */
#[Title('Tambah Log Drafting / Review')]
class Create extends CreateDocument
{
    protected function isDraftingPage(): bool
    {
        return true;
    }
}
