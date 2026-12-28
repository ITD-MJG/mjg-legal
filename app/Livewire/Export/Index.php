<?php

namespace App\Livewire\Export;

use App\Models\User;
use App\Services\Export\ExportPageBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Ekspor dokumen')]
class Index extends Component
{
    #[Url(as: 'dataset', except: 'agreements')]
    public string $datasetMode = 'agreements';

    #[Url(as: 'dept', except: 'ALL')]
    public string $dept = 'ALL';

    #[Url(as: 'company', except: 'ALL')]
    public string $company = 'ALL';

    #[Url(as: 'doc_type', except: 'ALL')]
    public string $doc_type = 'ALL';

    #[Url(as: 'proses', except: 'ALL')]
    public string $proses = 'ALL';

    #[Url(as: 'status', except: 'all')]
    public string $status = 'all';

    #[Url(as: 'date_field', except: 'expiry_date')]
    public string $date_field = 'expiry_date';

    #[Url(as: 'date_from', except: '')]
    public string $date_from = '';

    #[Url(as: 'date_to', except: '')]
    public string $date_to = '';

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'sort', except: '')]
    public string $sort = '';

    #[Url(as: 'dir', except: '')]
    public string $dir = '';

    public function mount(): void
    {
        if (! Auth::check()) {
            $this->redirectRoute('login');

            return;
        }

        abort_unless(Auth::user()->can('view-any-agreements'), 403);
    }

    public function applyFilters(): void
    {
        $this->q = trim($this->q);
        $this->date_from = trim($this->date_from);
        $this->date_to = trim($this->date_to);
    }

    public function switchDataset(string $mode): void
    {
        if (in_array($mode, ['agreements', 'deadlines'], true)) {
            $this->datasetMode = $mode;
        }
    }

    public function resetFilters(): void
    {
        $this->datasetMode = 'agreements';
        $this->dept = 'ALL';
        $this->company = 'ALL';
        $this->doc_type = 'ALL';
        $this->proses = 'ALL';
        $this->status = 'all';
        $this->date_field = 'expiry_date';
        $this->date_from = '';
        $this->date_to = '';
        $this->q = '';
        $this->sort = '';
        $this->dir = '';
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return view('livewire.export.index', [
                'datasetMode' => 'agreements',
                'dataset' => [
                    'sheet_title' => 'Export',
                    'title' => '',
                    'subtitle' => '',
                    'filename' => 'export',
                    'columns' => [],
                    'rows' => [],
                    'form_meta' => [],
                    'header_groups' => [],
                ],
                'filters' => [
                    'selectedDept' => 'ALL',
                    'selectedCompany' => 'ALL',
                    'selectedDocType' => 'ALL',
                    'selectedProses' => 'ALL',
                    'selectedStatus' => 'all',
                    'selectedDateField' => 'expiry_date',
                    'dateFrom' => '',
                    'dateTo' => '',
                    'searchQuery' => '',
                ],
                'departments' => [],
                'companyOptions' => [],
                'documentTypes' => [],
                'downloadUrl' => route('export.index', ['download' => 'xlsx']),
            ]);
        }

        $data = app(ExportPageBuilder::class)->build($this->filterRequest(), $user);

        return view('livewire.export.index', array_merge($data, [
            'downloadUrl' => $this->downloadUrl(),
        ]));
    }

    private function filterRequest(): Request
    {
        return Request::create('/export', 'GET', $this->queryParams());
    }

    private function queryParams(): array
    {
        return array_filter([
            'dataset' => $this->datasetMode,
            'dept' => $this->dept,
            'company' => $this->company,
            'doc_type' => $this->doc_type,
            'proses' => $this->proses,
            'status' => $this->status,
            'date_field' => $this->date_field,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'q' => $this->q,
            'sort' => $this->sort,
            'dir' => $this->dir,
        ], static fn ($value): bool => $value !== '' && $value !== null);
    }

    private function downloadUrl(): string
    {
        return route('export.index', array_merge($this->queryParams(), ['download' => 'xlsx']));
    }
}
