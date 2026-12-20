<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Documents</h1>
            <p class="text-sm text-muted-foreground">Manage legal documents, monitor statuses, and track expiry dates.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('documents.create') }}" class="btn">+ Add New Document</a>
            @if ($permissions['canManageDepartments'] ?? false)
                <button type="button" class="btn" data-variant="outline" wire:click="openModal('department')">+ Add Department</button>
            @endif
        </div>
    </div>

    @include('livewire.documents.partials.overview')
    @include('livewire.documents.partials.table')
    @include('livewire.documents.partials.pagination')
    @include('livewire.documents.partials.modals')
</div>
