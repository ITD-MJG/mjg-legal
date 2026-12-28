<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $company->nama_company }}</h1>
            <p class="text-sm text-muted-foreground">Kode perusahaan {{ $company->kode_company }} &middot; {{ $company->departments_count }} departemen</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('companies.index') }}" class="btn" data-variant="outline">Kembali ke Perusahaan</a>
            @can('edit-companies')
                <a href="{{ route('companies.edit', ['company' => $company->uuid]) }}" class="btn">Ubah perusahaan</a>
            @endcan
        </div>
    </div>

    <section class="card">
        <header class="border-b pb-4">
            <h2>Detail perusahaan</h2>
        </header>
        <section class="grid gap-4 sm:grid-cols-3">
            <div>
                <div class="text-xs font-medium text-muted-foreground">Kode perusahaan</div>
                <div class="mt-1 font-medium">{{ $company->kode_company }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-muted-foreground">Dibuat</div>
                <div class="mt-1">{{ $company->created_at?->translatedFormat('d M Y') ?: '—' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-muted-foreground">Deskripsi</div>
                <div class="mt-1 text-muted-foreground">{{ $company->deskripsi ?: '—' }}</div>
            </div>
        </section>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <div>
                <h2 class="text-sm font-semibold">Departemen</h2>
                <p class="text-xs text-muted-foreground">{{ $departments->count() }} departemen di bawah perusahaan ini</p>
            </div>
            @can('create-departments')
                <a href="{{ route('departments.create', ['company_id' => $company->id]) }}" class="btn" data-size="sm">+ Tambah departemen</a>
            @endcan
        </header>
        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[680px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="w-[140px] p-3 font-medium">Kode</th>
                            <th class="w-[240px] p-3 font-medium">Nama departemen</th>
                            <th class="p-3 font-medium">Deskripsi</th>
                            <th class="w-[120px] p-3 font-medium">Dokumen</th>
                            <th class="w-[100px] p-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($departments as $department)
                            <tr wire:key="company-department-{{ $department->uuid }}" class="border-b align-top last:border-0 hover:bg-muted/30">
                                <td class="whitespace-nowrap p-3 align-top font-medium">{{ $department->kode_dept }}</td>
                                <td class="whitespace-normal p-3 align-top">{{ $department->nama_dept }}</td>
                                <td class="whitespace-normal p-3 align-top text-muted-foreground">{{ $department->deskripsi ?: '—' }}</td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <span class="badge" data-variant="outline">{{ $department->agreements_count }}</span>
                                </td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    @can('edit-departments')
                                        <a href="{{ route('departments.edit', ['department' => $department->uuid]) }}" class="btn" data-variant="outline" data-size="sm">Ubah</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="whitespace-normal p-8 text-center text-muted-foreground">Belum ada departemen di perusahaan ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
