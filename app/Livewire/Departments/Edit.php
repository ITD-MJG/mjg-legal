<?php

namespace App\Livewire\Departments;

use App\Http\Requests\Departments\UpdateDepartmentRequest;
use App\Livewire\Concerns\InteractsWithDepartmentManagement;
use App\Livewire\Concerns\ValidatesResourceRequests;
use App\Models\Department;
use App\Services\Departments\DepartmentQuery;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Ubah departemen')]
class Edit extends Component
{
    use InteractsWithDepartmentManagement;
    use ValidatesResourceRequests;

    #[Locked]
    public Department $department;

    public string $company_id = '';

    public string $nama_dept = '';

    public string $deskripsi = '';

    public function mount(Department $department): void
    {
        $this->authorizeManagementPage('edit-departments');

        $this->department = $department;
        $this->company_id = $department->company_id ? (string) $department->company_id : '';
        $this->nama_dept = (string) ($department->nama_dept ?? '');
        $this->deskripsi = (string) ($department->deskripsi ?? '');
    }

    protected function managementDeniedMessage(): string
    {
        return 'Akses ditolak. Anda tidak memiliki izin untuk mengelola departemen.';
    }

    public function save(): void
    {
        $user = $this->currentManagementUser();
        if (! $user) {
            abort(403);
        }

        $companyId = trim($this->company_id);

        try {
            $validated = $this->validateResourceRequest(UpdateDepartmentRequest::class, [
                'company_id' => $companyId === '' ? null : $companyId,
                'nama_dept' => $this->nama_dept,
                'deskripsi' => $this->deskripsi,
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        $this->department->update([
            'company_id' => $validated['company_id'] !== null ? (int) $validated['company_id'] : null,
            'nama_dept' => $validated['nama_dept'],
            'deskripsi' => $validated['deskripsi'],
        ]);

        Toast::success("Departemen {$this->department->kode_dept} berhasil diperbarui.");
        $this->redirectRoute('departments.index');
    }

    public function render()
    {
        return view('livewire.departments.edit', [
            'companies' => app(DepartmentQuery::class)->companyOptions(),
        ]);
    }
}
