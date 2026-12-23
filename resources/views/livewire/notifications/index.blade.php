<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Deadline Monitoring</h1>
            <p class="text-sm text-muted-foreground">Documents expiring within 90 days and notification logs.</p>
        </div>
        @if ($canRunScan)
            <button type="button" class="btn" data-variant="outline" wire:click="runNow" wire:loading.attr="disabled" wire:target="runNow">Run Notification Scan Now</button>
        @endif
    </div>

    @if ($smtpStatus !== [] && (($smtpStatus['ready'] ?? null) === false || ($smtpStatus['enabled'] ?? null) === false || ($smtpStatus['configured'] ?? null) === false))
        <div role="alert" class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-300">
            <div>SMTP notifications are not fully configured. <a href="{{ route('smtp.settings') }}" class="underline">Open SMTP Settings</a></div>
        </div>
    @endif

    <h2 class="text-lg font-semibold">Upcoming Deadlines (H-90 to H-0)</h2>
    <section class="card gap-0 overflow-visible py-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyFilters">
                <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                <input id="deadline-q" type="search" wire:model="q" class="input w-full pl-8"
                    placeholder="Document no, title, customer..." aria-label="Document no, title, customer...">
            </form>
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <x-filter-popover name="deadlines" :count="(int) ($dept !== 'ALL') + (int) ($company !== 'ALL') + (int) ($docType !== 'ALL')" class="w-72">
                    <div class="space-y-1">
                        <label for="filter-dept" class="field-label text-xs">Department</label>
                        <select id="filter-dept" wire:model="dept" class="select w-full">
                            <option value="ALL">All Departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department['kode_dept'] }}">{{ $department['kode_dept'] }} - {{ $department['nama_dept'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="filter-company" class="field-label text-xs">Company</label>
                        <select id="filter-company" wire:model="company" class="select w-full">
                            <option value="ALL">All Companies</option>
                            @foreach ($companyOptions as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="filter-docType" class="field-label text-xs">Document Type</label>
                        <select id="filter-docType" wire:model="docType" class="select w-full">
                            <option value="ALL">All Types</option>
                            @foreach ($documentTypes as $type)
                                <option value="{{ $type['code'] }}">{{ $type['title'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-filter-popover>
            </div>
        </div>

        <div class="overflow-x-auto px-0">
            <div class="table-container">
                <table class="table w-full min-w-[980px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <x-sortable-th label="Document No" column="document_number" :sort-column="$sort" :sort-dir="$dir" class="w-[170px] p-3 font-medium" />
                            <x-sortable-th label="Detail" column="detail" :sort-column="$sort" :sort-dir="$dir" class="p-3 font-medium" />
                            <x-sortable-th label="Department/Company" column="department" :sort-column="$sort" :sort-dir="$dir" class="w-[150px] p-3 font-medium" />
                            <x-sortable-th label="Status" column="status" :sort-column="$sort" :sort-dir="$dir" class="w-[104px] p-3 font-medium" />
                            <x-sortable-th label="Effective" column="effective" :sort-column="$sort" :sort-dir="$dir" class="w-[112px] p-3 font-medium" />
                            <x-sortable-th label="Expiry" column="expiry" :sort-column="$sort" :sort-dir="$dir" class="w-[150px] p-3 font-medium" />
                            <th class="p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($upcomingH as $row)
                            <tr wire:key="deadline-{{ $row['id'] }}" class="border-b align-top transition-colors last:border-0 {{ $row['row_class'] ?? '' }}">
                                <td class="whitespace-normal p-3 align-top">
                                    <a href="{{ route('documents.show', ['document' => $row['uuid']]) }}" class="font-medium break-words underline-offset-2 hover:underline">{{ ($row['document_number'] ?? '') !== '' ? $row['document_number'] : '(No Document Number)' }}</a>
                                    @if (! empty($row['parent_doc']))
                                        <div class="text-xs text-muted-foreground">Parent: {{ $row['parent_doc']['document_number'] ?? '' }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-normal p-3 align-top">
                                    <div class="font-medium">{{ ($row['customer'] ?? '') !== '' ? $row['customer'] : ($row['document_title'] ?? '') }}</div>
                                    <div class="text-xs text-muted-foreground">{{ $row['document_title'] ?? '' }}</div>
                                    @if (! empty($row['product_description']))
                                        <div class="text-xs text-muted-foreground">Product: {{ $row['product_description'] }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap p-3 align-top">{{ $row['org_code'] ?? '' }}</td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <span class="badge {{ $row['status_badge_class'] ?? '' }}" data-variant="outline">{{ $row['status_label'] ?? '' }}</span>
                                </td>
                                <td class="whitespace-nowrap p-3 align-top">{{ $row['effective_formatted'] ?? '' }}</td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <div>{{ $row['expiry_formatted'] ?? '' }}</div>
                                    <div class="text-xs font-medium text-amber-700 dark:text-amber-400">{{ $row['expiry_info']['label'] ?? '' }}</div>
                                </td>
                                <td class="whitespace-nowrap p-3 align-top">
                                    <a href="{{ route('documents.show', ['document' => $row['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="whitespace-normal p-8 text-center text-muted-foreground">No upcoming deadlines.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="px-4 pb-3">
            <x-table-pagination :paginator="$deadlinePaginator" :per-page="$perPage" />
        </div>
    </section>

    <h2 class="text-lg font-semibold">Email Logs</h2>
    <section class="card gap-0 overflow-visible py-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyLogFilters">
                <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                <input id="log-q" type="search" wire:model="logQ" class="input w-full pl-8"
                    placeholder="Subject, recipient, document..." aria-label="Subject, recipient, document...">
            </form>
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <button type="button" class="btn" data-variant="outline" wire:click="markAllAsRead">Mark as Read</button>
                @if ($canClearAllLogs)
                    <button type="button" class="btn" data-variant="outline" x-on:click="$dispatch('confirm-delete', { title: 'Confirm Clear', label: 'Clear', message: @js('Clear all email logs?'), action: () => $wire.clearLogs() })">Clear All</button>
                @endif
                <x-filter-popover name="logs" :count="(int) ($logRead !== 'all') + (int) ($logType !== '')" apply="applyLogFilters" reset="resetLogFilters" class="w-72">
                    <div class="space-y-1">
                        <label for="filter-logRead" class="field-label text-xs">Read State</label>
                        <select id="filter-logRead" wire:model="logRead" class="select w-full">
                            <option value="all">All</option>
                            <option value="unread">Unread</option>
                            <option value="read">Read</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="filter-logType" class="field-label text-xs">Type</label>
                        <select id="filter-logType" wire:model="logType" class="select w-full">
                            <option value="">All Types</option>
                            @foreach ($logTypes as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-filter-popover>
            </div>
        </div>

        <div class="overflow-x-auto px-0">
            <div class="table-container">
                <table class="table w-full min-w-[1100px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <x-sortable-th label="Sent At" column="sent_at" :sort-column="$logSort" :sort-dir="$logDir" action="sortLogs" class="p-3 font-medium" />
                            <x-sortable-th label="Document" column="document" :sort-column="$logSort" :sort-dir="$logDir" action="sortLogs" class="p-3 font-medium" />
                            <x-sortable-th label="Recipient" column="recipient" :sort-column="$logSort" :sort-dir="$logDir" action="sortLogs" class="p-3 font-medium" />
                            <x-sortable-th label="Type" column="type" :sort-column="$logSort" :sort-dir="$logDir" action="sortLogs" class="p-3 font-medium" />
                            <x-sortable-th label="Subject" column="subject" :sort-column="$logSort" :sort-dir="$logDir" action="sortLogs" class="p-3 font-medium" />
                            <x-sortable-th label="Status" column="status" :sort-column="$logSort" :sort-dir="$logDir" action="sortLogs" class="p-3 font-medium" />
                            <th class="p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($emailLogs as $log)
                            <tr wire:key="email-log-{{ $log['id'] }}" class="border-b align-top last:border-0 {{ $log['is_read'] ? '' : 'bg-muted/30' }}">
                                <td class="whitespace-normal p-3 align-top">{{ $log['sent_at'] ?? $log['created_at'] ?? '' }}</td>
                                <td class="whitespace-normal p-3 align-top">
                                    <a href="{{ route('documents.show', ['document' => $log['agreement_uuid'] ?? $log['agreement_id']]) }}" class="underline">{{ $log['document_number'] ?? $log['agreement_id'] }}</a>
                                    <div class="text-xs text-muted-foreground">{{ $log['customer'] ?? '' }}</div>
                                </td>
                                <td class="whitespace-normal p-3 align-top">{{ $log['recipient_email'] ?? '' }}</td>
                                <td class="whitespace-normal p-3 align-top">{{ $log['tipe_notif'] ?? '' }}</td>
                                <td class="whitespace-normal p-3 align-top">
                                    <div>{{ $log['subject'] ?? '' }}</div>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium {{ $log['is_read'] ? 'bg-muted text-muted-foreground' : 'bg-primary/15 text-primary' }}">{{ $log['is_read'] ? 'Read' : 'Unread' }}</span>
                                </td>
                                <td class="whitespace-normal p-3 align-top">{{ $log['status_kirim'] ?? '' }}</td>
                                <td class="whitespace-normal p-3 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="openPreview({{ $log['id'] }})">Preview</button>
                                    @if ($log['can_modify'])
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
                                                x-on:click="$dispatch('confirm-delete', { title: 'Confirm Clear', label: 'Clear', message: @js('Clear this email log?'), action: () => $wire.clearLog({{ $log['id'] }}) })"
                                            >Clear</button>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-muted-foreground">No email logs yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="px-4 pb-3">
            <x-table-pagination :paginator="$logPaginator" :per-page="$logPerPage" model="logPerPage" />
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
