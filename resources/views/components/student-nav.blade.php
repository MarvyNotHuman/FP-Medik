@php
    $navItems = [
        [
            'label' => 'Beranda',
            'route' => 'student.home',
            'active' => request()->routeIs('student.home'),
            'icon' => 'heart-pulse',
        ],
        [
            'label' => 'Riwayat',
            'route' => 'student.history',
            'active' => request()->routeIs('student.history*'),
            'icon' => 'activity',
        ],
        [
            'label' => 'Konsultasi',
            'route' => 'student.consultation',
            'active' => request()->routeIs('student.consultation*') || request()->routeIs('student.consultations.*'),
            'icon' => 'message-square',
        ],
        [
            'label' => 'Profil',
            'route' => 'student.profile',
            'active' => request()->routeIs('student.profile*'),
            'icon' => 'user',
        ],
    ];

    $user = auth()->user();
    $initials = strtoupper(substr($user?->name ?? 'M', 0, 2));
@endphp

{{-- 1. Ringkas (< 768px): Bottom nav melayang --}}
<nav
    aria-label="Navigasi mahasiswa"
    class="student-bottom-nav md:hidden fixed left-1/2 -translate-x-1/2 w-[calc(100%-24px)] max-w-[480px] bg-lavender/95 backdrop-blur-md rounded-full p-1.5 shadow-float border border-white/80 z-30"
    style="bottom: max(0.75rem, env(safe-area-inset-bottom, 0px));"
>
    <div class="flex items-center justify-around gap-1">
        @foreach($navItems as $item)
            <a
                href="{{ route($item['route']) }}"
                aria-label="{{ $item['label'] }}"
                title="{{ $item['label'] }}"
                @if($item['active']) aria-current="page" @endif
                class="student-nav-item flex items-center justify-center w-11 h-11 rounded-full transition-all active:scale-95 {{ $item['active']
                    ? 'bg-ink text-white shadow-card'
                    : 'text-ink-soft hover:text-ink hover:bg-white/50' }}"
            >
                <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5" aria-hidden="true"></i>
                <span class="sr-only">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>

{{-- 2. Menengah (768px - 1023px): Rail ikon kiri 72px --}}
<aside class="hidden md:flex lg:hidden w-[72px] shrink-0 bg-surface border-r border-line h-dvh sticky top-0 flex-col items-center justify-between py-4 z-30">
    <div class="flex flex-col items-center gap-5 w-full">
        <a
            href="{{ route('student.home') }}"
            title="CampusWell Beranda"
            aria-label="CampusWell Beranda"
            class="w-11 h-11 rounded-2xl bg-ink text-white flex items-center justify-center shadow-card hover:opacity-90 transition-opacity"
        >
            <i data-lucide="heart-pulse" class="w-5 h-5 text-sage" aria-hidden="true"></i>
        </a>

        <nav aria-label="Navigasi tablet mahasiswa" class="flex flex-col items-center gap-2.5 w-full px-2">
            @foreach($navItems as $item)
                <a
                    href="{{ route($item['route']) }}"
                    title="{{ $item['label'] }}"
                    aria-label="{{ $item['label'] }}"
                    @if($item['active']) aria-current="page" @endif
                    class="group relative flex items-center justify-center w-11 h-11 rounded-full transition-colors {{ $item['active']
                        ? 'bg-ink text-white shadow-card'
                        : 'text-ink-soft hover:bg-surface-soft hover:text-ink' }}"
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5" aria-hidden="true"></i>
                    <span
                        role="tooltip"
                        class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity absolute left-full ml-3 px-2.5 py-1 rounded-lg bg-ink text-white text-xs font-semibold whitespace-nowrap shadow-float z-40"
                    >
                        {{ $item['label'] }}
                    </span>
                </a>
            @endforeach
        </nav>
    </div>

    <div class="flex flex-col items-center gap-2.5">
        <a
            href="{{ route('student.help') }}"
            title="Panduan Keselamatan"
            aria-label="Panduan Keselamatan"
            class="w-10 h-10 rounded-full bg-surface-soft border border-line text-ink-soft hover:text-ink flex items-center justify-center transition-colors"
        >
            <i data-lucide="shield-alert" class="w-4 h-4" aria-hidden="true"></i>
        </a>
        <a
            href="{{ route('student.profile') }}"
            title="{{ $user?->name ?? 'Profil' }}"
            aria-label="Profil Saya"
            class="w-10 h-10 rounded-full bg-sage text-ink font-bold text-xs flex items-center justify-center border border-line/60 shadow-card"
        >
            {{ $initials }}
        </a>
    </div>
</aside>

{{-- 3. Luas (>= 1024px): Sidebar kiri 248px --}}
<aside class="hidden lg:flex w-[248px] shrink-0 bg-surface border-r border-line h-dvh sticky top-0 flex-col justify-between z-30">
    <div class="flex flex-col flex-1 min-h-0">
        {{-- Logo --}}
        <div class="h-16 px-5 border-b border-line flex items-center gap-3 shrink-0">
            <a href="{{ route('student.home') }}" class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-ink text-white flex items-center justify-center shadow-card shrink-0">
                    <i data-lucide="heart-pulse" class="w-5 h-5 text-sage" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <span class="block text-sm font-bold tracking-tight text-ink leading-none">CampusWell</span>
                    <span class="block text-[11px] font-medium text-ink-mute mt-1">Portal Mahasiswa</span>
                </div>
            </a>
        </div>

        {{-- Menu Utama (4 item) --}}
        <nav aria-label="Navigasi desktop mahasiswa" class="flex-1 overflow-y-auto px-3.5 py-4 space-y-1.5">
            @foreach($navItems as $item)
                <a
                    href="{{ route($item['route']) }}"
                    @if($item['active']) aria-current="page" @endif
                    class="flex items-center gap-3 px-4 min-h-11 rounded-full text-sm font-semibold transition-colors {{ $item['active']
                        ? 'bg-ink text-white shadow-card'
                        : 'text-ink-soft hover:bg-surface-soft hover:text-ink' }}"
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5 shrink-0" aria-hidden="true"></i>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Bantuan Keselamatan + Kartu Profil Mini --}}
    <div class="p-3.5 border-t border-line bg-surface-soft/60 space-y-3 shrink-0">
        <a
            href="{{ route('student.help') }}"
            class="flex items-center gap-2.5 px-3 py-2 rounded-control border border-line bg-surface hover:bg-status-risk-bg/40 text-xs font-semibold text-ink transition-colors"
        >
            <i data-lucide="shield-alert" class="w-4 h-4 text-status-risk-fg shrink-0" aria-hidden="true"></i>
            <span class="truncate">Panduan Keselamatan IGD</span>
        </a>

        <div class="flex items-center gap-2.5 px-1">
            <a href="{{ route('student.profile') }}" class="w-9 h-9 rounded-full bg-sage flex items-center justify-center text-xs font-bold text-ink shrink-0 ring-2 ring-white shadow-card">
                {{ $initials }}
            </a>
            <div class="min-w-0 flex-1">
                <a href="{{ route('student.profile') }}" class="block text-xs font-bold text-ink truncate hover:underline">
                    {{ $user?->name ?? 'Mahasiswa' }}
                </a>
                <p class="text-[11px] text-ink-mute truncate">
                    {{ $user?->nim ? 'NIM ' . $user->nim : ($user?->email ?? '') }}
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    title="Keluar dari akun"
                    aria-label="Keluar dari akun"
                    class="w-9 h-9 rounded-full bg-surface border border-line flex items-center justify-center text-ink-soft hover:text-status-risk-fg hover:bg-status-risk-bg/40 transition-colors cursor-pointer"
                >
                    <i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
