<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-semibold">Email SMTP Settings</h1>
        <p class="text-sm text-muted-foreground">Configure the outgoing mail server for deadline notifications.</p>
    </div>

    @if (! empty($smtpStatus))
        <section class="card">
            <div class="p-4 text-sm">
                <span class="font-medium">SMTP Status:</span>
                {{ $smtpStatus['message'] ?? ($smtpStatus['status'] ?? (($smtpStatus['configured'] ?? false) ? 'Configured' : 'Not configured')) }}
            </div>
        </section>
    @endif

    <form wire:submit="save">
        <section class="card">
            <header class="border-b pb-4">
                <h2>SMTP Configuration</h2>
            </header>
            <section class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2" role="group">
                    <div class="field" data-orientation="horizontal">
                        <input id="smtp_enabled" type="checkbox" role="switch" wire:model="smtp_enabled">
                        <label for="smtp_enabled" class="font-normal">Enable SMTP Email Sending</label>
                    </div>
                    @error('smtp_enabled')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_host">SMTP Host</label>
                    <input id="smtp_host" type="text" wire:model="smtp_host" class="input w-full">
                    @error('smtp_host')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_port">SMTP Port</label>
                    <input id="smtp_port" type="number" wire:model="smtp_port" class="input w-full">
                    @error('smtp_port')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_encryption">Encryption</label>
                    <select id="smtp_encryption" wire:model="smtp_encryption" class="select w-full">
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                        <option value="">None</option>
                    </select>
                    @error('smtp_encryption')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_username">SMTP Username</label>
                    <input id="smtp_username" type="text" wire:model="smtp_username" class="input w-full">
                    @error('smtp_username')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="smtp_password">SMTP Password</label>
                    <input id="smtp_password" type="password" wire:model="smtp_password" class="input w-full" placeholder="Leave blank to keep existing password">
                    @error('smtp_password')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="sender_name">Sender Name</label>
                    <input id="sender_name" type="text" wire:model="sender_name" class="input w-full">
                    @error('sender_name')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="sender_email">Sender Email</label>
                    <input id="sender_email" type="email" wire:model="sender_email" class="input w-full">
                    @error('sender_email')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Save SMTP Settings</button>
                </div>
            </section>
        </section>
    </form>

    <form wire:submit="test">
        <section class="card">
            <header class="border-b pb-4">
                <h2>Send Test Email</h2>
            </header>
            <section class="flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1 space-y-1" role="group">
                    <label for="test_to_email">Recipient Email</label>
                    <input id="test_to_email" type="email" wire:model="test_to_email" class="input w-full" required>
                    @error('test_to_email')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn" data-variant="outline" wire:loading.attr="disabled" wire:target="test">Send Test Email</button>
            </section>
        </section>
    </form>
</div>
