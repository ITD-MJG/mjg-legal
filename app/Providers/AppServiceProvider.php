<?php

namespace App\Providers;

use App\Models\NotificationRecipient;
use App\Models\User;
use App\Policies\NotificationPolicy;
use App\Services\Layout\LayoutDataBuilder;
use App\Support\PermissionPayload;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(NotificationRecipient::class, NotificationPolicy::class);

        Gate::before(function (User $user, string $ability) {
            return $user->isStrictSuperadmin() ? true : null;
        });

        View::composer('components.layouts.app', function ($view): void {
            $user = auth()->user();

            if (! $user instanceof User) {
                $view->with([
                    'currPage' => '',
                    'currDept' => 'ALL',
                    'user' => null,
                    'allowedDocTypes' => [],
                    'isDraftingReviewUser' => false,
                    'pendingDraftingDocNoCount' => 0,
                    'alertHCount' => 0,
                    'totalNotifCount' => 0,
                    'sidebarDepts' => [],
                    'userDeptCounts' => [],
                    'userTotalDocs' => 0,
                    'userPengajuanDocs' => 0,
                    'userBerjalanDocs' => 0,
                    'userSelesaiDocs' => 0,
                    'selectedProses' => 'ALL',
                    'pendingApprovalsCount' => 0,
                    'permissions' => [],
                ]);

                return;
            }

            $layout = app(LayoutDataBuilder::class)->forRequest(request(), $user, '');

            $view->with(array_merge($layout, [
                'permissions' => PermissionPayload::for($user),
            ]));
        });
    }
}
