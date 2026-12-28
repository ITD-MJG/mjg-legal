<?php

namespace App\Livewire\Companies;

use App\Livewire\Concerns\InteractsWithDepartmentManagement;
use App\Livewire\Concerns\PaginatesRows;
use App\Models\Company;
use App\Services\Companies\CompanyQuery;
use App\Support\Toast;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Perusahaan')]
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

    public function mount(): void
    {
        $this->authorizeManagementPage('view-any-companies');
    }

    protected function managementDeniedMessage(): string
    {
        return 'Akses ditolak. Anda tidak memiliki izin untuk mengelola perusahaan.';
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
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, CompanyQuery::SORTABLE_COLUMNS, true)) {
            return;
        }

        [, $resolvedColumn, $resolvedDirection] = app(CompanyQuery::class)->resolveSort($this->sort, $this->dir);

        $this->sort = $column;
        $this->dir = $resolvedColumn === $column && $resolvedDirection === 'asc' ? 'desc' : 'asc';
        $this->resetPage();
    }

    public function delete(string $uuid): void
    {
        if (! $this->authorizeManagementPage('delete-companies')) {
            return;
        }

        $company = Company::where('uuid', $uuid)->firstOrFail();

        if ($company->departments()->exists()) {
            Toast::error("Perusahaan {$company->kode_company} tidak dapat dihapus karena masih memiliki departemen.");
            $this->redirectRoute('companies.index');

            return;
        }

        $code = $company->kode_company;
        $company->delete();

        Toast::success("Perusahaan {$code} berhasil dihapus.");
        $this->redirectRoute('companies.index');
    }

    public function render()
    {
        $data = app(CompanyQuery::class)->index($this->q, $this->filter, $this->sort, $this->dir);

        $paginator = $this->paginateRows($data['companies']);

        return view('livewire.companies.index', [
            'companies' => $paginator->items(),
            'paginator' => $paginator,
            'summary' => $data['summary'],
            'filters' => $data['filters'],
            'sortColumn' => $data['sortColumn'],
            'sortDir' => $data['sortDir'],
        ]);
    }
}
