<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Edit Document Type</h1>
            <p class="text-sm text-muted-foreground">Update the title and active state of this document type.</p>
        </div>
        <a href="{{ route('documents.types.index') }}" class="btn" data-variant="outline">Back to Document Types</a>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card">
            <header class="border-b pb-4">
                <h2>Document type details</h2>
            </header>
            <section class="space-y-4">
                <div role="group" class="field">
                    <label for="code">Document Code</label>
                    <input id="code" type="text" value="{{ $documentType->code }}" readonly>
                    <p>The document code is permanent and cannot be changed.</p>
                </div>

                @error('title')
                    <div role="group" class="field" data-invalid>
                        <label for="title">Title</label>
                        <input
                            id="title"
                            type="text"
                            wire:model="title"
                            maxlength="255"
                            aria-invalid="true"
                            aria-describedby="title-error"
                            required
                        >
                        <p id="title-error" role="alert">{{ $message }}</p>
                    </div>
                @else
                    <div role="group" class="field">
                        <label for="title">Title</label>
                        <input id="title" type="text" wire:model="title" maxlength="255" required>
                    </div>
                @enderror

                <div role="group" class="field" data-orientation="horizontal">
                    <input id="is_active" type="checkbox" role="switch" wire:model="is_active" @disabled($isSystem || $inUse)>
                    <label for="is_active" class="font-normal">Active</label>
                </div>
                @if ($isSystem)
                    <p class="text-xs text-muted-foreground">System document types are always active.</p>
                @elseif ($inUse)
                    <p class="text-xs text-muted-foreground">Document types assigned to documents cannot be deactivated.</p>
                @endif
                @error('is_active')
                    <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                @enderror
            </section>
            <footer class="justify-end gap-2">
                <a href="{{ route('documents.types.index') }}" class="btn" data-variant="outline">Cancel</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Save Document Type</button>
            </footer>
        </section>
    </form>
</div>
