<?php

namespace App\Livewire\Notifications;

use App\Models\EmailNotification;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Notifikasi')]
class All extends Bell
{
    use WithPagination;

    public int $perPage = 15;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->can('view-any-email-notifications'), 403);
    }

    public function updatedPerPage(): void
    {
        $this->perPage = in_array($this->perPage, [15, 25, 50, 100], true) ? $this->perPage : 15;
        $this->resetPage();
    }

    public function render()
    {
        $user = $this->currentUser();
        abort_unless($user?->can('view-any-email-notifications'), 403);

        $query = $this->scopedQuery($user);
        $unreadCount = (clone $query)->where('is_read', false)->count();
        // Clearing the last row of a page steps back to the previous one.
        $lastPage = max(1, (int) ceil((clone $query)->count() / $this->perPage));
        if ($this->getPage() > $lastPage) {
            $this->setPage($lastPage);
        }

        return view('livewire.notifications.all', [
            'unreadCount' => $unreadCount,
            'notifications' => $query->orderByDesc('id')->paginate($this->perPage)
                ->through(fn (EmailNotification $log) => $this->present($log)),
        ]);
    }
}
