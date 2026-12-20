<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Departments</h1>
            <p class="text-sm text-muted-foreground">Manage departments and monitor document coverage across the archive.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('departments.create') }}" class="btn">+ Add Department</a>
        </div>
    </div>

    <section class="card gap-0 overflow-hidden py-0" aria-labelledby="department-overview-heading">
        <header class="border-b px-4 py-4 md:px-5">
            <h2 id="department-overview-heading" class="text-sm font-semibold">Overview</h2>
            <p class="text-xs text-muted-foreground">Department status across the legal document archive.</p>
        </header>
        <div class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Total departments</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_departments'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">All registered departments</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">With documents</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['with_documents'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Departments holding records</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Empty</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['empty_departments'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">No documents assigned yet</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Total documents</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_documents'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Across every department</div>
            </div>
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <div>
                <h2 class="text-sm font-semibold">Department list</h2>
                <p class="text-xs text-muted-foreground">{{ count($departments) }} department(s) shown</p>
            </div>
            <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" wire:submit="applyFilters">
                <div class="relative w-full sm:w-56">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input
                        id="department-search"
                        type="search"
                        name="q"
                        wire:model="q"
                        class="input w-full pl-8"
                        placeholder="Search code, name, description..."
                        aria-label="Search departments"
                    >
                </div>
                <select wire:model="company_id" class="select w-full sm:w-44" aria-label="Filter by company">
                    <option value="" @selected((string) $company_id === '')>All Companies</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company['id'] }}" @selected((string) $company_id === (string) $company['id'])>
                            {{ $company['kode_company'] }} — {{ $company['nama_company'] }}
                        </option>
                    @endforeach
                </select>
                <select wire:model="filter" class="select w-full sm:w-40" aria-label="Filter departments">
                    <option value="all" @selected($filter === 'all')>All Departments</option>
                    <option value="with_docs" @selected($filter === 'with_docs')>With Documents</option>
                    <option value="empty" @selected($filter === 'empty')>Empty</option>
                </select>
                <button type="submit" class="btn">Apply</button>
                <button type="button" class="btn" data-variant="outline" wire:click="resetFilters">Reset</button>
            </form>
        </header>

        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[880px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <x-sortable-th label="Code" column="kode_dept" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[140px] p-3 font-medium" />
                            <x-sortable-th label="Department Name" column="nama_dept" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[220px] p-3 font-medium" />
                            <x-sortable-th label="Company" column="company" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[190px] p-3 font-medium" />
                            <x-sortable-th label="Description" column="deskripsi" :sort-column="$sortColumn" :sort-dir="$sortDir" class="p-3 font-medium" />
                            <x-sortable-th label="Documents" column="agreements_count" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[120px] p-3 font-medium" />
                            <x-sortable-th label="Created" column="created_at" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[130px] p-3 font-medium" />
                            <th class="w-[170px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($departments as $department)
                            <tr wire:key="department-{{ $department['uuid'] }}" class="border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-nowrap p-3 align-top font-medium">{{ $department['kode_dept'] }}</td>
                                <td class="whitespace-normal p-3 align-top">{{ $department['nama_dept'] }}</td>
                                <td class="whitespace-normal p-3 align-top">
                                    @if ($department['company'])
                                        <a href="{{ route('companies.show', ['company' => $department['company']['uuid']]) }}" class="font-medium text-primary hover:underline">
                                            {{ $department['company']['kode_company'] }}
                                        </a>
                                        <div class="text-xs text-muted-foreground">{{ $department['company']['nama_company'] }}</div>
                                    @else
                                        <span class="text-muted-foreground">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-normal p-3 align-top text-muted-foreground">{{ $department['deskripsi'] ?: '—' }}</td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <span class="badge" data-variant="outline">{{ $department['documents_count'] }}</span>
                                </td>
                                <td class="whitespace-nowrap p-3 align-top text-muted-foreground">{{ $department['created_at'] ?: '—' }}</td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="{{ route('departments.edit', ['department' => $department['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">Edit</a>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            wire:click="delete('{{ $department['uuid'] }}')"
                                            wire:confirm="Delete department {{ $department['kode_dept'] }}?"
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="whitespace-normal p-8 text-center text-muted-foreground">No departments found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
