@props([
    'title' => null,
    'wide' => false,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'CampusWell') }}</title>

    <style>[x-cloak] { display: none !important; }</style>

    <!-- Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh antialiased font-sans text-ink bg-canvas">
    <div class="min-h-dvh lg:grid lg:grid-cols-12">
        {{-- Panel Kiri Sage pada Layar Luas (DesainUI M-01 / M-02) --}}
        <aside class="hidden lg:flex lg:col-span-5 bg-sage p-10 xl:p-14 flex-col justify-between border-r border-line">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-ink text-white flex items-center justify-center shadow-card">
                    <i data-lucide="heart-pulse" class="w-6 h-6 text-sage" aria-hidden="true"></i>
                </div>
                <div>
                    <span class="block text-base font-bold tracking-tight text-ink">CampusWell</span>
                    <span class="block text-xs text-ink-soft">Klinik Kampus &amp; Telemedisin</span>
                </div>
            </div>

            <div class="space-y-4 max-w-md">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface text-xs font-semibold text-ink shadow-card">
                    <span class="w-2 h-2 rounded-full bg-sage-strong"></span>
                    Pemantauan Kebiasaan Sehat
                </span>
                <h1 class="text-3xl font-bold tracking-tight text-ink leading-snug">
                    Catat kebiasaan harianmu dalam kurang dari satu menit.
                </h1>
                <p class="text-sm text-ink-soft leading-relaxed">
                    Pantau pola tidur, makan, dan stres bersama tim medis Klinik Kampus. Skrining awal ini membantu deteksi dini risiko kelelahan maupun gangguan lambung.
                </p>
            </div>

            <div class="text-xs text-ink-soft space-y-1">
                <p>Hasil skrining bukan pengganti diagnosis medis.</p>
                <p>&copy; {{ date('Y') }} CampusWell Klinik Kampus.</p>
            </div>
        </aside>

        {{-- Area Form (Ringkas: penuh; Menengah: kartu terpusat; Luas: panel kanan) --}}
        <main class="lg:col-span-7 flex flex-col justify-center items-center py-8 sm:py-10 px-4 sm:px-6 lg:px-10">
            <div class="w-full {{ $wide ? 'max-w-[440px] lg:max-w-[640px]' : 'max-w-[440px]' }} mx-auto">
                {{-- Logo / Branding (tampil pada Ringkas & Menengah) --}}
                <div class="text-center mb-6 lg:hidden">
                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-ink text-white mb-3 shadow-card">
                        <i data-lucide="heart-pulse" class="w-7 h-7 text-sage" aria-hidden="true"></i>
                    </div>
                    <h1 class="text-2xl font-semibold tracking-tight text-ink">CampusWell</h1>
                    <p class="text-sm text-ink-mute mt-1">Platform Pemantauan Kebiasaan Sehat &amp; Telemedisin</p>
                </div>

                <!-- Main Card Slot -->
                <div class="bg-surface rounded-card p-6 sm:p-8 border border-line shadow-card">
                    {{ $slot }}
                </div>

                <!-- Footer / Disclaimer (Ringkas & Menengah) -->
                <div class="mt-6 text-center text-xs text-ink-mute lg:hidden">
                    <p>Skrining awal kebiasaan sehat, bukan pengganti diagnosis medis.</p>
                    <p class="mt-1">&copy; {{ date('Y') }} CampusWell Klinik Kampus.</p>
                </div>
            </div>
        </main>
    </div>

    <!-- Toast Notification -->
    <x-toast />
</body>
</html>
