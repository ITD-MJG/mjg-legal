<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;

class CronController extends Controller
{
    public function notify()
    {
        $results = NotificationService::runAutoExpiryNotifications();

        return response()->json([
            'timestamp'  => date('Y-m-d H:i:s'),
            'sent_count' => count($results),
            'details'    => $results,
        ]);
    }
}
