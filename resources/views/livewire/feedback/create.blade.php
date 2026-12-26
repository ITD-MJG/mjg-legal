<div class="space-y-5">
    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight">Masukan</h1>
        <p class="text-sm text-muted-foreground">Kirim satu masukan untuk setiap temuan.</p>
    </div>

    <form wire:submit="send" class="max-w-2xl">
        <section class="card">
            <section class="space-y-4">
                <div class="space-y-1" role="group">
                    <label for="fitur">Fitur/halaman</label>
                    <select id="fitur" wire:model="fitur" class="select w-full" required>
                        <option value="">Pilih…</option>
                        @foreach (\App\Livewire\Feedback\Create::FITUR as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('fitur')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="jenis">Jenis temuan</label>
                    <select id="jenis" wire:model="jenis" class="select w-full" required>
                        <option value="">Pilih…</option>
                        @foreach (\App\Livewire\Feedback\Create::JENIS as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('jenis')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="penjelasan">Penjelasan</label>
                    <textarea id="penjelasan" wire:model="penjelasan" class="textarea w-full" rows="6" maxlength="5000" required placeholder="Apa yang terjadi, dan langkah sebelum temuan muncul"></textarea>
                    @error('penjelasan')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="gangguan">Tingkat gangguan</label>
                    <select id="gangguan" wire:model="gangguan" class="select w-full" required>
                        <option value="">Pilih…</option>
                        @foreach (\App\Livewire\Feedback\Create::GANGGUAN as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('gangguan')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="screenshot">Tangkapan layar (opsional, maks. 5 MB)</label>
                    <input id="screenshot" type="file" wire:model="screenshot" class="input w-full" accept="image/*">
                    <p wire:loading wire:target="screenshot" class="text-xs text-muted-foreground">Mengunggah…</p>
                    @error('screenshot')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                @error('send')
                    <p role="alert" class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </section>
            <footer class="justify-end">
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="send,screenshot">Kirim masukan</button>
            </footer>
        </section>
    </form>
</div>
