<?php

namespace App\Livewire\Documents\Types;

use App\Models\DocumentType;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Edit Document Type')]
class Edit extends Component
{
    private const SYSTEM_CODES = [
        DocumentType::COOPERATION,
        DocumentType::COMPANY,
        DocumentType::PRINCIPAL,
        DocumentType::DRAFTING_REVIEW,
    ];

    #[Locked]
    public DocumentType $documentType;

    public string $title = '';

    public bool $is_active = true;

    public function mount(DocumentType $documentType): void
    {
        $this->authorizeAccess();

        $this->documentType = $documentType;
        $this->title = $documentType->title;
        $this->is_active = $documentType->is_active;
    }

    public function save(): void
    {
        if (! $this->authorizeAccess()) {
            return;
        }

        $this->title = trim($this->title);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $isSystem = in_array($this->documentType->code, self::SYSTEM_CODES, true);
        $inUse = $this->documentType->agreements()->exists();

        if (! $validated['is_active'] && $isSystem) {
            Toast::error("System document type {$this->documentType->code} cannot be deactivated.");
            $this->redirectRoute('documents.types.edit', ['documentType' => $this->documentType]);

            return;
        }

        if (! $validated['is_active'] && $inUse) {
            Toast::error("Cannot deactivate document type {$this->documentType->code} while documents are assigned to it.");
            $this->redirectRoute('documents.types.edit', ['documentType' => $this->documentType]);

            return;
        }

        $this->documentType->update([
            'title' => $validated['title'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        Toast::success("Document type {$this->documentType->code} updated successfully.");
        $this->redirectRoute('documents.types.index');
    }

    public function render()
    {
        return view('livewire.documents.types.edit', [
            'documentType' => $this->documentType,
            'isSystem' => in_array($this->documentType->code, self::SYSTEM_CODES, true),
            'inUse' => $this->documentType->agreements()->exists(),
        ]);
    }

    private function authorizeAccess(): bool
    {
        if (! Auth::check()) {
            $this->redirectRoute('login');

            return false;
        }

        $user = Auth::user();
        abort_unless($user instanceof User && $user->can('manage-document-types'), 403);

        return true;
    }
}
