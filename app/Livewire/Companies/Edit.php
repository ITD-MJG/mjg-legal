<?php

namespace App\Livewire\Companies;

use App\Http\Requests\Companies\UpdateCompanyRequest;
use App\Livewire\Concerns\InteractsWithDepartmentManagement;
use App\Livewire\Concerns\ValidatesResourceRequests;
use App\Models\Company;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Ubah perusahaan')]
class Edit extends Component
{
    use InteractsWithDepartmentManagement;
    use ValidatesResourceRequests;

    #[Locked]
    public Company $company;

    public string $nama_company = '';

    public string $deskripsi = '';

    public function mount(Company $company): void
    {
        $this->authorizeManagementPage('edit-companies');

        $this->company = $company;
        $this->nama_company = (string) ($company->nama_company ?? '');
        $this->deskripsi = (string) ($company->deskripsi ?? '');
    }

    protected function managementDeniedMessage(): string
    {
        return 'Akses ditolak. Anda tidak memiliki izin untuk mengelola perusahaan.';
    }

    public function save(): void
    {
        $user = $this->currentManagementUser();
        if (! $user) {
            abort(403);
        }

        try {
            $validated = $this->validateResourceRequest(UpdateCompanyRequest::class, [
                'nama_company' => $this->nama_company,
                'deskripsi' => $this->deskripsi,
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        $this->company->update([
            'nama_company' => $validated['nama_company'],
            'deskripsi' => $validated['deskripsi'],
        ]);

        Toast::success("Perusahaan {$this->company->kode_company} berhasil diperbarui.");
        $this->redirectRoute('companies.index');
    }

    public function render()
    {
        return view('livewire.companies.edit');
    }
}
