<x-layouts.staff title="Dashboard Dokter - CampusWell" headerTitle="Dashboard Dokter">
    <!-- 4 Kartu Ringkasan Atas -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-card :bordered="true" rounded="card-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Menunggu</span>
                <div class="w-8 h-8 rounded-control bg-butter flex items-center justify-center text-ink">
                    <i data-lucide="inbox" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-semibold text-ink mt-3">{{ $stats['waiting'] }}</p>
            <p class="text-xs text-ink-mute mt-1">Permintaan konsultasi baru</p>
        </x-card>

        <x-card :bordered="true" rounded="card-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Berlangsung</span>
                <div class="w-8 h-8 rounded-control bg-sky flex items-center justify-center text-ink">
                    <i data-lucide="messages-square" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-semibold text-ink mt-3">{{ $stats['active'] }}</p>
            <p class="text-xs text-ink-mute mt-1">Sesi chat aktif saat ini</p>
        </x-card>

        <x-card :bordered="true" rounded="card-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Selesai Hari Ini</span>
                <div class="w-8 h-8 rounded-control bg-surface-soft border border-line flex items-center justify-center text-ink">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-semibold text-ink mt-3">{{ $stats['completed_today'] }}</p>
            <p class="text-xs text-ink-mute mt-1">Konsultasi ditutup hari ini</p>
        </x-card>

        <x-card :bordered="true" rounded="card-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Perlu Perhatian</span>
                <div class="w-8 h-8 rounded-control bg-status-risk-bg flex items-center justify-center text-status-risk-fg">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-semibold text-status-risk-fg mt-3">{{ $stats['high_risk'] }}</p>
            <p class="text-xs text-ink-mute mt-1">Pasien aktif dengan alert risiko</p>
        </x-card>
    </div>

    <!-- Grid Utama: Panel Kiri 2/3 & Panel Kanan 1/3 -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <!-- Panel Kiri (2/3): Antrean Permintaan -->
        <div class="xl:col-span-2 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold text-ink">Antrean Permintaan Konsultasi</h3>
                    <p class="text-xs text-ink-mute mt-0.5">Diurutkan berdasarkan prioritas alert Perlu Perhatian lalu waktu tunggu terlama.</p>
                </div>
                <a href="{{ route('doctor.requests') }}" class="text-xs font-semibold text-ink hover:underline inline-flex items-center gap-1">
                    <span>Lihat semua</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            @if($pendingTickets->isEmpty())
                <x-card :bordered="true" rounded="card-sm" class="text-center py-10">
                    <div class="w-11 h-11 rounded-full bg-surface-soft border border-line flex items-center justify-center mx-auto text-ink-mute">
                        <i data-lucide="inbox" class="w-5 h-5"></i>
                    </div>
                    <p class="text-sm font-semibold text-ink mt-3">Belum ada permintaan konsultasi</p>
                    <p class="text-xs text-ink-mute mt-1">
                        Status kamu saat ini:
                        <span class="font-semibold {{ $doctorProfile?->is_online ? 'text-status-normal-fg' : 'text-ink-soft' }}">
                            {{ $doctorProfile?->is_online ? 'Online (menerima permintaan)' : 'Offline' }}
                        </span>
                    </p>
                </x-card>
            @else
                <x-data-table :headers="[
                    'Pasien',
                    'Status Skrining',
                    'Waktu Tunggu',
                    'Batas Respons',
                    ['label' => 'Aksi', 'align' => 'right'],
                ]">
                    @foreach($pendingTickets as $ticket)
                        @php
                            $eval = $ticket->consent_share_data ? $ticket->evaluation : null;
                            $safetyTriggered = is_array($eval?->safety) && ($eval->safety['triggered'] ?? false);
                            $expiresAt = $ticket->expired_at
                                ?? ($doctorProfile?->is_online ? $ticket->requested_at?->copy()->addMinutes(30) : null);
                        @endphp
                        <tr class="hover:bg-surface-soft transition-colors h-12">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-ink">{{ $ticket->student?->name ?? 'Mahasiswa' }}</p>
                                <p class="text-xs text-ink-mute">NIM {{ $ticket->student?->nim ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3">
                                @if(!$ticket->consent_share_data)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface-soft border border-line text-ink-mute">
                                        Tanpa lampiran habit
                                    </span>
                                @elseif($eval)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-badge-status :level="$eval->final_level" size="sm" />
                                        @if($safetyTriggered)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-status-risk-bg text-status-risk-fg border border-status-risk-fg/30">
                                                <i data-lucide="shield-alert" class="w-3 h-3"></i>
                                                {{ $eval->safety['urgency'] ?? 'BAHAYA' }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface-soft border border-line text-ink-soft">
                                        Konsultasi Umum
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-ink-soft">
                                {{ $ticket->requested_at?->diffForHumans() ?? '-' }}
                            </td>
                            <td class="px-5 py-3 text-xs">
                                @if($expiresAt)
                                    @if($expiresAt->isPast())
                                        <span class="text-status-risk-fg font-semibold">Kedaluwarsa</span>
                                    @else
                                        <span class="text-ink-soft font-medium">
                                            Sisa {{ now()->diffForHumans($expiresAt, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-ink-mute">Jam praktik berikutnya</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST" action="{{ route('doctor.requests.accept', $ticket) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90 transition-opacity">
                                        <span>Terima</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </x-data-table>
            @endif
        </div>

        <!-- Panel Kanan (1/3): Sesi Berlangsung & Jadwal Praktik -->
        <div class="space-y-6">
            <!-- Sesi Berlangsung -->
            <x-card :bordered="true" rounded="card-sm" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Sesi Berlangsung</h3>
                    <a href="{{ route('doctor.consultation') }}" class="text-xs font-medium text-ink-mute hover:text-ink">
                        Buka ruang chat
                    </a>
                </div>

                @if($activeSessions->isEmpty())
                    <p class="text-xs text-ink-mute py-4 text-center">Tidak ada sesi konsultasi yang sedang berjalan.</p>
                @else
                    <div class="divide-y divide-line">
                        @foreach($activeSessions as $session)
                            @php
                                $lastMsg = $session->messages->first();
                            @endphp
                            <a href="{{ route('doctor.consultation.show', $session) }}" class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3 hover:bg-surface-soft -mx-2 px-2 rounded-control transition-colors">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-semibold text-ink truncate">{{ $session->student?->name ?? 'Mahasiswa' }}</p>
                                        <span class="text-[11px] text-ink-mute">({{ $session->student?->nim ?? '-' }})</span>
                                    </div>
                                    <p class="text-xs text-ink-mute truncate mt-0.5">
                                        {{ $lastMsg?->message ?? 'Sesi siap dimulai — klik untuk mengirim pesan' }}
                                    </p>
                                </div>
                                @if($session->unread_count > 0)
                                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-ink text-white shrink-0">
                                        {{ $session->unread_count }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <!-- Jadwal Praktik -->
            <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-ink">Jadwal Praktik</h3>
                    <a href="{{ route('doctor.schedule') }}" class="text-xs font-medium text-ink-mute hover:text-ink">
                        Atur jadwal
                    </a>
                </div>

                @php
                    $rawSchedule = $doctorProfile?->practice_schedule;
                    $decodedSchedule = is_string($rawSchedule) ? json_decode($rawSchedule, true) : (is_array($rawSchedule) ? $rawSchedule : null);
                @endphp

                @if(is_array($decodedSchedule) && !empty($decodedSchedule))
                    <div class="space-y-2 text-xs">
                        @foreach($decodedSchedule as $day => $hours)
                            <div class="flex items-center justify-between py-1 border-b border-line last:border-b-0">
                                <span class="font-medium text-ink-soft capitalize">{{ is_string($day) ? $day : ($hours['day'] ?? 'Hari') }}</span>
                                <span class="font-semibold text-ink">{{ is_string($hours) ? $hours : (($hours['start'] ?? '-') . ' - ' . ($hours['end'] ?? '-')) }}</span>
                            </div>
                        @endforeach
                    </div>
                @elseif(is_string($rawSchedule) && trim($rawSchedule) !== '')
                    <p class="text-xs text-ink-soft leading-relaxed">{{ $rawSchedule }}</p>
                @else
                    <p class="text-xs text-ink-mute">Jadwal praktik belum diatur.</p>
                @endif

                <div class="pt-2 border-t border-line flex items-center justify-between text-xs">
                    <span class="text-ink-mute">Spesialisasi</span>
                    <span class="font-medium text-ink">{{ $doctorProfile?->specialization ?? 'Dokter Umum Klinik' }}</span>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.staff>