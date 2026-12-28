<?php

namespace App\Livewire\Companies;

use App\Livewire\Concerns\InteractsWithDepartmentManagement;
use App\Models\Company;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Perusahaan')]
class Show extends Component
{
    use InteractsWithDepartmentManagement;

    #[Locked]
    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorizeManagementPage('view-companies');

        $this->company = $company->loadCount('departments');
    }

    protected function managementDeniedMessage(): string
    {
        return 'Akses ditolak. Anda tidak memiliki izin untuk mengelola perusahaan.';
    }

    public function render()
    {
        $departments = $this->company->departments()
            ->withCount('agreements')
            ->orderBy('kode_dept')
            ->get();

        return view('livewire.companies.show', [
            'departments' => $departments,
        ]);
    }
}
