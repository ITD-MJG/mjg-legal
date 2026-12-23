<div class="space-y-8">
    <div class="mx-auto max-w-3xl space-y-2 pt-4 text-center" data-testid="dashboard-welcome">
        <h1 class="!mb-4 text-3xl font-semibold tracking-tight sm:text-4xl">
            Selamat Datang, {{ auth()->user()?->nama_lengkap ?: (auth()->user()?->kode_singkatan ?: 'User') }}! {{ $greetingEmoji }}
        </h1>
        <p class="sr-only">Selamat datang di Dashboard Monitoring Sistem Arsip Legal</p>
        <p class="text-lg text-muted-foreground sm:text-xl">{{ $encouragement }}</p>
        @can('create', \App\Models\Agreement::class)
            <div class="flex flex-wrap items-center justify-center gap-2 pt-6">
                <a href="{{ route('documents.create') }}" class="btn !h-auto !px-5 !py-2" data-variant="primary" wire:navigate>
                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    <span>Create Document</span>
                </a>
            </div>
        @endcan
    </div>

    @include('livewire.documents.partials.overview')
    @include('livewire.documents.partials.table')
    @include('livewire.documents.partials.pagination')
    @include('livewire.documents.partials.modals')
</div>
