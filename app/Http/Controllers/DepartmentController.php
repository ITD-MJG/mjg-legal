<?php

namespace App\Http\Controllers;

use App\Http\Requests\Departments\StoreDepartmentResourceRequest;
use App\Http\Requests\Departments\UpdateDepartmentRequest;
use App\Models\Agreement;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if (! $user->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage departments.');

            return redirect()->route('agreements.index');
        }

        $q = trim((string) $request->query('q', ''));
        $filter = strtolower(trim((string) $request->query('filter', 'all')));
        if (! in_array($filter, ['all', 'with_docs', 'empty'], true)) {
            $filter = 'all';
        }
        $sort = trim((string) $request->query('sort', 'code_asc'));
        $direction = strtolower(trim((string) $request->query('dir', 'asc')));
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        $legacySorts = [
            'code_asc' => ['kode_dept', 'asc'],
            'code_desc' => ['kode_dept', 'desc'],
            'name_asc' => ['nama_dept', 'asc'],
            'name_desc' => ['nama_dept', 'desc'],
            'newest' => ['created_at', 'desc'],
        ];
        $allowedSorts = ['kode_dept', 'nama_dept', 'company', 'deskripsi', 'agreements_count', 'created_at'];

        if (isset($legacySorts[$sort])) {
            [$sortColumn, $direction] = $legacySorts[$sort];
        } elseif (in_array($sort, $allowedSorts, true)) {
            $sortColumn = $sort;
        } else {
            $sort = 'code_asc';
            $sortColumn = 'kode_dept';
            $direction = 'asc';
        }
        $companyId = trim((string) $request->query('company_id', ''));

        $query = Department::query()->with('company')->withCount('agreements');

        if ($companyId !== '' && ctype_digit($companyId)) {
            $query->where('company_id', (int) $companyId);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($where) use ($like) {
                $where->where('kode_dept', 'like', $like)
                    ->orWhere('nama_dept', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like)
                    ->orWhereHas('company', fn ($company) => $company
                        ->where('kode_company', 'like', $like)
                        ->orWhere('nama_company', 'like', $like));
            });
        }

        if ($filter === 'with_docs') {
            $query->has('agreements');
        } elseif ($filter === 'empty') {
            $query->doesntHave('agreements');
        }

        if ($sortColumn === 'company') {
            $query->orderBy(
                Company::select('nama_company')
                    ->whereColumn('companies.id', 'departments.company_id')
                    ->limit(1),
                $direction
            );
        } else {
            $query->orderBy($sortColumn, $direction);
        }
        $query->orderBy('kode_dept');

        $departments = $query->get()->map(fn (Department $department) => [
            'id' => $department->id,
            'uuid' => $department->uuid,
            'kode_dept' => $department->kode_dept,
            'nama_dept' => $department->nama_dept,
            'deskripsi' => $department->deskripsi,
            'company_id' => $department->company_id,
            'company' => $department->company ? [
                'id' => $department->company->id,
                'uuid' => $department->company->uuid,
                'kode_company' => $department->company->kode_company,
                'nama_company' => $department->company->nama_company,
            ] : null,
            'documents_count' => (int) $department->agreements_count,
            'created_at' => $department->created_at?->format('d M Y') ?? '',
        ]);

        $totalDepartments = Department::count();
        $withDocuments = Department::has('agreements')->count();
        $companies = Company::query()->orderBy('nama_company')->get(['id', 'uuid', 'kode_company', 'nama_company']);

        return Inertia::render('Departments/Index', [
            'departments' => $departments,
            'companies' => $companies,
            'summary' => [
                'total_departments' => $totalDepartments,
                'with_documents' => $withDocuments,
                'empty_departments' => max(0, $totalDepartments - $withDocuments),
                'total_documents' => Agreement::count(),
            ],
            'filters' => [
                'q' => $q,
                'filter' => $filter,
                'sort' => $sort,
                'dir' => $direction,
                'company_id' => $companyId,
            ],
        ]);
    }

    public function create(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage departments.');

            return redirect()->route('agreements.index');
        }

        $selectedCompanyId = trim((string) $request->query('company_id', ''));

        return Inertia::render('Departments/Create', [
            'companies' => Company::query()->orderBy('nama_company')->get(['id', 'uuid', 'kode_company', 'nama_company']),
            'selected_company_id' => $selectedCompanyId !== '' && ctype_digit($selectedCompanyId) ? (int) $selectedCompanyId : null,
        ]);
    }

    public function store(StoreDepartmentResourceRequest $request)
    {
        $department = Department::create([
            'company_id' => $request->validated('company_id'),
            'kode_dept' => $request->validated('kode_dept'),
            'nama_dept' => $request->validated('nama_dept'),
            'deskripsi' => $request->validated('deskripsi'),
            'created_at' => now(),
        ]);

        $this->flash('success', 'Department <strong>'.e($department->kode_dept).'</strong> created successfully.');

        return redirect()->route('departments.index');
    }

    public function edit(Department $department)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage departments.');

            return redirect()->route('agreements.index');
        }

        return Inertia::render('Departments/Edit', [
            'department' => [
                'id' => $department->id,
                'uuid' => $department->uuid,
                'kode_dept' => $department->kode_dept,
                'nama_dept' => $department->nama_dept,
                'deskripsi' => $department->deskripsi ?? '',
                'company_id' => $department->company_id,
            ],
            'companies' => Company::query()->orderBy('nama_company')->get(['id', 'uuid', 'kode_company', 'nama_company']),
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department)
    {
        $data = [
            'nama_dept' => $request->validated('nama_dept'),
            'deskripsi' => $request->validated('deskripsi'),
        ];
        if ($request->has('company_id')) {
            $data['company_id'] = $request->validated('company_id');
        }
        $department->update($data);

        $this->flash('success', 'Department <strong>'.e($department->kode_dept).'</strong> updated successfully.');

        return redirect()->route('departments.index');
    }

    public function destroy(Department $department)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage departments.');

            return redirect()->route('agreements.index');
        }

        if ($department->agreements()->exists()) {
            $this->flash('error', 'Cannot delete department <strong>'.e($department->kode_dept).'</strong> while documents are assigned to it.');

            return redirect()->route('departments.index');
        }

        $code = $department->kode_dept;
        $department->delete();
        $this->flash('success', 'Department <strong>'.e($code).'</strong> deleted successfully.');

        return redirect()->route('departments.index');
    }

    private function flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', [
            'type' => $type,
            'message' => $message,
        ]);
    }
}
