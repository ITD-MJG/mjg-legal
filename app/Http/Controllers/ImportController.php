<?php

namespace App\Http\Controllers;

use App\Services\Import\TemplateBuilder;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function __construct(
        private readonly TemplateBuilder $templates,
    ) {}

    public function index(Request $request): View|RedirectResponse|Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if (! $user->can('import-agreements')) {
            Toast::error('Access denied. Excel Import is not available for Drafting / Review exclusive accounts.');

            return redirect()->route('documents.index');
        }

        $uCode = strtoupper((string) $user->kode_singkatan);
        $allowedDocTypes = $user->allowedDocTypes();

        if ($request->isMethod('get') && $request->filled('download_template')) {
            $tplType = strtoupper(trim((string) $request->query('download_template', 'ALL')));
            if (! in_array($tplType, ['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
                $tplType = 'ALL';
            }
            if ($tplType !== 'ALL' && ! in_array($tplType, $allowedDocTypes, true)) {
                Toast::error('Access denied. You do not have permission to download this template.');

                return redirect()->route('import.index');
            }
            $xlsxBytes = $this->templates->generate($tplType, $uCode, public_path('assets/img/logo_medquest.png'));

            return response($xlsxBytes, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$this->templates->filename($tplType).'"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        return view('import.index');
    }
}
