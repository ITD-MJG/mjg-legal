<?php

namespace App\Http\Controllers;

use App\Services\Notifications\DeadlineScanner;

class CronController extends Controller
{
    public function __construct(private readonly DeadlineScanner $scanner) {}

    public function notify()
    {
        $results = $this->scanner->run();

        return response()->json([
            'timestamp' => date('Y-m-d H:i:s'),
            'sent_count' => count($results),
            'details' => $results,
        ]);
    }
}
