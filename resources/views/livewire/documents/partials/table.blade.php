@php
    $visibleIds = array_map('intval', array_column($agreements, 'id'));
    $allSelected = $visibleIds !== [] && array_diff($visibleIds, $selectedIds) === [];
@endphp

<section class="card gap-0 overflow-visible py-0">
    @include('livewire.documents.partials.filters')

    <div class="overflow-x-auto rounded-b-xl px-0">
        <div class="table-container">
            <table class="table w-full min-w-[980px] text-sm">
                <thead class="bg-muted/40 text-xs text-muted-foreground">
                    <tr class="border-b text-left hover:bg-transparent">
                        <th class="w-10 p-3 font-medium">
                            <input
                                type="checkbox"
                                aria-label="Select all"
                                wire:click="toggleSelectAll"
                                @checked($allSelected)
                            >
                        </th>
                        @foreach (['document_number' => 'Document No', 'detail' => 'Detail', 'department' => 'Department', 'status' => 'Status', 'effective' => 'Effective', 'expiry' => 'Expiry'] as $column => $label)
                            @php
                                $activeSort = $sort === $column;
                                $ariaSort = $activeSort ? ($dir === 'desc' ? 'descending' : 'ascending') : 'none';
                            @endphp
                            <th
                                class="{{ $column === 'document_number' ? 'w-[170px]' : ($column === 'department' ? 'w-[76px]' : ($column === 'status' ? 'w-[104px]' : ($column === 'effective' ? 'w-[112px]' : ($column === 'expiry' ? 'w-[150px]' : '')))) }} p-3 font-medium"
                                data-column="{{ $column }}"
                                aria-sort="{{ $ariaSort }}"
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
                        <th class="w-[188px] p-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($agreements as $row)
                        <tr
                            wire:key="document-row-{{ $row['id'] }}"
                            class="border-b align-top transition-colors last:border-0 hover:bg-muted/30 {{ $row['row_class'] ?? '' }}"
                        >
                            <td class="p-3 align-top">
                                <input
                                    type="checkbox"
                                    aria-label="Select {{ $row['id'] }}"
                                    wire:click="toggleSelected({{ $row['id'] }})"
                                    @checked(in_array((int) $row['id'], $selectedIds, true))
                                >
                            </td>
                            <td class="whitespace-normal p-3 align-top">
                                <a
                                    href="{{ route('documents.show', ['document' => $row['uuid']]) }}"
                                    class="font-medium break-words underline-offset-2 hover:underline"
                                >{{ ($row['document_number'] ?? '') !== '' ? $row['document_number'] : '(No Document Number)' }}</a>
                                @if (! empty($row['parent_doc']))
                                    <div class="text-xs text-muted-foreground">Parent: {{ $row['parent_doc']['document_number'] ?? '' }}</div>
                                @endif
                                @if (! empty($row['is_canceled']))
                                    <span class="badge mt-1" data-variant="destructive">Canceled</span>
                                @endif
                            </td>
                            <td class="whitespace-normal p-3 align-top">
                                <div class="font-medium">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                                <div class="text-xs text-muted-foreground">{{ $row['document_title'] ?? '' }}</div>
                                @if (! empty($row['product_description']))
                                    <div class="text-xs text-muted-foreground">Product: {{ $row['product_description'] }}</div>
                                @endif
                                @if (! empty($row['issued_by']) || ! empty($row['principal_name']))
                                    <div class="text-xs text-muted-foreground">Issued By: {{ $row['issued_by'] ?? '' }} &middot; Principal: {{ $row['principal_name'] ?? '' }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap p-3 align-top">{{ $row['department'] ?? '' }}</td>
                            <td class="whitespace-nowrap p-3 align-top">
                                <span class="badge {{ $row['status_badge_class'] ?? '' }}" data-variant="outline">{{ $row['status_label'] ?? '' }}</span>
                            </td>
                            <td class="whitespace-nowrap p-3 align-top">{{ $row['effective_formatted'] ?? '' }}</td>
                            <td class="whitespace-nowrap p-3 align-top">
                                <div>{{ $row['expiry_formatted'] ?? '' }}</div>
                                @php
                                    $expiryStatus = $row['expiry_info']['status'] ?? '';
                                    $expiryLabelClass = match ($expiryStatus) {
                                        'expired' => 'font-medium text-destructive',
                                        'warning' => 'font-medium text-amber-700 dark:text-amber-400',
                                        default => 'text-muted-foreground',
                                    };
                                @endphp
                                @if (! empty($row['expiry_info']['label']))
                                    <div class="text-xs {{ $expiryLabelClass }}">{{ $row['expiry_info']['label'] }}</div>
                                @endif
                            </td>
                            <td class="whitespace-normal p-3 align-top">
                                <div class="flex flex-wrap gap-1">
                                    <a
                                        href="{{ route('documents.edit', ['document' => $row['uuid']]) }}"
                                        class="btn"
                                        data-variant="outline"
                                        data-size="sm"
                                    >Edit</a>
                                    <button
                                        type="button"
                                        class="btn"
                                        data-variant="outline"
                                        data-size="sm"
                                        wire:click="openModal('status', '{{ $row['uuid'] }}')"
                                    >Status</button>
                                    <button
                                        type="button"
                                        class="btn"
                                        data-variant="outline"
                                        data-size="sm"
                                        wire:click="openModal('note', '{{ $row['uuid'] }}')"
                                    >Note</button>
                                    @if (($row['doc_type'] ?? '') === 'DRAFTING_REVIEW')
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="outline"
                                            data-size="sm"
                                            wire:click="openModal('draft', '{{ $row['uuid'] }}')"
                                        >Draft Dates</button>
                                    @endif
                                    @if ($permissions['canFillDocumentNumber'] ?? false)
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="outline"
                                            data-size="sm"
                                            wire:click="openModal('docno', '{{ $row['uuid'] }}')"
                                        >Fill Doc No</button>
                                    @endif
                                    <button
                                        type="button"
                                        class="btn"
                                        data-variant="destructive"
                                        data-size="sm"
                                        wire:click="deleteAgreement('{{ $row['uuid'] }}')"
                                        wire:confirm="Delete this document?"
                                    >Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="whitespace-normal p-8 text-center text-muted-foreground">No documents found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
