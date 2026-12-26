<x-layouts.guest title="Menunggu persetujuan">
    <div class="card mx-auto w-full max-w-md">
        <header>
            <h1 class="text-xl font-semibold">Pendaftaran akun diterima</h1>
            <p class="text-sm text-muted-foreground">
                Akun Anda menunggu persetujuan Superadmin. Anda dapat masuk setelah disetujui.
            </p>
        </header>
        <section class="space-y-4">
            @if (! empty($pendingInfo))
                @php $pending = (array) $pendingInfo; @endphp
                <dl class="space-y-2 rounded-md border p-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">Nama</dt>
                        <dd class="font-medium">{{ $pending['nama_lengkap'] ?? '' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">Kode pengguna</dt>
                        <dd class="font-medium">{{ $pending['kode_singkatan'] ?? '' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">Departemen</dt>
                        <dd class="font-medium">{{ $pending['departemen'] ?? '' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-foreground">Email</dt>
                        <dd class="font-medium">{{ $pending['email'] ?? '' }}</dd>
                    </div>
                </dl>
            @endif

            <a href="{{ route('login') }}" class="btn w-full" data-variant="outline">Kembali ke halaman masuk</a>
        </section>
    </div>
</x-layouts.guest>
