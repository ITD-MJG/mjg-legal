<?php

namespace App\Actions\Notifications;

use App\Models\NotificationRecipient;
use App\Models\User;
use App\Services\Notifications\DeadlineScanner;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Validation\ValidationException;

class AddRecipient
{
    public function execute(array $input, User $actor): array
    {
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => ['Please enter a valid email address.']]);
        }
        $label = trim((string) ($input['label'] ?? ''));
        $dept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($input['department'] ?? 'ALL')))) ?: 'ALL';
        $allowed = $actor->allowedDepartments();
        if (! $actor->isPrivileged() && ! in_array('ALL', $allowed, true)) {
            if ($dept === 'ALL' || ! in_array($dept, $allowed, true)) {
                if (! empty($allowed)) {
                    $dept = $allowed[0];
                } else {
                    throw new \RuntimeException('Your account does not have department scope to add alert recipients.');
                }
            }
        }
        $rec = NotificationRecipient::updateOrCreate(
            ['email' => $email, 'department' => $dept],
            ['label' => $label !== '' ? $label : null, 'is_active' => true, 'added_by_user_id' => $actor->id]
        );
        cache()->forget('medquest_last_auto_notify');
        $dispatched = app(DeadlineScanner::class)->run(true);
        $sentForNew = count(array_filter($dispatched, fn ($i) => strtolower((string) ($i['recipient'] ?? '')) === $email));
        $ready = (bool) (app(NotificationDispatcher::class)->smtpStatus()['ready'] ?? false);

        return ['recipient' => $rec, 'dispatched' => $sentForNew, 'gateway_ready' => $ready];
    }
}
