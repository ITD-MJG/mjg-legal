<div class="space-y-5" x-data x-on:pagehide.window="sessionStorage.setItem('drafting.listUrl', location.href)">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Log Drafting / Review</h1>
        </div>
        @can('create', [\App\Models\Agreement::class, 'DRAFTING_REVIEW'])
            <a href="{{ route('drafting.create') }}" class="btn">+ Tambah Log</a>
        @endcan
    </div>

    @include('livewire.drafting.table')
    @include('livewire.documents.partials.modals')
</div>
