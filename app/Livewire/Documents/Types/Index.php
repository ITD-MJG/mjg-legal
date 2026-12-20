<?php

namespace App\Livewire\Documents\Types;

use App\Models\DocumentType;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Document Types')]
class Index extends Component
{
    private const SYSTEM_CODES = [
        DocumentType::COOPERATION,
        DocumentType::COMPANY,
        DocumentType::PRINCIPAL,
        DocumentType::DRAFTING_REVIEW,
    ];

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    public function delete(string $uuid): void
    {
        if (! $this->authorizeAccess()) {
            return;
        }

        $documentType = DocumentType::where('uuid', $uuid)->firstOrFail();

        if (in_array($documentType->code, self::SYSTEM_CODES, true)) {
            Toast::error("System document type {$documentType->code} cannot be deleted.");
            $this->redirectRoute('documents.types.index');

            return;
        }

        if ($documentType->agreements()->exists()) {
            Toast::error("Cannot delete document type {$documentType->code} while documents are assigned to it.");
            $this->redirectRoute('documents.types.index');

            return;
        }

        $code = $documentType->code;
        $documentType->delete();

        Toast::success("Document type {$code} deleted successfully.");
        $this->redirectRoute('documents.types.index');
    }

    public function render()
    {
        return view('livewire.documents.types.index', [
            'documentTypes' => DocumentType::query()
                ->withCount('agreements')
                ->orderBy('id')
                ->get(),
            'systemCodes' => self::SYSTEM_CODES,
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
