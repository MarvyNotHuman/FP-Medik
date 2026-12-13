@props([
    'name',
    'title' => null,
    'subtitle' => null,
])

<div
    x-data="{
        show: false,
        open() {
            this.show = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => { window.initIcons && window.initIcons(); });
        },
        close() {
            this.show = false;
            document.body.classList.remove('overflow-hidden');
        }
    }"
    x-on:open-drawer.window="if ($event.detail === '{{ $name }}') open()"
    x-on:close-drawer.window="if ($event.detail === '{{ $name }}') close()"
    x-on:keydown.escape.window="if (show) close()"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
    aria-labelledby="drawer-title-{{ $name }}"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop 40% -->
    <div
        x-show="show"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="close()"
        class="fixed inset-0 bg-ink/40 backdrop-blur-xs transition-opacity"
    ></div>

    <!-- Panel Kanan 400px -->
    <div class="fixed inset-y-0 right-0 z-10 flex max-w-full pl-10 overscroll-contain">
        <div
            x-show="show"
            x-transition:enter="transform transition ease-out duration-200"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="w-screen max-w-[400px] bg-surface border-l border-line shadow-float flex flex-col h-full"
            @click.stop
        >
            <!-- Sticky Header -->
            <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0 bg-surface">
                <div class="min-w-0 pr-2">
                    @if($title)
                        <h3 class="text-base font-semibold text-ink truncate" id="drawer-title-{{ $name }}">{{ $title }}</h3>
                    @endif
                    @if($subtitle)
                        <p class="text-xs text-ink-mute mt-0.5 truncate">{{ $subtitle }}</p>
                    @endif
                </div>
                <button type="button" @click="close()" class="w-8 h-8 rounded-full bg-surface-soft hover:bg-line text-ink flex items-center justify-center transition-colors shrink-0" aria-label="Tutup panel">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Scrollable Content -->
            <div class="p-5 overflow-y-auto flex-1 space-y-4">
                {{ $slot }}
            </div>

            <!-- Sticky Footer -->
            @if(isset($footer))
                <div class="px-5 py-4 border-t border-line bg-surface shrink-0">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>