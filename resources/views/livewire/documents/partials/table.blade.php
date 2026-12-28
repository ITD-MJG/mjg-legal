@php
    $visibleIds = array_map('intval', array_column($agreements, 'id'));
    $allSelected = $visibleIds !== [] && array_diff($visibleIds, $selectedIds) === [];
@endphp

<section
    class="card gap-0 overflow-visible py-0"
    x-data="{ cols: { detail: true, department: true, status: true, created: true, effective: true, ...JSON.parse(localStorage.getItem('documents.columns') || '{}') } }"
    x-init="$watch('cols', (value) => localStorage.setItem('documents.columns', JSON.stringify(value)))"
>
    @include('livewire.documents.partials.filters')

    @php
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator($agreements, $pagination['total'] ?? 0, $pagination['perPage'] ?? 15, $pagination['currentPage'] ?? 1, ['pageName' => 'p']);
    @endphp

    <div class="overflow-x-auto px-0">
        <div class="table-container">
            <table class="table w-full xl:min-w-[960px] text-sm">
                <thead class="bg-muted/40 text-xs text-muted-foreground">
                    <tr class="border-b text-left hover:bg-transparent">
                        <th class="w-10 px-2 py-3 font-medium">
                            <input
                                type="checkbox"
                                aria-label="Pilih semua"
                                wire:key="select-all-{{ (int) $allSelected }}"
                                x-on:change="$wire.toggleSelectAll()"
                                @checked($allSelected)
                            >
                        </th>
                        @foreach (['document_number' => 'No. dokumen', 'detail' => 'Pihak Terkait', 'department' => 'Dept', 'status' => 'Status', 'created' => 'Dibuat', 'effective' => 'Berlaku', 'expiry' => 'Kedaluwarsa'] as $column => $label)
                            @php
                                $activeSort = $sort === $column;
                                $ariaSort = $activeSort ? ($dir === 'desc' ? 'descending' : 'ascending') : 'none';
                            @endphp
                            <th
                                class="{{ $column === 'document_number' ? 'w-[140px] 2xl:w-[18%]' : ($column === 'department' ? 'w-[100px]' : ($column === 'status' ? 'w-[90px]' : (in_array($column, ['created', 'effective'], true) ? 'w-[96px]' : ($column === 'expiry' ? 'w-[112px]' : '')))) }} px-2 py-3 font-medium {{ ['detail' => 'hidden sm:table-cell', 'department' => 'hidden md:table-cell', 'status' => 'hidden md:table-cell', 'created' => 'hidden text-center xl:table-cell', 'effective' => 'hidden xl:table-cell'][$column] ?? '' }}"
                                data-column="{{ $column }}"
                                aria-sort="{{ $ariaSort }}"
                                x-show="cols.{{ $column }} !== false"
                            >
                                <button
                                    type="button"
                                    wire:click="sortBy('{{ $column }}')"
                                    class="inline-flex items-center gap-1 rounded-sm text-left font-medium hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    <span>{{ $label }}</span>
                                    @if ($activeSort && $dir === 'asc')
                                        <span aria-hidden="true">&uarr;</span>
                                    @elseif ($activeSort && $dir === 'desc')
                                        <span aria-hidden="true">&darr;</span>
                                    @else
                                        <span class="opacity-50" aria-hidden="true">&#8597;</span>
                                    @endif
                                </button>
                            </th>
                        @endforeach
                        <th class="sticky right-0 z-10 w-12 border-l xl:w-[120px] 2xl:w-[220px] bg-muted px-2 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($agreements as $row)
                        @php
                            $daysLeft = $row['expiry_info']['days'] ?? 9999;
                            [$rowClass, $expiryLabelClass] = match (true) {
                                $daysLeft < 0 => ['bg-[color-mix(in_oklab,var(--color-red-300)_60%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-red-300)_80%,var(--card))] dark:bg-[color-mix(in_srgb,var(--color-red-600)_38%,var(--card))] dark:hover:bg-[color-mix(in_srgb,var(--color-red-600)_44%,var(--card))]', 'font-medium text-red-700 dark:text-red-300'],
                                $daysLeft <= 30 => ['bg-[color-mix(in_oklab,var(--color-orange-200)_70%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-orange-200)_100%,var(--card))] dark:bg-[color-mix(in_srgb,var(--color-orange-500)_30%,var(--card))] dark:hover:bg-[color-mix(in_srgb,var(--color-orange-500)_36%,var(--card))]', 'font-medium text-orange-700 dark:text-orange-300'],
                                $daysLeft <= 90 => ['bg-[color-mix(in_oklab,var(--color-yellow-100)_70%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-yellow-100)_100%,var(--card))] dark:bg-[color-mix(in_srgb,var(--color-yellow-500)_24%,var(--card))] dark:hover:bg-[color-mix(in_srgb,var(--color-yellow-500)_30%,var(--card))]', 'font-medium text-yellow-700 dark:text-yellow-200'],
                                default => ['bg-[color-mix(in_oklab,var(--color-emerald-50)_100%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-emerald-100)_100%,var(--card))] dark:bg-[color-mix(in_oklab,var(--color-emerald-500)_10%,var(--card))] dark:hover:bg-[color-mix(in_oklab,var(--color-emerald-500)_15%,var(--card))]', 'text-muted-foreground'],
                            };
                        @endphp
                        <tr
                            wire:key="document-row-{{ $row['id'] }}"
                            data-href="{{ route('documents.show', ['document' => $row['uuid']]) }}"
                            class="cursor-pointer border-b align-top transition-colors last:border-0 {{ $rowClass }}"
                        >
                            <td class="cursor-default px-2 py-3 align-top" data-no-row-click>
                                <input
                                    type="checkbox"
                                    aria-label="Pilih dokumen {{ $row['id'] }}"
                                    wire:model.live="selectedIds"
                                    value="{{ $row['id'] }}"
                                    @checked(in_array($row['id'], $selectedIds))
                                >
                            </td>
                            <td class="whitespace-normal px-2 py-3 align-top">
                                <div class="font-medium break-words max-sm:wrap-anywhere">{!! str_replace('/', '/<wbr>', e(($row['document_number'] ?? '') !== '' ? $row['document_number'] : '(Tanpa nomor dokumen)')) !!}</div>
                                <div class="text-xs text-muted-foreground sm:hidden">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                                @if (! empty($row['parent_doc']))
                                    <div class="text-xs text-muted-foreground">Induk: {{ $row['parent_doc']['document_number'] ?? '' }}</div>
                                @endif
                                @if (! empty($row['is_canceled']))
                                    <span class="badge mt-1" data-variant="outline">Dibatalkan</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-normal px-2 py-3 align-top sm:table-cell" x-show="cols.detail">
                                <div class="font-medium">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                            </td>
                            <td class="hidden whitespace-nowrap px-2 py-3 align-top md:table-cell" x-show="cols.department">{{ $row['org_code'] ?? '' }}</td>
                            <td class="hidden whitespace-nowrap px-2 py-3 align-top md:table-cell" x-show="cols.status">
                                {{ $row['status_label'] ?? '' }}
                            </td>
                            <td class="whitespace-nowrap hidden px-2 py-3 text-center align-top xl:table-cell" x-show="cols.created">{{ $row['created_date'] ?? '' }}</td>
                            <td class="hidden whitespace-nowrap px-2 py-3 align-top xl:table-cell" x-show="cols.effective">{{ $row['effective_formatted'] ?? '' }}</td>
                            <td class="whitespace-normal px-2 py-3 align-top 2xl:whitespace-nowrap">
                                <div class="whitespace-nowrap">{{ $row['expiry_formatted'] ?? '' }}</div>
                                @if (! empty($row['expiry_info']['label']))
                                    <div class="text-xs {{ $expiryLabelClass }}">{{ $row['expiry_info']['label'] }}</div>
                                @endif
                            </td>
                            <td class="sticky right-0 z-10 cursor-default border-l bg-card px-2 py-3 align-top whitespace-nowrap" data-no-row-click>
                                <div class="flex items-center gap-1">
                                    @php
                                        $showUrl = route('documents.show', ['document' => $row['uuid']]);
                                        $editUrl = route('documents.edit', ['document' => $row['uuid']]);
                                        $isDraft = ($row['doc_type'] ?? '') === 'DRAFTING_REVIEW';
                                        $canFill = $permissions['canFillDocumentNumber'] ?? false;
                                        $deleteClick = "\$dispatch('confirm-delete', { message: 'Hapus dokumen ini? Tindakan ini tidak dapat dibatalkan.', action: () => \$wire.deleteAgreement('{$row['uuid']}') })";
                                    @endphp
                                    <a href="{{ $showUrl }}" class="btn hidden xl:inline-flex" data-variant="outline" data-size="sm" title="Lihat"><x-heroicon name="eye" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Lihat</span></a>
                                    <a href="{{ $editUrl }}" class="btn hidden xl:inline-flex" data-variant="primary" data-size="sm" title="Ubah"><x-heroicon name="pencil-square" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Ubah</span></a>
                                    <button type="button" class="btn hidden xl:inline-flex" data-variant="destructive" data-size="sm" x-on:click="{{ $deleteClick }}" title="Hapus"><x-heroicon name="trash" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Hapus</span></button>
                                    <x-row-menu :id="'document-menu-'.$row['uuid']" :class="$isDraft || $canFill ? '' : 'xl:hidden'">
                                        <a href="{{ $showUrl }}" class="btn xl:hidden" data-variant="ghost" data-size="sm">Lihat</a>
                                        <a href="{{ $editUrl }}" class="btn xl:hidden" data-variant="ghost" data-size="sm">Ubah</a>
                                        @if ($isDraft)
                                            <button type="button" class="btn" data-variant="ghost" data-size="sm" wire:click="openModal('draft', '{{ $row['uuid'] }}')">Tanggal draf</button>
                                        @endif
                                        @if ($canFill)
                                            <button type="button" class="btn" data-variant="ghost" data-size="sm" wire:click="openModal('docno', '{{ $row['uuid'] }}')">Isi nomor dokumen</button>
                                        @endif
                                        <button type="button" class="btn !text-destructive xl:hidden" data-variant="ghost" data-size="sm" x-on:click="{{ $deleteClick }}">Hapus</button>
                                    </x-row-menu>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="whitespace-normal p-8 text-center text-muted-foreground">Tidak ada dokumen.</td>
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
