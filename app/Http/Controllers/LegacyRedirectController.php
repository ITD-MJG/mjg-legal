<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LegacyRedirectController extends Controller
{
    public function root(Request $request)
    {
        $page = (string) $request->query('page', '');
        $query = $request->query();
        unset($query['page']);

        $routeMap = [
            'login' => 'login',
            'register' => 'register',
            'register_pending' => 'register.pending',
            'logout' => 'logout',
            'agreements' => 'agreements.index',
            'create' => 'agreements.create',
            'import' => 'import.index',
            'edit' => 'agreements.edit',
            'detail' => 'agreements.detail',
            'export' => 'export.index',
            'notifications' => 'notifications.index',
            'smtp_settings' => 'smtp.settings',
            'user_approvals' => 'user.approvals',
            'change_password' => 'agreements.index',
        ];

        if ($page === '' || ! isset($routeMap[$page])) {
            return redirect()->route(Auth::check() ? 'agreements.index' : 'login', $query);
        }

        if ($page === 'change_password') {
            $query['change_password'] = 1;
        }

        return redirect()->route($routeMap[$page], $query);
    }
}
