<?php

namespace App\Services\Companies;

use App\Models\Company;
use App\Models\Department;

class CompanyQuery
{
    private const LEGACY_SORTS = [
        'code_asc' => ['kode_company', 'asc'],
        'code_desc' => ['kode_company', 'desc'],
        'name_asc' => ['nama_company', 'asc'],
        'name_desc' => ['nama_company', 'desc'],
        'newest' => ['created_at', 'desc'],
    ];

    public const SORTABLE_COLUMNS = ['kode_company', 'nama_company', 'deskripsi', 'departments_count', 'created_at'];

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
            $sortColumn = 'kode_company';
            $direction = 'asc';
        }

        return [$sort, $sortColumn, $direction];
    }

    public function index(string $q, string $filter, string $sort, string $direction): array
    {
        $q = trim($q);
        $filter = strtolower(trim($filter));
        if (! in_array($filter, ['all', 'with_departments', 'empty'], true)) {
            $filter = 'all';
        }
        [$sort, $sortColumn, $direction] = $this->resolveSort($sort, $direction);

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
        ])->all();

        $totalCompanies = Company::count();
        $withDepartments = Company::has('departments')->count();

        return [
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
            'sortColumn' => $sortColumn,
            'sortDir' => $direction,
        ];
    }
}
