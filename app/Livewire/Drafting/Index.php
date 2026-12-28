<?php

namespace App\Livewire\Drafting;

use App\Livewire\Concerns\InteractsWithDocumentListing;
use App\Models\Agreement;
use App\Models\DocumentType;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Log Drafting / Review')]
class Index extends Component
{
    use InteractsWithDocumentListing;

    public function mount(): void
    {
        $this->mountListing();
    }

    protected function canViewListing(): bool
    {
        return (bool) Auth::user()?->can('viewAnyDrafting', Agreement::class);
    }

    protected function listingScope(): array
    {
        return ['doc_type' => DocumentType::DRAFTING_REVIEW, 'status' => 'all', 'date_field' => '', 'date_from' => '', 'date_to' => ''];
    }

    protected function listingRouteName(): string
    {
        return 'drafting.index';
    }

    protected function isDocumentsResource(): bool
    {
        return true;
    }

    protected function listingView(): string
    {
        return 'livewire.drafting.index';
    }
}
