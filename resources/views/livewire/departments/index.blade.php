<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Departemen</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('create-departments')
                <a href="{{ route('departments.create') }}" class="btn">+ Tambah departemen</a>
            @endcan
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
                    id="department-search"
                    type="search"
                    name="q"
                    wire:model="q"
                    class="input w-full pl-8"
                    placeholder="Cari kode, nama, deskripsi..."
                    aria-label="Cari departemen"
                >
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <x-filter-popover name="departments" :count="(int) ($filter !== 'all') + (int) ($company_id !== '')" class="w-72">
                    <div class="space-y-1">
                        <label for="filter-company_id" class="field-label text-xs">Perusahaan</label>
                        <select id="filter-company_id" wire:model="company_id" class="select w-full">
                            <option value="" @selected((string) $company_id === '')>Semua perusahaan</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company['id'] }}" @selected((string) $company_id === (string) $company['id'])>
                                    {{ $company['kode_company'] }} — {{ $company['nama_company'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="filter-filter" class="field-label text-xs">Tampilkan</label>
                        <select id="filter-filter" wire:model="filter" class="select w-full">
                            <option value="all" @selected($filter === 'all')>Semua departemen</option>
                            <option value="with_docs" @selected($filter === 'with_docs')>Memiliki dokumen</option>
                            <option value="empty" @selected($filter === 'empty')>Kosong</option>
                        </select>
                    </div>
                </x-filter-popover>
            </div>
        </header>

        <div class="overflow-x-auto px-0">
            <div class="table-container">
                <table class="table w-full min-w-[880px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <x-sortable-th label="Kode" column="kode_dept" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[140px] p-3 font-medium" />
                            <x-sortable-th label="Nama departemen" column="nama_dept" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[220px] p-3 font-medium" />
                            <x-sortable-th label="Perusahaan" column="company" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[190px] p-3 font-medium" />
                            <x-sortable-th label="Deskripsi" column="deskripsi" :sort-column="$sortColumn" :sort-dir="$sortDir" class="p-3 font-medium" />
                            <x-sortable-th label="Dokumen" column="agreements_count" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[120px] p-3 font-medium" />
                            <x-sortable-th label="Dibuat" column="created_at" :sort-column="$sortColumn" :sort-dir="$sortDir" class="w-[130px] p-3 font-medium" />
                            <th class="w-[170px] p-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($departments as $department)
                            <tr wire:key="department-{{ $department['uuid'] }}" data-href="{{ route('departments.edit', ['department' => $department['uuid']]) }}" class="cursor-pointer border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-nowrap p-3 align-top font-medium"><a href="{{ route('departments.edit', ['department' => $department['uuid']]) }}" class="underline-offset-2 hover:underline">{{ $department['kode_dept'] }}</a></td>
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
                                    {{ $department['documents_count'] }}
                                </td>
                                <td class="whitespace-nowrap p-3 align-top text-muted-foreground">{{ $department['created_at'] ?: '—' }}</td>
                                <td class="cursor-default whitespace-nowrap p-3 align-top" data-no-row-click>
                                    <div class="flex items-center gap-1">
                                        @can('edit-departments')
                                            <a href="{{ route('departments.edit', ['department' => $department['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">Ubah</a>
                                        @endcan
                                        @can('delete-departments')
                                            <button
                                                type="button"
                                                class="btn"
                                                data-variant="destructive"
                                                data-size="sm"
                                                x-on:click="$dispatch('confirm-delete', { message: @js('Hapus departemen '.$department['kode_dept'].'? Tindakan ini tidak dapat dibatalkan.'), action: () => $wire.delete('{{ $department['uuid'] }}') })"
                                            >Hapus</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="whitespace-normal p-8 text-center text-muted-foreground">Departemen tidak ditemukan.</td>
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
