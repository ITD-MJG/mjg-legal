<?php

namespace App\Livewire\Notifications;

use App\Actions\Notifications\ClearLogs;
use App\Models\EmailNotification;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Bell extends Component
{
    public function markAllAsRead(): void
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return;
        }

        $this->scopedQuery($user)->where('is_read', false)->update(['is_read' => true]);
        Toast::success('All notifications marked as read.');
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
    }

    public function clearAll(): void
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return;
        }

        app(ClearLogs::class)->execute($user);
        Toast::success('All notifications cleared.');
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
        $notifications = $query->orderByDesc('id')->limit(10)->get()->map(fn (EmailNotification $log) => [
            'id' => $log->id,
            'subject' => $log->subject,
            'recipient_email' => $log->recipient_email,
            'recipient_code' => $log->recipient_code,
            'is_read' => (bool) $log->is_read,
            'sent_at' => $log->sent_at?->format('M j, Y H:i'),
        ])->all();

        return view('livewire.notifications.bell', [
            'unreadCount' => $unreadCount,
            'notificationCount' => $notificationCount,
            'notifications' => $notifications,
        ]);
    }

    private function scopedQuery(User $user): Builder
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

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
