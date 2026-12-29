@php
    $visibleIds = array_map('intval', array_column($agreements, 'id'));
    $allSelected = $visibleIds !== [] && array_diff($visibleIds, $selectedIds) === [];
@endphp

<section class="card gap-0 overflow-visible py-0">
    @include('livewire.documents.partials.filters', ['draftingList' => true])

    @php
        $paginatorPerPage = ($pagination['perPage'] ?? 10) > 0 ? $pagination['perPage'] : max(1, $pagination['total'] ?? 0);
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator($agreements, $pagination['total'] ?? 0, $paginatorPerPage, $pagination['currentPage'] ?? 1, ['pageName' => 'p']);
        $stages = array_values(array_filter(\App\Enums\DraftingField::cases(), fn ($field) => $field !== \App\Enums\DraftingField::REQUESTED_DATE));
    @endphp

    <div class="overflow-x-auto px-0">
        <div class="table-container">
            <table class="table w-full xl:min-w-[960px] text-sm">
                <thead class="bg-muted/40 text-xs text-muted-foreground">
                    <tr class="border-b text-left hover:bg-transparent">
                        <th class="w-10 px-2 py-3 font-medium">
                            <input type="checkbox" aria-label="Pilih semua" wire:key="select-all-{{ (int) $allSelected }}" x-on:change="$wire.toggleSelectAll()" @checked($allSelected)>
                        </th>
                        @foreach (['document_number' => 'No. dokumen', 'requested' => 'Tanggal permintaan', 'form' => 'Bentuk perjanjian', 'detail' => 'Pihak Terkait', 'department' => 'Dept', 'progress' => 'Review & persetujuan', 'status' => 'Status'] as $column => $label)
                            @php $sortable = in_array($column, ['document_number', 'detail', 'department', 'status'], true); @endphp
                            <th
                                class="px-2 py-3 font-medium {{ ['requested' => 'hidden md:table-cell', 'form' => 'hidden lg:table-cell', 'detail' => 'hidden sm:table-cell', 'department' => 'hidden xl:table-cell', 'status' => 'hidden md:table-cell'][$column] ?? '' }}"
                                @if ($sortable) aria-sort="{{ $sort === $column ? ($dir === 'desc' ? 'descending' : 'ascending') : 'none' }}" @endif
                            >
                                @if ($sortable)
                                    <button type="button" wire:click="sortBy('{{ $column }}')" class="inline-flex items-center gap-1 rounded-sm text-left font-medium hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                        <span>{{ $label }}</span>
                                        <span @class(['opacity-50' => $sort !== $column]) aria-hidden="true">{!! $sort !== $column ? '&#8597;' : ($dir === 'desc' ? '&darr;' : '&uarr;') !!}</span>
                                    </button>
                                @else
                                    {{ $label }}
                                @endif
                            </th>
                        @endforeach
                        <th class="sticky right-0 z-10 w-px border-l bg-muted px-2 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($agreements as $row)
                        @php
                            $latestStage = null;
                            foreach ($stages as $stage) {
                                $value = trim((string) ($row[$stage->value] ?? ''));
                                if ($value !== '' && strtoupper($value) !== 'N/A') {
                                    $latestStage = [$stage->label(), $value];
                                }
                            }
                            $deleteClick = "\$dispatch('confirm-delete', { message: 'Hapus dokumen ini? Tindakan ini tidak dapat dibatalkan.', action: () => \$wire.deleteAgreement('{$row['uuid']}') })";
                        @endphp
                        <tr wire:key="drafting-row-{{ $row['id'] }}" data-href="{{ route('documents.show', ['document' => $row['uuid']]) }}" class="cursor-pointer border-b align-top transition-colors last:border-0">
                            <td class="cursor-default px-2 py-3 align-top" data-no-row-click>
                                <input type="checkbox" aria-label="Pilih dokumen {{ $row['id'] }}" wire:model.live="selectedIds" value="{{ $row['id'] }}" @checked(in_array($row['id'], $selectedIds))>
                            </td>
                            <td class="whitespace-normal px-2 py-3 align-top">
                                <div class="font-medium break-words max-sm:wrap-anywhere">{!! str_replace('/', '/<wbr>', e(($row['document_number'] ?? '') !== '' ? $row['document_number'] : '(Tanpa nomor dokumen)')) !!}</div>
                                <div class="text-xs text-muted-foreground sm:hidden">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                                @if (! empty($row['parent_doc']))
                                    <div class="text-xs text-muted-foreground">Induk: {{ $row['parent_doc']['document_number'] ?? '' }}</div>
                                @endif
                                @if (! empty($row['used_by']))
                                    <div class="text-xs text-muted-foreground">Dipakai di dokumen <a href="{{ route('documents.show', ['document' => $row['used_by']['uuid']]) }}" class="underline break-words wrap-anywhere">{{ $row['used_by']['label'] }}</a></div>
                                @endif
                            </td>
                            <td class="hidden whitespace-pre-line px-2 py-3 align-top md:table-cell">{{ ($row['requested_date'] ?? '') !== '' ? $row['requested_date'] : '-' }}</td>
                            <td class="hidden whitespace-normal px-2 py-3 align-top lg:table-cell">{{ ($row['form_of_agreement'] ?? '') !== '' ? $row['form_of_agreement'] : '-' }}</td>
                            <td class="hidden whitespace-normal px-2 py-3 align-top sm:table-cell">
                                <div class="font-medium">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                            </td>
                            <td class="hidden whitespace-nowrap px-2 py-3 align-top xl:table-cell">{{ $row['org_code'] ?? '' }}</td>
                            <td class="whitespace-normal px-2 py-3 align-top">
                                @if ($latestStage)
                                    <div>{{ $latestStage[0] }}</div>
                                    <div class="text-xs text-muted-foreground">{{ $latestStage[1] }}</div>
                                @else
                                    <span class="text-muted-foreground">Belum dimulai</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-2 py-3 align-top md:table-cell">{{ $row['status_label'] ?? '' }}</td>
                            <td class="sticky right-0 z-10 cursor-default border-l bg-card px-2 py-3 align-top whitespace-nowrap" data-no-row-click>
                                <div class="grid w-max grid-cols-2 gap-1 sm:flex">
                                    <a href="{{ route('documents.show', ['document' => $row['uuid']]) }}" class="btn px-2" data-variant="outline" data-size="sm" title="Lihat"><x-heroicon name="eye" class="size-4" /><span class="sr-only">Lihat</span></a>
                                    @can('edit-drafting-reviews')
                                        <a href="{{ route('documents.edit', ['document' => $row['uuid']]) }}" class="btn px-2" data-variant="primary" data-size="sm" title="Ubah"><x-heroicon name="pencil-square" class="size-4" /><span class="sr-only">Ubah</span></a>
                                        <button type="button" class="btn px-2" data-variant="outline" data-size="sm" wire:click="openModal('draft', '{{ $row['uuid'] }}')" title="Tanggal draf"><x-heroicon name="calendar-days" class="size-4" /><span class="sr-only">Tanggal draf</span></button>
                                    @endcan
                                    @if ($permissions['canFillDocumentNumber'] ?? false)
                                        <button type="button" class="btn px-2" data-variant="outline" data-size="sm" wire:click="openModal('docno', '{{ $row['uuid'] }}')" title="Isi nomor dokumen"><x-heroicon name="hashtag" class="size-4" /><span class="sr-only">Isi nomor dokumen</span></button>
                                    @endif
                                    @can('delete-drafting-reviews')
                                        <button type="button" class="btn px-2" data-variant="destructive" data-size="sm" x-on:click="{{ $deleteClick }}" title="Hapus"><x-heroicon name="trash" class="size-4" /><span class="sr-only">Hapus</span></button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="whitespace-normal p-8 text-center text-muted-foreground">Tidak ada log drafting / review.</td>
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
