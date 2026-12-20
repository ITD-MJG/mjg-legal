<div class="w-full max-w-lg space-y-6">
    <div class="space-y-2">
        <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">Sign In</h2>
        <p class="text-base text-muted-foreground">Enter your credentials to access the monitoring dashboard.</p>
    </div>

    <form wire:submit="login" class="grid gap-6">
        <div role="group" class="field gap-2.5">
            <label for="identitas" class="text-base">Email / User Code</label>
            <input
                id="identitas"
                type="text"
                wire:model="identitas"
                class="h-12 px-4 text-base md:text-base"
                placeholder="Enter your email or user code..."
                required
                autofocus
                autocomplete="username"
                @error('identitas') aria-invalid="true" aria-describedby="identitas-error" @enderror
            >
            @error('identitas')
                <p id="identitas-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div role="group" class="field gap-2.5">
            <label for="password" class="text-base">Password</label>
            <input
                id="password"
                type="password"
                wire:model="password"
                class="h-12 px-4 text-base md:text-base"
                required
                autocomplete="current-password"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <p id="password-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn h-12 w-full text-base" wire:loading.attr="disabled" wire:target="login">Sign In</button>
    </form>

    <p class="text-center text-sm text-muted-foreground">Need access? Contact your Superadmin.</p>
</div>
