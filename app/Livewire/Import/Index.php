<?php

namespace App\Livewire\Import;

use App\Models\DocumentType;
use App\Models\Department;
use App\Models\User;
use App\Services\Import\ImportExecutor;
use App\Services\Import\ImportPreview;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Import Excel')]
class Index extends Component
{
    use WithFileUploads;

    private const COMPANY_OPTIONS = [
        'Medquest Jaya Global',
        'Medquest Mitra Global',
        'Medquest Mitra Indonesia',
    ];

    public $excel_file = null;

    public string $doc_type_mode = 'AUTO';

    public string $default_dept = 'LAC';

    public string $status_mode = 'AUTO';

    public array $selected = [];

    public array $rowDocType = [];

    public array $rowDept = [];

    public array $rowCompany = [];

    public array $rowStatus = [];

    public string $duplicateMode = 'skip';

    public function mount(): void
    {
        $user = $this->authorizedUser();
        if (! $user) {
            return;
        }

        $preview = $this->previewPayload();
        $importDepts = $this->importDepartments($user);
        $defaultImportDept = $this->resolveDefaultImportDept($user, $importDepts);

        $this->doc_type_mode = strtoupper((string) ($preview['options']['doc_type_mode'] ?? 'AUTO')) ?: 'AUTO';
        $this->default_dept = (string) ($preview['options']['default_dept'] ?? $defaultImportDept);
        $this->status_mode = strtoupper((string) ($preview['options']['status_mode'] ?? 'AUTO')) ?: 'AUTO';

        $this->initRowControls($preview);
    }

    public function preview(): void
    {
        $user = $this->authorizedUser();
        if (! $user) {
            return;
        }

        $this->resetValidation();

        $validator = Validator::make([
            'excel_file' => $this->excel_file,
            'doc_type_mode' => $this->doc_type_mode,
            'default_dept' => $this->default_dept,
            'status_mode' => $this->status_mode,
        ], [
            'excel_file' => [
                'required',
                'file',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $ext = strtolower((string) $value?->getClientOriginalExtension());
                    if (! in_array($ext, ['xlsx', 'csv'], true)) {
                        $fail('Please select a valid Excel (.xlsx) or CSV (.csv) file to upload.');
                    }
                },
            ],
            'doc_type_mode' => ['nullable', 'string'],
            'default_dept' => ['nullable', 'string'],
            'status_mode' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            $message = $validator->errors()->first() ?: 'Please select a valid Excel (.xlsx) or CSV (.csv) file to upload.';
            Toast::error($message);
            $this->redirectRoute('import.index');

            return;
        }

        $file = $this->excel_file;
        $docTypeMode = strtoupper(trim((string) $this->doc_type_mode ?: 'AUTO'));
        $statusMode = strtoupper(trim((string) $this->status_mode ?: 'AUTO'));
        $defaultDept = trim((string) ($this->default_dept ?: ($user->departemen_default ?: 'LAC')));

        $result = app(ImportPreview::class)->create(
            $user,
            $file->getRealPath(),
            $file->getClientOriginalName(),
            $docTypeMode,
            $defaultDept,
            $statusMode,
        );

        if (empty($result['ok'])) {
            Toast::error($result['error'] ?? 'Failed to read Excel file.');
            $this->redirectRoute('import.index');

            return;
        }

        $payload = [
            'filename' => $result['filename'],
            'rows' => $result['rows'],
            'skipped' => $result['skipped'],
            'summary' => $result['summary'],
            'options' => $result['options'],
        ];
        session()->put('medquest_import_preview', $payload);

        $count = count($payload['rows']);
        Toast::success("Parsed {$count} document(s) from Excel. Review the auto-detected deadlines & statuses below, then click Confirm & Import.");
        $this->redirectRoute('import.index');
    }

    public function confirm(): void
    {
        $user = $this->authorizedUser();
        if (! $user) {
            return;
        }

        $preview = $this->previewPayload();
        if (empty($preview) || empty($preview['rows'])) {
            Toast::error('Import preview session expired or is empty. Please upload the Excel file again.');
            $this->redirectRoute('import.index');

            return;
        }

        $selectedIndices = [];
        foreach (array_keys((array) $preview['rows']) as $idx) {
            if (! empty($this->selected[$idx])) {
                $selectedIndices[] = (int) $idx;
            }
        }
        if (empty($selectedIndices)) {
            Toast::error('No rows selected for import. Please check at least one row.');
            $this->redirectRoute('import.index');

            return;
        }

        $overrides = [
            'row_doc_type' => $this->intKeyed($this->rowDocType),
            'row_department' => $this->intKeyed($this->rowDept),
            'row_company' => $this->intKeyed($this->rowCompany),
            'row_status' => $this->intKeyed($this->rowStatus),
        ];
        $dupMode = strtolower(trim((string) $this->duplicateMode));
        if (! in_array($dupMode, ['skip', 'update', 'insert'], true)) {
            $dupMode = 'skip';
        }

        try {
            $result = app(ImportExecutor::class)->confirm($preview, $selectedIndices, $overrides, $dupMode, $user);
        } catch (AuthorizationException) {
            Toast::error('Access denied. You do not have permission to import this document type.');
            $this->redirectRoute('import.index');

            return;
        }

        session()->forget('medquest_import_preview');
        $imported = $result['imported'];
        $updated = $result['updated'];
        $skipped = $result['skipped'];
        Toast::success(
            "Excel import completed: {$imported} document(s) added"
            .($updated > 0 ? ", {$updated} updated" : '')
            .($skipped > 0 ? ", {$skipped} duplicate(s) skipped" : '')
            .'.'
        );

        $this->redirectRoute('documents.index');
    }

    public function clearPreview(): void
    {
        if (! $this->authorizedUser()) {
            return;
        }

        session()->forget('medquest_import_preview');

        $this->redirectRoute('import.index');
    }

    public function toggleAll(): void
    {
        $rows = (array) ($this->previewPayload()['rows'] ?? []);
        if ($rows === []) {
            return;
        }

        $allSelected = true;
        foreach (array_keys($rows) as $idx) {
            if (empty($this->selected[$idx])) {
                $allSelected = false;
                break;
            }
        }

        foreach (array_keys($rows) as $idx) {
            $this->selected[$idx] = ! $allSelected;
        }
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return view('livewire.import.index', [
                'importDepts' => [],
                'defaultImportDept' => 'LAC',
                'preview' => [],
                'documentTypes' => [],
                'companyOptions' => self::COMPANY_OPTIONS,
                'allSelected' => false,
                'selectedCount' => 0,
            ]);
        }

        $preview = $this->previewPayload();
        $importDepts = $this->importDepartments($user);
        $defaultImportDept = $this->resolveDefaultImportDept($user, $importDepts);
        $documentTypes = $this->documentTypesFor($user);
        $rows = (array) ($preview['rows'] ?? []);

        $allSelected = $rows !== [];
        $selectedCount = 0;
        foreach (array_keys($rows) as $idx) {
            if (! empty($this->selected[$idx])) {
                $selectedCount++;
            } else {
                $allSelected = false;
            }
        }

        return view('livewire.import.index', [
            'importDepts' => $importDepts,
            'defaultImportDept' => $defaultImportDept,
            'preview' => $preview,
            'documentTypes' => $documentTypes,
            'companyOptions' => self::COMPANY_OPTIONS,
            'allSelected' => $allSelected,
            'selectedCount' => $selectedCount,
        ]);
    }

    private function authorizedUser(): ?User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            $this->redirectRoute('login');

            return null;
        }

        if (! $user->can('import-agreements')) {
            Toast::error('Access denied. Excel Import is not available for Drafting / Review exclusive accounts.');
            $this->redirectRoute('documents.index');

            return null;
        }

        return $user;
    }

    private function previewPayload(): array
    {
        $preview = session('medquest_import_preview', []);

        return is_array($preview) ? $preview : [];
    }

    private function importDepartments(User $user): array
    {
        $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        $allowedDepts = $user->allowedDepartments();

        if ($user->isPrivileged() || in_array('ALL', $allowedDepts, true)) {
            return $allDepts;
        }

        return array_values(array_filter(
            $allDepts,
            fn ($d) => in_array(strtoupper((string) ($d['kode_dept'] ?? '')), $allowedDepts, true)
        ));
    }

    private function resolveDefaultImportDept(User $user, array $importDepts): string
    {
        if (! empty($user->departemen_default) && strtoupper((string) $user->departemen_default) !== 'ALL') {
            return strtoupper((string) $user->departemen_default);
        }

        if (! empty($importDepts)) {
            return strtoupper((string) $importDepts[0]['kode_dept']);
        }

        return 'LAC';
    }

    private function documentTypesFor(User $user): array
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

    private function initRowControls(array $preview): void
    {
        $rows = (array) ($preview['rows'] ?? []);
        foreach ($rows as $idx => $row) {
            $this->selected[$idx] = $this->selected[$idx] ?? true;
            $this->rowDocType[$idx] = $this->rowDocType[$idx] ?? ($row['doc_type'] ?? 'COOPERATION');
            $this->rowDept[$idx] = $this->rowDept[$idx] ?? ($row['department'] ?? $this->default_dept ?? 'LAC');
            $this->rowCompany[$idx] = $this->rowCompany[$idx] ?? ($row['company_name'] ?? '');
            $this->rowStatus[$idx] = $this->rowStatus[$idx] ?? ($row['status_proses'] ?? 'PENGAJUAN');
        }
    }

    private function intKeyed(array $values): array
    {
        $normalized = [];
        foreach ($values as $key => $value) {
            if (is_numeric($key)) {
                $normalized[(int) $key] = $value;
            }
        }

        return $normalized;
    }
}
