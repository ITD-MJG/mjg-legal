@php
    $visibleIds = array_map('intval', array_column($agreements, 'id'));
    $allSelected = $visibleIds !== [] && array_diff($visibleIds, $selectedIds) === [];
@endphp

<section
    class="card gap-0 overflow-visible py-0"
    x-data="{ showCreated: localStorage.getItem('documents.showCreated') !== '0' }"
    x-init="$watch('showCreated', (value) => localStorage.setItem('documents.showCreated', value ? '1' : '0'))"
>
    @include('livewire.documents.partials.filters')

    @php
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator($agreements, $pagination['total'] ?? 0, $pagination['perPage'] ?? 15, $pagination['currentPage'] ?? 1, ['pageName' => 'p']);
    @endphp

    <div class="overflow-x-auto px-0">
        <div class="table-container">
            <table class="table w-full min-w-[960px] text-sm">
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
                                class="{{ $column === 'document_number' ? 'w-[140px]' : ($column === 'department' ? 'w-[100px]' : ($column === 'status' ? 'w-[90px]' : (in_array($column, ['created', 'effective'], true) ? 'w-[96px]' : ($column === 'expiry' ? 'w-[112px]' : '')))) }} px-2 py-3 font-medium {{ $column === 'created' ? 'text-center' : '' }}"
                                data-column="{{ $column }}"
                                aria-sort="{{ $ariaSort }}"
                                @if ($column === 'created') x-show="showCreated" @endif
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
                        <th class="sticky right-0 z-10 w-[220px] border-l bg-muted px-2 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($agreements as $row)
                        <tr
                            wire:key="document-row-{{ $row['id'] }}"
                            data-href="{{ route('documents.show', ['document' => $row['uuid']]) }}"
                            class="cursor-pointer border-b align-top transition-colors last:border-0"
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
                                <a href="{{ route('documents.show', ['document' => $row['uuid']]) }}" class="block font-medium break-words underline-offset-2 hover:underline">{{ ($row['document_number'] ?? '') !== '' ? $row['document_number'] : '(Tanpa nomor dokumen)' }}</a>
                                @if (! empty($row['parent_doc']))
                                    <div class="text-xs text-muted-foreground">Induk: {{ $row['parent_doc']['document_number'] ?? '' }}</div>
                                @endif
                                @if (! empty($row['is_canceled']))
                                    <span class="badge mt-1" data-variant="outline">Dibatalkan</span>
                                @endif
                            </td>
                            <td class="whitespace-normal px-2 py-3 align-top">
                                <div class="font-medium">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-2 py-3 align-top">{{ $row['org_code'] ?? '' }}</td>
                            <td class="whitespace-nowrap px-2 py-3 align-top">
                                {{ $row['status_label'] ?? '' }}
                            </td>
                            <td class="whitespace-nowrap px-2 py-3 text-center align-top" data-column="created" x-show="showCreated">{{ $row['created_date'] ?? '' }}</td>
                            <td class="whitespace-nowrap px-2 py-3 align-top">{{ $row['effective_formatted'] ?? '' }}</td>
                            <td class="whitespace-nowrap px-2 py-3 align-top">
                                <div>{{ $row['expiry_formatted'] ?? '' }}</div>
                                @php
                                    $daysLeft = $row['expiry_info']['days'] ?? 9999;
                                    $expiryLabelClass = match (true) {
                                        $daysLeft <= 14 => 'font-medium text-destructive',
                                        $daysLeft <= 90 => 'font-medium text-amber-700 dark:text-amber-400',
                                        default => 'text-muted-foreground',
                                    };
                                @endphp
                                @if (! empty($row['expiry_info']['label']))
                                    <div class="text-xs {{ $expiryLabelClass }}">{{ $row['expiry_info']['label'] }}</div>
                                @endif
                            </td>
                            <td class="sticky right-0 z-10 cursor-default border-l bg-card px-2 py-3 align-top whitespace-nowrap" data-no-row-click>
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('documents.show', ['document' => $row['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">Lihat</a>
                                    <a
                                        href="{{ route('documents.edit', ['document' => $row['uuid']]) }}"
                                        class="btn"
                                        data-variant="outline"
                                        data-size="sm"
                                    >Ubah</a>
                                    <button
                                        type="button"
                                        class="btn !text-destructive"
                                        data-variant="ghost"
                                        data-size="sm"
                                        x-on:click="$dispatch('confirm-delete', { message: 'Hapus dokumen ini? Tindakan ini tidak dapat dibatalkan.', action: () => $wire.deleteAgreement('{{ $row['uuid'] }}') })"
                                    >Hapus</button>
                                    @if (($row['doc_type'] ?? '') === 'DRAFTING_REVIEW' || ($permissions['canFillDocumentNumber'] ?? false))
                                        <x-row-menu :id="'document-menu-'.$row['uuid']">
                                            @if (($row['doc_type'] ?? '') === 'DRAFTING_REVIEW')
                                                <button
                                                    type="button"
                                                    class="btn"
                                                    data-variant="ghost"
                                                    data-size="sm"
                                                    wire:click="openModal('draft', '{{ $row['uuid'] }}')"
                                                >Tanggal draf</button>
                                            @endif
                                            @if ($permissions['canFillDocumentNumber'] ?? false)
                                                <button
                                                    type="button"
                                                    class="btn"
                                                    data-variant="ghost"
                                                    data-size="sm"
                                                    wire:click="openModal('docno', '{{ $row['uuid'] }}')"
                                                >Isi nomor dokumen</button>
                                            @endif
                                        </x-row-menu>
                                    @endif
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
