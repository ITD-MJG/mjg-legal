<?php

namespace App\Http\Controllers;

use App\Actions\Notifications\AddRecipient;
use App\Actions\Notifications\ClearLogs;
use App\Actions\Notifications\DeleteRecipient;
use App\Actions\Notifications\RunNotificationScan;
use App\Actions\Notifications\ToggleRecipient;
use App\Models\Department;
use App\Models\NotificationRecipient;
use App\Services\Agreements\AgreementQuery;
use App\Services\Notifications\DeadlineScanner;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NotificationsController extends Controller
{
    public function __construct(private AgreementQuery $queries) {}

    public function index(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $user = $request->user();
        $uId = $user->id;
        $uCode = strtoupper((string) $user->kode_singkatan);
        $allowedDepts = $user->allowedDepartments();
        $privileged = $user->isPrivileged();
        try {
            app(DeadlineScanner::class)->run();
        } catch (\Throwable) {
        }
        $upcomingH = $this->queries->upcomingDeadlineItems($user);
        $recipients = NotificationRecipient::query()->orderBy('department')->orderBy('email');
        if (! $privileged) {
            $recipients->where(function ($q) use ($uId, $user, $allowedDepts) {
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
        $recipients = $recipients->get()->toArray();
        $allDepts = Department::query()->orderBy('kode_dept', 'asc')->get()->toArray();
        $recipientDepts = ($privileged || in_array('ALL', $allowedDepts, true)) ? $allDepts : array_values(array_filter($allDepts, fn ($d) => in_array(strtoupper((string) $d['kode_dept']), $allowedDepts, true)));
        $smtpStatus = app(NotificationDispatcher::class)->smtpStatus();
        $logs = DB::table('email_notifications as e')
            ->leftJoin('agreements as a', 'a.id', '=', 'e.agreement_id')
            ->select('e.*', 'a.department', 'a.customer', 'a.document_title', 'a.document_number', 'a.expiry_date');
        if (! $privileged && ! in_array('ALL', $allowedDepts, true)) {
            $logs->where(function ($q) use ($uId, $uCode, $allowedDepts) {
                $q->where('e.user_id', $uId)->orWhere('e.recipient_code', $uCode);
                if (! empty($allowedDepts)) {
                    $q->orWhereIn('a.department', $allowedDepts);
                }
            });
        }
        $emailLogs = $logs->orderByDesc('e.id')->limit(100)->get()->map(fn ($r) => (array) $r)->all();

        return Inertia::render('Notifications/Index', compact('upcomingH', 'emailLogs', 'recipients', 'recipientDepts', 'smtpStatus'));
    }

    public function addRecipient(Request $request, AddRecipient $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $user = $request->user();
        try {
            $res = $action->execute($request->all(), $user);
        } catch (ValidationException $e) {
            $this->flash('error', $e->validator->errors()->first());

            return redirect()->route('notifications.index');
        } catch (\RuntimeException $e) {
            $this->flash('error', $e->getMessage());

            return redirect()->route('notifications.index');
        }
        $rec = $res['recipient'];
        $email = $rec->email;
        $dept = $rec->department;
        $note = $res['gateway_ready'] ? '' : ' Note: System SMTP is not active yet — configure System SMTP Gateway to send emails directly.';
        $msg = 'Notification email <strong>'.e($email).'</strong> ('.e($dept).') saved! '
            .($res['dispatched'] > 0 ? '<strong>'.$res['dispatched'].'</strong> due deadline reminder(s) dispatched immediately.' : 'Ready to receive automated deadline reminders.').$note;
        $this->flash('success', $msg);

        return redirect()->route('notifications.index');
    }

    public function toggleRecipient(Request $request, int $recipientId, ToggleRecipient $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $user = $request->user();
        $rec = NotificationRecipient::find($recipientId);
        if ($rec && $user->can('toggleRecipient', $rec)) {
            $new = $action->execute($rec);
            $this->flash('success', 'Recipient <strong>'.e($rec->email).'</strong> is now '.($new ? 'Active' : 'Paused').'.');
        } elseif ($rec) {
            $this->flash('error', 'You do not have permission to update this recipient.');
        } else {
            $this->flash('error', 'Recipient record not found.');
        }

        return redirect()->route('notifications.index');
    }

    public function deleteRecipient(Request $request, int $recipientId, DeleteRecipient $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $user = $request->user();
        $rec = NotificationRecipient::find($recipientId);
        if ($rec && $user->can('deleteRecipient', $rec)) {
            $action->execute($rec);
            $this->flash('success', 'Recipient <strong>'.e($rec->email).'</strong> removed.');
        } elseif ($rec) {
            $this->flash('error', 'You do not have permission to delete this recipient.');
        } else {
            $this->flash('error', 'Recipient record not found.');
        }

        return redirect()->route('notifications.index');
    }

    public function runNow(Request $request, RunNotificationScan $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $user = $request->user();
        if (! $user->can('run-notification-scan')) {
            $this->flash('error', 'Access denied. Only Superadmin can run the reminder scan manually.');

            return redirect()->route('notifications.index');
        }
        $results = $action->execute();
        $this->flash('success', 'Deadline reminder scan completed: <strong>'.count($results).'</strong> reminder email(s) dispatched.');

        return redirect()->route('notifications.index');
    }

    public function clearLogs(Request $request, ClearLogs $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        $action->execute($request->user());
        $this->flash('success', 'Email log history cleared successfully.');

        return redirect()->route('notifications.index');
    }

    private function flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', ['type' => $type, 'message' => $message]);
    }
}
