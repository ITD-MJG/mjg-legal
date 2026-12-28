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
#[Title('Tambah jenis dokumen')]
class Create extends Component
{
    public string $code = '';

    public string $title = '';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorizeAccess('create-document-types');
    }

    public function updatedCode(string $value): void
    {
        $this->code = strtoupper(trim($value));
    }

    public function save(): void
    {
        if (! $this->authorizeAccess('create-document-types')) {
            return;
        }

        $this->code = strtoupper(trim($this->code));
        $this->title = trim($this->title);

        $validated = $this->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:document_types,code'],
            'title' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        DocumentType::create([
            'code' => $validated['code'],
            'title' => $validated['title'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        Toast::success("Jenis dokumen {$validated['code']} berhasil ditambahkan.");
        $this->redirectRoute('documents.types.index');
    }

    public function render()
    {
        return view('livewire.documents.types.create');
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
