<?php

namespace App\Services\Departments;

use App\Models\Agreement;
use App\Models\Company;
use App\Models\Department;

class DepartmentQuery
{
    private const LEGACY_SORTS = [
        'code_asc' => ['kode_dept', 'asc'],
        'code_desc' => ['kode_dept', 'desc'],
        'name_asc' => ['nama_dept', 'asc'],
        'name_desc' => ['nama_dept', 'desc'],
        'newest' => ['created_at', 'desc'],
    ];

    public const SORTABLE_COLUMNS = ['kode_dept', 'nama_dept', 'company', 'deskripsi', 'agreements_count', 'created_at'];

    public function resolveSort(string $sort, string $direction): array
    {
        $sort = trim($sort);
        $direction = strtolower(trim($direction));
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        if (isset(self::LEGACY_SORTS[$sort])) {
            [$sortColumn, $direction] = self::LEGACY_SORTS[$sort];
        } elseif (in_array($sort, self::SORTABLE_COLUMNS, true)) {
            $sortColumn = $sort;
        } else {
            $sort = 'code_asc';
            $sortColumn = 'kode_dept';
            $direction = 'asc';
        }

        return [$sort, $sortColumn, $direction];
    }

    public function index(string $q, string $filter, string $sort, string $direction, string $companyId): array
    {
        $q = trim($q);
        $filter = strtolower(trim($filter));
        if (! in_array($filter, ['all', 'with_docs', 'empty'], true)) {
            $filter = 'all';
        }
        [$sort, $sortColumn, $direction] = $this->resolveSort($sort, $direction);
        $companyId = trim($companyId);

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
        ])->all();

        $totalDepartments = Department::count();
        $withDocuments = Department::has('agreements')->count();

        return [
            'departments' => $departments,
            'companies' => $this->companyOptions(),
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
            'sortColumn' => $sortColumn,
            'sortDir' => $direction,
        ];
    }

    public function companyOptions(): array
    {
        return Company::query()
            ->orderBy('nama_company')
            ->get(['id', 'uuid', 'kode_company', 'nama_company'])
            ->map(fn (Company $company) => [
                'id' => $company->id,
                'uuid' => $company->uuid,
                'kode_company' => $company->kode_company,
                'nama_company' => $company->nama_company,
            ])
            ->all();
    }
}
