<x-layouts.staff title="Ruang Konsultasi - CampusWell" headerTitle="Ruang Konsultasi">
    @php
        $initialMessages = $ticket
            ? $messages->map(fn ($m) => [
                'id' => $m->id,
                'is_me' => $m->sender_id === auth()->id(),
                'sender_name' => $m->sender?->name ?? 'Pengguna',
                'message' => $m->message,
                'time' => $m->created_at?->format('H:i') ?? '',
            ])->values()
            : collect();

        $doctorChartPayload = [
            'labels' => $habitHistory->map(fn ($l) => $l->date->format('d/m'))->values(),
            'sleep' => $habitHistory->map(fn ($l) => $l->sleep_hours)->values(),
            'meal' => $habitHistory->map(fn ($l) => $l->meal_freq)->values(),
            'stress' => $habitHistory->map(fn ($l) => $l->stress_level)->values(),
        ];

        $totalUnread = $tickets->sum('unread_count');
    @endphp

    <div
        x-data="{
            mobilePane: '{{ $ticket ? 'chat' : 'list' }}',
            contextOpen: true,
            messages: @js($initialMessages),
            draft: '',
            sending: false,
            connectionError: false,
            ticketStatus: '{{ $ticket?->status ?? '' }}',
            pollUrl: '{{ $ticket ? route('doctor.consultation.messages', $ticket) : '' }}',
            sendUrl: '{{ $ticket ? route('doctor.consultation.messages.store', $ticket) : '' }}',
            pollTimer: null,
            init() {
                this.$nextTick(() => this.scrollToBottom());
                if (this.pollUrl && this.ticketStatus !== 'closed') {
                    this.pollTimer = setInterval(() => this.fetchNewMessages(), 4000);
                }
            },
            destroy() {
                if (this.pollTimer) clearInterval(this.pollTimer);
            },
            setMobilePane(pane) {
                this.mobilePane = pane;
                this.$nextTick(() => {
                    if (pane === 'chat') this.scrollToBottom();
                    if (pane === 'context' && typeof window.renderDoctorHabitChart === 'function') {
                        window.renderDoctorHabitChart();
                    }
                });
            },
            scrollToBottom() {
                const box = this.$refs.chatContainer;
                if (box) box.scrollTop = box.scrollHeight;
            },
            async fetchNewMessages() {
                if (!this.pollUrl) return;
                const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                try {
                    const res = await fetch(`${this.pollUrl}?after_id=${lastId}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) throw new Error('Polling gagal');
                    const data = await res.json();
                    this.connectionError = false;
                    if (data.status) this.ticketStatus = data.status;
                    if (Array.isArray(data.messages) && data.messages.length > 0) {
                        const existingIds = new Set(this.messages.map(m => m.id));
                        data.messages.forEach(msg => {
                            if (!existingIds.has(msg.id)) this.messages.push(msg);
                        });
                        this.$nextTick(() => this.scrollToBottom());
                    }
                } catch (e) {
                    this.connectionError = true;
                }
            },
            async sendMessage() {
                const text = this.draft.trim();
                if (!text || this.sending || this.ticketStatus === 'closed') return;
                this.sending = true;
                try {
                    const res = await fetch(this.sendUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ message: text })
                    });
                    if (!res.ok) throw new Error('Gagal mengirim');
                    const data = await res.json();
                    this.connectionError = false;
                    if (data.message) {
                        const exists = this.messages.some(m => m.id === data.message.id);
                        if (!exists) this.messages.push(data.message);
                    }
                    this.draft = '';
                    this.$nextTick(() => this.scrollToBottom());
                } catch (e) {
                    this.connectionError = true;
                } finally {
                    this.sending = false;
                }
            }
        }"
        class="flex flex-col gap-3 h-[calc(100dvh-7.5rem)] xl:h-[calc(100vh-8.5rem)] min-h-[520px]"
    >
        <!-- Navigasi Tab Khusus Mobile & Tablet (< xl) -->
        <div class="xl:hidden grid {{ $ticket ? 'grid-cols-3' : 'grid-cols-2' }} gap-1.5 p-1 rounded-full bg-surface border border-line shadow-card shrink-0">
            <button
                type="button"
                @click="setMobilePane('list')"
                :class="mobilePane === 'list' ? 'bg-ink text-white' : 'text-ink-soft hover:text-ink'"
                class="py-2 px-3 rounded-full text-xs font-semibold transition-colors inline-flex items-center justify-center gap-1.5"
            >
                <span>Sesi ({{ $tickets->count() }})</span>
                @if($totalUnread > 0)
                    <span class="w-2 h-2 rounded-full bg-status-risk-fg"></span>
                @endif
            </button>

            <button
                type="button"
                @click="setMobilePane('chat')"
                :class="mobilePane === 'chat' ? 'bg-ink text-white' : 'text-ink-soft hover:text-ink'"
                class="py-2 px-3 rounded-full text-xs font-semibold transition-colors"
            >
                Percakapan
            </button>

            @if($ticket)
                <button
                    type="button"
                    @click="setMobilePane('context')"
                    :class="mobilePane === 'context' ? 'bg-ink text-white' : 'text-ink-soft hover:text-ink'"
                    class="py-2 px-3 rounded-full text-xs font-semibold transition-colors inline-flex items-center justify-center gap-1.5"
                >
                    <span>Konteks</span>
                    @if($safetyContext)
                        <span class="w-2 h-2 rounded-full bg-status-risk-fg animate-pulse"></span>
                    @endif
                </button>
            @endif
        </div>

        <!-- Workspace Utama 3 Kolom (Desktop) / 1 Panel Aktif (Mobile) -->
        <div class="flex-1 min-h-0 flex flex-col xl:flex-row gap-4">
            <!-- KOLOM KIRI (280px): Daftar Sesi Aktif -->
            <aside
                :class="mobilePane === 'list' ? 'flex' : 'hidden xl:flex'"
                class="w-full xl:w-[280px] flex-1 xl:flex-initial shrink-0 bg-surface rounded-card-sm border border-line shadow-card flex-col overflow-hidden"
            >
                <div class="px-4 py-3.5 border-b border-line flex items-center justify-between shrink-0">
                    <h3 class="text-sm font-semibold text-ink">Daftar Sesi</h3>
                    <span class="text-xs text-ink-mute">{{ $tickets->count() }} tiket</span>
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-line">
                    @forelse($tickets as $item)
                        @php
                            $isSelected = $ticket && $ticket->id === $item->id;
                            $lastPreview = $item->messages->first()?->message;
                        @endphp
                        <a
                            href="{{ route('doctor.consultation.show', $item) }}"
                            class="block px-4 py-3.5 transition-colors {{ $isSelected ? 'bg-surface-soft border-l-4 border-l-ink' : 'hover:bg-surface-soft/70 active:bg-surface-soft' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-ink truncate">{{ $item->student?->name ?? 'Mahasiswa' }}</p>
                                @if($item->unread_count > 0 && !$isSelected)
                                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-ink text-white shrink-0">
                                        {{ $item->unread_count }}
                                    </span>
                                @elseif($item->status === 'closed')
                                    <span class="px-2 py-0.5 text-[10px] font-medium rounded-full bg-surface-soft border border-line text-ink-mute shrink-0">
                                        Selesai
                                    </span>
                                @elseif($item->status === 'requested')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-butter text-ink shrink-0">
                                        Menunggu
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-ink-mute mt-0.5">NIM {{ $item->student?->nim ?? '-' }}</p>
                            <p class="text-xs text-ink-soft truncate mt-1">
                                {{ $lastPreview ?? 'Belum ada pesan' }}
                            </p>
                        </a>
                    @empty
                        <div class="p-8 text-center text-xs text-ink-mute">
                            Belum ada sesi konsultasi aktif.
                        </div>
                    @endforelse
                </div>
            </aside>

            <!-- KOLOM TENGAH (Fleksibel): Area Chat -->
            <section
                :class="mobilePane === 'chat' ? 'flex' : 'hidden xl:flex'"
                class="flex-1 min-w-0 min-h-0 bg-surface rounded-card-sm border border-line shadow-card flex-col overflow-hidden"
            >
                @if(!$ticket)
                    <div class="flex-1 flex flex-col items-center justify-center p-6 text-center">
                        <div class="w-12 h-12 rounded-full bg-surface-soft border border-line flex items-center justify-center text-ink-mute">
                            <i data-lucide="messages-square" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-base font-semibold text-ink mt-3">Pilih Sesi Konsultasi</h3>
                        <p class="text-xs text-ink-mute max-w-sm mt-1">
                            Pilih salah satu mahasiswa pada daftar sesi untuk mulai berdiskusi.
                        </p>
                        <button
                            type="button"
                            @click="setMobilePane('list')"
                            class="xl:hidden mt-4 px-4 py-2 rounded-full bg-ink text-white text-xs font-semibold"
                        >
                            Lihat Daftar Sesi
                        </button>
                    </div>
                @else
                    <!-- Header Chat -->
                    <div class="px-4 sm:px-5 py-3 border-b border-line flex items-center justify-between gap-2 shrink-0 bg-surface">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 sm:gap-2">
                                <h3 class="text-sm font-semibold text-ink truncate">{{ $ticket->student?->name ?? 'Mahasiswa' }}</h3>
                                <span class="hidden sm:inline text-xs text-ink-mute">({{ $ticket->student?->nim ?? '-' }})</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold shrink-0 {{ $ticket->status === 'closed' ? 'bg-surface-soft text-ink-mute border border-line' : 'bg-status-normal-bg text-status-normal-fg' }}">
                                    {{ strtoupper($ticket->status) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-ink-mute truncate mt-0.5">
                                <span class="sm:hidden">NIM {{ $ticket->student?->nim ?? '-' }} · </span>
                                <span class="hidden sm:inline">Tiket {{ $ticket->ticket_number }} · </span>
                                <span x-show="!connectionError" class="text-status-normal-fg">Terhubung</span>
                                <span x-show="connectionError" x-cloak class="text-status-risk-fg font-semibold">Menyambung ulang...</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                            <button
                                type="button"
                                @click="contextOpen = !contextOpen"
                                class="hidden xl:inline-flex px-3 py-1.5 rounded-full border border-line bg-surface-soft hover:bg-line text-xs font-medium text-ink items-center gap-1.5 transition-colors"
                            >
                                <i data-lucide="panel-right" class="w-3.5 h-3.5"></i>
                                <span x-text="contextOpen ? 'Tutup Konteks' : 'Konteks Pasien'"></span>
                            </button>

                            @if($ticket->status !== 'closed')
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal', 'close-session-modal')"
                                    class="px-3.5 sm:px-4 py-1.5 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90 transition-opacity"
                                >
                                    Tutup Sesi
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($errors->any())
                        <div class="px-4 sm:px-5 py-2.5 bg-status-risk-bg text-status-risk-fg text-xs border-b border-status-risk-fg/20 shrink-0">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <!-- Daftar Pesan -->
                    <div x-ref="chatContainer" class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-2 bg-canvas/40">
                        <template x-if="messages.length === 0">
                            <div class="text-center py-10 text-xs text-ink-mute">
                                Belum ada pesan. Sapa mahasiswa untuk memulai konsultasi.
                            </div>
                        </template>

                        <template x-for="msg in messages" :key="msg.id">
                            <div class="flex flex-col my-1.5" :class="msg.is_me ? 'items-end' : 'items-start'">
                                <span
                                    x-show="!msg.is_me"
                                    class="text-[11px] font-semibold text-ink-mute mb-1 px-1"
                                    x-text="msg.sender_name"
                                ></span>
                                <div
                                    class="px-3.5 sm:px-4 py-2.5 max-w-[85%] sm:max-w-[78%] text-sm leading-relaxed break-words whitespace-pre-line shadow-card"
                                    :class="msg.is_me
                                        ? 'bg-ink text-white rounded-2xl rounded-tr-xs'
                                        : 'bg-surface border border-line text-ink rounded-2xl rounded-tl-xs'"
                                    x-text="msg.message"
                                ></div>
                                <span class="text-[10px] text-ink-mute mt-1 px-1" x-text="msg.time"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Footer Input Chat atau Banner Sesi Selesai -->
                    @if($ticket->status === 'closed')
                        <div class="p-3.5 sm:p-4 border-t border-line bg-surface-soft shrink-0 space-y-2 max-h-48 overflow-y-auto">
                            <div class="flex items-center gap-2 text-xs font-semibold text-ink">
                                <i data-lucide="lock" class="w-4 h-4 text-ink-mute shrink-0"></i>
                                <span>Sesi selesai — input percakapan dinonaktifkan</span>
                            </div>
                            @if($ticket->medicalRecord)
                                <div class="p-3 rounded-control bg-surface border border-line text-xs text-ink-soft space-y-1.5 whitespace-pre-line">
                                    <p class="font-semibold text-ink">Rekam Medis Tersimpan:</p>
                                    <p>{{ $ticket->medicalRecord->clinical_notes }}</p>
                                    <p class="pt-1 border-t border-line">{{ $ticket->medicalRecord->recommendations }}</p>
                                </div>
                            @endif
                        </div>
                    @else
                        <form @submit.prevent="sendMessage()" class="p-2.5 sm:p-3.5 border-t border-line bg-surface shrink-0">
                            <div class="flex items-end gap-2">
                                <div class="flex-1 min-w-0">
                                    <textarea
                                        x-model="draft"
                                        @keydown.ctrl.enter.prevent="sendMessage()"
                                        rows="2"
                                        placeholder="Tulis balasan untuk mahasiswa..."
                                        class="w-full rounded-control border border-line bg-surface-soft px-3 sm:px-3.5 py-2 text-sm text-ink focus:bg-surface focus:outline-none focus:ring-2 focus:ring-ink resize-none"
                                    ></textarea>
                                </div>
                                <button
                                    type="submit"
                                    :disabled="sending || !draft.trim()"
                                    class="h-10 sm:h-11 px-4 sm:px-5 rounded-full bg-ink text-white text-xs font-semibold inline-flex items-center gap-1.5 hover:opacity-90 disabled:opacity-40 transition-opacity shrink-0"
                                >
                                    <span class="hidden sm:inline">Kirim</span>
                                    <i data-lucide="send" class="w-4 h-4 sm:w-3.5 sm:h-3.5"></i>
                                </button>
                            </div>
                        </form>
                    @endif
                @endif
            </section>

            <!-- KOLOM KANAN (360px): Panel Konteks Pasien -->
            @if($ticket)
                <aside
                    :class="[mobilePane === 'context' ? 'flex' : 'hidden', contextOpen ? 'xl:flex' : 'xl:hidden']"
                    class="w-full xl:w-[360px] flex-1 xl:flex-initial shrink-0 bg-surface rounded-card-sm border border-line shadow-card flex-col overflow-hidden"
                >
                    <div class="px-4 py-3.5 border-b border-line bg-surface shrink-0">
                        <h3 class="text-sm font-semibold text-ink">Konteks Pasien</h3>
                        <p class="text-[11px] text-ink-mute mt-0.5">
                            Hasil ini merupakan skrining awal dan bukan diagnosis.
                        </p>
                    </div>

                    <div class="flex-1 overflow-y-auto p-4 space-y-4 text-xs">
                        @if(!$ticket->consent_share_data)
                            <div class="p-3.5 rounded-control bg-surface-soft border border-line text-ink-mute leading-relaxed">
                                Mahasiswa tidak memberikan persetujuan berbagi ringkasan habit & hasil evaluasi CDS pada tiket ini.
                            </div>
                        @else
                            @if($safetyContext)
                                <div class="p-3.5 rounded-control bg-status-risk-bg border border-status-risk-fg/30 text-status-risk-fg space-y-1.5">
                                    <div class="flex items-center gap-1.5 font-semibold uppercase tracking-wider">
                                        <i data-lucide="shield-alert" class="w-4 h-4 shrink-0"></i>
                                        <span>Tanda Bahaya: {{ $safetyContext['safety']['urgency'] ?? 'PERHATIAN' }}</span>
                                    </div>
                                    <p class="font-medium">
                                        {{ collect($safetyContext['safety']['red_flags'] ?? [])->map(fn ($id) => $safetyTexts['red_flag_labels'][$id] ?? $id)->implode(', ') }}
                                    </p>
                                    @if(!empty($safetyTexts))
                                        <p class="text-[11px] opacity-90">
                                            {{ ($safetyContext['safety']['urgency'] ?? '') === 'URGENT'
                                                ? ($safetyTexts['urgent_guidance'] ?? 'Arahan segera ke IGD / fasilitas darurat.')
                                                : ($safetyTexts['soon_guidance'] ?? 'Arahan pemeriksaan langsung ke klinik hari ini/besok.') }}
                                        </p>
                                    @endif
                                </div>
                            @endif

                            @if($ticket->evaluation)
                                @php
                                    $eval = $ticket->evaluation;
                                    $log = $eval->habitLog;
                                @endphp
                                <div class="p-3.5 rounded-control border border-line bg-surface-soft/60 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-ink">Status Evaluasi CDS</span>
                                        <x-badge-status :level="$eval->final_level" size="sm" />
                                    </div>

                                    @if($eval->acute_hint)
                                        <div class="px-2.5 py-1.5 rounded-control bg-butter text-ink font-semibold">
                                            Kemungkinan Gangguan Pencernaan Akut
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 gap-2 pt-1">
                                        <div class="p-2.5 rounded-control bg-surface border border-line">
                                            <span class="text-[11px] text-ink-mute block">Skor Kelelahan (F)</span>
                                            <span class="text-base font-semibold text-ink">{{ $eval->fatigue_score }}</span>
                                        </div>
                                        <div class="p-2.5 rounded-control bg-surface border border-line">
                                            <span class="text-[11px] text-ink-mute block">Skor Lambung (M)</span>
                                            <span class="text-base font-semibold text-ink">{{ $eval->gastric_score }}</span>
                                        </div>
                                    </div>

                                    @if(!empty($eval->rule_ids))
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($eval->rule_ids as $ruleId)
                                                <span class="px-2 py-0.5 rounded bg-surface border border-line text-[11px] font-mono text-ink-soft">
                                                    {{ $ruleId }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if(!empty($eval->reasons))
                                        <ul class="list-disc list-inside text-ink-soft space-y-1">
                                            @foreach($eval->reasons as $reason)
                                                <li>{{ $reason }}</li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    @if($log)
                                        <div class="pt-2 border-t border-line space-y-1 text-ink-soft">
                                            <p class="font-semibold text-ink">Parameter Log ({{ $log->date->format('d M Y') }}):</p>
                                            <p>Tidur: <strong class="text-ink">{{ $log->sleep_hours }} jam</strong> · Makan: <strong class="text-ink">{{ $log->meal_freq }}x</strong> · Stres: <strong class="text-ink">{{ $log->stress_level }}/5</strong> · Segar: <strong class="text-ink">{{ $log->freshness }}/5</strong></p>
                                            @if(!empty($log->complaints))
                                                <p>Keluhan: <strong class="text-ink">{{ implode(', ', $log->complaints) }}</strong> @if($log->severity) (Keparahan {{ $log->severity }}/5) @endif</p>
                                            @endif
                                            @if(!empty($log->food_categories))
                                                <p>Konsumsi: {{ implode(', ', $log->food_categories) }}</p>
                                            @endif
                                            @if(!empty($log->daily_flags))
                                                <p>Catatan Harian: {{ implode(', ', $log->daily_flags) }}</p>
                                            @endif
                                            @if(!empty($log->complaint_detail))
                                                <div class="mt-1.5 p-2 rounded bg-surface border border-line text-[11px] space-y-0.5">
                                                    <p class="font-semibold text-ink">Detail Keluhan:</p>
                                                    @foreach($log->complaint_detail as $k => $v)
                                                        @if(!is_null($v) && $v !== '')
                                                            <p>{{ ucfirst(str_replace('_', ' ', (string) $k)) }}: <span class="font-medium text-ink">{{ is_array($v) ? implode(', ', $v) : $v }}</span></p>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <!-- Grafik Habit 7 Hari -->
                            <div class="p-3.5 rounded-control border border-line bg-surface space-y-2">
                                <p class="font-semibold text-ink">Tren Kebiasaan 7 Hari</p>
                                @if($habitHistory->isEmpty())
                                    <p class="text-ink-mute py-4 text-center">Belum ada riwayat habit 7 hari.</p>
                                @else
                                    <div class="h-44 relative">
                                        <canvas id="doctorHabitChart" data-chart="{{ json_encode($doctorChartPayload) }}"></canvas>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- Profil Faktor Risiko & Klinis -->
                        <div class="p-3.5 rounded-control border border-line bg-surface space-y-2">
                            <p class="font-semibold text-ink">Profil Kesehatan & Klinis</p>
                            @if(!$ticket->consent_share_profile)
                                <p class="text-ink-mute">Mahasiswa tidak menyetujui pembagian data profil pada sesi ini.</p>
                            @elseif($profileSummary)
                                @if(!empty($profileSummary['risk_factors']))
                                    <div class="space-y-1">
                                        <p class="text-[11px] font-semibold text-ink-mute uppercase">Faktor Risiko Wajib</p>
                                        @foreach($profileSummary['risk_factors'] as $label => $val)
                                            <div class="flex justify-between gap-2 py-0.5 border-b border-line/60 last:border-b-0">
                                                <span class="text-ink-soft">{{ $label }}</span>
                                                <span class="font-semibold text-ink text-right">{{ $val }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if(!empty($profileSummary['clinical_details']))
                                    <div class="space-y-1 pt-2">
                                        <p class="text-[11px] font-semibold text-ink-mute uppercase">Profil Klinis Lengkap</p>
                                        @foreach($profileSummary['clinical_details'] as $label => $val)
                                            <div class="flex justify-between gap-2 py-0.5 border-b border-line/60 last:border-b-0">
                                                <span class="text-ink-soft">{{ $label }}</span>
                                                <span class="font-semibold text-ink text-right">{{ $val }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                <p class="text-ink-mute">Data profil belum diisi oleh mahasiswa.</p>
                            @endif
                        </div>

                        <!-- Riwayat Konsultasi Sebelumnya -->
                        <div class="p-3.5 rounded-control border border-line bg-surface space-y-2">
                            <p class="font-semibold text-ink">Konsultasi Sebelumnya (Dengan Anda)</p>
                            @if($previousConsultations->isEmpty())
                                <p class="text-ink-mute">Belum ada riwayat konsultasi terdahulu.</p>
                            @else
                                <div class="space-y-2">
                                    @foreach($previousConsultations as $prev)
                                        <div class="p-2.5 rounded-control bg-surface-soft border border-line space-y-1">
                                            <div class="flex items-center justify-between">
                                                <span class="font-semibold text-ink">{{ $prev->closed_at?->format('d M Y') ?? '-' }}</span>
                                                <span class="text-[11px] text-ink-mute">{{ $prev->ticket_number }}</span>
                                            </div>
                                            <p class="text-ink-soft line-clamp-3 whitespace-pre-line">
                                                {{ $prev->medicalRecord?->clinical_notes ?? 'Tanpa catatan.' }}
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </aside>
            @endif
        </div>
    </div>

    <!-- Modal Tutup Sesi (D-05) -->
    @if($ticket && $ticket->status !== 'closed')
        <x-modal name="close-session-modal" title="Tutup Sesi & Simpan Rekam Medis" subtitle="Pastikan diagnosis dan catatan sudah benar. Data tidak dapat diubah setelah disimpan." maxWidth="lg">
            <form method="POST" action="{{ route('doctor.consultation.close', $ticket) }}" x-data="{ preset: 'Dispepsia Fungsional / Sindrom Maag' }" class="space-y-4">
                @csrf

                <div>
                    <label for="diagnosis_preset" class="block text-xs font-semibold text-ink mb-1.5">
                        Diagnosis Akhir <span class="text-status-risk-fg">*</span>
                    </label>
                    <select
                        id="diagnosis_preset"
                        name="diagnosis_preset"
                        x-model="preset"
                        class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                    >
                        <option value="Dispepsia Fungsional / Sindrom Maag">Dispepsia Fungsional / Sindrom Maag</option>
                        <option value="GERD (Gastroesophageal Reflux Disease)">GERD (Gastroesophageal Reflux Disease)</option>
                        <option value="Kelelahan Akut / Kurang Tidur">Kelelahan Akut / Kurang Tidur</option>
                        <option value="Gangguan Pencernaan Akut / Gastroenteritis">Gangguan Pencernaan Akut / Gastroenteritis</option>
                        <option value="Observasi Keluhan Umum">Observasi Keluhan Umum</option>
                        <option value="Lainnya">Lainnya (Tulis manual)</option>
                    </select>
                </div>

                <div x-show="preset === 'Lainnya'" x-cloak>
                    <label for="diagnosis_custom" class="block text-xs font-semibold text-ink mb-1.5">
                        Tulis Diagnosis Akhir <span class="text-status-risk-fg">*</span>
                    </label>
                    <input
                        type="text"
                        id="diagnosis_custom"
                        name="diagnosis_custom"
                        placeholder="Masukkan diagnosis klinis..."
                        class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                    >
                </div>

                <div>
                    <label for="clinical_notes" class="block text-xs font-semibold text-ink mb-1.5">
                        Catatan Medis <span class="text-status-risk-fg">*</span>
                    </label>
                    <textarea
                        id="clinical_notes"
                        name="clinical_notes"
                        rows="3"
                        required
                        minlength="5"
                        placeholder="Ringkasan anamnesis, evaluasi gejala, dan pertimbangan klinis..."
                        class="w-full rounded-control border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                    ></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="recommendation_type" class="block text-xs font-semibold text-ink mb-1.5">
                            Jenis Rekomendasi <span class="text-status-risk-fg">*</span>
                        </label>
                        <select
                            id="recommendation_type"
                            name="recommendation_type"
                            class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                        >
                            <option value="edukasi_mandiri">Edukasi Mandiri</option>
                            <option value="kontrol_ulang">Kontrol Ulang</option>
                            <option value="rujuk_klinik">Rujuk ke Klinik / Pemeriksaan Langsung</option>
                        </select>
                    </div>

                    <div>
                        <label for="follow_up_date" class="block text-xs font-semibold text-ink mb-1.5">
                            Tanggal Kontrol (Opsional)
                        </label>
                        <input
                            type="date"
                            id="follow_up_date"
                            name="follow_up_date"
                            min="{{ now()->toDateString() }}"
                            class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                        >
                    </div>
                </div>

                <div>
                    <label for="recommendation_notes" class="block text-xs font-semibold text-ink mb-1.5">
                        Detail Anjuran / Tindak Lanjut <span class="text-status-risk-fg">*</span>
                    </label>
                    <textarea
                        id="recommendation_notes"
                        name="recommendation_notes"
                        rows="2"
                        required
                        minlength="5"
                        placeholder="Anjuran pola makan, istirahat, atau instruksi pemeriksaan ke klinik..."
                        class="w-full rounded-control border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                    ></textarea>
                </div>

                <label class="flex items-start gap-2.5 p-3 rounded-control bg-surface-soft border border-line cursor-pointer">
                    <input type="checkbox" name="learning_flag" value="1" class="mt-0.5 rounded border-line text-ink focus:ring-ink">
                    <span class="text-xs text-ink-soft">
                        Tandai kasus ini <strong class="text-ink">valid untuk pembelajaran CDS</strong> (masuk antrean tinjauan pustaka kasus).
                    </span>
                </label>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="$dispatch('close-modal', 'close-session-modal')"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-full border border-line bg-surface text-ink text-xs font-semibold"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90"
                    >
                        Simpan & Tutup Sesi
                    </button>
                </div>
            </form>
        </x-modal>
    @endif

    @if($ticket && $ticket->consent_share_data && $habitHistory->isNotEmpty())
        @push('scripts')
            <script>
                window.doctorHabitChartInstance = null;
                window.renderDoctorHabitChart = () => {
                    const ctx = document.getElementById('doctorHabitChart');
                    if (!ctx || typeof window.Chart === 'undefined') return;
                    if (ctx.offsetParent === null) return;

                    const raw = ctx.dataset.chart;
                    if (!raw) return;
                    const chartData = JSON.parse(raw);

                    if (window.doctorHabitChartInstance) {
                        window.doctorHabitChartInstance.destroy();
                    }

                    window.doctorHabitChartInstance = new window.Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: chartData.labels,
                            datasets: [
                                {
                                    label: 'Tidur (jam)',
                                    data: chartData.sleep,
                                    borderColor: '#7F9A66',
                                    backgroundColor: '#7F9A66',
                                    tension: 0.3,
                                    borderWidth: 2,
                                    pointRadius: 3
                                },
                                {
                                    label: 'Makan (x)',
                                    data: chartData.meal,
                                    borderColor: '#8E7BBF',
                                    backgroundColor: '#8E7BBF',
                                    tension: 0.3,
                                    borderWidth: 2,
                                    pointRadius: 3
                                },
                                {
                                    label: 'Stres (1-5)',
                                    data: chartData.stress,
                                    borderColor: '#C99A2E',
                                    backgroundColor: '#C99A2E',
                                    tension: 0.3,
                                    borderWidth: 2,
                                    pointRadius: 3
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { boxWidth: 10, font: { size: 10 } }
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
                        window.renderDoctorHabitChart();
                    } else {
                        const script = document.createElement('script');
                        script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
                        script.onload = () => window.renderDoctorHabitChart();
                        document.head.appendChild(script);
                    }
                });
            </script>
        @endpush
    @endif
</x-layouts.staff>