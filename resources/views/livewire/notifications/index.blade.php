<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">Deadline Monitoring</h1>
            <p class="text-sm text-muted-foreground">Documents expiring within 90 days and notification logs.</p>
        </div>
        <div class="flex gap-2">
            @if ($canRunScan)
                <button type="button" class="btn" data-variant="outline" wire:click="runNow" wire:loading.attr="disabled" wire:target="runNow">Run Notification Scan Now</button>
            @endif
            @if ($canManageSmtp)
                <a href="{{ route('smtp.settings') }}" class="btn" data-variant="outline">Email SMTP Settings</a>
            @endif
        </div>
    </div>

    @if ($smtpStatus !== [] && (($smtpStatus['ready'] ?? null) === false || ($smtpStatus['enabled'] ?? null) === false || ($smtpStatus['configured'] ?? null) === false))
        <div role="alert" class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-300">
            <div>SMTP notifications are not fully configured. <a href="{{ route('smtp.settings') }}" class="underline">Open SMTP Settings</a></div>
        </div>
    @endif

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3">
            <h2 class="text-sm font-semibold">Upcoming Deadlines (H-90 to H-0)</h2>
        </header>
        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="p-2 font-medium">Document No</th>
                            <th class="p-2 font-medium">Customer / Title</th>
                            <th class="p-2 font-medium">Department</th>
                            <th class="p-2 font-medium">Expiry</th>
                            <th class="p-2 font-medium">Days Left</th>
                            <th class="p-2 font-medium">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($upcomingH as $item)
                            <tr wire:key="deadline-{{ $item['id'] ?? $item['uuid'] }}" class="border-b last:border-0">
                                <td class="whitespace-normal p-2 font-medium">{{ ($item['document_number'] ?? '') !== '' ? $item['document_number'] : '-' }}</td>
                                <td class="whitespace-normal p-2">{{ ($item['customer'] ?? '') !== '' ? $item['customer'] : ($item['document_title'] ?? '') }}</td>
                                <td class="whitespace-normal p-2">{{ $item['department'] ?? '' }}</td>
                                <td class="whitespace-normal p-2">{{ $item['expiry_date'] ?? '' }}</td>
                                <td class="p-2"><span class="badge" data-variant="outline">{{ $item['sisa_hari'] ?? 0 }} days</span></td>
                                <td class="p-2"><a href="{{ route('documents.show', ['document' => $item['uuid']]) }}" class="underline">View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-muted-foreground">No upcoming deadlines.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card">
        <header class="border-b pb-4">
            <h2>Notification Recipients</h2>
        </header>
        <section class="space-y-4">
            @if ($canManageRecipients)
                <form class="grid gap-3 md:grid-cols-4" wire:submit="addRecipient">
                    <div class="space-y-1" role="group">
                        <label for="recipient_email" class="text-xs">Email</label>
                        <input id="recipient_email" type="email" wire:model="email" class="input w-full" required>
                        @error('email')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="recipient_label" class="text-xs">Label</label>
                        <input id="recipient_label" type="text" wire:model="label" class="input w-full">
                        @error('label')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="recipient_department" class="text-xs">Department</label>
                        <select id="recipient_department" wire:model="department" class="select w-full">
                            <option value="">All / None</option>
                            @foreach ($recipientDepts as $d)
                                <option value="{{ $d['kode_dept'] ?? '' }}">{{ $d['kode_dept'] ?? '' }} - {{ $d['nama_dept'] ?? '' }}</option>
                            @endforeach
                        </select>
                        @error('department')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="btn w-full" wire:loading.attr="disabled" wire:target="addRecipient">Add Recipient</button>
                    </div>
                </form>
            @endif

            <div class="table-container">
                <table class="table w-full text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="p-2 font-medium">Email</th>
                            <th class="p-2 font-medium">Label</th>
                            <th class="p-2 font-medium">Department</th>
                            <th class="p-2 font-medium">Active</th>
                            <th class="p-2 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recipients as $rec)
                            <tr wire:key="recipient-{{ $rec['id'] }}" class="border-b last:border-0">
                                <td class="whitespace-normal p-2">{{ $rec['email'] }}</td>
                                <td class="whitespace-normal p-2">{{ $rec['label'] }}</td>
                                <td class="whitespace-normal p-2">{{ ($rec['department'] ?? '') !== '' ? $rec['department'] : '-' }}</td>
                                <td class="whitespace-normal p-2">{{ ! empty($rec['is_active']) ? 'Yes' : 'No' }}</td>
                                <td class="p-2">
                                    <div class="flex gap-2">
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="outline"
                                            data-size="sm"
                                            wire:click="toggleRecipient('{{ $rec['uuid'] }}')"
                                        >{{ ! empty($rec['is_active']) ? 'Disable' : 'Enable' }}</button>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            wire:click="deleteRecipient('{{ $rec['uuid'] }}')"
                                            wire:confirm="Delete this recipient?"
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-4 text-center text-muted-foreground">No recipients.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
            <h2 class="text-sm font-semibold">Email Logs</h2>
            <div class="flex flex-wrap items-center gap-1">
                <button
                    type="button"
                    class="btn"
                    data-variant="outline"
                    data-size="sm"
                    wire:click="markAllAsRead"
                >Mark as Read</button>
                @if ($canClearAllLogs)
                    <button
                        type="button"
                        class="btn"
                        data-variant="outline"
                        data-size="sm"
                        wire:click="clearLogs"
                        wire:confirm="Clear all email logs?"
                    >Clear All</button>
                @endif
            </div>
        </header>
        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="p-2 font-medium">Sent At</th>
                            <th class="p-2 font-medium">Document</th>
                            <th class="p-2 font-medium">Recipient</th>
                            <th class="p-2 font-medium">Type</th>
                            <th class="p-2 font-medium">Subject</th>
                            <th class="p-2 font-medium">Status</th>
                            <th class="p-2 font-medium">Preview</th>
                            <th class="p-2 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($emailLogs as $log)
                            <tr wire:key="email-log-{{ $log['id'] }}" class="border-b align-top last:border-0 {{ $log['is_read'] ? '' : 'bg-muted/30' }}">
                                <td class="whitespace-normal p-2 align-top">{{ $log['sent_at'] ?? $log['created_at'] ?? '' }}</td>
                                <td class="whitespace-normal p-2 align-top">
                                    <a href="{{ route('documents.show', ['document' => $log['agreement_uuid'] ?? $log['agreement_id']]) }}" class="underline">{{ $log['document_number'] ?? $log['agreement_id'] }}</a>
                                    <div class="text-xs text-muted-foreground">{{ $log['customer'] ?? '' }}</div>
                                </td>
                                <td class="whitespace-normal p-2 align-top">{{ $log['recipient_email'] ?? '' }}</td>
                                <td class="whitespace-normal p-2 align-top">{{ $log['tipe_notif'] ?? '' }}</td>
                                <td class="whitespace-normal p-2 align-top">
                                    <div>{{ $log['subject'] ?? '' }}</div>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium {{ $log['is_read'] ? 'bg-muted text-muted-foreground' : 'bg-primary/15 text-primary' }}">{{ $log['is_read'] ? 'Read' : 'Unread' }}</span>
                                </td>
                                <td class="whitespace-normal p-2 align-top">{{ $log['status_kirim'] ?? '' }}</td>
                                <td class="whitespace-normal p-2 align-top">
                                    <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="openPreview({{ $log['id'] }})">Preview</button>
                                </td>
                                <td class="whitespace-normal p-2 align-top">
                                    @if ($log['can_modify'])
                                        <div class="flex flex-wrap gap-1">
                                            <button
                                                type="button"
                                                class="btn"
                                                data-variant="outline"
                                                data-size="sm"
                                                wire:click="markAsRead({{ $log['id'] }})"
                                                @disabled($log['is_read'])
                                            >Mark as Read</button>
                                            <button
                                                type="button"
                                                class="btn"
                                                data-variant="destructive"
                                                data-size="sm"
                                                wire:click="clearLog({{ $log['id'] }})"
                                                wire:confirm="Clear this email log?"
                                            >Clear</button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-6 text-center text-muted-foreground">No email logs yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <dialog
        id="email-preview-modal"
        class="dialog"
        aria-labelledby="email-preview-title"
        @if ($previewSubject !== null) open @endif
    >
        <form class="sm:max-w-2xl" wire:submit="closePreview">
            <header>
                <h2 id="email-preview-title">Email Preview</h2>
            </header>
            <section class="max-h-[70vh] space-y-2 overflow-auto">
                <div class="text-sm font-medium">{{ $previewSubject }}</div>
                <iframe srcdoc="{{ $previewHtml }}" class="h-[55vh] w-full rounded border" sandbox="" title="Email preview"></iframe>
            </section>
            <footer>
                <button type="button" class="btn" data-variant="outline" wire:click="closePreview">Close</button>
            </footer>
        </form>
    </dialog>
</div>
