<x-layouts.staff title="Dashboard Admin - CampusWell" headerTitle="Dashboard Administrator">
    <!-- 4 Kartu Ringkasan Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-card :bordered="true" rounded="card-sm">
            <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Pengguna Aktif</span>
            <p class="text-3xl font-semibold text-ink mt-2">{{ $stats['active_students'] }}</p>
            <p class="text-xs text-ink-mute mt-1">Mahasiswa terverifikasi · {{ $stats['active_doctors'] }} dokter</p>
        </x-card>

        <x-card :bordered="true" rounded="card-sm">
            <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Menunggu Verifikasi</span>
            <p class="text-3xl font-semibold {{ $stats['pending_verifications'] > 0 ? 'text-status-self-fg' : 'text-ink' }} mt-2">
                {{ $stats['pending_verifications'] }}
            </p>
            <p class="text-xs text-ink-mute mt-1">Antrean validasi NIM mahasiswa</p>
        </x-card>

        <x-card :bordered="true" rounded="card-sm">
            <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Evaluasi CDS Hari Ini</span>
            <p class="text-3xl font-semibold text-ink mt-2">{{ $stats['today_evaluations'] }}</p>
            <p class="text-xs text-ink-mute mt-1">Aturan aktif: v{{ $stats['rule_version'] }}</p>
        </x-card>

        <x-card :bordered="true" rounded="card-sm">
            <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Layar Keselamatan (7 Hari)</span>
            <p class="text-3xl font-semibold text-status-risk-fg mt-2">{{ $fatigueMetrics['safety_screen_count'] }}</p>
            <p class="text-xs text-ink-mute mt-1">Pemicuan tanda bahaya URGENT / SEGERA</p>
        </x-card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <!-- Proporsi Evaluasi & Metrik Anti Alert-Fatigue (2/3) -->
        <div class="xl:col-span-2 space-y-6">
            <!-- Bar Bertumpuk Proporsi Level CDS -->
            <x-card :bordered="true" rounded="card-sm" class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">Proporsi Level Evaluasi CDS (7 Hari Terakhir)</h3>
                        <p class="text-xs text-ink-mute mt-0.5">Total {{ $proportions['total_evals'] }} evaluasi tercatat</p>
                    </div>
                    <a href="{{ route('admin.audit-log') }}" class="text-xs font-semibold text-ink hover:underline">
                        Buka Log Audit →
                    </a>
                </div>

                <div class="w-full h-4 rounded-full overflow-hidden flex bg-surface-soft border border-line">
                    <div :style="{ width: '{{ $proportions['normal'] }}%' }" class="bg-status-normal-fg transition-all" title="Normal: {{ $proportions['normal'] }}%"></div>
                    <div :style="{ width: '{{ $proportions['self'] }}%' }" class="bg-status-self-fg transition-all" title="Perhatian Mandiri: {{ $proportions['self'] }}%"></div>
                    <div :style="{ width: '{{ $proportions['risk'] }}%' }" class="bg-status-risk-fg transition-all" title="Perlu Perhatian: {{ $proportions['risk'] }}%"></div>
                </div>

                <div class="grid grid-cols-3 gap-3 text-xs pt-1">
                    <div class="p-3 rounded-control bg-surface-soft border border-line">
                        <span class="text-ink-mute block">Normal</span>
                        <span class="text-base font-semibold text-status-normal-fg">{{ $proportions['normal'] }}%</span>
                    </div>
                    <div class="p-3 rounded-control bg-surface-soft border border-line">
                        <span class="text-ink-mute block">Perhatian Mandiri</span>
                        <span class="text-base font-semibold text-status-self-fg">{{ $proportions['self'] }}%</span>
                    </div>
                    <div class="p-3 rounded-control bg-surface-soft border border-line">
                        <span class="text-ink-mute block">Perlu Perhatian</span>
                        <span class="text-base font-semibold text-status-risk-fg">{{ $proportions['risk'] }}%</span>
                    </div>
                </div>
            </x-card>

            <!-- Metrik Anti Alert-Fatigue -->
            <x-card :bordered="true" rounded="card-sm" class="space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-ink">Pemantauan Beban Alert (Anti Alert-Fatigue)</h3>
                    <p class="text-xs text-ink-mute mt-0.5">Target awal: rata-rata modal &lt; 1 per pengguna/minggu dan rasio penolakan &lt; 70%.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-control border border-line bg-surface">
                        <span class="text-ink-mute block">Rata-rata Modal / User / Minggu</span>
                        <span class="text-xl font-semibold text-ink mt-1 block">{{ $fatigueMetrics['avg_modal_per_user_week'] }}</span>
                        <span class="text-[11px] text-ink-mute">Total {{ $fatigueMetrics['modal_shown_total'] }} modal tampil</span>
                    </div>

                    <div class="p-3.5 rounded-control border border-line bg-surface">
                        <span class="text-ink-mute block">Rasio Alert Ditolak / Snooze</span>
                        <span class="text-xl font-semibold text-ink mt-1 block">{{ $fatigueMetrics['dismiss_ratio_pct'] }}%</span>
                        <span class="text-[11px] text-ink-mute">Ambang tinjau ulang: &gt; 70%</span>
                    </div>

                    <div class="p-3.5 rounded-control border border-line bg-surface">
                        <span class="text-ink-mute block">Konversi Alert ke Konsultasi</span>
                        <span class="text-xl font-semibold text-ink mt-1 block">{{ $fatigueMetrics['consult_conversion_pct'] }}%</span>
                        <span class="text-[11px] text-ink-mute">Tiket berasal dari alert CDS</span>
                    </div>
                </div>
            </x-card>
        </div>

        <!-- Panel Perlu Tindakan (1/3) -->
        <x-card :bordered="true" rounded="card-sm" class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-ink">Perlu Tindakan</h3>
                <a href="{{ route('admin.users', ['tab' => 'student', 'status' => 'pending']) }}" class="text-xs font-medium text-ink-mute hover:text-ink">
                    Kelola semua
                </a>
            </div>

            @if($pendingVerifications->isEmpty())
            <p class="text-xs text-ink-mute py-6 text-center">Semua registrasi mahasiswa sudah diverifikasi.</p>
            @else
            <div class="divide-y divide-line">
                @foreach($pendingVerifications as $pending)
                <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-ink truncate">{{ $pending->name }}</p>
                        <p class="text-[11px] text-ink-mute font-mono">NIM {{ $pending->nim ?? '-' }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.users.approve', $pending) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1 rounded-full bg-ink text-white text-[11px] font-semibold hover:opacity-90">
                            Setujui
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
            @endif
        </x-card>
    </div>
</x-layouts.staff>