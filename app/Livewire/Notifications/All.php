<?php

namespace App\Livewire\Notifications;

use App\Models\EmailNotification;
use App\Support\PerPage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Notifikasi')]
class All extends Bell
{
    use WithPagination;

    public int $perPage = PerPage::DEFAULT;

    public function mount(): void
    {
        abort_unless($this->currentUser()?->can('view-any-email-notifications'), 403);
    }

    public function updatedPerPage(): void
    {
        $this->perPage = PerPage::normalize($this->perPage);
        $this->resetPage();
    }

    public function render()
    {
        $user = $this->currentUser();
        abort_unless($user?->can('view-any-email-notifications'), 403);

        $this->perPage = PerPage::normalize($this->perPage);
        $query = $this->scopedQuery($user);
        $unreadCount = (clone $query)->where('is_read', false)->count();
        $total = (clone $query)->count();
        $size = PerPage::size($this->perPage, $total);
        // Clearing the last row of a page steps back to the previous one.
        $lastPage = max(1, (int) ceil($total / $size));
        if ($this->getPage() > $lastPage) {
            $this->setPage($lastPage);
        }

        return view('livewire.notifications.all', [
            'unreadCount' => $unreadCount,
            'notifications' => $query->orderByDesc('id')->paginate($size)
                ->through(fn (EmailNotification $log) => $this->present($log)),
        ]);
    }
}
