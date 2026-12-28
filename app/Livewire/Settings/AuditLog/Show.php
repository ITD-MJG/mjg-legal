<?php

namespace App\Livewire\Settings\AuditLog;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

#[Layout('components.layouts.app')]
#[Title('Detail log audit')]
class Show extends Component
{
    use InteractsWithSettingsAccess;

    #[Locked]
    public Activity $activity;

    public function mount(Activity $activity): void
    {
        $this->activity = $activity;
        $this->authorizeSettingsManagement();
    }

    public function render()
    {
        $allowed = (bool) $this->currentSettingsUser()?->isStrictSuperadmin();
        $changes = $allowed ? ($this->activity->attribute_changes?->toArray() ?? []) : [];
        $old = $changes['old'] ?? [];
        $new = $changes['attributes'] ?? [];

        $rows = [];
        foreach (array_keys($old + $new) as $field) {
            $rows[$field] = [$this->display($old[$field] ?? null), $this->display($new[$field] ?? null)];
        }

        return view('livewire.settings.audit-log.show', ['rows' => $rows, 'allowed' => $allowed]);
    }

    private function display(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '', $value === [] => '—',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_array($value) => implode(', ', $value),
            default => (string) $value,
        };
    }
}
