<x-layouts.staff title="Permintaan Konsultasi - CampusWell" headerTitle="Permintaan Konsultasi">
    <div
        x-data="{
            payloads: @js($previewPayloads),
            selected: null,
            declineTicketId: null,
            declineTicketNumber: '',
            declineStudentName: '',
            declineUrl: '',
            openPreview(id) {
                this.selected = this.payloads[id] || null;
                if (this.selected) {
                    $dispatch('open-drawer', 'request-preview');
                }
            },
            openDecline(id) {
                const item = this.payloads[id];
                if (!item) return;
                this.declineTicketId = item.id;
                this.declineTicketNumber = item.ticket_number;
                this.declineStudentName = item.student_name;
                this.declineUrl = item.decline_url;
                $dispatch('open-modal', 'decline-ticket-modal');
            }
        }"
        class="space-y-5"
    >
        <!-- Filter Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('doctor.requests', ['filter' => 'all']) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors {{ $filter === 'all' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    Semua ({{ $counts['all'] }})
                </a>

                <a href="{{ route('doctor.requests', ['filter' => 'risk']) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors {{ $filter === 'risk' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    Hanya Perlu Perhatian ({{ $counts['risk'] }})
                </a>

                <a href="{{ route('doctor.requests', ['filter' => 'oldest']) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors {{ $filter === 'oldest' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    Menunggu Terlama
                </a>
            </div>

            <p class="text-xs text-ink-mute">
                Klik baris pasien untuk pratinjau konteks sebelum menerima.
            </p>
        </div>

        @if($errors->has('reason'))
            <div class="p-3.5 rounded-control bg-status-risk-bg text-status-risk-fg text-xs font-medium border border-status-risk-fg/20">
                {{ $errors->first('reason') }}
            </div>
        @endif

        <!-- Tabel Permintaan -->
        @if($tickets->isEmpty())
            <x-card :bordered="true" rounded="card-sm" class="text-center py-12">
                <div class="w-12 h-12 rounded-full bg-surface-soft border border-line flex items-center justify-center mx-auto text-ink-mute">
                    <i data-lucide="inbox" class="w-6 h-6"></i>
                </div>
                <h3 class="text-sm font-semibold text-ink mt-3">Tidak ada permintaan pada filter ini</h3>
                <p class="text-xs text-ink-mute mt-1">Permintaan konsultasi baru dari mahasiswa akan muncul di daftar ini.</p>
            </x-card>
        @else
            <x-data-table :headers="[
                'Pasien',
                'Alert & Tanda Bahaya',
                'Ringkasan Keluhan',
                'Waktu Masuk',
                'Sisa Waktu',
                ['label' => 'Aksi', 'align' => 'right'],
            ]">
                @foreach($tickets as $ticket)
                    @php
                        $eval = $ticket->consent_share_data ? $ticket->evaluation : null;
                        $log = $eval?->habitLog;
                        $safetyTriggered = is_array($eval?->safety) && ($eval->safety['triggered'] ?? false);
                        $complaints = is_array($log?->complaints) ? array_filter($log->complaints, fn ($c) => $c !== 'tidak_ada') : [];
                        $expiresAt = $ticket->expired_at
                            ?? ($doctorIsOnline ? $ticket->requested_at?->copy()->addMinutes(30) : null);
                    @endphp
                    <tr
                        @click="openPreview({{ $ticket->id }})"
                        class="hover:bg-surface-soft transition-colors cursor-pointer h-12"
                    >
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-ink">{{ $ticket->student?->name ?? 'Mahasiswa' }}</p>
                            <p class="text-xs text-ink-mute">NIM {{ $ticket->student?->nim ?? '-' }} · {{ $ticket->ticket_number }}</p>
                        </td>

                        <td class="px-5 py-3.5">
                            @if(!$ticket->consent_share_data)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface-soft border border-line text-ink-mute">
                                    Data habit tidak dibagikan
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

                        <td class="px-5 py-3.5 max-w-xs">
                            @if(!$ticket->consent_share_data)
                                <span class="text-xs text-ink-mute">Tanyakan keluhan langsung di ruang chat.</span>
                            @elseif(!empty($complaints))
                                <p class="text-xs font-medium text-ink truncate">
                                    {{ implode(', ', array_map(fn ($c) => ucfirst(str_replace('_', ' ', $c)), $complaints)) }}
                                    @if($log?->severity)
                                        <span class="text-ink-mute">(Keparahan {{ $log->severity }}/5)</span>
                                    @endif
                                </p>
                            @else
                                <span class="text-xs text-ink-mute">Tidak ada keluhan spesifik tercatat</span>
                            @endif
                        </td>

                        <td class="px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                            <p>{{ $ticket->requested_at?->translatedFormat('d M, H:i') ?? '-' }}</p>
                            <p class="text-ink-mute">{{ $ticket->requested_at?->diffForHumans() ?? '' }}</p>
                        </td>

                        <td class="px-5 py-3.5 text-xs whitespace-nowrap">
                            @if($expiresAt)
                                @if($expiresAt->isPast())
                                    <span class="font-semibold text-status-risk-fg">Kedaluwarsa</span>
                                @else
                                    <span class="font-medium text-ink-soft">
                                        {{ now()->diffForHumans($expiresAt, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}
                                    </span>
                                @endif
                            @else
                                <span class="text-ink-mute">Jam praktik berikutnya</span>
                            @endif
                        </td>

                        <td class="px-5 py-3.5 text-right whitespace-nowrap" @click.stop>
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="openDecline({{ $ticket->id }})"
                                    class="px-3 py-1.5 rounded-full border border-line bg-surface hover:bg-status-risk-bg hover:text-status-risk-fg text-ink-soft text-xs font-semibold transition-colors"
                                >
                                    Tolak
                                </button>

                                <form method="POST" action="{{ route('doctor.requests.accept', $ticket) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90 transition-opacity">
                                        Terima
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif

        <!-- Drawer Pratinjau Konteks Pasien -->
        <x-drawer name="request-preview" title="Pratinjau Konteks Pasien" subtitle="Skrining awal — bukan diagnosis">
            <template x-if="selected">
                <div class="space-y-4">
                    <!-- Identitas Pasien -->
                    <div class="p-3.5 rounded-control bg-surface-soft border border-line space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-ink" x-text="selected.student_name"></p>
                            <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-surface border border-line text-ink-mute" x-text="selected.ticket_number"></span>
                        </div>
                        <p class="text-xs text-ink-mute">
                            NIM <span x-text="selected.student_nim"></span> · <span x-text="selected.source"></span>
                        </p>
                        <p class="text-xs text-ink-soft pt-1">
                            Masuk: <span x-text="selected.requested_at"></span> (<span x-text="selected.expiry_label"></span>)
                        </p>
                    </div>

                    <!-- Status Consent -->
                    <div class="flex flex-wrap gap-2 text-[11px]">
                        <span
                            class="px-2.5 py-1 rounded-full border font-medium"
                            :class="selected.consent_share_data ? 'bg-status-normal-bg text-status-normal-fg border-status-normal-fg/20' : 'bg-surface-soft text-ink-mute border-line'"
                            x-text="selected.consent_share_data ? '✓ Ringkasan habit disetujui' : '✕ Ringkasan habit tidak dibagikan'"
                        ></span>
                        <span
                            class="px-2.5 py-1 rounded-full border font-medium"
                            :class="selected.consent_share_profile ? 'bg-status-normal-bg text-status-normal-fg border-status-normal-fg/20' : 'bg-surface-soft text-ink-mute border-line'"
                            x-text="selected.consent_share_profile ? '✓ Profil klinis disetujui' : '✕ Profil klinis tidak dibagikan'"
                        ></span>
                    </div>

                    <!-- Konteks Evaluasi CDS -->
                    <template x-if="selected.consent_share_data && selected.final_level">
                        <div class="space-y-3">
                            <!-- Tanda Bahaya (jika ada) -->
                            <template x-if="selected.safety && selected.safety.triggered">
                                <div class="p-3.5 rounded-control bg-status-risk-bg border border-status-risk-fg/30 text-status-risk-fg space-y-1">
                                    <p class="text-xs font-semibold uppercase tracking-wider">
                                        Tanda Bahaya (<span x-text="selected.safety.urgency"></span>)
                                    </p>
                                    <p class="text-xs" x-text="(selected.safety.red_flags || []).join(', ')"></p>
                                </div>
                            </template>

                            <!-- Ringkasan Skor -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <div class="p-3 rounded-control border border-line bg-surface">
                                    <p class="text-[11px] text-ink-mute">Skor Kelelahan (F)</p>
                                    <p class="text-lg font-semibold text-ink mt-0.5" x-text="selected.fatigue_score ?? 0"></p>
                                </div>
                                <div class="p-3 rounded-control border border-line bg-surface">
                                    <p class="text-[11px] text-ink-mute">Skor Lambung (M)</p>
                                    <p class="text-lg font-semibold text-ink mt-0.5" x-text="selected.gastric_score ?? 0"></p>
                                </div>
                            </div>

                            <!-- Alasan Alert -->
                            <template x-if="selected.reasons && selected.reasons.length > 0">
                                <div class="space-y-1.5">
                                    <p class="text-xs font-semibold text-ink">Alasan Skrining Terpicu</p>
                                    <ul class="list-disc list-inside text-xs text-ink-soft space-y-1">
                                        <template x-for="(reason, idx) in selected.reasons" :key="idx">
                                            <li x-text="reason"></li>
                                        </template>
                                    </ul>
                                </div>
                            </template>

                            <!-- Snapshot Habit Terakhir -->
                            <div class="p-3 rounded-control bg-surface-soft border border-line space-y-1.5 text-xs">
                                <p class="font-semibold text-ink">Log Terakhir Mahasiswa</p>
                                <p class="text-ink-soft">
                                    Tidur: <span class="font-medium text-ink" x-text="selected.sleep_hours !== null ? selected.sleep_hours + ' jam' : '-'"></span>
                                    · Stres: <span class="font-medium text-ink" x-text="selected.stress_level ? selected.stress_level + '/5' : '-'"></span>
                                </p>
                                <p class="text-ink-soft">
                                    Keluhan: <span class="font-medium text-ink" x-text="(selected.complaints && selected.complaints.length) ? selected.complaints.join(', ') : 'Tidak ada'"></span>
                                </p>
                            </div>
                        </div>
                    </template>

                    <template x-if="!selected.consent_share_data">
                        <div class="p-4 rounded-control bg-surface-soft border border-line text-xs text-ink-mute">
                            Mahasiswa belum memberikan persetujuan berbagi ringkasan habit & alert pada tiket ini.
                        </div>
                    </template>

                    <p class="text-[11px] text-ink-mute leading-relaxed">
                        Hasil ini merupakan skrining awal dan bukan diagnosis. Keputusan diagnosis dan terapi ditentukan oleh dokter.
                    </p>
                </div>
            </template>

            <x-slot:footer>
                <template x-if="selected">
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="$dispatch('close-drawer', 'request-preview'); openDecline(selected.id)"
                            class="px-4 py-2.5 rounded-full border border-line bg-surface text-ink text-xs font-semibold hover:bg-surface-soft"
                        >
                            Tolak
                        </button>
                        <form method="POST" :action="selected.accept_url">
                            @csrf
                            <button type="submit" class="px-5 py-2.5 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90">
                                Terima & Mulai Chat
                            </button>
                        </form>
                    </div>
                </template>
            </x-slot:footer>
        </x-drawer>

        <!-- Modal Tolak Permintaan (Wajib Alasan Singkat) -->
        <x-modal name="decline-ticket-modal" title="Tolak Permintaan Konsultasi" subtitle="Berikan alasan singkat agar mahasiswa dapat memilih dokter lain.">
            <form method="POST" :action="declineUrl" class="space-y-4">
                @csrf
                <div class="p-3 rounded-control bg-surface-soft border border-line text-xs">
                    <span class="text-ink-mute">Pasien:</span>
                    <span class="font-semibold text-ink" x-text="declineStudentName"></span>
                    <span class="text-ink-mute" x-text="'(' + declineTicketNumber + ')'"></span>
                </div>

                <div>
                    <label for="decline_reason" class="block text-xs font-semibold text-ink mb-1.5">
                        Alasan Penolakan / Pengalihan <span class="text-status-risk-fg">*</span>
                    </label>
                    <textarea
                        id="decline_reason"
                        name="reason"
                        rows="3"
                        required
                        minlength="5"
                        maxlength="255"
                        placeholder="Contoh: Jadwal praktik hari ini sudah penuh, silakan pilih dokter jaga lain."
                        class="w-full rounded-control border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'decline-ticket-modal')"
                        class="px-4 py-2.5 rounded-full border border-line bg-surface text-ink text-xs font-semibold"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-full bg-status-risk-bg text-status-risk-fg text-xs font-semibold hover:opacity-90"
                    >
                        Konfirmasi Tolak
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.staff>