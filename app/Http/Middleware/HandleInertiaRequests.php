<?php

namespace App\Http\Middleware;

use App\Services\LayoutDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => fn () => ['user' => Auth::check() ? current_user() : null],
            'flash' => fn () => get_flash(),
            'layout' => fn () => Auth::check()
                ? app(LayoutDataService::class)->forRequest($request, '')
                : null,
        ]);
    }
}
