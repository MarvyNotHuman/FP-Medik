<x-layouts.staff title="Pasien & Rekam Medis - CampusWell" headerTitle="Pasien & Rekam Medis">
    @php
        $trendPayload = [
            'labels' => $habitLogs->map(fn ($l) => $l->date->format('d/m'))->values(),
            'sleep' => $habitLogs->map(fn ($l) => $l->sleep_hours)->values(),
            'meal' => $habitLogs->map(fn ($l) => $l->meal_freq)->values(),
            'stress' => $habitLogs->map(fn ($l) => $l->stress_level)->values(),
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
        <!-- Panel Kiri (4 kolom): Pencarian & Daftar Pasien -->
        <div
            x-data="{ mobileListOpen: {{ $selectedStudent ? 'false' : 'true' }} }"
            class="lg:col-span-4 space-y-3"
        >
            <!-- Tombol Toggle Daftar Pasien Khusus Mobile -->
            @if($selectedStudent)
                <button
                    type="button"
                    @click="mobileListOpen = !mobileListOpen"
                    class="lg:hidden w-full px-4 py-3 rounded-card-sm bg-surface border border-line shadow-card flex items-center justify-between text-xs font-semibold text-ink"
                >
                    <span>Pilih / Cari Pasien Lain ({{ $patients->count() }})</span>
                    <span class="text-ink-mute" x-text="mobileListOpen ? 'Tutup ▲' : 'Buka ▼'"></span>
                </button>
            @endif

            <div :class="mobileListOpen ? 'block' : 'hidden lg:block'" class="space-y-3">
                <x-card :bordered="true" rounded="card-sm" class="space-y-2.5">
                    <form method="GET" action="{{ route('doctor.patients') }}" class="flex gap-2">
                        <input
                            type="text"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nama atau NIM..."
                            class="h-10 min-w-0 flex-1 rounded-control border border-line bg-surface-soft px-3.5 text-sm text-ink focus:bg-surface focus:outline-none focus:ring-2 focus:ring-ink"
                        >
                        <button type="submit" class="h-10 px-4 rounded-control bg-ink text-white text-xs font-semibold shrink-0">
                            Cari
                        </button>
                    </form>

                    <p class="text-[11px] text-ink-mute">
                        Menampilkan {{ $patients->count() }} mahasiswa yang pernah berkonsultasi dengan Anda.
                    </p>
                </x-card>

                <div class="bg-surface rounded-card-sm border border-line shadow-card divide-y divide-line overflow-hidden max-h-72 lg:max-h-[calc(100vh-16rem)] overflow-y-auto">
                    @forelse($patients as $patient)
                        @php
                            $isActive = $selectedStudent && $selectedStudent->id === $patient->id;
                        @endphp
                        <a
                            href="{{ route('doctor.patients.show', ['student' => $patient->id, 'q' => $search]) }}"
                            class="block px-4 py-3.5 transition-colors {{ $isActive ? 'bg-surface-soft border-l-4 border-l-ink' : 'hover:bg-surface-soft/60 active:bg-surface-soft' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-ink truncate">{{ $patient->name }}</p>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-surface border border-line text-ink-soft shrink-0">
                                    {{ $patient->consult_count }} sesi
                                </span>
                            </div>
                            <p class="text-xs text-ink-mute font-mono mt-0.5">NIM {{ $patient->nim ?? '-' }}</p>
                        </a>
                    @empty
                        <div class="p-8 text-center text-xs text-ink-mute">
                            Belum ada data pasien yang sesuai.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Panel Kanan (8 kolom): Detail Pasien & 4 Tab -->
        <div class="lg:col-span-8 min-w-0 space-y-4">
            @if(!$selectedStudent)
                <x-card :bordered="true" rounded="card-sm" class="text-center py-12">
                    <p class="text-sm font-semibold text-ink">Belum ada pasien dipilih</p>
                    <p class="text-xs text-ink-mute mt-1">Pilih mahasiswa di daftar untuk melihat riwayat dan rekam medis.</p>
                </x-card>
            @else
                <!-- Header Profil Singkat -->
                <x-card :bordered="true" rounded="card-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-sage flex items-center justify-center font-semibold text-sm text-ink shrink-0">
                                {{ strtoupper(substr($selectedStudent->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base font-semibold text-ink truncate">{{ $selectedStudent->name }}</h3>
                                <p class="text-xs text-ink-mute truncate">
                                    NIM <span class="font-mono text-ink">{{ $selectedStudent->nim ?? '-' }}</span> · {{ $selectedStudent->email }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <span class="px-2.5 py-1 rounded-full border font-medium {{ $hasDataConsent ? 'bg-status-normal-bg text-status-normal-fg border-status-normal-fg/20' : 'bg-surface-soft text-ink-mute border-line' }}">
                                {{ $hasDataConsent ? '✓ Akses Habit' : '✕ Tanpa Habit' }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full border font-medium {{ $hasProfileConsent ? 'bg-status-normal-bg text-status-normal-fg border-status-normal-fg/20' : 'bg-surface-soft text-ink-mute border-line' }}">
                                {{ $hasProfileConsent ? '✓ Akses Profil' : '✕ Tanpa Profil' }}
                            </span>
                        </div>
                    </div>
                </x-card>

                <!-- Tab Navigasi Horizontal Scrollable di HP -->
                <div
                    x-data="{
                        tab: 'ringkasan',
                        switchTab(target) {
                            this.tab = target;
                            if (target === 'habit') {
                                this.$nextTick(() => {
                                    if (typeof window.renderPatientMonthlyChart === 'function') {
                                        window.renderPatientMonthlyChart();
                                    }
                                });
                            }
                        }
                    }"
                    class="space-y-4"
                >
                    <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-line">
                        <button type="button" @click="switchTab('ringkasan')"
                                :class="tab === 'ringkasan' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink'"
                                class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0">
                            Ringkasan & Alert
                        </button>
                        <button type="button" @click="switchTab('habit')"
                                :class="tab === 'habit' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink'"
                                class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0">
                            Riwayat Habit (30 Hari)
                        </button>
                        <button type="button" @click="switchTab('konsultasi')"
                                :class="tab === 'konsultasi' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink'"
                                class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0">
                            Konsultasi ({{ $patientTickets->count() }})
                        </button>
                        <button type="button" @click="switchTab('rekam_medis')"
                                :class="tab === 'rekam_medis' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink'"
                                class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0">
                            Catatan Medis ({{ $medicalRecords->count() }})
                        </button>
                    </div>

                    <!-- TAB 1: RINGKASAN & ALERT -->
                    <div x-show="tab === 'ringkasan'" class="space-y-4">
                        <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                            <h4 class="text-sm font-semibold text-ink">Profil Faktor Risiko & Klinis</h4>
                            @if(!$hasProfileConsent)
                                <p class="text-xs text-ink-mute">Mahasiswa belum menyetujui pembagian profil kesehatan.</p>
                            @elseif(!empty($profileSummary))
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                    @foreach($profileSummary as $label => $val)
                                        <div class="p-2.5 rounded-control bg-surface-soft border border-line flex justify-between gap-2">
                                            <span class="text-ink-soft">{{ $label }}</span>
                                            <span class="font-semibold text-ink text-right">{{ $val }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-ink-mute">Data profil belum dilengkapi oleh mahasiswa.</p>
                            @endif
                        </x-card>

                        <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                            <h4 class="text-sm font-semibold text-ink">Riwayat Alert CDS yang Pernah Terpicu</h4>
                            @if(!$hasDataConsent)
                                <p class="text-xs text-ink-mute">Mahasiswa belum menyetujui pembagian riwayat evaluasi CDS.</p>
                            @elseif($alertHistory->isEmpty())
                                <p class="text-xs text-ink-mute">Belum ada riwayat alert Mandiri atau Perlu Perhatian.</p>
                            @else
                                <div class="divide-y divide-line">
                                    @foreach($alertHistory as $eval)
                                        <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-start justify-between gap-2 text-xs">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-ink">{{ $eval->date->translatedFormat('d M Y') }}</span>
                                                    <x-badge-status :level="$eval->final_level" size="sm" />
                                                </div>
                                                @if(!empty($eval->reasons))
                                                    <p class="text-ink-soft">{{ implode(' · ', $eval->reasons) }}</p>
                                                @endif
                                            </div>
                                            <span class="font-mono text-[11px] text-ink-mute shrink-0">
                                                F: {{ $eval->fatigue_score }} | M: {{ $eval->gastric_score }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </x-card>
                    </div>

                    <!-- TAB 2: RIWAYAT HABIT (GRAFIK 30 HARI) -->
                    <div x-show="tab === 'habit'" x-cloak class="space-y-4">
                        <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                            <h4 class="text-sm font-semibold text-ink">Grafik Tren Kebiasaan (30 Hari Terakhir)</h4>
                            @if(!$hasDataConsent)
                                <p class="text-xs text-ink-mute py-6 text-center">Akses riwayat habit tidak disetujui oleh mahasiswa.</p>
                            @elseif($habitLogs->isEmpty())
                                <p class="text-xs text-ink-mute py-6 text-center">Belum ada catatan habit dalam 30 hari terakhir.</p>
                            @else
                                <div class="h-56 sm:h-64 relative">
                                    <canvas id="patientMonthlyChart" data-chart="{{ json_encode($trendPayload) }}"></canvas>
                                </div>
                            @endif
                        </x-card>

                        @if($hasDataConsent && $habitLogs->isNotEmpty())
                            <div class="overflow-x-auto rounded-card-sm">
                                <x-data-table :headers="['Tanggal', 'Tidur', 'Makan', 'Stres', 'Segar', 'Keluhan']">
                                    @foreach($habitLogs->sortByDesc('date')->take(10) as $log)
                                        <tr class="h-11 text-xs">
                                            <td class="px-4 sm:px-5 py-2.5 font-medium text-ink whitespace-nowrap">{{ $log->date->format('d M Y') }}</td>
                                            <td class="px-4 sm:px-5 py-2.5 whitespace-nowrap">{{ $log->sleep_hours }} jam</td>
                                            <td class="px-4 sm:px-5 py-2.5 whitespace-nowrap">{{ $log->meal_freq }}x</td>
                                            <td class="px-4 sm:px-5 py-2.5 whitespace-nowrap">{{ $log->stress_level }}/5</td>
                                            <td class="px-4 sm:px-5 py-2.5 whitespace-nowrap">{{ $log->freshness }}/5</td>
                                            <td class="px-4 sm:px-5 py-2.5 text-ink-soft min-w-[140px]">
                                                {{ !empty($log->complaints) ? implode(', ', $log->complaints) : 'Tidak ada' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </x-data-table>
                            </div>
                        @endif
                    </div>

                    <!-- TAB 3: RIWAYAT KONSULTASI -->
                    <div x-show="tab === 'konsultasi'" x-cloak class="space-y-3">
                        @foreach($patientTickets as $t)
                            <x-card :bordered="true" rounded="card-sm" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-mono font-semibold text-ink">{{ $t->ticket_number }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-surface-soft border border-line text-ink-soft">
                                            {{ strtoupper($t->status) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-ink-mute">
                                        Diajukan: {{ $t->requested_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                        @if($t->closed_at) · Selesai: {{ $t->closed_at->translatedFormat('d M Y, H:i') }} @endif
                                    </p>
                                </div>

                                <a href="{{ route('doctor.consultation.show', $t) }}" class="w-full sm:w-auto text-center px-4 py-2 rounded-full border border-line bg-surface hover:bg-surface-soft text-xs font-semibold text-ink">
                                    Buka Percakapan
                                </a>
                            </x-card>
                        @endforeach
                    </div>

                    <!-- TAB 4: CATATAN MEDIS -->
                    <div x-show="tab === 'rekam_medis'" x-cloak class="space-y-3">
                        @forelse($medicalRecords as $rec)
                            <x-card :bordered="true" rounded="card-sm" class="space-y-2.5 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-1 border-b border-line pb-2">
                                    <span class="font-semibold text-ink">
                                        Tiket {{ $rec->ticket?->ticket_number ?? '#' . $rec->ticket_id }}
                                    </span>
                                    <span class="text-ink-mute">{{ $rec->created_at?->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                <div class="whitespace-pre-line text-ink-soft leading-relaxed">{{ $rec->clinical_notes }}</div>
                                <div class="p-3 rounded-control bg-surface-soft border border-line whitespace-pre-line text-ink">
                                    {{ $rec->recommendations }}
                                </div>
                            </x-card>
                        @empty
                            <x-card :bordered="true" rounded="card-sm" class="text-center py-8">
                                <p class="text-xs text-ink-mute">Belum ada catatan rekam medis tersimpan untuk pasien ini.</p>
                            </x-card>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($selectedStudent && $hasDataConsent && $habitLogs->isNotEmpty())
        @push('scripts')
            <script>
                window.patientMonthlyChartInstance = null;
                window.renderPatientMonthlyChart = () => {
                    const ctx = document.getElementById('patientMonthlyChart');
                    if (!ctx || typeof window.Chart === 'undefined') return;
                    if (ctx.offsetParent === null) return;

                    const raw = ctx.dataset.chart;
                    if (!raw) return;
                    const chartData = JSON.parse(raw);

                    if (window.patientMonthlyChartInstance) {
                        window.patientMonthlyChartInstance.destroy();
                    }

                    window.patientMonthlyChartInstance = new window.Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: chartData.labels,
                            datasets: [
                                { label: 'Tidur (jam)', data: chartData.sleep, borderColor: '#7F9A66', tension: 0.3, borderWidth: 2, pointRadius: 2.5 },
                                { label: 'Makan (x)', data: chartData.meal, borderColor: '#8E7BBF', tension: 0.3, borderWidth: 2, pointRadius: 2.5 },
                                { label: 'Stres (1-5)', data: chartData.stress, borderColor: '#C99A2E', tension: 0.3, borderWidth: 2, pointRadius: 2.5 }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { boxWidth: 10, font: { size: 11 } }
                                }
                            },
                            scales: {
                                y: { beginAtZero: true, ticks: { font: { size: 10 } } },
                                x: { ticks: { font: { size: 10 } } }
                            }
                        }
                    });
                };

                document.addEventListener('DOMContentLoaded', () => {
                    if (typeof window.Chart !== 'undefined') {
                        window.renderPatientMonthlyChart();
                    } else {
                        const s = document.createElement('script');
                        s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
                        s.onload = () => window.renderPatientMonthlyChart();
                        document.head.appendChild(s);
                    }
                });
            </script>
        @endpush
    @endif
</x-layouts.staff>