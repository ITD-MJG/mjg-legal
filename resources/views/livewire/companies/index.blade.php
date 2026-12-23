<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Companies</h1>
            <p class="text-sm text-muted-foreground">Manage companies and their departments across the archive.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('companies.create') }}" class="btn">+ Add Company</a>
        </div>
    </div>

    <section class="card gap-0 overflow-visible py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyFilters">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input
                    id="company-search"
                    type="search"
                    name="q"
                    wire:model="q"
                    class="input w-full pl-8"
                    placeholder="Search code, name, description..."
                    aria-label="Search companies"
                >
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <x-filter-popover name="companies" :count="(int) ($filter !== 'all')" class="w-72">
                    <div class="space-y-1">
                        <label for="filter-filter" class="field-label text-xs">Show</label>
                        <select id="filter-filter" wire:model="filter" class="select w-full">
                            <option value="all" @selected($filter === 'all')>All Companies</option>
                            <option value="with_departments" @selected($filter === 'with_departments')>With Departments</option>
                            <option value="empty" @selected($filter === 'empty')>Empty</option>
                        </select>
                    </div>
                </x-filter-popover>
            </div>
        </header>

        <div class="overflow-x-auto px-0">
            <div class="table-container">
                <table class="table w-full min-w-[820px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <x-sortable-th label="Code" column="kode_company" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[140px] p-3 font-medium" />
                            <x-sortable-th label="Company Name" column="nama_company" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[240px] p-3 font-medium" />
                            <x-sortable-th label="Description" column="deskripsi" :sort-column="$sortColumn" :sort-dir="$sortDir" class="p-3 font-medium" />
                            <x-sortable-th label="Departments" column="departments_count" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[130px] p-3 font-medium" />
                            <x-sortable-th label="Created" column="created_at" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[130px] p-3 font-medium" />
                            <th class="w-[210px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($companies as $company)
                            <tr wire:key="company-{{ $company['uuid'] }}" class="border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-nowrap p-3 align-top font-medium">{{ $company['kode_company'] }}</td>
                                <td class="whitespace-normal p-3 align-top">{{ $company['nama_company'] }}</td>
                                <td class="whitespace-normal p-3 align-top text-muted-foreground">{{ $company['deskripsi'] ?: '—' }}</td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <span class="badge" data-variant="outline">{{ $company['departments_count'] }}</span>
                                </td>
                                <td class="whitespace-nowrap p-3 align-top text-muted-foreground">{{ $company['created_at'] ?: '—' }}</td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="{{ route('companies.show', ['company' => $company['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">View</a>
                                        <a href="{{ route('companies.edit', ['company' => $company['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">Edit</a>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Delete company '.$company['kode_company'].'? This cannot be undone.'), action: () => $wire.delete('{{ $company['uuid'] }}') })"
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="whitespace-normal p-8 text-center text-muted-foreground">No companies found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="px-4 pb-3">
            <x-table-pagination :paginator="$paginator" :per-page="$perPage" />
        </div>
    </section>
</div>
