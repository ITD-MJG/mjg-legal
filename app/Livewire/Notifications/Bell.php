<?php

namespace App\Livewire\Notifications;

use App\Actions\Notifications\ClearLogs;
use App\Models\EmailNotification;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class Bell extends Component
{
    public function open(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return;
        }

        $log = $this->scopedQuery($user)->whereKey($logId)->first();
        if (! $log) {
            Toast::error('Notification not found.');

            return;
        }

        $log->update(['is_read' => true]);

        if ($log->agreement) {
            $this->redirectRoute('documents.show', ['document' => $log->agreement->uuid]);

            return;
        }

        $this->dispatch('notifications-updated');
    }

    public function markAllAsRead(): void
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return;
        }

        $this->scopedQuery($user)->where('is_read', false)->update(['is_read' => true]);
        Toast::success('All notifications marked as read.');
        $this->dispatch('notifications-updated');
    }

    public function markAsRead(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return;
        }

        $log = $this->scopedQuery($user)->whereKey($logId)->first();
        if (! $log) {
            Toast::error('Notification not found.');

            return;
        }

        if (! $log->is_read) {
            $log->is_read = true;
            $log->save();
        }
        Toast::success('Notification marked as read.');
        $this->dispatch('notifications-updated');
    }

    public function clearAll(): void
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return;
        }

        app(ClearLogs::class)->execute($user);
        Toast::success('All notifications cleared.');
        $this->dispatch('notifications-updated');
    }

    public function clearLog(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return;
        }

        $log = $this->scopedQuery($user)->whereKey($logId)->first();
        if (! $log) {
            Toast::error('Notification not found.');

            return;
        }

        $log->delete();
        Toast::success('Notification cleared.');
        $this->dispatch('notifications-updated');
    }

    public function render()
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return view('livewire.notifications.bell', [
                'unreadCount' => 0,
                'notificationCount' => 0,
                'notifications' => [],
            ]);
        }

        $query = $this->scopedQuery($user);
        $unreadCount = (clone $query)->where('is_read', false)->count();
        $notificationCount = (clone $query)->count();
        $notifications = $query->orderByDesc('id')->limit(10)->get()->map(fn (EmailNotification $log) => $this->present($log))->all();

        return view('livewire.notifications.bell', [
            'unreadCount' => $unreadCount,
            'notificationCount' => $notificationCount,
            'notifications' => $notifications,
        ]);
    }

    // Keeps the header bell in step with actions taken on the notifications page.
    #[On('notifications-updated')]
    public function refreshBell(): void {}

    protected function present(EmailNotification $log): array
    {
        return [
            'id' => $log->id,
            'subject' => $log->subject,
            'recipient_email' => $log->recipient_email,
            'is_read' => (bool) $log->is_read,
            'sent_at' => $log->sent_at?->format('M j, Y H:i'),
            'sent_ago' => $log->sent_at?->diffForHumans(),
        ];
    }

    protected function scopedQuery(User $user): Builder
    {
        $query = EmailNotification::query();
        if (! $user->can('clear-all-notification-logs')) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('recipient_code', strtoupper((string) $user->kode_singkatan));
            });
        }

        return $query;
    }

    protected function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
