<?php

namespace App\Http\Middleware;

use App\Services\MedquestDatabaseService;
use Closure;
use Illuminate\Http\Request;

class EnsureMedquestDatabase
{
    public function handle(Request $request, Closure $next)
    {
        app(MedquestDatabaseService::class)->ensure();

        return $next($request);
    }
}
