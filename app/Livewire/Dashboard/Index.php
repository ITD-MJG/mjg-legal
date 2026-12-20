<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\InteractsWithDocumentListing;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Agreements Dashboard')]
class Index extends Component
{
    use InteractsWithDocumentListing;

    public function mount(): void
    {
        $this->mountListing();
    }

    protected function isDocumentsResource(): bool
    {
        return false;
    }

    protected function listingView(): string
    {
        return 'livewire.dashboard.index';
    }
}
