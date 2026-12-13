@props([
    'title' => 'CampusWell',
    'headerTitle' => 'Dashboard',
])

@php
    $user = auth()->user();
    $isDoctor = $user && $user->role === 'doctor';
    $isAdmin = $user && $user->role === 'admin';
    $isOnline = $isDoctor ? (bool) ($user->doctorProfile?->is_online ?? false) : false;

    $navItems = [];

    if ($isDoctor) {
        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => 'doctor.dashboard',
                'active' => request()->routeIs('doctor.dashboard'),
                'icon' => 'layout-dashboard',
            ],
            [
                'label' => 'Permintaan Konsultasi',
                'route' => 'doctor.requests',
                'active' => request()->routeIs('doctor.requests*'),
                'icon' => 'inbox',
            ],
            [
                'label' => 'Ruang Konsultasi',
                'route' => 'doctor.consultation',
                'active' => request()->routeIs('doctor.consultation*'),
                'icon' => 'messages-square',
            ],
            [
                'label' => 'Pasien & Rekam Medis',
                'route' => 'doctor.patients',
                'active' => request()->routeIs('doctor.patients*'),
                'icon' => 'users',
            ],
            [
                'label' => 'Jadwal & Status',
                'route' => 'doctor.schedule',
                'active' => request()->routeIs('doctor.schedule*'),
                'icon' => 'calendar-clock',
            ],
        ];
    } elseif ($isAdmin) {
        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'active' => request()->routeIs('admin.dashboard'),
                'icon' => 'layout-dashboard',
            ],
            [
                'label' => 'Manajemen Pengguna',
                'route' => 'admin.users',
                'active' => request()->routeIs('admin.users*'),
                'icon' => 'users',
            ],
            [
                'label' => 'Aturan CDS',
                'route' => 'admin.cds-rules',
                'active' => request()->routeIs('admin.cds-rules*'),
                'icon' => 'sliders-horizontal',
            ],
            [
                'label' => 'Log Audit CDS',
                'route' => 'admin.audit-log',
                'active' => request()->routeIs('admin.audit-log*'),
                'icon' => 'file-search',
            ],
            [
                'label' => 'Sistem',
                'route' => 'admin.system',
                'active' => request()->routeIs('admin.system*'),
                'icon' => 'server',
            ],
        ];
    }
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Layout & Mobile Drawer Responsif (bekerja langsung tanpa menunggu rebuild Vite) */
        .staff-shell {
            min-height: 100vh;
            display: flex;
            background-color: #F6F5F0;
        }
        .staff-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 45;
            background: rgba(24, 24, 23, 0.42);
            backdrop-filter: blur(2px);
        }
        .staff-backdrop.is-open {
            display: block;
        }
        .staff-sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 50;
            width: 272px;
            background: #FFFFFF;
            border-right: 1px solid #E6E4DD;
            display: flex;
            flex-direction: column;
            transform: translateX(-100%);
            transition: transform 0.22s ease;
        }
        .staff-sidebar.is-open {
            transform: translateX(0);
        }
        .staff-topbar {
            position: sticky;
            top: 0;
            z-index: 35;
            height: 56px;
            padding: 0 14px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid #E6E4DD;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .staff-menu-btn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid transparent;
            background: transparent;
            color: #181817;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            touch-action: manipulation;
        }
        .staff-menu-btn:active {
            background: #F1EFEA;
        }
        .staff-page-title {
            font-size: 15px;
            font-weight: 600;
            color: #181817;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin: 0;
        }
        .staff-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
            text-decoration: none;
            flex-shrink: 0;
        }
        .staff-status-label-desktop {
            display: none;
        }
        .staff-topbar-date {
            display: none;
            font-size: 12px;
            color: #78756E;
            white-space: nowrap;
        }

        /* Skala tipografi lebih proporsional di HP */
        @media (max-width: 639px) {
            .staff-main {
                padding: 14px !important;
            }
            .staff-main .text-3xl {
                font-size: 1.5rem !important;
                line-height: 2rem !important;
            }
            .staff-main .text-lg {
                font-size: 0.95rem !important;
            }
        }

        @media (min-width: 640px) {
            .staff-topbar {
                height: 64px;
                padding: 0 24px;
            }
            .staff-page-title {
                font-size: 17px;
            }
            .staff-status-pill {
                font-size: 12px;
                padding: 6px 12px;
            }
            .staff-status-label-mobile {
                display: none;
            }
            .staff-status-label-desktop {
                display: inline;
            }
        }

        @media (min-width: 768px) {
            .staff-topbar-date {
                display: inline-block;
            }
        }

        @media (min-width: 1024px) {
            .staff-sidebar {
                position: static;
                width: 256px;
                transform: none !important;
                flex-shrink: 0;
            }
            .staff-menu-btn,
            .staff-close-btn,
            .staff-backdrop {
                display: none !important;
            }
        }
    </style>

    @stack('styles')
</head>
<body class="bg-canvas text-ink antialiased selection:bg-sage selection:text-ink">
    <div class="staff-shell">
        <!-- Backdrop Gelap Mobile -->
        <div id="staffBackdrop" class="staff-backdrop" aria-hidden="true"></div>

        <!-- Sidebar Navigasi -->
        <aside id="staffSidebar" class="staff-sidebar" aria-label="Menu Navigasi">
            <!-- Brand & Tombol Tutup -->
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
                    id="staffSidebarClose"
                    class="staff-close-btn w-9 h-9 rounded-control flex items-center justify-center text-ink-soft hover:bg-surface-soft hover:text-ink"
                    aria-label="Tutup menu"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Daftar Menu -->
            <nav class="flex-1 overflow-y-auto px-3 py-3.5 space-y-1">
                @foreach($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-control text-xs font-semibold transition-colors {{ $item['active']
                            ? 'bg-ink text-white shadow-card'
                            : 'text-ink-soft hover:bg-surface-soft hover:text-ink' }}"
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <!-- Info Akun & Tombol Keluar -->
            <div class="p-3.5 border-t border-line bg-surface-soft/60 shrink-0 space-y-2.5">
                <div class="flex items-center gap-2.5 px-1">
                    <div class="w-8 h-8 rounded-full bg-butter flex items-center justify-center text-xs font-bold text-ink shrink-0">
                        {{ strtoupper(substr($user?->name ?? 'ST', 0, 2)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-ink truncate">{{ $user?->name ?? 'Staf' }}</p>
                        <p class="text-[11px] text-ink-mute truncate">{{ $user?->email ?? '' }}</p>
                    </div>
                </div>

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

        <!-- Area Konten Utama -->
        <div class="flex-1 min-w-0 flex flex-col">
            <!-- Top Navbar -->
            <header class="staff-topbar">
                <div class="flex items-center gap-2 min-w-0 flex-1">
                    <button
                        type="button"
                        id="staffSidebarToggle"
                        class="staff-menu-btn"
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/>
                        </svg>
                    </button>

                    <h1 class="staff-page-title">
                        {{ $headerTitle }}
                    </h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    @if($isDoctor)
                        <a
                            href="{{ route('doctor.schedule') }}"
                            title="Ubah status atau jadwal praktik"
                            class="staff-status-pill border {{ $isOnline
                                ? 'bg-status-normal-bg/80 border-status-normal-fg/25 text-status-normal-fg'
                                : 'bg-surface-soft border-line text-ink-mute' }}"
                        >
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $isOnline ? 'bg-status-normal-fg' : 'bg-ink-mute' }}"></span>
                            <span class="staff-status-label-mobile">{{ $isOnline ? 'Online' : 'Offline' }}</span>
                            <span class="staff-status-label-desktop">{{ $isOnline ? 'Online (Menerima Konsultasi)' : 'Offline' }}</span>
                        </a>
                    @endif

                    <span class="staff-topbar-date">
                        {{ now()->translatedFormat('l, d F Y') }}
                    </span>
                </div>
            </header>

            <!-- Flash Notification -->
            @if(session('success') || session('error'))
                <div class="px-3.5 sm:px-6 pt-3.5">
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

            <!-- Slot Konten Halaman -->
            <main class="staff-main flex-1 p-4 sm:p-6 space-y-5 sm:space-y-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('staffSidebar');
            const backdrop = document.getElementById('staffBackdrop');
            const openBtn = document.getElementById('staffSidebarToggle');
            const closeBtn = document.getElementById('staffSidebarClose');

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