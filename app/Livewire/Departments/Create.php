<?php

namespace App\Livewire\Departments;

use App\Http\Requests\Departments\StoreDepartmentResourceRequest;
use App\Livewire\Concerns\InteractsWithDepartmentManagement;
use App\Livewire\Concerns\ValidatesResourceRequests;
use App\Models\Department;
use App\Services\Departments\DepartmentQuery;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Tambah departemen')]
class Create extends Component
{
    use InteractsWithDepartmentManagement;
    use ValidatesResourceRequests;

    public string $company_id = '';

    public string $kode_dept = '';

    public string $nama_dept = '';

    public string $deskripsi = '';

    public function mount(): void
    {
        if (! $this->authorizeManagementPage('create-departments')) {
            return;
        }

        $selectedCompanyId = trim((string) request()->query('company_id', ''));
        $this->company_id = $selectedCompanyId !== '' && ctype_digit($selectedCompanyId) ? $selectedCompanyId : '';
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
            $validated = $this->validateResourceRequest(StoreDepartmentResourceRequest::class, [
                'company_id' => $companyId === '' ? null : $companyId,
                'kode_dept' => $this->kode_dept,
                'nama_dept' => $this->nama_dept,
                'deskripsi' => $this->deskripsi,
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        $department = Department::create([
            'company_id' => $validated['company_id'] !== null ? (int) $validated['company_id'] : null,
            'kode_dept' => $validated['kode_dept'],
            'nama_dept' => $validated['nama_dept'],
            'deskripsi' => $validated['deskripsi'],
            'created_at' => now(),
        ]);

        Toast::success("Departemen {$department->kode_dept} berhasil ditambahkan.");
        $this->redirectRoute('departments.index');
    }

    public function render()
    {
        return view('livewire.departments.create', [
            'companies' => app(DepartmentQuery::class)->companyOptions(),
        ]);
    }
}
