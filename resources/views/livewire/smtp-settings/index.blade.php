<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-semibold">Pengaturan SMTP email</h1>
        <p class="text-sm text-muted-foreground">Atur server email keluar untuk notifikasi tenggat.</p>
    </div>

    @if (! empty($smtpStatus))
        <section class="card">
            <div class="p-4 text-sm">
                <span class="font-medium">Status SMTP:</span>
                {{ $smtpStatus['message'] ?? ($smtpStatus['status'] ?? (($smtpStatus['configured'] ?? false) ? 'Terkonfigurasi' : 'Belum dikonfigurasi')) }}
            </div>
        </section>
    @endif

    <form wire:submit="save">
        <section class="card">
            <header class="border-b pb-4">
                <h2>Konfigurasi SMTP</h2>
            </header>
            <section class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2" role="group">
                    <div class="field" data-orientation="horizontal">
                        <input id="smtp_enabled" type="checkbox" role="switch" wire:model="smtp_enabled">
                        <label for="smtp_enabled" class="font-normal">Aktifkan pengiriman email SMTP</label>
                    </div>
                    @error('smtp_enabled')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_host">Host SMTP</label>
                    <input id="smtp_host" type="text" wire:model="smtp_host" class="input w-full">
                    @error('smtp_host')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_port">Port SMTP</label>
                    <input id="smtp_port" type="number" wire:model="smtp_port" class="input w-full">
                    @error('smtp_port')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_encryption">Enkripsi</label>
                    <select id="smtp_encryption" wire:model="smtp_encryption" class="select w-full">
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                        <option value="">Tanpa enkripsi</option>
                    </select>
                    @error('smtp_encryption')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_username">Nama pengguna SMTP</label>
                    <input id="smtp_username" type="text" wire:model="smtp_username" class="input w-full">
                    @error('smtp_username')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_password">Kata sandi SMTP</label>
                    <input id="smtp_password" type="password" wire:model="smtp_password" class="input w-full" placeholder="Kosongkan untuk mempertahankan kata sandi saat ini">
                    @error('smtp_password')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="sender_name">Nama pengirim</label>
                    <input id="sender_name" type="text" wire:model="sender_name" class="input w-full">
                    @error('sender_name')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="sender_email">Email pengirim</label>
                    <input id="sender_email" type="email" wire:model="sender_email" class="input w-full">
                    @error('sender_email')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan pengaturan SMTP</button>
                </div>
            </section>
        </section>
    </form>

    <form wire:submit="test">
        <section class="card">
            <header class="border-b pb-4">
                <h2>Kirim email uji</h2>
            </header>
            <section class="flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1 space-y-1" role="group">
                    <label for="test_to_email">Email penerima</label>
                    <input id="test_to_email" type="email" wire:model="test_to_email" class="input w-full" required>
                    @error('test_to_email')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn" data-variant="outline" wire:loading.attr="disabled" wire:target="test">Kirim email uji</button>
            </section>
        </section>
    </form>
</div>
