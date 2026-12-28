<?php

namespace App\Http\Controllers;

use App\Services\Export\ExportPageBuilder;
use App\Services\Export\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ExportController extends Controller
{
    public function __construct(
        private readonly ExportPageBuilder $pageBuilder,
    ) {}

    public function index(Request $request): View|RedirectResponse|Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        abort_unless(Auth::user()->can('view-any-agreements'), 403);

        if (strtolower((string) $request->query('download', '')) === 'xlsx') {
            $data = $this->pageBuilder->build($request, Auth::user());
            $dataset = $data['dataset'];

            $xlsxBytes = XlsxWriter::generate(
                $dataset['sheet_title'],
                $dataset['title'],
                $dataset['subtitle'],
                $dataset['columns'],
                $dataset['rows'],
                $dataset['form_meta'] ?? [],
                public_path('assets/img/logo_medquest.png'),
                $dataset['header_groups'] ?? []
            );

            return response($xlsxBytes, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$dataset['filename'].'.xlsx"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        return view('export.index');
    }
}
