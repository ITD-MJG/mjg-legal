<?php

namespace App\Http\Controllers;

use App\Http\Requests\Departments\StoreDepartmentResourceRequest;
use App\Http\Requests\Departments\UpdateDepartmentRequest;
use App\Models\Agreement;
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
        if (! in_array($sort, ['code_asc', 'code_desc', 'name_asc', 'name_desc', 'newest'], true)) {
            $sort = 'code_asc';
        }

        $query = Department::query()->withCount('agreements');

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($where) use ($like) {
                $where->where('kode_dept', 'like', $like)
                    ->orWhere('nama_dept', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like);
            });
        }

        if ($filter === 'with_docs') {
            $query->has('agreements');
        } elseif ($filter === 'empty') {
            $query->doesntHave('agreements');
        }

        match ($sort) {
            'code_desc' => $query->orderByDesc('kode_dept'),
            'name_asc' => $query->orderBy('nama_dept'),
            'name_desc' => $query->orderByDesc('nama_dept'),
            'newest' => $query->orderByDesc('created_at')->orderBy('kode_dept'),
            default => $query->orderBy('kode_dept'),
        };

        $departments = $query->get()->map(fn (Department $department) => [
            'id' => $department->id,
            'kode_dept' => $department->kode_dept,
            'nama_dept' => $department->nama_dept,
            'deskripsi' => $department->deskripsi,
            'documents_count' => (int) $department->agreements_count,
            'created_at' => $department->created_at?->format('d M Y') ?? '',
        ]);

        $totalDepartments = Department::count();
        $withDocuments = Department::has('agreements')->count();

        return Inertia::render('Departments/Index', [
            'departments' => $departments,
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
            ],
        ]);
    }

    public function create()
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! Auth::user()->can('manage-departments')) {
            $this->flash('error', 'Access denied. You do not have permission to manage departments.');

            return redirect()->route('agreements.index');
        }

        return Inertia::render('Departments/Create');
    }

    public function store(StoreDepartmentResourceRequest $request)
    {
        $department = Department::create([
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
                'kode_dept' => $department->kode_dept,
                'nama_dept' => $department->nama_dept,
                'deskripsi' => $department->deskripsi ?? '',
            ],
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department)
    {
        $department->update([
            'nama_dept' => $request->validated('nama_dept'),
            'deskripsi' => $request->validated('deskripsi'),
        ]);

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
