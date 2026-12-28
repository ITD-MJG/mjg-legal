<?php

namespace App\Providers;

use App\Models\EmailNotification;
use App\Models\User;
use App\Policies\NotificationPolicy;
use App\Services\Layout\LayoutDataBuilder;
use App\Support\Audit;
use App\Support\PermissionPayload;
use App\Support\Toast;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Support\ActivityLogStatus;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Livewire\after;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Event::listen(RequestHandled::class, static fn () => Toast::clearPendingToasts());

        after('response', function (): ?\Closure {
            $toasts = Toast::pendingToasts();
            Toast::clearPendingToasts();

            // Livewire drops the flash unless an action redirects, in which case the next page renders it.
            if ($toasts === null || session()->has('toasts')) {
                return null;
            }

            // Delivered in this response, so it must not outlive the request.
            session()->now('toasts', $toasts);

            return static function (array $payload) use ($toasts): array {
                $payload['components'][0]['effects']['dispatches'][] = [
                    'name' => 'toasts',
                    'params' => ['html' => implode('', array_map(
                        static fn (array $toast): string => view('components.toast', ['toast' => $toast])->render(),
                        $toasts,
                    ))],
                ];

                return $payload;
            };
        });

        Audit::watch(Role::class);
        Audit::watch(Permission::class);

        // Data migrations may run before the activity_log table exists.
        Event::listen(MigrationsStarted::class, static fn () => app(ActivityLogStatus::class)->disable());
        Event::listen(MigrationsEnded::class, static fn () => app(ActivityLogStatus::class)->enable());

        Gate::policy(EmailNotification::class, NotificationPolicy::class);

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
                    'alertHCount' => 0,
                    'totalNotifCount' => 0,
                    'sidebarDepts' => [],
                    'userDeptCounts' => [],
                    'userTotalDocs' => 0,
                    'userPengajuanDocs' => 0,
                    'userBerjalanDocs' => 0,
                    'userSelesaiDocs' => 0,
                    'selectedProses' => 'ALL',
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
