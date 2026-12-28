<div class="space-y-5">
    <div class="space-y-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Tambah Dokumen</h1>
        </div>
    </div>
    <form wire:submit="save" class="space-y-6">
        @if ($draftOptions !== [])
            <section class="card">
                <section class="space-y-1" role="group">
                    <label for="drafting_review_id">Log Draft</label>
                    {{-- basecoat owns this markup after init, hence wire:ignore. --}}
                    <div class="combobox w-full" data-auto-highlight="true" wire:ignore x-data
                        x-on:change="if ($event.detail) $wire.set('drafting_review_id', $event.detail.value)"
                        x-on:focusout="
                            if ($el.contains($event.relatedTarget) || $el.querySelector('input[type=hidden]').value) return;
                            if ($el.querySelector('[role=combobox]').value.trim()) $el.value = String($wire.drafting_review_id);
                            else $wire.set('drafting_review_id', '');
                        ">
                        <input id="drafting_review_id" type="text" role="combobox" class="input w-full pr-8" placeholder="-- Pilih log draft (opsional) --" autocomplete="off" aria-autocomplete="list" aria-expanded="false" aria-controls="draft_listbox" x-on:keydown.enter.prevent>
                        <svg class="top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        <div data-popover aria-hidden="true">
                            <div id="draft_listbox" role="listbox" data-empty="Log draft tidak ditemukan.">
                                @foreach ($draftOptions as $id => $label)
                                    <div role="option" data-value="{{ $id }}">{{ $label }}</div>
                                @endforeach
                            </div>
                        </div>
                        <input type="hidden" value="{{ $drafting_review_id }}">
                    </div>
                    <p class="text-xs text-muted-foreground">Isian di bawah terisi dari log draft; ubah yang perlu saja.</p>
                    @error('drafting_review_id') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                </section>
            </section>
        @endif
        <div class="grid gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
            @include('livewire.documents.partials.form', ['isEdit' => false])
            @include('livewire.documents.partials.agreement-form', ['isEdit' => false])
        </div>
        @include('livewire.documents.partials.drafting-form')
        <div class="flex items-center justify-start gap-3">
            <a href="{{ route('documents.index') }}" class="btn" data-variant="outline">Batal</a>
            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan dokumen</button>
        </div>
    </form>
</div>
