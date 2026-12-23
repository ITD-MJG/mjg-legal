<div class="space-y-5">
    <div class="space-y-3">
        <a href="{{ route('documents.index') }}" class="btn w-fit" data-variant="outline">
            <x-heroicon name="arrow-left" class="size-4" />
            <span>Back</span>
        </a>
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Add New Document</h1>
            <p class="text-sm text-muted-foreground">Create a new legal document record.</p>
        </div>
    </div>
    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
            @include('livewire.documents.partials.form', ['isEdit' => false])
            @include('livewire.documents.partials.agreement-form', ['isEdit' => false])
        </div>
        @include('livewire.documents.partials.drafting-form')
        <div class="flex items-center justify-start gap-3">
            <a href="{{ route('documents.index') }}" class="btn" data-variant="outline">Cancel</a>
            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Save Document</button>
        </div>
    </form>
</div>
