<?php

namespace App\Livewire\Companies;

use App\Livewire\Concerns\InteractsWithDepartmentManagement;
use App\Models\Company;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Company')]
class Show extends Component
{
    use InteractsWithDepartmentManagement;

    #[Locked]
    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorizeManagementPage();

        $this->company = $company->loadCount('departments');
    }

    protected function managementDeniedMessage(): string
    {
        return 'Access denied. You do not have permission to manage companies.';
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
