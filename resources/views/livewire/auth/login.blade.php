<div>
    <div class="mb-4 space-y-1 sm:mb-6 sm:space-y-2 lg:mb-8">
        <h2 class="text-2xl font-semibold tracking-tight text-black sm:text-4xl">Masuk</h2>
        <p class="text-sm text-muted-foreground sm:text-base">Masukkan kredensial Anda untuk mengakses dasbor pemantauan.</p>
    </div>

    <form wire:submit="login" class="grid gap-4 text-sm sm:gap-6 sm:text-base [&_input]:h-10 [&_input]:text-sm sm:[&_input]:h-12 sm:[&_input]:text-base [&_label]:text-sm sm:[&_label]:text-base">
        <div role="group" class="field gap-2">
            <label for="identitas" class="font-medium text-black">Email / kode pengguna</label>
            <input
                id="identitas"
                type="text"
                wire:model="identitas"
                class="px-3"
                placeholder="Masukkan email atau kode pengguna..."
                required
                autofocus
                autocomplete="username"
            >
        </div>

        <div role="group" class="field gap-2" x-data="{ visible: false }">
            <label for="password" class="font-medium text-black">Kata sandi</label>
            <div class="relative">
                <input
                    id="password"
                    type="password"
                    x-bind:type="visible ? 'text' : 'password'"
                    wire:model="password"
                    class="input w-full px-3 pr-10"
                    required
                    autocomplete="current-password"
                >
                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-black"
                    x-on:click="visible = !visible"
                    x-bind:aria-pressed="visible"
                    aria-label="Tampilkan kata sandi"
                >
                    <span x-show="!visible"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 0 1 0-.64C3.42 7.51 7.36 4.5 12 4.5s8.58 3.01 9.96 7.18a1 1 0 0 1 0 .64C20.58 16.49 16.64 19.5 12 19.5s-8.58-3.01-9.96-7.18Z"/><circle cx="12" cy="12" r="3"/></svg></span>
                    <span x-show="visible" x-cloak><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.22A10.5 10.5 0 0 0 2.04 12c1.38 4.17 5.32 7.18 9.96 7.18 1.99 0 3.84-.55 5.42-1.5M6.23 6.23A9.97 9.97 0 0 1 12 4.5c4.64 0 8.58 3.01 9.96 7.18a10.5 10.5 0 0 1-4.29 5.37M6.23 6.23 3 3m3.23 3.23 3.65 3.65m7.89 7.89L21 21m-3.23-3.23-3.65-3.65m0 0a3 3 0 1 0-4.24-4.24m4.24 4.24L9.88 9.88"/></svg></span>
                </button>
            </div>
        </div>

        <label for="remember" class="flex w-fit cursor-pointer items-center gap-2 font-normal text-black">
            <input id="remember" type="checkbox" wire:model="remember" class="input !size-4">
            <span>Ingat saya</span>
        </label>

        <button type="submit" class="btn mt-1 h-auto min-h-10 w-full !px-8 !py-3 text-sm font-semibold !bg-[#101399] !text-white hover:!bg-[#0D0F7A] focus-visible:!ring-[#101399]/40 sm:mt-2 sm:min-h-12 sm:!py-4 sm:text-base" data-variant="primary" data-size="lg" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Sedang masuk…</span>
        </button>
    </form>

    <p class="mt-4 text-center text-xs text-muted-foreground sm:mt-6">Butuh akses? Hubungi Departemen IT.</p>
</div>
