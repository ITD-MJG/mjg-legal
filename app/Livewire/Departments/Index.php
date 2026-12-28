<?php

namespace App\Livewire\Departments;

use App\Livewire\Concerns\InteractsWithDepartmentManagement;
use App\Livewire\Concerns\PaginatesRows;
use App\Models\Department;
use App\Services\Departments\DepartmentQuery;
use App\Support\Toast;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Departemen')]
class Index extends Component
{
    use InteractsWithDepartmentManagement;
    use PaginatesRows;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'filter', except: 'all')]
    public string $filter = 'all';

    #[Url(as: 'sort', except: 'code_asc')]
    public string $sort = 'code_asc';

    #[Url(as: 'dir', except: 'asc')]
    public string $dir = 'asc';

    #[Url(as: 'company_id', except: '')]
    public string $company_id = '';

    public function mount(): void
    {
        $this->authorizeManagementPage('view-any-departments');
    }

    protected function managementDeniedMessage(): string
    {
        return 'Akses ditolak. Anda tidak memiliki izin untuk mengelola departemen.';
    }

    public function applyFilters(): void
    {
        $this->q = trim($this->q);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->q = '';
        $this->filter = 'all';
        $this->sort = 'code_asc';
        $this->dir = 'asc';
        $this->resetPage();
        $this->company_id = '';
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, DepartmentQuery::SORTABLE_COLUMNS, true)) {
            return;
        }

        [, $resolvedColumn, $resolvedDirection] = app(DepartmentQuery::class)->resolveSort($this->sort, $this->dir);

        $this->sort = $column;
        $this->dir = $resolvedColumn === $column && $resolvedDirection === 'asc' ? 'desc' : 'asc';
        $this->resetPage();
    }

    public function delete(string $uuid): void
    {
        if (! $this->authorizeManagementPage('delete-departments')) {
            return;
        }

        $department = Department::where('uuid', $uuid)->firstOrFail();

        if ($department->agreements()->exists()) {
            Toast::error("Departemen {$department->kode_dept} tidak dapat dihapus karena masih memiliki dokumen.");
            $this->redirectRoute('departments.index');

            return;
        }

        $code = $department->kode_dept;
        $department->delete();

        Toast::success("Departemen {$code} berhasil dihapus.");
        $this->redirectRoute('departments.index');
    }

    public function render()
    {
        $data = app(DepartmentQuery::class)->index(
            $this->q,
            $this->filter,
            $this->sort,
            $this->dir,
            $this->company_id
        );

        $paginator = $this->paginateRows($data['departments']);

        return view('livewire.departments.index', [
            'departments' => $paginator->items(),
            'paginator' => $paginator,
            'companies' => $data['companies'],
            'summary' => $data['summary'],
            'filters' => $data['filters'],
            'sortColumn' => $data['sortColumn'],
            'sortDir' => $data['sortDir'],
        ]);
    }
}
