<?php

namespace App\Http\Controllers;

use App\Http\Requests\Companies\StoreCompanyRequest;
use App\Http\Requests\Companies\UpdateCompanyRequest;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if (! $user->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage companies.');

            return redirect()->route('agreements.index');
        }

        $q = trim((string) $request->query('q', ''));
        $filter = strtolower(trim((string) $request->query('filter', 'all')));
        if (! in_array($filter, ['all', 'with_departments', 'empty'], true)) {
            $filter = 'all';
        }
        $sort = trim((string) $request->query('sort', 'code_asc'));
        $direction = strtolower(trim((string) $request->query('dir', 'asc')));
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        $legacySorts = [
            'code_asc' => ['kode_company', 'asc'],
            'code_desc' => ['kode_company', 'desc'],
            'name_asc' => ['nama_company', 'asc'],
            'name_desc' => ['nama_company', 'desc'],
            'newest' => ['created_at', 'desc'],
        ];
        $allowedSorts = ['kode_company', 'nama_company', 'deskripsi', 'departments_count', 'created_at'];

        if (isset($legacySorts[$sort])) {
            [$sortColumn, $direction] = $legacySorts[$sort];
        } elseif (in_array($sort, $allowedSorts, true)) {
            $sortColumn = $sort;
        } else {
            $sort = 'code_asc';
            $sortColumn = 'kode_company';
            $direction = 'asc';
        }

        $query = Company::query()->withCount('departments');

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($where) use ($like) {
                $where->where('kode_company', 'like', $like)
                    ->orWhere('nama_company', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like);
            });
        }

        if ($filter === 'with_departments') {
            $query->has('departments');
        } elseif ($filter === 'empty') {
            $query->doesntHave('departments');
        }

        $query->orderBy($sortColumn, $direction)->orderBy('kode_company');

        $companies = $query->get()->map(fn (Company $company) => [
            'id' => $company->id,
            'uuid' => $company->uuid,
            'kode_company' => $company->kode_company,
            'nama_company' => $company->nama_company,
            'deskripsi' => $company->deskripsi,
            'departments_count' => (int) $company->departments_count,
            'created_at' => $company->created_at?->format('d M Y') ?? '',
        ]);

        $totalCompanies = Company::count();
        $withDepartments = Company::has('departments')->count();

        return Inertia::render('Companies/Index', [
            'companies' => $companies,
            'summary' => [
                'total_companies' => $totalCompanies,
                'with_departments' => $withDepartments,
                'empty_companies' => max(0, $totalCompanies - $withDepartments),
                'total_departments' => Department::count(),
            ],
            'filters' => [
                'q' => $q,
                'filter' => $filter,
                'sort' => $sort,
                'dir' => $direction,
            ],
        ]);
    }

    public function create()
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage companies.');

            return redirect()->route('agreements.index');
        }

        return Inertia::render('Companies/Create');
    }

    public function store(StoreCompanyRequest $request)
    {
        $company = Company::create([
            'kode_company' => $request->validated('kode_company'),
            'nama_company' => $request->validated('nama_company'),
            'deskripsi' => $request->validated('deskripsi'),
            'created_at' => now(),
        ]);

        $this->flash('success', 'Company <strong>'.e($company->kode_company).'</strong> created successfully.');

        return redirect()->route('companies.index');
    }

    public function show(Company $company)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage companies.');

            return redirect()->route('agreements.index');
        }

        $departments = $company->departments()
            ->withCount('agreements')
            ->orderBy('kode_dept')
            ->get()
            ->map(fn (Department $department) => [
                'id' => $department->id,
                'uuid' => $department->uuid,
                'kode_dept' => $department->kode_dept,
                'nama_dept' => $department->nama_dept,
                'deskripsi' => $department->deskripsi,
                'documents_count' => (int) $department->agreements_count,
                'created_at' => $department->created_at?->format('d M Y') ?? '',
            ]);

        return Inertia::render('Companies/Show', [
            'company' => [
                'id' => $company->id,
                'uuid' => $company->uuid,
                'kode_company' => $company->kode_company,
                'nama_company' => $company->nama_company,
                'deskripsi' => $company->deskripsi ?? '',
                'created_at' => $company->created_at?->format('d M Y') ?? '',
                'departments_count' => $company->departments()->count(),
            ],
            'departments' => $departments,
        ]);
    }

    public function edit(Company $company)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage companies.');

            return redirect()->route('agreements.index');
        }

        return Inertia::render('Companies/Edit', [
            'company' => [
                'id' => $company->id,
                'uuid' => $company->uuid,
                'kode_company' => $company->kode_company,
                'nama_company' => $company->nama_company,
                'deskripsi' => $company->deskripsi ?? '',
            ],
        ]);
    }

    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $company->update([
            'nama_company' => $request->validated('nama_company'),
            'deskripsi' => $request->validated('deskripsi'),
        ]);

        $this->flash('success', 'Company <strong>'.e($company->kode_company).'</strong> updated successfully.');

        return redirect()->route('companies.index');
    }

    public function destroy(Company $company)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage companies.');

            return redirect()->route('agreements.index');
        }

        if ($company->departments()->exists()) {
            $this->flash('error', 'Cannot delete company <strong>'.e($company->kode_company).'</strong> while departments are assigned to it.');

            return redirect()->route('companies.index');
        }

        $code = $company->kode_company;
        $company->delete();
        $this->flash('success', 'Company <strong>'.e($code).'</strong> deleted successfully.');

        return redirect()->route('companies.index');
    }

    private function flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', [
            'type' => $type,
            'message' => $message,
        ]);
    }
}
