<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Add New Document</h1>
            <p class="text-sm text-muted-foreground">Create a new legal document record.</p>
        </div>
        <a href="{{ route('documents.index') }}" class="btn" data-variant="outline">Back to Documents</a>
    </div>
    <form wire:submit="save" class="space-y-6">
        @include('livewire.documents.partials.form', ['isEdit' => false])
        @include('livewire.documents.partials.drafting-form')
        @include('livewire.documents.partials.agreement-form', ['isEdit' => false])
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('documents.index') }}" class="btn" data-variant="outline">Cancel</a>
            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Save Document</button>
        </div>
    </form>
</div>
