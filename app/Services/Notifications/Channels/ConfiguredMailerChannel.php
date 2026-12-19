<?php

namespace App\Services\Notifications\Channels;

use Illuminate\Support\Facades\Mail;
use Throwable;

class ConfiguredMailerChannel
{
    public function send(string $to, string $subject, string $html, ?string &$error = null): bool
    {
        try {
            Mail::html($html, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });

            return true;
        } catch (Throwable $e) {
            $error = $e->getMessage();

            return false;
        }
    }
}
