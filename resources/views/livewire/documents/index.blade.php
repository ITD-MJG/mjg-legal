<div class="space-y-5" x-data x-on:pagehide.window="sessionStorage.setItem('documents.listUrl', location.href)">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Dokumen</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('create-agreements')
                <a href="{{ route('documents.create') }}" class="btn">+ Tambah Dokumen</a>
            @endcan
        </div>
    </div>

    @include('livewire.documents.partials.expiry-stats')
    @include('livewire.documents.partials.table')
    @include('livewire.documents.partials.modals')
</div>
