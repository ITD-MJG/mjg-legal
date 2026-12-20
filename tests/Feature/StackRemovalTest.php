<?php

namespace Tests\Feature;

use Tests\TestCase;

class StackRemovalTest extends TestCase
{
    public function test_inertia_and_vue_stack_files_dependencies_and_middleware_are_removed(): void
    {
        foreach ([
            app_path('Http/Middleware/HandleInertiaRequests.php'),
            config_path('inertia.php'),
            resource_path('views/app.blade.php'),
            base_path('components.json'),
            base_path('jsconfig.json'),
            resource_path('js/Components/FlashMessage.vue'),
        ] as $path) {
            $this->assertFileDoesNotExist($path);
        }

        $this->assertSame(
            ['app.js'],
            array_values(array_diff(scandir(resource_path('js')), ['.', '..']))
        );

        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("import 'basecoat-css/all';", $appJs);
        $this->assertStringNotContainsString('Inertia', $appJs);

        $webMiddleware = app('router')->getMiddlewareGroups()['web'] ?? [];
        $this->assertNotContains('App\\Http\\Middleware\\HandleInertiaRequests', $webMiddleware);

        $composer = json_decode(file_get_contents(base_path('composer.json')), true);
        $this->assertArrayNotHasKey('inertiajs/inertia-laravel', $composer['require']);

        $package = json_decode(file_get_contents(base_path('package.json')), true);
        $allPackages = array_merge(
            array_keys($package['dependencies'] ?? []),
            array_keys($package['devDependencies'] ?? []),
            array_keys($package['optionalDependencies'] ?? []),
        );

        foreach ([
            '@inertiajs/vue3',
            '@inertiajs/vite',
            '@vitejs/plugin-vue',
            'vue',
            'reka-ui',
            'shadcn-vue',
            '@lucide/vue',
            '@vueuse/core',
            'class-variance-authority',
            'cn',
            'tw-animate-css',
        ] as $removed) {
            $this->assertNotContains($removed, $allPackages);
        }
    }

    public function test_routes_show_only_canonical_livewire_application_endpoints(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes());
        $names = $routes->map(fn ($route) => $route->getName())->filter()->values();

        foreach ([
            'home',
            'login',
            'register',
            'register.pending',
            'logout',
            'password.change',
            'dashboard.index',
            'documents.index',
            'documents.create',
            'documents.types.index',
            'documents.types.create',
            'documents.types.edit',
            'documents.edit',
            'documents.show',
            'companies.index',
            'companies.create',
            'companies.edit',
            'companies.show',
            'departments.index',
            'departments.create',
            'departments.edit',
            'import.index',
            'export.index',
            'notifications.index',
            'smtp.settings',
            'user.approvals',
            'settings.users.index',
            'settings.users.create',
            'settings.users.show',
            'settings.users.edit',
            'settings.roles.index',
            'settings.roles.create',
            'settings.roles.show',
            'settings.roles.edit',
            'settings.permissions.index',
            'settings.permissions.create',
            'settings.permissions.show',
            'settings.permissions.edit',
            'cron.legacy',
            'cron.notify',
        ] as $expected) {
            $this->assertTrue($names->contains($expected), "Missing route: {$expected}");
        }

        $this->assertFalse($names->contains(fn (string $name): bool => str_starts_with($name, 'agreements.')));
        $this->assertFalse($routes->contains(fn ($route): bool => str_contains($route->uri(), 'agreements')));

        $legacyUris = $routes
            ->map(fn ($route): string => ltrim($route->uri(), '/'))
            ->filter(function (string $uri): bool {
                return $uri === 'create'
                    || str_starts_with($uri, 'create/')
                    || $uri === 'edit'
                    || str_starts_with($uri, 'edit/')
                    || $uri === 'detail'
                    || str_starts_with($uri, 'detail/')
                    || str_contains(strtolower($uri), 'inertia');
            })
            ->values()
            ->all();

        $this->assertSame([], $legacyUris, 'Unexpected legacy or Inertia routes: '.implode(', ', $legacyUris));
    }

    public function test_stylesheet_uses_basecoat_imports_without_removed_stack_imports(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString("@import 'basecoat-css/nova';", $css);
        $this->assertStringContainsString("@import 'basecoat-css/typeset';", $css);
        $this->assertStringNotContainsString('shadcn-vue', $css);
        $this->assertStringNotContainsString('tw-animate-css', $css);
        $this->assertDoesNotMatchRegularExpression('/@import[^;]*(?:shadcn-vue|tw-animate-css)/', $css);
    }
}
