@props(['title' => null])
<x-layouts.base :title="$title">
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 p-6">
        <div class="flex w-full max-w-md items-center justify-between">
            <a href="{{ url('/') }}" class="text-lg font-semibold">{{ config('app.name', 'Laravel') }}</a>
            <x-theme-switcher />
        </div>

        <div class="card w-full max-w-md">
            {{ $slot }}
        </div>
    </div>
</x-layouts.base>
