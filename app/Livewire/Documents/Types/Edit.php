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
#[Title('Ubah jenis dokumen')]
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
        $this->authorizeAccess('edit-document-types');

        $this->documentType = $documentType;
        $this->title = $documentType->title;
        $this->is_active = $documentType->is_active;
    }

    public function save(): void
    {
        if (! $this->authorizeAccess('edit-document-types')) {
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
            Toast::error("Jenis dokumen sistem {$this->documentType->code} tidak dapat dinonaktifkan.");
            $this->redirectRoute('documents.types.edit', ['documentType' => $this->documentType]);

            return;
        }

        if (! $validated['is_active'] && $inUse) {
            Toast::error("Jenis dokumen {$this->documentType->code} tidak dapat dinonaktifkan karena masih digunakan dokumen.");
            $this->redirectRoute('documents.types.edit', ['documentType' => $this->documentType]);

            return;
        }

        $this->documentType->update([
            'title' => $validated['title'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        Toast::success("Jenis dokumen {$this->documentType->code} berhasil diperbarui.");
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

    private function authorizeAccess(string $permission): bool
    {
        if (! Auth::check()) {
            $this->redirectRoute('login');

            return false;
        }

        $user = Auth::user();
        abort_unless($user instanceof User && $user->can($permission), 403);

        return true;
    }
}
