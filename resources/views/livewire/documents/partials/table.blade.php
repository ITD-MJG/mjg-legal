@php
    $visibleIds = array_map('intval', array_column($agreements, 'id'));
    $allSelected = $visibleIds !== [] && array_diff($visibleIds, $selectedIds) === [];
@endphp

<section class="card gap-0 overflow-visible py-0">
    @include('livewire.documents.partials.filters')

    @php
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator($agreements, $pagination['total'] ?? 0, $pagination['perPage'] ?? 15, $pagination['currentPage'] ?? 1, ['pageName' => 'p']);
    @endphp

    <div class="overflow-x-auto px-0">
        <div class="table-container">
            <table class="table w-full min-w-[1100px] text-sm">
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
                        @foreach (['document_number' => 'Document No', 'detail' => 'Detail', 'department' => 'Department/Company', 'status' => 'Status', 'created' => 'Created At', 'effective' => 'Effective', 'expiry' => 'Expiry'] as $column => $label)
                            @php
                                $activeSort = $sort === $column;
                                $ariaSort = $activeSort ? ($dir === 'desc' ? 'descending' : 'ascending') : 'none';
                            @endphp
                            <th
                                class="{{ $column === 'document_number' ? 'w-[170px]' : ($column === 'department' ? 'w-[150px]' : ($column === 'status' ? 'w-[104px]' : (in_array($column, ['created', 'effective'], true) ? 'w-[112px]' : ($column === 'expiry' ? 'w-[150px]' : '')))) }} p-3 font-medium {{ $column === 'created' ? 'text-center' : '' }}"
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
                        {{-- Mouse shortcut; keyboard users have the View button. --}}
                        <tr
                            wire:key="document-row-{{ $row['id'] }}"
                            data-href="{{ route('documents.show', ['document' => $row['uuid']]) }}"
                            x-on:click="
                                if ($event.target.closest('a, button, input, [data-no-row-click]') || window.getSelection().toString()) return;
                                $event.ctrlKey || $event.metaKey ? window.open($el.dataset.href, '_blank') : window.location.assign($el.dataset.href)
                            "
                            class="cursor-pointer border-b align-top transition-colors last:border-0 {{ $row['row_class'] ?? '' }}"
                        >
                            <td class="cursor-default p-3 align-top" data-no-row-click>
                                <input
                                    type="checkbox"
                                    aria-label="Select {{ $row['id'] }}"
                                    wire:click="toggleSelected({{ $row['id'] }})"
                                    @checked(in_array((int) $row['id'], $selectedIds, true))
                                >
                            </td>
                            <td class="whitespace-normal p-3 align-top">
                                <div class="font-medium break-words">{{ ($row['document_number'] ?? '') !== '' ? $row['document_number'] : '(No Document Number)' }}</div>
                                @if (! empty($row['parent_doc']))
                                    <div class="text-xs text-muted-foreground">Parent: {{ $row['parent_doc']['document_number'] ?? '' }}</div>
                                @endif
                                @if (! empty($row['is_canceled']))
                                    <span class="badge mt-1" data-variant="destructive">Canceled</span>
                                @endif
                            </td>
                            <td class="whitespace-normal p-3 align-top">
                                <div class="font-medium">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                            </td>
                            <td class="whitespace-nowrap p-3 align-top">{{ $row['org_code'] ?? '' }}</td>
                            <td class="whitespace-nowrap p-3 align-top">
                                <span class="badge {{ $row['status_badge_class'] ?? '' }}" data-variant="outline">{{ $row['status_label'] ?? '' }}</span>
                            </td>
                            <td class="whitespace-nowrap p-3 text-center align-top">
                                <div>{{ $row['created_date'] ?? '' }}</div>
                                <div class="text-xs text-muted-foreground">{{ $row['created_time'] ?? '' }}</div>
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
                            <td class="cursor-default whitespace-normal p-3 align-top" data-no-row-click>
                                <div class="flex flex-wrap gap-1">
                                    <a
                                        href="{{ route('documents.show', ['document' => $row['uuid']]) }}"
                                        class="btn"
                                        data-variant="outline"
                                        data-size="sm"
                                    >View</a>
                                    <a
                                        href="{{ route('documents.edit', ['document' => $row['uuid']]) }}"
                                        class="btn"
                                        data-variant="outline"
                                        data-size="sm"
                                    >Edit</a>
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
                                        x-on:click="$dispatch('confirm-delete', { message: 'Delete this document? This cannot be undone.', action: () => $wire.deleteAgreement('{{ $row['uuid'] }}') })"
                                    >Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="whitespace-normal p-8 text-center text-muted-foreground">No documents found.</td>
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
