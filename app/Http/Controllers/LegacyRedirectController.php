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
            'agreements' => 'dashboard.index',
            'create' => 'documents.create',
            'import' => 'import.index',
            'edit' => 'documents.edit',
            'detail' => 'documents.show',
            'export' => 'export.index',
            'notifications' => 'notifications.index',
            'smtp_settings' => 'smtp.settings',
            'user_approvals' => 'settings.users.index',
            'change_password' => 'dashboard.index',
        ];

        if ($page === '' || ! isset($routeMap[$page])) {
            return redirect()->route(Auth::check() ? 'dashboard.index' : 'login', $query);
        }

        if (in_array($page, ['edit', 'detail'], true)) {
            if (! isset($query['id'])) {
                return redirect()->route('documents.index', $query);
            }
            $query['document'] = $query['id'];
            unset($query['id']);
        }

        if ($page === 'change_password') {
            $query['change_password'] = 1;
        }

        return redirect()->route($routeMap[$page], $query);
    }
}
