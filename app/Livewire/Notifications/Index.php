<?php

namespace App\Livewire\Notifications;

use App\Actions\Notifications\AddRecipient;
use App\Actions\Notifications\ClearLogs;
use App\Actions\Notifications\DeleteRecipient;
use App\Actions\Notifications\RunNotificationScan;
use App\Actions\Notifications\ToggleRecipient;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\NotificationRecipient;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use App\Services\Notifications\DeadlineScanner;
use App\Services\Notifications\NotificationDispatcher;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Deadline Monitoring')]
class Index extends Component
{
    public string $email = '';

    public string $label = '';

    public string $department = '';

    public ?string $previewSubject = null;

    public ?string $previewHtml = null;

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            Toast::error('Access denied. You do not have permission to view notifications.');
            $this->redirectRoute('documents.index');

            return;
        }

        try {
            app(DeadlineScanner::class)->run();
        } catch (\Throwable) {
        }
    }

    public function addRecipient(?array $input = null): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();
            return;
        }

        if (! $user->can('manage-notification-recipients')) {
            Toast::error('You do not have permission to add recipients.');
            $this->redirectRoute('notifications.index');

            return;
        }

        $payload = [
            'email' => $this->email,
            'label' => $this->label,
            'department' => $this->department,
        ];
        if (is_array($input)) {
            $payload = array_merge($payload, $input);
        }

        try {
            $res = app(AddRecipient::class)->execute($payload, $user);
        } catch (ValidationException $e) {
            Toast::error($e->validator->errors()->first());
            $this->redirectRoute('notifications.index');

            return;
        } catch (\RuntimeException $e) {
            Toast::error($e->getMessage());
            $this->redirectRoute('notifications.index');

            return;
        }

        $rec = $res['recipient'];
        $email = $rec->email;
        $dept = $rec->department;
        $note = $res['gateway_ready'] ? '' : ' Note: System SMTP is not active yet — configure System SMTP Gateway to send emails directly.';
        $msg = "Notification email {$email} ({$dept}) saved! "
            .($res['dispatched'] > 0 ? "{$res['dispatched']} due deadline reminder(s) dispatched immediately." : 'Ready to receive automated deadline reminders.').$note;

        $this->email = '';
        $this->label = '';
        $this->department = '';

        Toast::success($msg);
        $this->redirectRoute('notifications.index');
    }

    public function toggleRecipient(string $recipientId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        $rec = (new NotificationRecipient)->resolveRouteBinding($recipientId);
        if ($rec && $user->can('toggleRecipient', $rec)) {
            $new = app(ToggleRecipient::class)->execute($rec);
            Toast::success("Recipient {$rec->email} is now ".($new ? 'Active' : 'Paused').'.');
        } elseif ($rec) {
            Toast::error('You do not have permission to update this recipient.');
        } else {
            Toast::error('Recipient record not found.');
        }

        $this->redirectRoute('notifications.index');
    }

    public function deleteRecipient(string $recipientId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        $rec = (new NotificationRecipient)->resolveRouteBinding($recipientId);
        if ($rec && $user->can('deleteRecipient', $rec)) {
            app(DeleteRecipient::class)->execute($rec);
            Toast::success("Recipient {$rec->email} removed.");
        } elseif ($rec) {
            Toast::error('You do not have permission to delete this recipient.');
        } else {
            Toast::error('Recipient record not found.');
        }

        $this->redirectRoute('notifications.index');
    }

    public function runNow(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        if (! $user->can('run-notification-scan')) {
            Toast::error('Access denied. Only Superadmin can run the reminder scan manually.');
            $this->redirectRoute('notifications.index');

            return;
        }

        $results = app(RunNotificationScan::class)->execute();
        Toast::success('Deadline reminder scan completed: '.count($results).' reminder email(s) dispatched.');
        $this->redirectRoute('notifications.index');
    }

    public function clearLogs(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        app(ClearLogs::class)->execute($user);
        Toast::success('Email log history cleared successfully.');
        $this->redirectRoute('notifications.index');
    }

    public function markAllAsRead(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        $query = EmailNotification::query()->where('is_read', false);
        if (! $user->can('clear-all-notification-logs')) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('recipient_code', strtoupper((string) $user->kode_singkatan));
            });
        }
        $query->update(['is_read' => true]);

        Toast::success('All notifications marked as read.');
        $this->redirectRoute('notifications.index');
    }

    public function markAsRead(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        $log = EmailNotification::find($logId);
        if (! $log || ! $this->canModifyLog($user, $log)) {
            Toast::error('You do not have permission to update this email log.');
            $this->redirectRoute('notifications.index');

            return;
        }

        if (! $log->is_read) {
            $log->is_read = true;
            $log->save();
        }
        Toast::success('Email log marked as read.');
        $this->redirectRoute('notifications.index');
    }

    public function clearLog(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        $log = EmailNotification::find($logId);
        if (! $log || ! $this->canModifyLog($user, $log)) {
            Toast::error('You do not have permission to clear this email log.');
            $this->redirectRoute('notifications.index');

            return;
        }

        $log->delete();
        Toast::success('Email log cleared.');
        $this->redirectRoute('notifications.index');
    }

    public function openPreview(int $logId): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('view-notifications')) {
            $this->denyView();

            return;
        }

        $log = EmailNotification::find($logId);
        if (! $log || ! $user->can('viewLog', $log)) {
            Toast::error('You do not have permission to preview this email log.');
            $this->redirectRoute('notifications.index');

            return;
        }

        $this->previewSubject = (string) $log->subject;
        $this->previewHtml = (string) $log->body_html;
    }

    public function closePreview(): void
    {
        $this->previewSubject = null;
        $this->previewHtml = null;
    }

    public function render()
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('view-notifications')) {
            return view('livewire.notifications.index', [
                'upcomingH' => [],
                'emailLogs' => [],
                'recipients' => [],
                'recipientDepts' => [],
                'smtpStatus' => [],
                'canRunScan' => false,
                'canManageSmtp' => false,
                'canClearAllLogs' => false,
                'canManageRecipients' => false,
            ]);
        }

        $queries = app(AgreementQuery::class);
        $uId = $user->id;
        $allowedDepts = $user->allowedDepartments();
        $privileged = $user->isPrivileged();

        $upcomingH = $queries->upcomingDeadlineItems($user);

        $recipientsQuery = NotificationRecipient::query()->orderBy('department')->orderBy('email');
        if (! $privileged) {
            $recipientsQuery->where(function ($q) use ($uId, $user, $allowedDepts) {
                $q->where('added_by_user_id', $uId);
                if (! empty($user->email)) {
                    $q->orWhere('email', $user->email);
                }
                if (in_array('ALL', $allowedDepts, true)) {
                    $q->orWhere('department', 'ALL');
                } elseif (! empty($allowedDepts)) {
                    $q->orWhereIn('department', $allowedDepts);
                }
            });
        }
        $recipients = $recipientsQuery->get()->toArray();

        $allDepts = Department::query()->orderBy('kode_dept', 'asc')->get()->toArray();
        $recipientDepts = ($privileged || in_array('ALL', $allowedDepts, true))
            ? $allDepts
            : array_values(array_filter(
                $allDepts,
                fn ($d) => in_array(strtoupper((string) $d['kode_dept']), $allowedDepts, true)
            ));

        $smtpStatus = app(NotificationDispatcher::class)->smtpStatus();

        $logs = DB::table('email_notifications as e')
            ->leftJoin('agreements as a', 'a.id', '=', 'e.agreement_id')
            ->select('e.*', 'a.uuid as agreement_uuid', 'a.department', 'a.customer', 'a.document_title', 'a.document_number', 'a.expiry_date');
        if (! $privileged) {
            $queries->visibleTo($logs, $user, 'a');
        }
        $emailLogs = $logs->orderByDesc('e.id')->limit(100)->get()->map(function ($r) use ($user) {
            $row = (array) $r;
            $row['is_read'] = (bool) ($row['is_read'] ?? false);
            $row['can_modify'] = $this->logBelongsToUser($user, $row)
                || $user->can('clear-all-notification-logs');

            return $row;
        })->all();

        return view('livewire.notifications.index', [
            'upcomingH' => $upcomingH,
            'emailLogs' => $emailLogs,
            'recipients' => $recipients,
            'recipientDepts' => $recipientDepts,
            'smtpStatus' => $smtpStatus,
            'canRunScan' => $user->can('run-notification-scan'),
            'canManageSmtp' => $user->can('manage-smtp-settings'),
            'canClearAllLogs' => $user->can('clear-all-notification-logs'),
            'canManageRecipients' => $user->can('manage-notification-recipients'),
        ]);
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function canModifyLog(User $user, EmailNotification $log): bool
    {
        if (! $user->can('viewLog', $log)) {
            return false;
        }

        if ($user->can('clear-all-notification-logs')) {
            return true;
        }

        return $this->logBelongsToUser($user, [
            'user_id' => $log->user_id,
            'recipient_code' => $log->recipient_code,
        ]);
    }

    private function logBelongsToUser(User $user, array $log): bool
    {
        if ((int) ($log['user_id'] ?? 0) === (int) $user->id) {
            return true;
        }

        $code = strtoupper(trim((string) ($log['recipient_code'] ?? '')));
        $userCode = strtoupper(trim((string) $user->kode_singkatan));

        return $userCode !== '' && $code === $userCode;
    }

    private function denyView(): void
    {
        Toast::error('Access denied. You do not have permission to view notifications.');
        $this->redirectRoute('documents.index');
    }
}
