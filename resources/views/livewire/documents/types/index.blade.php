<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Document Types</h1>
            <p class="text-sm text-muted-foreground">Manage document types used to classify legal documents.</p>
        </div>
        <a href="{{ route('documents.types.create') }}" class="btn">
            + Add Document Type
        </a>
    </div>

    <section class="card" aria-labelledby="document-types-list-heading">
        <header class="border-b pb-4">
            <h2 id="document-types-list-heading">Document type list</h2>
            <p>{{ $documentTypes->count() }} document type(s)</p>
        </header>
        <section class="px-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr class="text-muted-foreground text-xs">
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Documents</th>
                            <th class="px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documentTypes as $documentType)
                            <tr wire:key="document-type-{{ $documentType->uuid }}">
                                <td class="px-4 py-3 font-medium">{{ $documentType->code }}</td>
                                <td class="px-4 py-3 whitespace-normal">{{ $documentType->title }}</td>
                                <td class="px-4 py-3">
                                    @if ($documentType->is_active)
                                        <span class="badge" data-variant="secondary">Active</span>
                                    @else
                                        <span class="badge" data-variant="outline">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ $documentType->agreements_count }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="{{ route('documents.types.edit', ['documentType' => $documentType]) }}" class="btn" data-variant="outline" data-size="sm">
                                            Edit
                                        </a>
                                        @if (! in_array($documentType->code, $systemCodes, true))
                                            <button
                                                type="button"
                                                class="btn"
                                                data-variant="destructive"
                                                data-size="sm"
                                                x-on:click="$dispatch('confirm-delete', { message: @js('Delete document type '.$documentType->code.'? This cannot be undone.'), action: () => $wire.delete('{{ $documentType->uuid }}') })"
                                            >
                                                Delete
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No document types found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
</div>
