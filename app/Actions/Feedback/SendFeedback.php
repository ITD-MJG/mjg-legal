<?php

namespace App\Actions\Feedback;

use App\Mail\FeedbackSubmitted;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendFeedback
{
    public function execute(FeedbackSubmitted $mail): bool
    {
        if (blank(config('feedback.to'))) {
            report(new \RuntimeException('FEEDBACK_TO is not set.'));

            return false;
        }

        try {
            Mail::to(config('feedback.to'))->cc(config('feedback.cc') ?: [])->send($mail);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
