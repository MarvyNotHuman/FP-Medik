@props([
    'title' => 'CampusWell',
    'headerTitle' => 'Dashboard',
])

@php
    $user = auth()->user();
    $isDoctor = $user && $user->role === 'doctor';
    $isAdmin = $user && $user->role === 'admin';
    $doctorRecord = $isDoctor ? \App\Models\Doctor::where('user_id', $user->id)->first() : null;
    $isOnline = (bool) ($doctorRecord?->is_online ?? false);
    $sidebarAvatar = $doctorRecord?->photo_url;

    $navItems = [];

    if ($isDoctor) {
        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => 'doctor.dashboard',
                'active' => request()->routeIs('doctor.dashboard'),
                'icon' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
            ],
            [
                'label' => 'Permintaan Konsultasi',
                'route' => 'doctor.requests',
                'active' => request()->routeIs('doctor.requests*'),
                'icon' => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
            ],
            [
                'label' => 'Ruang Konsultasi',
                'route' => 'doctor.consultation',
                'active' => request()->routeIs('doctor.consultation*'),
                'icon' => '<path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4c0-1.1.9-2 2-2h8a2 2 0 0 1 2 2z"/><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1"/>',
            ],
            [
                'label' => 'Pasien & Rekam Medis',
                'route' => 'doctor.patients',
                'active' => request()->routeIs('doctor.patients*'),
                'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            ],
            [
                'label' => 'Kasus CBR',
                'route' => 'doctor.cbr-cases',
                'active' => request()->routeIs('doctor.cbr-cases*'),
                'icon' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
            ],
            [
                'label' => 'Jadwal & Status',
                'route' => 'doctor.schedule',
                'active' => request()->routeIs('doctor.schedule*'),
                'icon' => '<path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><circle cx="17.5" cy="17.5" r="4.5"/><path d="M17.5 15.5v2l1 1"/>',
            ],
            [
                'label' => 'Profil Dokter',
                'route' => 'doctor.profile',
                'active' => request()->routeIs('doctor.profile*'),
                'icon' => '<circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/>',
            ],
        ];
    } elseif ($isAdmin) {
        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'active' => request()->routeIs('admin.dashboard'),
                'icon' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
            ],
            [
                'label' => 'Manajemen Pengguna',
                'route' => 'admin.users',
                'active' => request()->routeIs('admin.users*'),
                'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            ],
            [
                'label' => 'Aturan CDS',
                'route' => 'admin.cds-rules',
                'active' => request()->routeIs('admin.cds-rules*'),
                'icon' => '<line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/>',
            ],
            [
                'label' => 'Log Audit CDS',
                'route' => 'admin.audit-log',
                'active' => request()->routeIs('admin.audit-log*'),
                'icon' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><circle cx="11.5" cy="14.5" r="2.5"/><path d="M13.3 16.3 15 18"/>',
            ],
            [
                'label' => 'Sistem',
                'route' => 'admin.system',
                'active' => request()->routeIs('admin.system*'),
                'icon' => '<rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/>',
            ],
        ];
    }
@endphp

<!DOCTYPE html>
<html class="h-full bg-canvas" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    <style>[x-cloak] { display: none !important; }</style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Responsif Mobile & Drawer Sidebar */
        .cw-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(24, 24, 23, 0.45);
            backdrop-filter: blur(2px);
        }
        .cw-backdrop.is-open {
            display: block;
        }
        .cw-sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 50;
            width: 268px;
            background: #FFFFFF;
            border-right: 1px solid #E6E4DD;
            display: flex;
            flex-direction: column;
            transform: translateX(-100%);
            transition: transform 0.22s ease;
        }
        .cw-sidebar.is-open {
            transform: translateX(0);
        }
        .cw-topbar {
            height: 56px;
            padding: 0 14px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid #E6E4DD;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            position: sticky;
            top: 0;
            z-index: 30;
            flex-shrink: 0;
        }
        .cw-hamburger {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #181817;
            background: transparent;
            border: 1px solid #E6E4DD;
            cursor: pointer;
            flex-shrink: 0;
        }
        .cw-hamburger:active {
            background: #F1EFEA;
        }
        .cw-title {
            font-size: 15px;
            font-weight: 600;
            color: #181817;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin: 0;
        }
        .cw-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .cw-status-desktop {
            display: none;
        }
        .cw-date {
            display: none;
            font-size: 12px;
            color: #78756E;
            white-space: nowrap;
        }

        @media (max-width: 639px) {
            .cw-main {
                padding: 14px !important;
            }
            .cw-main .text-3xl {
                font-size: 1.5rem !important;
                line-height: 2rem !important;
            }
            .cw-main h2,
            .cw-main .text-lg {
                font-size: 0.95rem !important;
            }
        }

        @media (min-width: 640px) {
            .cw-topbar {
                height: 64px;
                padding: 0 24px;
            }
            .cw-title {
                font-size: 17px;
            }
            .cw-status-pill {
                font-size: 12px;
                padding: 6px 12px;
            }
            .cw-status-mobile {
                display: none;
            }
            .cw-status-desktop {
                display: inline;
            }
        }

        @media (min-width: 768px) {
            .cw-date {
                display: inline-block;
            }
        }

        @media (min-width: 1024px) {
            .cw-sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                width: 248px;
                transform: none !important;
                flex-shrink: 0;
            }
            .cw-hamburger,
            .cw-close-btn,
            .cw-backdrop {
                display: none !important;
            }
        }
    </style>

    @stack('styles')
</head>
<body class="h-full antialiased font-sans text-ink bg-canvas flex">
    <!-- Backdrop Drawer Mobile -->
    <div id="cwBackdrop" class="cw-backdrop" aria-hidden="true"></div>

    <!-- Sidebar (Drawer di Mobile, Sticky di Desktop) -->
    <aside id="cwSidebar" class="cw-sidebar" aria-label="Navigasi Utama">
        <!-- Header Brand -->
        <div class="h-14 sm:h-16 px-4 border-b border-line flex items-center justify-between shrink-0">
            <a href="{{ $isDoctor ? route('doctor.dashboard') : route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-full bg-sage flex items-center justify-center font-bold text-xs text-ink shrink-0">
                    CW
                </div>
                <div class="min-w-0">
                    <span class="block text-sm font-bold tracking-tight text-ink leading-none">CampusWell</span>
                    <span class="block text-[11px] text-ink-mute mt-1">
                        {{ $isDoctor ? 'Portal Dokter Klinik' : 'Portal Administrator' }}
                    </span>
                </div>
            </a>

            <button
                type="button"
                id="cwSidebarClose"
                class="cw-close-btn w-8 h-8 rounded-control flex items-center justify-center text-ink-soft hover:bg-surface-soft hover:text-ink"
                aria-label="Tutup menu"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                </svg>
            </button>
        </div>

        <!-- Menu Navigasi -->
        <nav class="flex-1 overflow-y-auto px-3 py-3.5 space-y-1">
            @foreach($navItems as $item)
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-control text-xs font-semibold transition-colors {{ $item['active']
                        ? 'bg-ink text-white shadow-card'
                        : 'text-ink-soft hover:bg-surface-soft hover:text-ink' }}"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        {!! $item['icon'] !!}
                    </svg>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <!-- Profil & Logout -->
        <div class="p-3.5 border-t border-line bg-surface-soft/60 shrink-0 space-y-2.5">
            <a
                href="{{ $isDoctor ? route('doctor.profile') : '#' }}"
                class="flex items-center gap-2.5 px-1.5 py-1 rounded-control {{ $isDoctor ? 'hover:bg-surface transition-colors' : 'pointer-events-none' }}"
            >
                <div class="w-8 h-8 rounded-full bg-butter overflow-hidden flex items-center justify-center text-xs font-bold text-ink shrink-0">
                    @if($sidebarAvatar)
                        <img src="{{ $sidebarAvatar }}" alt="{{ $user?->name ?? 'Foto Dokter' }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($user?->name ?? 'ST', 0, 2)) }}
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-ink truncate">{{ $user?->name ?? 'Staf' }}</p>
                    <p class="text-[11px] text-ink-mute truncate">{{ $user?->email ?? '' }}</p>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full h-9 px-3 rounded-control border border-line bg-surface hover:bg-status-risk-bg hover:text-status-risk-fg text-xs font-semibold text-ink-soft inline-flex items-center justify-center gap-1.5 transition-colors"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        <!-- Topbar Responsif -->
        <header class="cw-topbar">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <button
                    type="button"
                    id="cwSidebarToggle"
                    class="cw-hamburger"
                    aria-label="Buka menu navigasi"
                    aria-expanded="false"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/>
                    </svg>
                </button>

                <h1 class="cw-title">
                    {{ $headerTitle }}
                </h1>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                @if($isDoctor)
                    <a
                        href="{{ route('doctor.schedule') }}"
                        title="Ubah status atau jadwal praktik"
                        class="cw-status-pill border {{ $isOnline
                            ? 'bg-status-normal-bg/80 border-status-normal-fg/25 text-status-normal-fg'
                            : 'bg-surface-soft border-line text-ink-mute' }}"
                    >
                        <span class="w-2 h-2 rounded-full shrink-0 {{ $isOnline ? 'bg-status-normal-fg' : 'bg-ink-mute' }}"></span>
                        <span class="cw-status-mobile">{{ $isOnline ? 'Online' : 'Offline' }}</span>
                        <span class="cw-status-desktop">{{ $isOnline ? 'Online (Menerima Konsultasi)' : 'Offline' }}</span>
                    </a>
                @endif

                <span class="cw-date">
                    {{ now()->translatedFormat('l, d F Y') }}
                </span>
            </div>
        </header>

        <!-- Flash Notification -->
        @if(session('success') || session('error'))
            <div class="px-3.5 sm:px-6 lg:px-8 pt-4 max-w-[1440px] w-full mx-auto">
                @if(session('success'))
                    <div class="p-3 rounded-control bg-status-normal-bg border border-status-normal-fg/25 text-status-normal-fg text-xs font-semibold">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-3 rounded-control bg-status-risk-bg border border-status-risk-fg/25 text-status-risk-fg text-xs font-semibold">
                        {{ session('error') }}
                    </div>
                @endif
            </div>
        @endif

        <!-- Main Content Area -->
        <main class="cw-main flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto space-y-5 sm:space-y-6">
            {{ $slot }}
        </main>
    </div>

    <!-- Toast Notifications -->
    <div
        class="fixed top-4 left-1/2 -translate-x-1/2 md:left-auto md:right-4 md:translate-x-0 z-50 flex flex-col gap-2 pointer-events-none w-[90%] max-w-sm"
        x-data="{
            messages: [],
            add(message, type = 'info') {
                const id = Date.now() + Math.random();
                this.messages.push({ id, message, type });
                setTimeout(() => this.remove(id), 4000);
            },
            remove(id) {
                this.messages = this.messages.filter(msg => msg.id !== id);
            }
        }"
        @toast.window="add($event.detail.message, $event.detail.type || 'info')"
    >
        <template x-for="msg in messages" :key="msg.id">
            <div
                x-transition
                class="pointer-events-auto px-4 py-3 rounded-control bg-ink text-white text-xs font-medium shadow-modal flex items-center justify-between gap-3"
            >
                <span x-text="msg.message"></span>
                <button type="button" @click="remove(msg.id)" class="text-white/70 hover:text-white">✕</button>
            </div>
        </template>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('cwSidebar');
            const backdrop = document.getElementById('cwBackdrop');
            const openBtn = document.getElementById('cwSidebarToggle');
            const closeBtn = document.getElementById('cwSidebarClose');

            const openMenu = () => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.add('is-open');
                backdrop.classList.add('is-open');
                if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
            };

            const closeMenu = () => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.remove('is-open');
                backdrop.classList.remove('is-open');
                if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
            };

            if (openBtn) openBtn.addEventListener('click', openMenu);
            if (closeBtn) closeBtn.addEventListener('click', closeMenu);
            if (backdrop) backdrop.addEventListener('click', closeMenu);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeMenu();
            });

            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
