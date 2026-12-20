<?php

namespace App\Livewire\Documents;

use App\Livewire\Concerns\InteractsWithDocumentListing;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Documents')]
class Index extends Component
{
    use InteractsWithDocumentListing;

    public function mount(): void
    {
        $this->mountListing();
    }

    protected function isDocumentsResource(): bool
    {
        return true;
    }

    protected function listingView(): string
    {
        return 'livewire.documents.index';
    }
}
