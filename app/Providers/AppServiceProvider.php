<?php

namespace App\Providers;

use App\Models\NotificationRecipient;
use App\Policies\NotificationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(NotificationRecipient::class, NotificationPolicy::class);
    }
}
