<?php

namespace App\Livewire\Documents;

use App\Livewire\Concerns\InteractsWithDocumentListing;
use App\Models\DocumentType;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dokumen')]
class Index extends Component
{
    use InteractsWithDocumentListing {
        availableDocumentTypes as private listingDocumentTypes;
    }

    public function mount(): void
    {
        $this->mountListing();

        // Old links to the drafting filter now have their own page.
        if ($this->doc_type === DocumentType::DRAFTING_REVIEW) {
            $this->redirectRoute('drafting.index');
        }
    }

    protected function listingScope(): array
    {
        return ['exclude_drafting' => 1];
    }

    protected function availableDocumentTypes(User $user): array
    {
        return array_values(array_filter(
            $this->listingDocumentTypes($user),
            fn (array $type): bool => $type['code'] !== DocumentType::DRAFTING_REVIEW
        ));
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
