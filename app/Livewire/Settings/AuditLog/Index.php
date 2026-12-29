<?php

namespace App\Livewire\Settings\AuditLog;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Livewire\Concerns\PaginatesRows;
use App\Models\User;
use App\Support\Audit;
use App\Support\PerPage;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

#[Layout('components.layouts.app')]
#[Title('Log Audit')]
class Index extends Component
{
    use InteractsWithSettingsAccess;
    use PaginatesRows;

    private const SORTABLE = ['created_at', 'event', 'subject_type'];

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $event = '';

    /** Subject class basename, e.g. "Agreement". */
    #[Url(except: '')]
    public string $type = '';

    #[Url(except: 'created_at')]
    public string $sort = 'created_at';

    #[Url(except: 'desc')]
    public string $dir = 'desc';

    public function mount(): void
    {
        $this->authorizeSettingsManagement();
    }

    public function applyFilters(): void
    {
        $this->q = trim($this->q);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('event', 'type');
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, self::SORTABLE, true)) {
            return;
        }

        $this->dir = $this->sort === $column && $this->dir === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->resetPage();
    }

    public function render()
    {
        $this->sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'created_at';
        $this->dir = $this->dir === 'asc' ? 'asc' : 'desc';
        $this->perPage = PerPage::normalize($this->perPage);

        $q = trim($this->q);
        $subject = collect(array_keys(Audit::SUBJECTS))
            ->first(fn (string $class) => class_basename($class) === $this->type);

        // The log only grows, so filter, sort and page in the database.
        $query = Activity::query()
            ->with('causer')
            ->when(! $this->currentSettingsUser()?->isStrictSuperadmin(), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($q !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereLike('description', "%{$q}%")
                ->orWhereHasMorph('causer', [User::class], fn (Builder $causer) => $causer
                    ->whereLike('nama_lengkap', "%{$q}%")
                    ->orWhereLike('kode_singkatan', "%{$q}%"))))
            ->when($this->event !== '', fn (Builder $query) => $query->where('event', $this->event))
            ->when($subject, fn (Builder $query) => $query->where('subject_type', $subject))
            ->orderBy($this->sort, $this->dir)
            ->orderBy('id', $this->dir);

        $size = PerPage::size($this->perPage, (clone $query)->count());
        $paginator = $query->paginate($size);

        return view('livewire.settings.audit-log.index', ['paginator' => $paginator]);
    }
}
