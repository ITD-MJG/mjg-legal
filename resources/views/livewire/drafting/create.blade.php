<div class="space-y-5">
    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Tambah Log Drafting / Review</h1>
    </div>
    <form wire:submit="save" class="space-y-6">
        @include('livewire.documents.partials.drafting-form')
        <div class="grid gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
            @include('livewire.documents.partials.form', ['isEdit' => false, 'fixedType' => true])
            @include('livewire.documents.partials.agreement-form', ['isEdit' => false])
        </div>
        <div class="flex items-center justify-start gap-3">
            <a href="{{ route('drafting.index') }}" class="btn" data-variant="outline">Batal</a>
            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan</button>
        </div>
    </form>
</div>
