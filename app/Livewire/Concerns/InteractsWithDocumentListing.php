<?php

namespace App\Livewire\Concerns;

use App\Actions\Agreements\AddDepartment;
use App\Actions\Agreements\BulkDeleteAgreements;
use App\Actions\Agreements\DeleteAgreement;
use App\Actions\Agreements\FillDocumentNumber;
use App\Actions\Agreements\RecordAgreementNote;
use App\Actions\Agreements\UpdateDraftingDates;
use App\Actions\Agreements\UpdateProcessStatus;
use App\Enums\ProcessStatus;
use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use App\Services\Agreements\DateFormatter;
use App\Services\DraftingReview\DraftingCatalog;
use App\Services\Notifications\DeadlineScanner;
use App\Support\PermissionPayload;
use App\Support\Toast;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

trait InteractsWithDocumentListing
{
    private const LISTING_DRAFTING_FIELDS = [
        'requested_date',
        'review_sent_1',
        'review_received_1',
        'review_sent_2',
        'review_received_2',
        'approval_print_date',
        'approval_signed_mjg_date',
        'approval_sent_date',
        'archived_lac_date',
    ];

    #[Url(as: 'dept', except: 'ALL')]
    public string $dept = 'ALL';

    #[Url(as: 'company', except: 'ALL')]
    public string $company = 'ALL';

    #[Url(as: 'status', except: 'ALL')]
    public string $status = 'ALL';

    #[Url(as: 'doc_type', except: 'ALL')]
    public string $doc_type = 'ALL';

    #[Url(as: 'proses', except: 'ALL')]
    public string $proses = 'ALL';

    #[Url(as: 'date_field', except: '')]
    public string $date_field = '';

    #[Url(as: 'date_from', except: '')]
    public string $date_from = '';

    #[Url(as: 'date_to', except: '')]
    public string $date_to = '';

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'sort', except: 'default')]
    public string $sort = 'default';

    #[Url(as: 'dir', except: 'asc')]
    public string $dir = 'asc';

    #[Url(as: 'pending_docno', except: '')]
    public string $pending_docno = '';

    #[Url(as: 'perPage', except: 15)]
    public int $perPage = 15;

    #[Url(as: 'p', except: 1)]
    public int $page = 1;

    public array $selectedIds = [];

    public ?string $activeModal = null;

    public ?string $modalUuid = null;

    public array $statusForm = [
        'status_proses' => 'BERJALAN',
        'tanggal_selesai' => '',
        'catatan_status' => '',
    ];

    public array $statusChoices = ['PENGAJUAN', 'BERJALAN', 'SELESAI'];

    public array $noteForm = [
        'catatan_baru' => '',
        'tanggal_input' => '',
        'new_expiry_date' => '',
    ];

    public array $draftingForm = [];

    public array $draftingNa = [];

    public array $documentNumberForm = [
        'document_number' => '',
    ];

    public array $departmentForm = [
        'kode_dept' => '',
        'nama_dept' => '',
    ];

    abstract protected function isDocumentsResource(): bool;

    abstract protected function listingView(): string;

    protected function mountListing(): void
    {
        if (! Auth::check()) {
            $this->redirectRoute('login');

            return;
        }

        abort_unless(Auth::user() instanceof User, 403);

        $this->perPage = AgreementQuery::clampPerPage($this->perPage);

        try {
            app(DeadlineScanner::class)->run();
        } catch (\Throwable) {
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, [
            'dept',
            'company',
            'status',
            'doc_type',
            'proses',
            'date_field',
            'date_from',
            'date_to',
            'q',
            'sort',
            'dir',
            'pending_docno',
            'perPage',
        ], true)) {
            $this->page = 1;
        }

        if ($property === 'perPage') {
            $this->perPage = AgreementQuery::clampPerPage($this->perPage);
        }
    }

    public function applyFilters(): void
    {
        $this->page = 1;
    }

    public function setProses(string $proses): void
    {
        $proses = strtoupper(trim($proses));
        $this->proses = in_array($proses, ['ALL', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)
            ? $proses
            : 'ALL';
        $this->page = 1;
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, ['document_number', 'detail', 'department', 'status', 'effective', 'expiry'], true)) {
            return;
        }

        if ($this->sort === $column) {
            $this->dir = $this->dir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->dir = 'asc';
        }

        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->dept = 'ALL';
        $this->company = 'ALL';
        $this->status = 'ALL';
        $this->doc_type = 'ALL';
        $this->proses = 'ALL';
        $this->date_field = '';
        $this->date_from = '';
        $this->date_to = '';
        $this->q = '';
        $this->sort = 'default';
        $this->dir = 'asc';
        $this->pending_docno = '';
        $this->page = 1;
    }

    public function togglePendingDocNo(): void
    {
        $this->pending_docno = $this->pending_docno === '1' ? '' : '1';
        $this->page = 1;
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function toggleSelected(int $id): void
    {
        if (in_array($id, $this->selectedIds, true)) {
            $this->selectedIds = array_values(array_diff($this->selectedIds, [$id]));
        } else {
            $this->selectedIds[] = $id;
        }
    }

    public function toggleSelectAll(): void
    {
        $result = app(AgreementQuery::class)->dashboard(
            $this->listingRequest(),
            $this->listingUser(),
            AgreementQuery::clampPerPage($this->perPage)
        );
        $visibleIds = array_map('intval', array_column($result['agreements'] ?? [], 'id'));

        if ($visibleIds !== [] && array_diff($visibleIds, $this->selectedIds) === []) {
            $this->selectedIds = [];
        } else {
            $this->selectedIds = $visibleIds;
        }
    }

    public function bulkDeleteSelected(): void
    {
        $this->bulkDelete($this->selectedIds);
    }

    public function openModal(string $modal, ?string $uuid = null): void
    {
        $this->activeModal = $modal;
        $this->modalUuid = $uuid;

        if ($uuid === null) {
            if ($modal === 'department') {
                $this->departmentForm = ['kode_dept' => '', 'nama_dept' => ''];
            }

            return;
        }

        $agreement = Agreement::where('uuid', $uuid)->first();
        $user = $this->listingUser();
        if (! $agreement || ! $user->can('update', $agreement)) {
            $this->activeModal = null;
            $this->modalUuid = null;

            return;
        }

        if ($modal === 'draft' && ! $user->can('manageDraftingDates', $agreement)) {
            $this->activeModal = null;
            $this->modalUuid = null;

            return;
        }

        if ($modal === 'docno' && ! $user->can('fill-document-number')) {
            $this->activeModal = null;
            $this->modalUuid = null;

            return;
        }

        if ($modal === 'status') {
            $this->statusForm = [
                'status_proses' => (string) ($agreement->status_proses ?: 'BERJALAN'),
                'tanggal_selesai' => (string) ($agreement->tanggal_selesai ?? ''),
                'catatan_status' => '',
            ];
            $this->statusChoices = $agreement->doc_type === DocumentType::DRAFTING_REVIEW
                ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
                : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
        } elseif ($modal === 'note') {
            $this->noteForm = ['catatan_baru' => '', 'tanggal_input' => '', 'new_expiry_date' => ''];
        } elseif ($modal === 'draft') {
            $dates = app(DateFormatter::class);
            $this->draftingForm = [];
            $this->draftingNa = [];
            foreach (self::LISTING_DRAFTING_FIELDS as $field) {
                $raw = $agreement->{$field};
                $isNa = $raw === 'N/A';
                $this->draftingNa[$field] = $isNa;
                $this->draftingForm[$field] = $isNa || $raw === null ? '' : (string) $raw;
            }
        } elseif ($modal === 'docno') {
            $suggested = null;
            if ($agreement->doc_type === DocumentType::DRAFTING_REVIEW) {
                $meta = app(DraftingCatalog::class)->docMapAndSuggestions([$agreement->toArray()]);
                $suggested = $meta['suggestions'][$agreement->id] ?? null;
            }
            $this->documentNumberForm = [
                'document_number' => (string) ($agreement->document_number ?: ($suggested ?: '')),
            ];
        }
    }

    public function closeModal(): void
    {
        $this->activeModal = null;
        $this->modalUuid = null;
    }

    public function saveStatusModal(): void
    {
        $this->updateStatus((string) $this->modalUuid, $this->statusForm);
    }

    public function saveNoteModal(): void
    {
        $this->storeNote((string) $this->modalUuid, $this->noteForm);
    }

    public function saveDraftingModal(): void
    {
        $payload = [];
        foreach (self::LISTING_DRAFTING_FIELDS as $field) {
            if (! empty($this->draftingNa[$field])) {
                $payload[$field.'_na'] = '1';
            } else {
                $payload[$field] = (string) ($this->draftingForm[$field] ?? '');
            }
        }

        $this->updateDraftingDates((string) $this->modalUuid, $payload);
    }

    public function saveDocumentNumberModal(): void
    {
        $this->fillDocumentNumber(
            (string) $this->modalUuid,
            (string) ($this->documentNumberForm['document_number'] ?? '')
        );
    }

    public function saveDepartmentModal(): void
    {
        $this->addDepartment($this->departmentForm);
    }

    public function updateStatus(string $uuid, array $data): void
    {
        $user = $this->listingUser();
        $agreement = Agreement::where('uuid', $uuid)->first();
        abort_unless($agreement && $user->can('update', $agreement), 403);

        app(UpdateProcessStatus::class)->execute($agreement, $data, $user);
        $agreement->refresh();

        $status = ProcessStatus::tryFrom(strtoupper(trim((string) $agreement->status_proses)))
            ?? ProcessStatus::PENGAJUAN;
        $number = $agreement->no_urut_dokumen ?: $agreement->id;
        Toast::success("Status for document #{$number} updated to: {$status->label()}.");

        $this->finishListingAction();
    }

    public function storeNote(string $uuid, array $data): void
    {
        $user = $this->listingUser();
        $agreement = Agreement::where('uuid', $uuid)->first();
        abort_unless($agreement && $user->can('update', $agreement), 403);

        try {
            $saved = app(RecordAgreementNote::class)->execute($agreement, $data, $user);
        } catch (ValidationException $e) {
            Toast::error($e->validator->errors()->first());
            $this->finishListingAction();

            return;
        }

        if ($saved) {
            $dates = app(DateFormatter::class);
            $tanggalInput = $dates->parse((string) ($data['tanggal_input'] ?? '')) ?? date('Y-m-d');
            $stamp = $dates->createdByStamp((string) $user->kode_singkatan, $tanggalInput);
            Toast::success("New note saved and stamped with {$stamp}.");
        }

        $this->finishListingAction();
    }

    public function updateDraftingDates(string $uuid, array $data): void
    {
        $user = $this->listingUser();
        $agreement = Agreement::where('uuid', $uuid)->first();
        abort_unless($agreement && $user->can('manageDraftingDates', $agreement), 403);

        try {
            app(UpdateDraftingDates::class)->execute($agreement, $data, $user);
        } catch (ValidationException $e) {
            Toast::error($e->validator->errors()->first());
            $this->finishListingAction();

            return;
        }

        Toast::success('Review / Approval / Archive dates updated successfully.');
        $this->finishListingAction();
    }

    public function fillDocumentNumber(string $uuid, string $documentNumber): void
    {
        $user = $this->listingUser();
        abort_unless($user->can('fill-document-number'), 403);

        $agreement = Agreement::where('uuid', $uuid)->first();
        abort_unless($agreement && $user->can('update', $agreement), 403);

        $documentNumber = trim($documentNumber);
        try {
            app(FillDocumentNumber::class)->execute($agreement, $documentNumber, $user);
        } catch (ValidationException $e) {
            Toast::error($e->validator->errors()->first());
            $this->finishListingAction();

            return;
        }

        $agreement->refresh();
        $uCode = strtoupper((string) $user->kode_singkatan);
        $number = $agreement->no_urut_dokumen ?: $agreement->id;
        Toast::success("Document Number for #{$number} saved by Bu Fajar ({$uCode}): {$documentNumber}.");

        $this->finishListingAction();
    }

    public function deleteAgreement(string $uuid): void
    {
        $user = $this->listingUser();
        $agreement = Agreement::where('uuid', $uuid)->first();

        if (! $agreement || ! $user->can('delete', $agreement)) {
            Toast::error('Document record not found.');
            $this->finishListingAction();

            return;
        }

        app(DeleteAgreement::class)->execute($agreement);
        Toast::success('Document deleted successfully.');

        $this->finishListingAction();
    }

    public function bulkDelete(array $ids): void
    {
        $user = $this->listingUser();

        if ($ids === []) {
            Toast::error('Please select at least 1 document to delete.');
            $this->finishListingAction();

            return;
        }

        $deleted = app(BulkDeleteAgreements::class)->execute($ids, $user);
        if ($deleted > 0) {
            Toast::success("Successfully deleted {$deleted} selected document(s).");
        } else {
            Toast::error('No documents could be deleted.');
        }

        $this->selectedIds = [];
        $this->finishListingAction();
    }

    public function addDepartment(array $data): void
    {
        $user = $this->listingUser();
        abort_unless($user->can('manage-departments'), 403);

        try {
            $department = app(AddDepartment::class)->execute(
                (string) ($data['kode_dept'] ?? ''),
                (string) ($data['nama_dept'] ?? '')
            );
        } catch (ValidationException $e) {
            Toast::error($e->validator->errors()->first());
            $this->finishListingAction();

            return;
        }

        Toast::success("Department {$department->kode_dept} added successfully.");
        $this->redirectRoute('documents.index', ['dept' => $department->kode_dept ?: 'ALL']);
    }

    public function pageUrl(int $page): string
    {
        $params = $this->listingQueryParams();
        unset($params['p']);
        $params['p'] = max(1, $page);

        return route($this->listingRouteName(), $params);
    }

    public function render(): View
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return view($this->listingView(), $this->emptyListingData());
        }

        $result = app(AgreementQuery::class)->dashboard(
            $this->listingRequest(),
            $user,
            AgreementQuery::clampPerPage($this->perPage)
        );

        return view($this->listingView(), array_merge($result, [
            'isDocumentsResource' => $this->isDocumentsResource(),
            'permissions' => PermissionPayload::for($user),
            'documentTypes' => $this->availableDocumentTypes($user),
        ]));
    }

    protected function finishListingAction(): void
    {
        $this->activeModal = null;
        $this->modalUuid = null;
        $params = array_filter(
            $this->listingQueryParams(),
            static fn ($value): bool => $value !== '' && $value !== null
        );
        $this->redirectRoute($this->listingRouteName(), $params);
    }

    protected function listingRouteName(): string
    {
        return $this->isDocumentsResource() ? 'documents.index' : 'dashboard.index';
    }

    protected function listingUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    protected function listingQueryParams(): array
    {
        $params = [
            'dept' => $this->dept,
            'company' => $this->company,
            'status' => $this->status,
            'doc_type' => $this->doc_type,
            'proses' => $this->proses,
            'date_field' => $this->date_field,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'q' => $this->q,
            'sort' => $this->sort,
            'dir' => $this->dir,
            'pending_docno' => $this->pending_docno,
            'p' => $this->page,
        ];

        $perPage = AgreementQuery::clampPerPage($this->perPage);
        if ($perPage !== 15) {
            $params['perPage'] = $perPage;
        }

        return $params;
    }

    protected function listingRequest(): Request
    {
        return Request::create('/documents', 'GET', $this->listingQueryParams());
    }

    protected function availableDocumentTypes(User $user): array
    {
        $allowed = $user->allowedDocTypes();

        return DocumentType::active()
            ->orderBy('id')
            ->get()
            ->filter(fn (DocumentType $type): bool => in_array($type->code, $allowed, true))
            ->map(fn (DocumentType $type): array => [
                'code' => $type->code,
                'title' => $type->title,
            ])
            ->values()
            ->all();
    }

    protected function emptyListingData(): array
    {
        return [
            'filters' => [
                'selectedDept' => 'ALL',
                'selectedCompany' => 'ALL',
                'companyOptions' => [],
                'selectedStatus' => 'ALL',
                'selectedDocType' => 'ALL',
                'selectedProses' => 'ALL',
                'pendingDocNoOnly' => false,
                'selectedDateField' => 'expiry_date',
                'dateFrom' => '',
                'dateTo' => '',
                'searchQuery' => '',
                'selectedSort' => 'default',
                'selectedDirection' => 'asc',
            ],
            'counts' => [
                'countProsesAll' => 0,
                'countPengajuan' => 0,
                'countBerjalan' => 0,
                'countSelesai' => 0,
                'countCanceled' => 0,
            ],
            'stats' => [
                'statTotal' => 0,
                'statSafe' => 0,
                'statDeadline' => 0,
                'statUrgent' => 0,
                'statExpired' => 0,
                'pctSafe' => 0,
                'pctDeadline' => 0,
                'pctUrgent' => 0,
                'pctExpired' => 0,
            ],
            'agreements' => [],
            'draftingParentMap' => [],
            'suggestedChildDocNos' => [],
            'departments' => [],
            'pagination' => [
                'currentPage' => 1,
                'perPage' => 15,
                'totalPages' => 1,
                'total' => 0,
            ],
            'isDocumentsResource' => $this->isDocumentsResource(),
            'permissions' => [],
            'documentTypes' => [],
        ];
    }
}
