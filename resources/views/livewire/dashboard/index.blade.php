<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">
                Selamat Datang, {{ auth()->user()?->nama_lengkap ?: (auth()->user()?->kode_singkatan ?: 'User') }}!
            </h1>
            <p class="text-sm text-muted-foreground">Selamat datang di Dashboard Monitoring Sistem Arsip Legal</p>
        </div>
    </div>

    @include('livewire.documents.partials.overview')
    @include('livewire.documents.partials.table')
    @include('livewire.documents.partials.pagination')
    @include('livewire.documents.partials.modals')
</div>
