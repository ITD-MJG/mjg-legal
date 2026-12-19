<?php

namespace App\Providers;

use App\Models\NotificationRecipient;
use App\Models\User;
use App\Policies\NotificationPolicy;
use Illuminate\Support\Facades\Gate;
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
    }
}
