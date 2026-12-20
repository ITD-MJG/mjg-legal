@props(['title' => null])
<x-layouts.base :title="$title">
    @if (request()->routeIs('login'))
        <div class="grid min-h-svh w-full bg-background lg:grid-cols-2">
            <section class="relative flex min-h-[300px] overflow-hidden bg-[#101098] px-6 py-10 text-white sm:px-10 lg:min-h-svh lg:px-16">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.2),transparent_55%)]"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-24 size-80 rounded-full bg-white/10 blur-3xl"></div>
                <div class="relative flex w-full flex-col items-center justify-center text-center">
                    <img src="/assets/img/logo_medquest.png" alt="Medquest" class="w-48 rounded-xl shadow-lg sm:w-56 lg:w-72">
                    <h1 class="mt-8 text-3xl font-bold tracking-tight sm:text-4xl lg:text-5xl">Medquest Legal</h1>
                    <p class="mt-3 max-w-md text-sm text-white/80 sm:text-base lg:text-lg">Legal Document System Monitoring</p>
                </div>
            </section>

            <section class="relative flex min-h-[520px] items-center justify-center px-5 py-12 sm:px-10 lg:min-h-svh lg:px-16">
                <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
                    <x-theme-switcher />
                </div>
                <div class="w-full max-w-lg space-y-6">
                    <x-toaster />
                    {{ $slot }}
                </div>
            </section>
        </div>
    @else
        <div class="flex min-h-svh flex-col bg-muted/30">
            <header class="flex items-center justify-between px-6 py-4">
                <a href="{{ route('login') }}" class="flex items-center gap-2 font-semibold text-foreground">
                    <img src="/assets/img/logo_medquest.png" alt="Medquest" class="h-8 w-auto">
                    <span>Medquest Legal</span>
                </a>
                <x-theme-switcher />
            </header>
            <main class="flex flex-1 flex-col items-center justify-center px-4 pb-12 md:px-10">
                <div class="w-full max-w-4xl space-y-4">
                    <x-toaster />
                    {{ $slot }}
                </div>
            </main>
        </div>
    @endif
</x-layouts.base>
