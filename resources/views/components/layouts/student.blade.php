@php
    $studentUser = auth()->user();
    $unreadNotifCount = 0;
    $recentNotifications = collect();

    if ($studentUser) {
        $unreadNotifCount = \App\Models\AppNotification::where('user_id', $studentUser->id)
            ->whereNull('read_at')
            ->count();
        $recentNotifications = \App\Models\AppNotification::where('user_id', $studentUser->id)
            ->latest('created_at')
            ->take(5)
            ->get();
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'CampusWell - Mahasiswa' }}</title>

    <style>[x-cloak] { display: none !important; }</style>

    <!-- Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh antialiased font-sans text-ink bg-canvas selection:bg-sage selection:text-ink">
    <div class="min-h-dvh flex flex-col md:flex-row bg-canvas">
        <!-- Navigasi Mahasiswa (Bottom Nav / Rail Ikon / Sidebar) -->
        <x-student-nav />

        <!-- Area Konten Utama -->
        <div class="flex-1 min-w-0 flex flex-col min-h-dvh">
            <!-- Topbar Responsif -->
            <header class="sticky top-0 z-20 bg-canvas/90 backdrop-blur-md border-b border-line/60">
                <div class="w-full max-w-[640px] md:max-w-[880px] lg:max-w-[1200px] 2xl:max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
                    <!-- Kiri: Identitas Mobile (< md) atau Konteks Halaman (>= md) -->
                    <div class="flex items-center gap-3 min-w-0">
                        <a
                            href="{{ route('student.profile') }}"
                            class="md:hidden w-10 h-10 rounded-full bg-sage flex items-center justify-center text-ink font-bold text-sm shadow-card ring-2 ring-white shrink-0"
                            aria-label="Profil Saya"
                        >
                            {{ strtoupper(substr($studentUser->name ?? 'M', 0, 2)) }}
                        </a>
                        <div class="min-w-0 md:hidden">
                            <span class="text-[11px] text-ink-mute block font-medium leading-none mb-0.5">Klinik Kampus</span>
                            <p class="text-sm font-bold text-ink leading-tight truncate">{{ $studentUser->name ?? 'Mahasiswa' }}</p>
                        </div>

                        <div class="hidden md:flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface border border-line text-xs font-semibold text-ink-soft">
                                <span class="w-2 h-2 rounded-full bg-sage-strong"></span>
                                <span>Klinik Kampus</span>
                            </span>
                            <span class="text-xs text-ink-mute truncate hidden lg:inline">
                                {{ now()->translatedFormat('l, d F Y') }}
                            </span>
                        </div>
                    </div>

                    <!-- Kanan: Aksi Halaman + Notifikasi -->
                    <div class="flex items-center gap-2 shrink-0">
                        @if(isset($headerActions))
                            {{ $headerActions }}
                        @endif

                        <!-- Link Notifikasi langsung (Ringkas & Menengah) -->
                        <a
                            href="{{ route('student.notifications') }}"
                            class="lg:hidden relative w-11 h-11 rounded-full bg-surface border border-line flex items-center justify-center text-ink shadow-card hover:bg-surface-soft transition-colors"
                            title="Notifikasi"
                            aria-label="Notifikasi{{ $unreadNotifCount > 0 ? ' (' . $unreadNotifCount . ' belum dibaca)' : '' }}"
                        >
                            <i data-lucide="bell" class="w-5 h-5" aria-hidden="true"></i>
                            @if($unreadNotifCount > 0)
                                <span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-sky-strong ring-2 ring-surface" aria-hidden="true"></span>
                            @endif
                        </a>

                        <!-- Popover Notifikasi (Luas >= lg) -->
                        <div
                            x-data="{ notifOpen: false }"
                            @click.outside="notifOpen = false"
                            @keydown.escape.window="notifOpen = false"
                            class="hidden lg:block relative"
                        >
                            <button
                                type="button"
                                @click="notifOpen = !notifOpen"
                                :aria-expanded="notifOpen.toString()"
                                aria-haspopup="true"
                                class="relative w-10 h-10 rounded-full bg-surface border border-line flex items-center justify-center text-ink shadow-card hover:bg-surface-soft transition-colors cursor-pointer"
                                title="Notifikasi"
                                aria-label="Buka notifikasi{{ $unreadNotifCount > 0 ? ' (' . $unreadNotifCount . ' belum dibaca)' : '' }}"
                            >
                                <i data-lucide="bell" class="w-4 h-4" aria-hidden="true"></i>
                                @if($unreadNotifCount > 0)
                                    <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-sky-strong ring-2 ring-surface" aria-hidden="true"></span>
                                @endif
                            </button>

                            <div
                                x-show="notifOpen"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 translate-y-1"
                                class="absolute right-0 mt-2 w-[360px] rounded-card bg-surface border border-line shadow-float overflow-hidden z-40"
                            >
                                <div class="px-4 py-3 border-b border-line flex items-center justify-between">
                                    <span class="text-xs font-bold text-ink">Notifikasi Terbaru</span>
                                    @if($unreadNotifCount > 0)
                                        <span class="px-2 py-0.5 rounded-full bg-sky text-ink text-[11px] font-semibold">
                                            {{ $unreadNotifCount }} baru
                                        </span>
                                    @endif
                                </div>

                                <div class="divide-y divide-line max-h-80 overflow-y-auto">
                                    @forelse($recentNotifications as $notif)
                                        <a
                                            href="{{ $notif->action_url ?: route('student.notifications') }}"
                                            class="block px-4 py-3 hover:bg-surface-soft transition-colors"
                                        >
                                            <div class="flex items-start gap-2.5">
                                                @if($notif->read_at === null)
                                                    <span class="mt-1.5 w-2 h-2 rounded-full bg-sky-strong shrink-0" aria-hidden="true"></span>
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-semibold text-ink truncate">{{ $notif->title }}</p>
                                                    <p class="text-[11px] text-ink-soft line-clamp-2 mt-0.5">{{ $notif->body }}</p>
                                                    <span class="text-[10px] text-ink-mute mt-1 block">{{ $notif->created_at?->diffForHumans() }}</span>
                                                </div>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="px-4 py-6 text-center text-xs text-ink-mute">
                                            Belum ada notifikasi baru.
                                        </div>
                                    @endforelse
                                </div>

                                <div class="px-4 py-2.5 border-t border-line bg-surface-soft text-center">
                                    <a href="{{ route('student.notifications') }}" class="text-xs font-semibold text-ink hover:underline">
                                        Lihat semua notifikasi
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Konten Utama Halaman -->
            <main class="flex-1 w-full max-w-[640px] md:max-w-[880px] lg:max-w-[1200px] 2xl:max-w-[1320px] mx-auto px-4 sm:px-6 lg:px-8 pt-4 md:pt-6 lg:pt-8 pb-[calc(6rem+env(safe-area-inset-bottom,0px))] md:pb-8 space-y-4 md:space-y-5 lg:space-y-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Toast Notifications -->
    <x-toast />

    @stack('scripts')
</body>
</html>
