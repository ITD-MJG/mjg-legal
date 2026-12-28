<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Log Audit</h1>
            <p class="text-sm text-muted-foreground">Riwayat perubahan data dan hak akses.</p>
        </div>
    </div>

    <section
        class="card gap-0 overflow-visible py-0"
        x-data="{ cols: { user: true, type: true, ...JSON.parse(localStorage.getItem('audit-log.columns') || '{}') } }"
        x-init="$watch('cols', (value) => localStorage.setItem('audit-log.columns', JSON.stringify(value)))"
    >
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyFilters">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input type="search" name="q" wire:model="q" class="input w-full pl-8" placeholder="Cari data atau pengguna..." aria-label="Cari log audit">
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <x-filter-popover name="audit-log" :count="(int) ($event !== '') + (int) ($type !== '')" class="w-72">
                    <div class="space-y-1">
                        <label for="filter-event" class="field-label text-xs">Aksi</label>
                        <select id="filter-event" wire:model="event" class="select w-full">
                            <option value="">Semua aksi</option>
                            @foreach (\App\Support\Audit::EVENTS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="filter-type" class="field-label text-xs">Jenis data</label>
                        <select id="filter-type" wire:model="type" class="select w-full">
                            <option value="">Semua jenis</option>
                            @foreach (\App\Support\Audit::SUBJECTS as $class => $label)
                                <option value="{{ class_basename($class) }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-filter-popover>
                <x-column-toggle name="audit-log" :columns="['user' => ['Pengguna', 'flex'], 'type' => ['Jenis data', 'flex']]" />
            </div>
        </header>

        <div class="overflow-x-auto px-0">
            <div class="table-container">
                <table class="table w-full text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <x-sortable-th label="Waktu" column="created_at" :sort-column="$sort" :sort-dir="$dir" class="w-[170px] px-4 py-3 font-medium md:px-5" />
                            <th class="hidden px-2 py-3 font-medium sm:table-cell" x-show="cols.user !== false">Pengguna</th>
                            <x-sortable-th label="Aksi" column="event" :sort-column="$sort" :sort-dir="$dir" class="w-[100px] px-2 py-3 font-medium" />
                            <x-sortable-th label="Jenis data" column="subject_type" :sort-column="$sort" :sort-dir="$dir" class="hidden w-[150px] px-2 py-3 font-medium sm:table-cell" x-show="cols.type !== false" />
                            <th class="px-2 py-3 font-medium">Data</th>
                            <th class="sticky right-0 z-10 w-px border-l bg-muted px-2 py-3 font-medium">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($paginator as $log)
                            @php($url = route('settings.audit-log.show', ['activity' => $log->id]))
                            <tr wire:key="audit-{{ $log->id }}" data-href="{{ $url }}" class="cursor-pointer border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-nowrap px-4 py-3 align-top tabular-nums md:px-5">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                <td class="hidden whitespace-normal px-2 py-3 align-top sm:table-cell" x-show="cols.user !== false">{{ $log->causer?->nama_lengkap ?? $log->properties?->get('causer') ?? 'Sistem' }}</td>
                                <td class="px-2 py-3 align-top"><span class="badge" data-variant="{{ $log->event === 'deleted' ? 'destructive' : ($log->event === 'created' ? 'primary' : 'secondary') }}">{{ \App\Support\Audit::EVENTS[$log->event] ?? $log->event }}</span></td>
                                <td class="hidden whitespace-nowrap px-2 py-3 align-top sm:table-cell" x-show="cols.type !== false">{{ \App\Support\Audit::SUBJECTS[$log->subject_type] ?? class_basename((string) $log->subject_type) }}</td>
                                <td class="whitespace-normal px-2 py-3 align-top break-words">{{ $log->description }}</td>
                                <td class="sticky right-0 z-10 cursor-default border-l bg-card px-2 py-3 align-top" data-no-row-click>
                                    <a href="{{ $url }}" class="btn max-2xl:px-2" data-variant="outline" data-size="sm" title="Lihat"><x-heroicon name="eye" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Lihat</span></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="whitespace-normal p-8 text-center text-muted-foreground">Belum ada aktivitas.</td>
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
