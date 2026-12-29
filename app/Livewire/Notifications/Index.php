<?php

namespace App\Livewire\Notifications;

use App\Actions\Notifications\ClearLogs;
use App\Actions\Notifications\RunNotificationScan;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Models\User;
use App\Services\Agreements\AgreementPresenter;
use App\Services\Agreements\AgreementQuery;
use App\Services\DraftingReview\DraftingCatalog;
use App\Services\Notifications\DeadlineScanner;
use App\Services\Notifications\NotificationDispatcher;
use App\Support\PerPage;
use App\Support\Toast;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Pemantauan tenggat')]
class Index extends Component
{
    use WithPagination;

    private const SORTS = ['document_number', 'detail', 'department', 'status', 'effective', 'expiry'];

    private const LOG_SORTS = [
        'sent_at' => 'e.sent_at',
        'document' => 'a.document_number',
        'recipient' => 'e.recipient_email',
        'type' => 'e.tipe_notif',
        'subject' => 'e.subject',
        'status' => 'e.status_kirim',
    ];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'ALL')]
    public string $dept = 'ALL';

    #[Url(except: 'ALL')]
    public string $company = 'ALL';

    #[Url(as: 'doc_type', except: 'ALL')]
    public string $docType = 'ALL';

    #[Url(except: 'expiry')]
    public string $sort = 'expiry';

    #[Url(except: 'asc')]
    public string $dir = 'asc';

    #[Url(except: PerPage::DEFAULT)]
    public int $perPage = PerPage::DEFAULT;

    #[Url(as: 'log_q', except: '')]
    public string $logQ = '';

    #[Url(as: 'log_read', except: 'all')]
    public string $logRead = 'all';

    #[Url(as: 'log_type', except: '')]
    public string $logType = '';

    #[Url(as: 'log_sort', except: 'sent_at')]
    public string $logSort = 'sent_at';

    #[Url(as: 'log_dir', except: 'desc')]
    public string $logDir = 'desc';

    #[Url(as: 'log_per_page', except: PerPage::DEFAULT)]
    public int $logPerPage = PerPage::DEFAULT;

    public ?string $previewSubject = null;

    public ?string $previewHtml = null;

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-any-email-notifications')) {
            Toast::error('Akses ditolak. Anda tidak memiliki izin untuk melihat notifikasi.');
            $this->redirectRoute('documents.index');

            return;
        }

        try {
            app(DeadlineScanner::class)->run();
        } catch (\Throwable) {
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'dept', 'company', 'docType', 'perPage'], true)) {
            $this->resetPage('p');
        }
        if (in_array($property, ['logQ', 'logRead', 'logType', 'logPerPage'], true)) {
            $this->resetPage('logs');
        }
    }

    public function applyFilters(): void
    {
        $this->resetPage('p');
    }

    public function resetFilters(): void
    {
        $this->reset('q', 'dept', 'company', 'docType');
        $this->resetPage('p');
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, self::SORTS, true)) {
            return;
        }

        $this->dir = $this->sort === $column && $this->dir === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->resetPage('p');
    }

    public function applyLogFilters(): void
    {
        $this->resetPage('logs');
    }

    public function resetLogFilters(): void
    {
        $this->reset('logQ', 'logRead', 'logType');
        $this->resetPage('logs');
    }

    public function sortLogs(string $column): void
    {
        if (! isset(self::LOG_SORTS[$column])) {
            return;
        }

        $this->logDir = $this->logSort === $column && $this->logDir === 'asc' ? 'desc' : 'asc';
        $this->logSort = $column;
        $this->resetPage('logs');
    }

    public function runNow(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-any-email-notifications')) {
            $this->denyView();

            return;
        }

        if (! $user->can('create-email-notifications')) {
            Toast::error('Akses ditolak. Hanya Superadmin yang dapat menjalankan pemindaian pengingat secara manual.');
            $this->backToPage();

            return;
        }

        $results = app(RunNotificationScan::class)->execute();
        Toast::success('Pemindaian pengingat tenggat selesai: '.count($results).' email pengingat dikirim.');
        $this->backToPage();
    }

    public function clearLogs(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-any-email-notifications')) {
            $this->denyView();

            return;
        }

        app(ClearLogs::class)->execute($user);
        Toast::success('Riwayat log email berhasil dihapus.');
        $this->backToPage();
    }

    public function markAllAsRead(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-any-email-notifications')) {
            $this->denyView();

            return;
        }

        $query = EmailNotification::query()->where('is_read', false);
        if (! $user->can('delete-email-notifications')) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('recipient_code', strtoupper((string) $user->kode_singkatan));
            });
        }
        $query->update(['is_read' => true]);

        Toast::success('Semua notifikasi ditandai dibaca.');
        $this->backToPage();
    }

    public function markAsRead(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-any-email-notifications')) {
            $this->denyView();

            return;
        }

        $log = EmailNotification::find($logId);
        if (! $log || ! $this->canModifyLog($user, $log)) {
            Toast::error('Anda tidak memiliki izin untuk mengubah log email ini.');
            $this->backToPage();

            return;
        }

        if (! $log->is_read) {
            $log->is_read = true;
            $log->save();
        }
        Toast::success('Log email ditandai dibaca.');
        $this->backToPage();
    }

    public function clearLog(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-any-email-notifications')) {
            $this->denyView();

            return;
        }

        $log = EmailNotification::find($logId);
        if (! $log || ! $this->canModifyLog($user, $log)) {
            Toast::error('Anda tidak memiliki izin untuk menghapus log email ini.');
            $this->backToPage();

            return;
        }

        $log->delete();
        Toast::success('Log email dihapus.');
        $this->backToPage();
    }

    public function openPreview(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-any-email-notifications')) {
            $this->denyView();

            return;
        }

        $log = EmailNotification::find($logId);
        if (! $log || ! $user->can('viewLog', $log)) {
            Toast::error('Anda tidak memiliki izin untuk melihat pratinjau log email ini.');
            $this->backToPage();

            return;
        }

        $this->previewSubject = (string) $log->subject;
        $this->previewHtml = (string) $log->body_html;
    }

    public function closePreview(): void
    {
        $this->previewSubject = null;
        $this->previewHtml = null;
    }

    public function render()
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-any-email-notifications')) {
            return view('livewire.notifications.index', [
                'upcomingH' => [],
                'deadlinePaginator' => new LengthAwarePaginator([], 0, PerPage::DEFAULT),
                'departments' => [],
                'companyOptions' => [],
                'documentTypes' => [],
                'emailLogs' => [],
                'logPaginator' => new LengthAwarePaginator([], 0, PerPage::DEFAULT),
                'logTypes' => [],
                'smtpStatus' => [],
                'canRunScan' => false,
                'canClearAllLogs' => false,
            ]);
        }

        $deadlines = $this->deadlines($user);
        $logs = $this->logs($user);
        $allowedDocTypes = $user->allowedDocTypes();

        return view('livewire.notifications.index', [
            'upcomingH' => $deadlines['paginator']->items(),
            'deadlinePaginator' => $deadlines['paginator'],
            'departments' => Department::query()->orderBy('kode_dept')->get()->toArray(),
            'companyOptions' => $deadlines['companies'],
            'documentTypes' => DocumentType::active()->orderBy('id')->get()
                ->filter(fn (DocumentType $type) => in_array($type->code, $allowedDocTypes, true))
                ->values()->toArray(),
            'emailLogs' => $logs['paginator']->items(),
            'logPaginator' => $logs['paginator'],
            'logTypes' => $logs['types'],
            'smtpStatus' => app(NotificationDispatcher::class)->smtpStatus(),
            'canRunScan' => $user->can('create-email-notifications'),
            'canClearAllLogs' => $user->can('delete-email-notifications'),
        ]);
    }

    private function deadlines(User $user): array
    {
        $this->perPage = $this->pageSize($this->perPage);
        $all = collect(app(AgreementQuery::class)->upcomingDeadlineItems($user));
        $companies = $all->pluck('company_name')->filter()->unique()->sort()->values()->all();

        $needle = mb_strtolower(trim($this->q));
        $rows = $all
            ->when($this->dept !== 'ALL', fn ($rows) => $rows->where('department', $this->dept))
            ->when($this->company !== 'ALL', fn ($rows) => $rows->where('company_name', $this->company))
            ->when($this->docType !== 'ALL', fn ($rows) => $rows->filter(
                fn ($row) => ($row['doc_type'] ?: DocumentType::COOPERATION) === $this->docType
            ))
            ->when($needle !== '', fn ($rows) => $rows->filter(function ($row) use ($needle) {
                foreach (['document_number', 'customer', 'document_title', 'product_description', 'company_name', 'principal_name', 'issued_by'] as $column) {
                    if (str_contains(mb_strtolower((string) ($row[$column] ?? '')), $needle)) {
                        return true;
                    }
                }

                return false;
            }))
            ->sortBy(fn ($row) => match ($this->sort) {
                'document_number' => (string) $row['document_number'],
                'detail' => (string) ($row['customer'] ?: $row['document_title']),
                'department' => (string) $row['department'],
                'status' => (string) $row['status_proses'],
                'effective' => (string) $row['effective_date'],
                default => $row['sisa_hari'],
            }, SORT_REGULAR, $this->dir === 'desc')
            ->values();

        $page = $this->clampPage('p', $rows->count(), $this->perPage);
        $pageRows = $this->perPage === PerPage::ALL
            ? $rows->all()
            : $rows->forPage($page, $this->perPage)->values()->all();

        $meta = in_array(DocumentType::DRAFTING_REVIEW, $user->allowedDocTypes(), true)
            ? app(DraftingCatalog::class)->docMapAndSuggestions($pageRows)
            : ['doc_map' => [], 'suggestions' => []];
        $presented = app(AgreementPresenter::class)->presentRows(
            $pageRows,
            $meta['doc_map'],
            $meta['suggestions'],
            (string) $user->kode_singkatan
        );

        return [
            'paginator' => new LengthAwarePaginator($presented, $rows->count(), PerPage::size($this->perPage, $rows->count()), $page, ['pageName' => 'p']),
            'companies' => $companies,
        ];
    }

    private function logs(User $user): array
    {
        $this->logPerPage = $this->pageSize($this->logPerPage);
        $query = DB::table('email_notifications as e')
            ->leftJoin('agreements as a', 'a.id', '=', 'e.agreement_id');
        app(AgreementQuery::class)->visibleTo($query, $user, 'a');
        $types = (clone $query)->whereNotNull('e.tipe_notif')->distinct()->orderBy('e.tipe_notif')->pluck('e.tipe_notif')->all();

        $needle = trim($this->logQ);
        if ($needle !== '') {
            $query->where(function ($q) use ($needle) {
                foreach (['e.subject', 'e.recipient_email', 'a.document_number', 'a.customer'] as $column) {
                    $q->orWhere($column, 'LIKE', '%'.$needle.'%');
                }
            });
        }
        if (in_array($this->logRead, ['read', 'unread'], true)) {
            $query->where('e.is_read', $this->logRead === 'read');
        }
        if ($this->logType !== '') {
            $query->where('e.tipe_notif', $this->logType);
        }

        $total = (clone $query)->count();
        $page = $this->clampPage('logs', $total, $this->logPerPage);
        $query
            ->select('e.*', 'a.uuid as agreement_uuid', 'a.department', 'a.customer', 'a.document_title', 'a.document_number', 'a.expiry_date')
            ->orderBy(self::LOG_SORTS[$this->logSort] ?? 'e.sent_at', $this->logDir === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('e.id');
        if ($this->logPerPage !== PerPage::ALL) {
            $query->forPage($page, $this->logPerPage);
        }
        $rows = $query
            ->get()
            ->map(function ($r) use ($user) {
                $row = (array) $r;
                $row['is_read'] = (bool) ($row['is_read'] ?? false);
                $row['can_modify'] = $this->logBelongsToUser($user, $row)
                    || $user->can('delete-email-notifications');

                return $row;
            })->all();

        return [
            'paginator' => new LengthAwarePaginator($rows, $total, PerPage::size($this->logPerPage, $total), $page, ['pageName' => 'logs']),
            'types' => $types,
        ];
    }

    private function pageSize(int $size): int
    {
        return PerPage::normalize($size);
    }

    private function clampPage(string $name, int $total, int $perPage): int
    {
        $last = $perPage === PerPage::ALL ? 1 : max(1, (int) ceil($total / $perPage));
        if ($this->getPage($name) > $last) {
            $this->setPage($last, $name);
        }

        return max(1, (int) $this->getPage($name));
    }

    private function backToPage(): void
    {
        $this->redirectRoute('notifications.index', array_filter([
            'q' => $this->q,
            'dept' => $this->dept === 'ALL' ? null : $this->dept,
            'company' => $this->company === 'ALL' ? null : $this->company,
            'doc_type' => $this->docType === 'ALL' ? null : $this->docType,
            'sort' => $this->sort === 'expiry' ? null : $this->sort,
            'dir' => $this->dir === 'asc' ? null : $this->dir,
            'perPage' => $this->perPage === PerPage::DEFAULT ? null : $this->perPage,
            'p' => $this->getPage('p') > 1 ? $this->getPage('p') : null,
            'log_q' => $this->logQ,
            'log_read' => $this->logRead === 'all' ? null : $this->logRead,
            'log_type' => $this->logType,
            'log_sort' => $this->logSort === 'sent_at' ? null : $this->logSort,
            'log_dir' => $this->logDir === 'desc' ? null : $this->logDir,
            'log_per_page' => $this->logPerPage === PerPage::DEFAULT ? null : $this->logPerPage,
            'logs' => $this->getPage('logs') > 1 ? $this->getPage('logs') : null,
        ], static fn ($value) => $value !== null && $value !== ''));
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function canModifyLog(User $user, EmailNotification $log): bool
    {
        if (! $user->can('viewLog', $log)) {
            return false;
        }

        if ($user->can('delete-email-notifications')) {
            return true;
        }

        return $this->logBelongsToUser($user, [
            'user_id' => $log->user_id,
            'recipient_code' => $log->recipient_code,
        ]);
    }

    private function logBelongsToUser(User $user, array $log): bool
    {
        if ((int) ($log['user_id'] ?? 0) === (int) $user->id) {
            return true;
        }

        $code = strtoupper(trim((string) ($log['recipient_code'] ?? '')));
        $userCode = strtoupper(trim((string) $user->kode_singkatan));

        return $userCode !== '' && $code === $userCode;
    }

    private function denyView(): void
    {
        Toast::error('Akses ditolak. Anda tidak memiliki izin untuk melihat notifikasi.');
        $this->redirectRoute('documents.index');
    }
}
