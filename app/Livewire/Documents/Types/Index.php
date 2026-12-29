<?php

namespace App\Livewire\Documents\Types;

use App\Livewire\Concerns\PaginatesRows;
use App\Models\DocumentType;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Jenis Dokumen')]
class Index extends Component
{
    use PaginatesRows;

    private const SYSTEM_CODES = [
        DocumentType::COOPERATION,
        DocumentType::COMPANY,
        DocumentType::PRINCIPAL,
        DocumentType::DRAFTING_REVIEW,
    ];

    public function mount(): void
    {
        $this->authorizeAccess('view-any-document-types');
    }

    public function delete(string $uuid): void
    {
        if (! $this->authorizeAccess('delete-document-types')) {
            return;
        }

        $documentType = DocumentType::where('uuid', $uuid)->firstOrFail();

        if (in_array($documentType->code, self::SYSTEM_CODES, true)) {
            Toast::error("Jenis dokumen sistem {$documentType->code} tidak dapat dihapus.");
            $this->redirectRoute('documents.types.index');

            return;
        }

        if ($documentType->agreements()->exists()) {
            Toast::error("Jenis dokumen {$documentType->code} tidak dapat dihapus karena masih digunakan dokumen.");
            $this->redirectRoute('documents.types.index');

            return;
        }

        $code = $documentType->code;
        $documentType->delete();

        Toast::success("Jenis dokumen {$code} berhasil dihapus.");
        $this->redirectRoute('documents.types.index');
    }

    public function render()
    {
        $documentTypes = DocumentType::query()
            ->withCount('agreements')
            ->orderBy('id')
            ->get()
            ->all();
        $paginator = $this->paginateRows($documentTypes);

        return view('livewire.documents.types.index', [
            'documentTypes' => $paginator->items(),
            'paginator' => $paginator,
            'systemCodes' => self::SYSTEM_CODES,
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
