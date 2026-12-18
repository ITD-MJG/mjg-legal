<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\NotificationRecipient;
use App\Services\AgreementQueryService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class NotificationsController extends Controller
{
    public function __construct(private AgreementQueryService $queries)
    {
    }

    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user  = current_user();
        $uId   = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);
        $allowedDepts = get_user_allowed_departments($user);

        try {
            NotificationService::runAutoExpiryNotifications();
        } catch (\Throwable $e) {
        }

        $upcomingH = $this->queries->getUpcomingDeadlineItems();

        $recipientsQuery = NotificationRecipient::query()->orderBy('department')->orderBy('email');
        if (!is_superadmin()) {
            $userEmail = strtolower((string) ($user['email'] ?? ''));
            $recipientsQuery->where(function ($q) use ($uId, $userEmail, $allowedDepts) {
                $q->where('added_by_user_id', $uId);
                if ($userEmail !== '') {
                    $q->orWhere('email', $userEmail);
                }
                if (in_array('ALL', $allowedDepts, true)) {
                    $q->orWhere('department', 'ALL');
                } elseif (!empty($allowedDepts)) {
                    $q->orWhereIn('department', $allowedDepts);
                }
            });
        }
        $recipients = $recipientsQuery->get()->map->toArray()->all();

        $allDepts = Department::orderBy('kode_dept', 'asc')->get()->map->toArray()->all();
        if (is_superadmin() || in_array('ALL', $allowedDepts, true)) {
            $recipientDepts = $allDepts;
        } else {
            $recipientDepts = array_values(array_filter(
                $allDepts,
                fn ($d) => in_array(strtoupper((string) ($d['kode_dept'] ?? '')), $allowedDepts, true)
            ));
        }

        $smtpStatus = NotificationService::getSmtpStatus();

        $emailLogsQuery = DB::table('email_notifications as e')
            ->leftJoin('agreements as a', 'e.agreement_id', '=', 'a.id')
            ->select('e.*', 'a.department', 'a.customer', 'a.document_title', 'a.document_number', 'a.expiry_date');

        if (!is_superadmin()) {
            if (!in_array('ALL', $allowedDepts, true)) {
                $emailLogsQuery->where(function ($q) use ($uId, $uCode, $allowedDepts) {
                    $q->where('e.user_id', $uId)
                      ->orWhere('e.recipient_code', $uCode);
                    if (!empty($allowedDepts)) {
                        $q->orWhereIn('a.department', $allowedDepts);
                    }
                });
            }
        }

        $emailLogs = $emailLogsQuery
            ->orderByDesc('e.id')
            ->limit(100)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        return Inertia::render('Notifications/Index', compact(
            'upcomingH',
            'emailLogs',
            'recipients',
            'recipientDepts',
            'smtpStatus'
        ));
    }

    public function addRecipient(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user = current_user();
        $uId  = (int) $user['id'];
        $allowedDepts = get_user_allowed_departments($user);

        $recEmail = strtolower(trim((string) $request->input('email', '')));
        $recLabel = trim((string) $request->input('label', ''));
        $recDept  = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('department', 'ALL')))) ?: 'ALL';

        if (!filter_var($recEmail, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Please enter a valid email address.');
            return redirect()->route('notifications.index');
        }

        if (!is_superadmin() && !in_array('ALL', $allowedDepts, true)) {
            if ($recDept === 'ALL' || !in_array($recDept, $allowedDepts, true)) {
                if (!empty($allowedDepts)) {
                    $recDept = $allowedDepts[0];
                } else {
                    set_flash('error', 'Your account does not have department scope to add alert recipients.');
                    return redirect()->route('notifications.index');
                }
            }
        }

        NotificationRecipient::updateOrCreate(
            ['email' => $recEmail, 'department' => $recDept],
            [
                'label'            => $recLabel !== '' ? $recLabel : null,
                'is_active'        => true,
                'added_by_user_id' => $uId,
            ]
        );

        cache()->forget('medquest_last_auto_notify');
        $dispatched = NotificationService::runAutoExpiryNotifications(true);
        $sentForNew = count(array_filter(
            $dispatched,
            fn ($item) => strtolower((string) ($item['recipient'] ?? '')) === $recEmail
        ));
        $smtpStatus = NotificationService::getSmtpStatus();
        $gatewayNote = $smtpStatus['ready']
            ? ''
            : ' Note: System SMTP is not active yet — configure System SMTP Gateway to send emails directly.';

        set_flash(
            'success',
            'Notification email <strong>' . e($recEmail) . '</strong> (' . e($recDept) . ') saved! '
            . ($sentForNew > 0 ? "<strong>{$sentForNew}</strong> due deadline reminder(s) dispatched immediately." : 'Ready to receive automated deadline reminders.')
            . $gatewayNote
        );
        return redirect()->route('notifications.index');
    }

    public function toggleRecipient(Request $request, int $recipientId)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user = current_user();
        $uId  = (int) $user['id'];
        $allowedDepts = get_user_allowed_departments($user);
        $rec = NotificationRecipient::find($recipientId);
        $canManageRec = $rec && (
            is_superadmin()
            || in_array('ALL', $allowedDepts, true)
            || in_array(strtoupper((string) $rec->department), $allowedDepts, true)
            || (int) $rec->added_by_user_id === $uId
            || strtolower($rec->email) === strtolower((string) $user['email'])
        );
        if ($canManageRec) {
            $rec->update(['is_active' => !$rec->is_active]);
            set_flash('success', 'Recipient <strong>' . e($rec->email) . '</strong> is now ' . ($rec->is_active ? 'Active' : 'Paused') . '.');
        } elseif ($rec) {
            set_flash('error', 'You do not have permission to update this recipient.');
        } else {
            set_flash('error', 'Recipient record not found.');
        }
        return redirect()->route('notifications.index');
    }

    public function deleteRecipient(Request $request, int $recipientId)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user = current_user();
        $uId  = (int) $user['id'];
        $allowedDepts = get_user_allowed_departments($user);
        $rec = NotificationRecipient::find($recipientId);
        $canManageRec = $rec && (
            is_superadmin()
            || in_array('ALL', $allowedDepts, true)
            || in_array(strtoupper((string) $rec->department), $allowedDepts, true)
            || (int) $rec->added_by_user_id === $uId
            || strtolower($rec->email) === strtolower((string) $user['email'])
        );
        if ($canManageRec) {
            $em = $rec->email;
            $rec->delete();
            set_flash('success', 'Recipient <strong>' . e($em) . '</strong> removed.');
        } elseif ($rec) {
            set_flash('error', 'You do not have permission to remove this recipient.');
        } else {
            set_flash('error', 'Recipient record not found.');
        }
        return redirect()->route('notifications.index');
    }

    public function runNow()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        if (!is_superadmin()) {
            set_flash('error', 'Access denied. Only Superadmin can run the reminder scan manually.');
            return redirect()->route('notifications.index');
        }
        cache()->forget('medquest_last_auto_notify');
        $results = NotificationService::runAutoExpiryNotifications(true);
        $countSent = count($results);
        set_flash('success', "Deadline reminder scan completed: <strong>{$countSent}</strong> reminder email(s) dispatched.");
        return redirect()->route('notifications.index');
    }

    public function clearLogs()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user  = current_user();
        $uId   = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);
        if (is_superadmin()) {
            EmailNotification::query()->delete();
        } else {
            EmailNotification::where('user_id', $uId)
                ->orWhere('recipient_code', $uCode)
                ->delete();
        }
        set_flash('success', 'Email log history cleared successfully.');
        return redirect()->route('notifications.index');
    }
}
