<?php

namespace App\Http\Controllers;

use App\Http\Requests\Import\ConfirmImportRequest;
use App\Http\Requests\Import\PreviewImportRequest;
use App\Models\Department;
use App\Services\Import\ImportExecutor;
use App\Services\Import\ImportPreview;
use App\Services\Import\TemplateBuilder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly TemplateBuilder $templates,
        private readonly ImportPreview $previewService,
        private readonly ImportExecutor $executor,
    ) {}

    public function index(Request $request): InertiaResponse|RedirectResponse|Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if (! $user->can('import-agreements')) {
            $this->flash('error', 'Access denied. Excel Import is not available for Drafting / Review exclusive accounts.');

            return redirect()->route('agreements.index');
        }

        $uCode = strtoupper((string) $user->kode_singkatan);
        $allowedDepts = $user->allowedDepartments();
        $allowedDocTypes = $user->allowedDocTypes();

        if ($request->isMethod('get') && $request->filled('download_template')) {
            $tplType = strtoupper(trim((string) $request->query('download_template', 'ALL')));
            if (! in_array($tplType, ['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
                $tplType = 'ALL';
            }
            if ($tplType !== 'ALL' && ! in_array($tplType, $allowedDocTypes, true)) {
                $this->flash('error', 'Access denied. You do not have permission to download this template.');

                return redirect()->route('import.index');
            }
            $xlsxBytes = $this->templates->generate($tplType, $uCode, public_path('assets/img/logo_medquest.png'));

            return response($xlsxBytes, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$this->templates->filename($tplType).'"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        if ($user->isPrivileged() || in_array('ALL', $allowedDepts, true)) {
            $importDepts = $allDepts;
        } else {
            $importDepts = array_values(array_filter(
                $allDepts,
                fn ($d) => in_array(strtoupper((string) ($d['kode_dept'] ?? '')), $allowedDepts, true)
            ));
        }

        $defaultImportDept = (! empty($user->departemen_default) && strtoupper((string) $user->departemen_default) !== 'ALL')
            ? strtoupper((string) $user->departemen_default)
            : (! empty($importDepts) ? strtoupper((string) $importDepts[0]['kode_dept']) : 'LAC');

        $preview = session('medquest_import_preview', []);

        return Inertia::render('Import/Index', compact('importDepts', 'defaultImportDept', 'preview'));
    }

    public function preview(PreviewImportRequest $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $file = $request->file('excel_file');
        $docTypeMode = strtoupper(trim((string) $request->input('doc_type_mode', 'AUTO')));
        $statusMode = strtoupper(trim((string) $request->input('status_mode', 'AUTO')));
        $defaultDept = trim((string) $request->input('default_dept', $user->departemen_default ?: 'LAC'));

        $result = $this->previewService->create(
            $user,
            $file->getRealPath(),
            $file->getClientOriginalName(),
            $docTypeMode,
            $defaultDept,
            $statusMode,
        );

        if (empty($result['ok'])) {
            $this->flash('error', e($result['error'] ?? 'Failed to read Excel file.'));

            return redirect()->route('import.index');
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
        $this->flash('success', 'Parsed <strong>'.$count.'</strong> document(s) from Excel. Review the auto-detected deadlines &amp; statuses below, then click <strong>Confirm &amp; Import</strong>.');

        return redirect()->route('import.index');
    }

    public function confirm(ConfirmImportRequest $request): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $preview = session('medquest_import_preview');
        if (empty($preview) || empty($preview['rows'])) {
            $this->flash('error', 'Import preview session expired or is empty. Please upload the Excel file again.');

            return redirect()->route('import.index');
        }

        $selectedIndices = array_map('intval', (array) $request->input('selected_rows', []));
        if (empty($selectedIndices)) {
            $this->flash('error', 'No rows selected for import. Please check at least one row.');

            return redirect()->route('import.index');
        }

        $overrides = [
            'row_doc_type' => (array) $request->input('row_doc_type', []),
            'row_department' => (array) $request->input('row_department', []),
            'row_company' => (array) $request->input('row_company', []),
            'row_status' => (array) $request->input('row_status', []),
        ];
        $dupMode = strtolower(trim((string) $request->input('duplicate_mode', 'skip')));
        if (! in_array($dupMode, ['skip', 'update', 'insert'], true)) {
            $dupMode = 'skip';
        }

        try {
            $result = $this->executor->confirm($preview, $selectedIndices, $overrides, $dupMode, Auth::user());
        } catch (AuthorizationException) {
            $this->flash('error', 'Access denied. You do not have permission to import this document type.');

            return redirect()->route('import.index');
        }

        session()->forget('medquest_import_preview');
        $imported = $result['imported'];
        $updated = $result['updated'];
        $skipped = $result['skipped'];
        $this->flash(
            'success',
            "Excel import completed: <strong>{$imported}</strong> document(s) added"
            .($updated > 0 ? ", <strong>{$updated}</strong> updated" : '')
            .($skipped > 0 ? ", <strong>{$skipped}</strong> duplicate(s) skipped" : '')
            .'.'
        );

        return redirect()->route('agreements.index');
    }

    public function clearPreview(): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        session()->forget('medquest_import_preview');

        return redirect()->route('import.index');
    }

    private function flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', ['type' => $type, 'message' => $message]);
    }
}
