<div class="space-y-8">
    <div class="mx-auto max-w-6xl space-y-2 pt-4 text-center" data-testid="dashboard-welcome">
        <h1 class="!mb-4 text-3xl font-semibold tracking-tight sm:text-4xl">
            Selamat Datang di {{ config('app.name') }}! {{ $greetingEmoji }}
        </h1>
        <p class="sr-only">Selamat datang di Dasbor Monitoring Sistem Arsip Legal</p>
        <p class="text-lg text-muted-foreground sm:text-xl">{{ $encouragement }}</p>
        <div class="flex flex-wrap items-center justify-center gap-2 has-[a]:pt-6">
            @can('create', \App\Models\Agreement::class)
                <a href="{{ route('documents.create') }}" class="btn !h-auto !px-5 !py-2" data-variant="primary" wire:navigate>
                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    <span>Tambah Dokumen</span>
                </a>
            @endcan
            @can('create', [\App\Models\Agreement::class, 'DRAFTING_REVIEW'])
                <a href="{{ route('drafting.create') }}" class="btn !h-auto !px-5 !py-2" data-variant="outline" wire:navigate>
                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" /></svg>
                    <span>Tambah Draft</span>
                </a>
            @endcan
        </div>
    </div>

    @include('livewire.documents.partials.expiry-stats')
    @include('livewire.documents.partials.table')
    @include('livewire.documents.partials.modals')
</div>
