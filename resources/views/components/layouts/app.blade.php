@props(['title' => null])

@php
    $user = $user ?? null;
    $permissions = $permissions ?? [];
    $sidebarDepts = $sidebarDepts ?? [];
    $documentsActive = request()->is('documents') || request()->is('documents/*') || request()->routeIs('documents.*');
    $companiesActive = request()->routeIs('companies.*');
    $departmentsActive = request()->routeIs('departments.*');
    $notificationsActive = request()->routeIs('notifications.index');
    $usersActive = request()->routeIs('settings.users.*') || request()->routeIs('settings.roles.*') || request()->routeIs('settings.permissions.*');
    $navLinkClass = 'flex w-full items-center gap-2 rounded-md px-2 py-2 text-sm font-medium text-sidebar-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground aria-[current=page]:bg-sidebar-accent aria-[current=page]:text-sidebar-accent-foreground';
    $subNavLinkClass = 'flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-sm text-sidebar-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground aria-[current=page]:bg-sidebar-accent aria-[current=page]:text-sidebar-accent-foreground';

    $displayName = $user['nama_lengkap'] ?? $user['kode_singkatan'] ?? '?';
    $initials = '';
    $nameParts = preg_split('/\s+/', trim((string) $displayName)) ?: [];
    foreach (array_slice(array_values(array_filter($nameParts)), 0, 2) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
@endphp

<x-layouts.base :title="$title">
    <div class="min-h-svh bg-muted/20 text-foreground">
        <aside class="sidebar" data-side="left" data-breakpoint="1024" aria-hidden="false" id="sidebar">
            <nav aria-label="Navigasi utama">
                <header class="p-2">
                    <a href="{{ route('dashboard.index') }}" class="flex w-full flex-col items-center gap-2 rounded-md p-2 text-center hover:bg-sidebar-accent">
                        <img src="/assets/img/logo_medquest.png" alt="Medquest" class="h-12 w-auto max-w-full rounded-md bg-white object-contain">
                        <span class="flex flex-col gap-0.5 leading-tight">
                            <span class="text-sm font-medium">Medquest Legal</span>
                            <span class="text-xs text-sidebar-foreground/65">Pemantauan Dokumen</span>
                        </span>
                    </a>
                </header>

                <section class="scrollbar">
                    <div role="group" class="p-2">
                        <ul>
                            <li>
                                <a href="{{ route('dashboard.index') }}" class="{{ $navLinkClass }}" @if (request()->routeIs('dashboard.index')) aria-current="page" @endif>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1" /><rect width="7" height="5" x="14" y="3" rx="1" /><rect width="7" height="9" x="14" y="12" rx="1" /><rect width="7" height="5" x="3" y="16" rx="1" /></svg>
                                    <span>Dasbor</span>
                                </a>
                            </li>

                            <li>
                                <details @if ($documentsActive) open @endif>
                                    <summary class="flex w-full items-center gap-2 rounded-md px-2 py-2 text-sm font-medium text-sidebar-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M10 9H8" /><path d="M16 13H8" /><path d="M16 17H8" /></svg>
                                        <span>Dokumen</span>
                                    </summary>
                                    <ul class="ms-4 border-s ps-2">
                                        @if ($permissions['canViewAgreements'] ?? false)
                                            <li>
                                                <a href="{{ route('documents.index') }}" class="{{ $subNavLinkClass }}" @if (request()->routeIs('documents.index')) aria-current="page" @endif>
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /></svg>
                                                    <span>Semua dokumen</span>
                                                </a>
                                            </li>
                                        @endif
                                        @if ($permissions['canManageDocumentTypes'] ?? false)
                                            <li>
                                                <a href="{{ route('documents.types.index') }}" class="{{ $subNavLinkClass }}" @if (request()->routeIs('documents.types.*')) aria-current="page" @endif>
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M9 13h6" /><path d="M9 17h3" /></svg>
                                                    <span>Jenis Dokumen</span>
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </details>
                            </li>

                            @if (($permissions['canViewCompanies'] ?? false) || ($permissions['canViewDepartments'] ?? false))
                                <li>
                                    <details @if ($companiesActive || $departmentsActive) open @endif>
                                        <summary class="flex w-full items-center gap-2 rounded-md px-2 py-2 text-sm font-medium text-sidebar-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z" /><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2" /><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2" /><path d="M10 6h4" /><path d="M10 10h4" /><path d="M10 14h4" /><path d="M10 18h4" /></svg>
                                            <span>Perusahaan</span>
                                        </summary>
                                        <ul class="ms-4 border-s ps-2">
                                            @if ($permissions['canViewCompanies'] ?? false)
                                                <li>
                                                    <a href="{{ route('companies.index') }}" class="{{ $subNavLinkClass }}" @if (request()->routeIs('companies.*')) aria-current="page" @endif>
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z" /><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2" /><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2" /><path d="M10 6h4" /><path d="M10 10h4" /><path d="M10 14h4" /><path d="M10 18h4" /></svg>
                                                        <span>Perusahaan</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if ($permissions['canViewDepartments'] ?? false)
                                                <li>
                                                    <a href="{{ route('departments.index') }}" class="{{ $subNavLinkClass }}" @if (request()->routeIs('departments.*')) aria-current="page" @endif>
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M10 12h4" /><path d="M10 8h4" /><path d="M14 21v-3a2 2 0 0 0-4 0v3" /><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2" /><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16" /></svg>
                                                        <span>Departemen</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </details>
                                </li>
                            @endif

                            <li>
                                <a href="{{ route('feedback.create') }}" class="{{ $navLinkClass }}" @if (request()->routeIs('feedback.create')) aria-current="page" @endif>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>
                                    <span>Masukan</span>
                                </a>
                            </li>

                            @if ($permissions['canViewNotifications'] ?? false)
                                <li>
                                    <a href="{{ route('notifications.index') }}" class="{{ $navLinkClass }}" @if ($notificationsActive) aria-current="page" @endif>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0" /><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326" /></svg>
                                        <span>Tenggat</span>
                                        @if (($alertHCount ?? 0) > 0)
                                            <span class="badge ml-auto" data-variant="destructive">{{ $alertHCount }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>

                    @if ($permissions['canManageUsers'] ?? false)
                        <div role="group" class="p-2">
                            <h3 class="px-2 py-1.5 text-xs font-medium text-sidebar-foreground/70">Pengaturan</h3>
                            <ul>
                                @if ($permissions['canManageUsers'] ?? false)
                                    <li>
                                        <details @if ($usersActive) open @endif>
                                            <summary class="flex w-full items-center gap-2 rounded-md px-2 py-2 text-sm font-medium text-sidebar-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
                                                <span>Pengguna</span>
                                            </summary>
                                            <ul class="ms-4 border-s ps-2">
                                                <li>
                                                    <a href="{{ route('settings.users.index') }}" class="{{ $subNavLinkClass }}" @if (request()->routeIs('settings.users.*')) aria-current="page" @endif>
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
                                                        <span>Semua pengguna</span>
                                                    </a>
                                                </li>
                                                @if ($permissions['isStrictSuperadmin'] ?? false)
                                                    <li>
                                                        <a href="{{ route('settings.roles.index') }}" class="{{ $subNavLinkClass }}" @if (request()->routeIs('settings.roles.*')) aria-current="page" @endif>
                                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" /></svg>
                                                            <span>Peran</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="{{ route('settings.permissions.index') }}" class="{{ $subNavLinkClass }}" @if (request()->routeIs('settings.permissions.*')) aria-current="page" @endif>
                                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z" /><circle cx="16.5" cy="7.5" r=".5" fill="currentColor" /></svg>
                                                            <span>Hak Akses</span>
                                                        </a>
                                                    </li>
                                                @endif
                                            </ul>
                                        </details>
                                    </li>
                                @endif
                                @if ($permissions['isStrictSuperadmin'] ?? false)
                                    <li>
                                        <a href="{{ route('settings.audit-log.index') }}" class="{{ $navLinkClass }}" @if (request()->routeIs('settings.audit-log.*')) aria-current="page" @endif>
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" /><path d="M3 3v5h5" /><path d="M12 7v5l4 2" /></svg>
                                            <span>Log Audit</span>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    @endif
                </section>
            </nav>
        </aside>

        <main class="min-h-svh min-w-0 bg-muted/20">
            <header class="sticky top-0 z-30 border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80">
                <div class="flex h-14 w-full items-center gap-2 pl-4 pr-2 lg:pl-6 lg:pr-2">
                    <button type="button" class="btn lg:hidden" data-variant="ghost" data-size="icon-sm" aria-label="Buka atau tutup bilah samping" aria-controls="sidebar" aria-expanded="true" onclick="document.getElementById('sidebar')?.toggle()">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2" /><path d="M9 3v18" /></svg>
                    </button>
                    <nav aria-label="Jejak navigasi" class="breadcrumb min-w-0 flex-1">
                        <ol class="flex-nowrap gap-2 overflow-hidden text-sm">
                            @if (filled($title) && $title !== 'Dasbor')
                                <li class="hidden min-w-0 sm:inline-flex"><a href="{{ route('dashboard.index') }}" class="truncate text-muted-foreground transition-colors hover:text-foreground">Dasbor</a></li>
                                <li aria-hidden="true" class="hidden text-muted-foreground sm:inline-flex">/</li>
                            @endif
                            <li class="min-w-0" aria-current="page"><span class="truncate font-semibold text-foreground">{{ filled($title) ? $title : 'Dasbor' }}</span></li>
                        </ol>
                    </nav>
                    <div class="flex items-center gap-1">
                        <x-theme-switcher />
                        @if (! empty($user) && ($permissions['canViewNotifications'] ?? false))
                            <livewire:notifications.bell />
                        @endif
                        @if (! empty($user))
                            <div class="dropdown-menu inline-flex" id="user-menu">
                                <button type="button" id="user-menu-trigger" aria-haspopup="menu" aria-controls="user-menu-menu" aria-expanded="false" class="btn h-auto gap-2 px-2 py-2 text-sm" data-variant="ghost" data-size="lg" aria-label="Menu akun" title="{{ $user['nama_lengkap'] ?? 'Akun' }}">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">{{ $initials }}</span>
                                    <span class="hidden max-w-40 truncate font-medium sm:inline">{{ $displayName }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 shrink-0 text-muted-foreground" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                                </button>
                                <div id="user-menu-popover" data-side="bottom" data-align="end" data-popover aria-hidden="true" class="w-72 max-w-[calc(100vw-2rem)]">
                                    <div role="menu" id="user-menu-menu" aria-labelledby="user-menu-trigger">
                                        <button type="button" role="menuitem" title="Profil saya" class="flex w-full cursor-pointer items-center gap-3 rounded-none border-b border-border bg-muted/30 px-4 py-3 text-left hover:bg-accent focus-visible:bg-accent" onclick="const d = document.getElementById('profile-dialog'); d.querySelector('form').reset(); d.showModal()">
                                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary">{{ $initials }}</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold">{{ $displayName }}</span>
                                                <span class="block truncate text-xs text-muted-foreground">{{ $user['email'] ?? '' }}</span>
                                                <span class="sr-only">Profil saya</span>
                                            </span>
                                            <x-heroicon name="chevron-right" class="size-4 shrink-0 text-muted-foreground" />
                                        </button>
                                        <div role="group">
                                            <button type="button" role="menuitem" class="flex w-full items-center gap-2 px-2 py-1.5 text-sm" onclick="document.getElementById('change-password-dialog')?.showModal()">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z" /><circle cx="16.5" cy="7.5" r=".5" fill="currentColor" /></svg>
                                                <span>Ubah kata sandi</span>
                                            </button>
                                        </div>
                                        <hr role="separator" />
                                        <div role="group">
                                            <form method="POST" action="{{ route('logout') }}">
                                                @csrf
                                                <button type="submit" role="menuitem" class="flex w-full items-center gap-2 px-2 py-1.5 text-sm">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><polyline points="16 17 21 12 16 7" /><line x1="21" x2="9" y1="12" y2="12" /></svg>
                                                    <span>Keluar</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </header>

            <div class="w-full space-y-5 p-4 lg:p-6">
                <x-toaster />
                {{ $slot }}
            </div>
        </main>

        @if (! empty($user))
            <dialog id="profile-dialog" class="dialog" aria-labelledby="profile-title" onpointerdown="this.dataset.backdropPress = event.target === this" onclick="if (event.target === this && this.dataset.backdropPress === 'true') this.close()">
                <form method="POST" action="{{ route('profile.update') }}" class="sm:max-w-md">
                    @csrf
                    <header>
                        <h2 id="profile-title">Profil saya</h2>
                        <p>Informasi akun Anda.</p>
                    </header>
                    <section class="space-y-4">
                        <div role="group" class="field">
                            <label for="profile-nama">Nama</label>
                            <input id="profile-nama" name="nama_lengkap" type="text" required maxlength="120" autocomplete="name" value="{{ $user['nama_lengkap'] ?? '' }}">
                        </div>
                        <div role="group" class="field">
                            <label for="profile-email">Email</label>
                            <input id="profile-email" name="email" type="email" maxlength="150" autocomplete="email" value="{{ $user['email'] ?? '' }}">
                        </div>
                        <dl class="grid grid-cols-3 gap-3 rounded-md border border-border bg-muted/30 p-3 text-sm">
                            @foreach (['Inisial' => $user['kode_singkatan'] ?? '', 'Dept' => $user['departemen_default'] ?? '', 'Peran' => $user['roles'] ?? ''] as $label => $value)
                                <div class="min-w-0">
                                    <dt class="text-xs text-muted-foreground">{{ $label }}</dt>
                                    <dd class="break-words font-medium">{{ $value ?: '-' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                    <footer>
                        <button type="button" class="btn" data-variant="outline" onclick="this.closest('dialog').close()">Batal</button>
                        <button type="submit" class="btn">Simpan profil</button>
                    </footer>
                    <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" aria-label="Tutup dialog" onclick="this.closest('dialog').close()">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
                    </button>
                </form>
            </dialog>
        @endif

        <dialog id="change-password-dialog" class="dialog" aria-labelledby="change-password-title" onpointerdown="this.dataset.backdropPress = event.target === this" onclick="if (event.target === this && this.dataset.backdropPress === 'true') this.close()">
            <form method="POST" action="{{ route('password.change') }}" class="sm:max-w-md">
                @csrf
                <header>
                    <h2 id="change-password-title">Ubah kata sandi</h2>
                    <p>Perbarui kata sandi akun Anda.</p>
                </header>
                <section class="space-y-4">
                    <div role="group" class="field">
                        <label for="current_password">Kata sandi saat ini</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                    </div>
                    <div role="group" class="field">
                        <label for="new_password">Kata sandi baru</label>
                        <input id="new_password" name="new_password" type="password" required autocomplete="new-password">
                    </div>
                    <div role="group" class="field">
                        <label for="confirm_password">Konfirmasi kata sandi baru</label>
                        <input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password">
                    </div>
                </section>
                <footer>
                    <button type="button" class="btn" data-variant="outline" onclick="this.closest('dialog').close()">Batal</button>
                    <button type="submit" class="btn">Simpan kata sandi</button>
                </footer>
                <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" aria-label="Tutup dialog" onclick="this.closest('dialog').close()">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
                </button>
            </form>
        </dialog>

        <x-confirm-delete-modal />
    </div>
</x-layouts.base>
