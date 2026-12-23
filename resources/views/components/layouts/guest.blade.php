@props(['title' => null, 'split' => false])
<x-layouts.base :title="$title" :themed="! $split">
    @if ($split)
        <div class="grid min-h-dvh w-full lg:grid-cols-2">
            <section data-testid="login-brand-panel" class="relative flex flex-col justify-between gap-3 overflow-hidden bg-[#101399] px-5 pb-5 pt-5 text-white sm:gap-8 sm:px-10 sm:pb-10 sm:pt-8 lg:min-h-dvh lg:gap-0 lg:p-14">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 text-white/15">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="absolute right-20 top-2 size-20 rotate-6 sm:right-1 sm:top-4 sm:size-40 lg:right-4 lg:top-16 lg:size-72"><path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/></svg>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="absolute -left-4 top-16 size-20 -rotate-6 sm:bottom-2 sm:top-auto sm:size-36 lg:-left-8 lg:bottom-12 lg:size-64"><path d="m14.5 12.5-8 8a2.119 2.119 0 1 1-3-3l8-8"/><path d="m16 16 6-6"/><path d="m8 8 6-6"/><path d="m9 7 8 8"/><path d="m21 11-8-8"/></svg>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="absolute bottom-3 right-6 size-16 sm:size-32 lg:bottom-10 lg:right-12 lg:size-56"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 9h3"/><path d="M8 12h8"/><path d="m9 17 2 2 4-4"/></svg>
                    <svg viewBox="0 0 400 200" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" class="absolute inset-x-0 top-1/2 hidden w-full opacity-60 sm:block"><path d="M-10 50H410M-10 150H410" stroke-dasharray="4 6"/><path d="M40 122C70 70 96 46 102 62s-30 82-42 76 26-48 50-48-6 40 8 40 24-36 36-34-4 30 8 30 22-28 32-26 0 22 14 20 26-50 44-64 24-6 8 16-38 46-28 52 28-22 40-22 2 20 14 20 24-14 40-18"/></svg>
                </div>

                <img src="/assets/img/logo_medquest.png" alt="Medquest" class="relative h-7 w-auto self-start rounded sm:h-10">

                <div class="relative max-w-md space-y-0 sm:space-y-3 lg:space-y-4">
                    <p class="hidden text-sm font-medium uppercase tracking-[0.2em] text-white/75 sm:block">Medquest</p>
                    <h1 class="text-xl font-semibold tracking-tight sm:text-4xl lg:text-5xl">Medquest Legal</h1>
                    <p class="hidden text-sm leading-relaxed text-white/80 sm:block sm:text-base">Legal Document System Monitoring</p>
                </div>

                <p class="relative hidden text-xs text-white/70 lg:block">Medquest Legal</p>
            </section>

            <section data-testid="login-form-panel" class="flex items-start justify-center bg-white px-5 py-5 text-black sm:p-10 lg:min-h-dvh lg:items-center">
                <div class="w-full max-w-md">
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
