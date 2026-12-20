<x-layouts.guest title="Registration Pending">
    <div class="card mx-auto w-full max-w-md">
        <header>
            <h1 class="text-xl font-semibold">Account Registration Received</h1>
            <p class="text-sm text-muted-foreground">
                Your account is waiting for Superadmin approval. You will be able to sign in once approved.
            </p>
        </header>
        <section class="space-y-4">
            @if (! empty($pendingInfo))
                @php $pending = (array) $pendingInfo; @endphp
                <dl class="space-y-2 rounded-md border p-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">Name</dt>
                        <dd class="font-medium">{{ $pending['nama_lengkap'] ?? '' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">User Code</dt>
                        <dd class="font-medium">{{ $pending['kode_singkatan'] ?? '' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">Department</dt>
                        <dd class="font-medium">{{ $pending['departemen'] ?? '' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">Email</dt>
                        <dd class="font-medium">{{ $pending['email'] ?? '' }}</dd>
                    </div>
                </dl>
            @endif

            <a href="{{ route('login') }}" class="btn w-full" data-variant="outline">Back to Sign In</a>
        </section>
    </div>
</x-layouts.guest>
