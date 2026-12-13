<x-layouts.staff title="Log Audit CDS - CampusWell" headerTitle="Log Audit CDS & Keselamatan">
    @php
        $formatAuditDetails = function ($details): array {
            if (! is_array($details) || empty($details)) {
                return [];
            }

            $labels = [
                'student_nim' => 'NIM',
                'target_nim' => 'NIM',
                'student_id' => 'ID Mahasiswa',
                'target_name' => 'Nama',
                'doctor_name' => 'Dokter',
                'email' => 'Email',
                'role' => 'Peran',
                'specialization' => 'Spesialisasi',
                'reason' => 'Alasan',
                'ticket_number' => 'Tiket',
                'evaluation_id' => 'ID Evaluasi',
                'urgency' => 'Urgensi',
                'final_diagnosis' => 'Diagnosis',
                'recommendation_type' => 'Tindak Lanjut',
                'follow_up_date' => 'Jadwal Kontrol',
                'learning_flag' => 'Valid CDS',
                'data_consent' => 'Izin Habit',
                'profile_consent' => 'Izin Profil',
                'is_online' => 'Status Praktik',
                'approved_count' => 'Jumlah Disetujui',
                'expired_count' => 'Tiket Kedaluwarsa',
                'exported_rows' => 'Baris Diekspor',
            ];

            $items = [];
            foreach ($details as $key => $value) {
                if (is_null($value) || $value === '' || $value === []) {
                    continue;
                }

                $label = $labels[$key] ?? ucfirst(str_replace('_', ' ', (string) $key));

                if ($key === 'is_online') {
                    $formattedVal = $value ? 'Online' : 'Offline';
                } elseif (is_bool($value)) {
                    $formattedVal = $value ? 'Ya' : 'Tidak';
                } elseif (is_array($value)) {
                    $flat = \Illuminate\Support\Arr::flatten($value);
                    $formattedVal = empty($flat) ? '-' : implode(', ', array_map('strval', $flat));
                } else {
                    $formattedVal = (string) $value;
                }

                $items[] = "{$label}: {$formattedVal}";
            }

            return $items;
        };
    @endphp

    <div class="space-y-5">
        <!-- Tab Navigasi & Ekspor CSV -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 w-full sm:w-auto">
                <a href="{{ route('admin.audit-log', array_merge(request()->query(), ['tab' => 'cds'])) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'cds' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    Evaluasi Perlu Perhatian & Tanda Bahaya
                </a>
                <a href="{{ route('admin.audit-log', array_merge(request()->query(), ['tab' => 'system'])) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'system' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    Log Akses Data & Administrasi
                </a>
            </div>

            @if($tab === 'cds')
                <a href="{{ route('admin.audit-log.export', request()->query()) }}"
                   class="w-full sm:w-auto justify-center px-4 py-2.5 rounded-full bg-ink text-white text-xs font-semibold inline-flex items-center gap-1.5 hover:opacity-90 shrink-0">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    <span>Ekspor CSV</span>
                </a>
            @endif
        </div>

        <!-- Bar Filter -->
        <x-card :bordered="true" rounded="card-sm">
            <form method="GET" action="{{ route('admin.audit-log') }}" class="grid grid-cols-1 sm:flex sm:flex-wrap sm:items-end gap-3">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div>
                    <label class="block text-[11px] font-semibold text-ink-mute mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                           class="w-full sm:w-auto h-10 rounded-control border border-line bg-surface px-3 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-ink-mute mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                           class="w-full sm:w-auto h-10 rounded-control border border-line bg-surface px-3 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                </div>

                @if($tab === 'cds')
                    <div>
                        <label class="block text-[11px] font-semibold text-ink-mute mb-1">ID Aturan</label>
                        <input type="text" name="rule" value="{{ $filters['rule'] }}" placeholder="Contoh: M-02, F-02"
                               class="h-10 w-full sm:w-36 rounded-control border border-line bg-surface px-3 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-ink-mute mb-1">Kategori Pemicu</label>
                        <select name="status" class="w-full sm:w-auto h-10 rounded-control border border-line bg-surface px-3 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                            <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>Semua (Risiko & Bahaya)</option>
                            <option value="risk" {{ $filters['status'] === 'risk' ? 'selected' : '' }}>Hanya Perlu Perhatian</option>
                            <option value="safety" {{ $filters['status'] === 'safety' ? 'selected' : '' }}>Hanya Tanda Bahaya</option>
                        </select>
                    </div>
                @endif

                <div class="flex items-center gap-2 pt-1 sm:pt-0">
                    <button type="submit" class="h-10 flex-1 sm:flex-initial px-4 rounded-control bg-ink text-white text-xs font-semibold">
                        Terapkan
                    </button>
                    <a href="{{ route('admin.audit-log', ['tab' => $tab]) }}" class="h-10 flex-1 sm:flex-initial px-3.5 rounded-control border border-line bg-surface text-ink-soft text-xs font-semibold inline-flex items-center justify-center">
                        Reset
                    </a>
                </div>
            </form>
        </x-card>

        @if($tab === 'cds')
            @if($evaluations->isEmpty())
                <x-card :bordered="true" rounded="card-sm" class="text-center py-12">
                    <p class="text-sm font-semibold text-ink">Belum ada log evaluasi pada filter ini</p>
                </x-card>
            @else
                <div class="overflow-x-auto rounded-card-sm">
                    <x-data-table :headers="[
                        'Waktu',
                        'Pengguna (NIM)',
                        'ID Aturan & Skor',
                        'Ringkasan Input',
                        'Urgensi / Level',
                        'Versi',
                        'Status Kebijakan',
                    ]">
                        @foreach($evaluations as $eval)
                            @php
                                $safety = is_array($eval->safety) ? $eval->safety : [];
                                $safetyTriggered = (bool) ($safety['triggered'] ?? false);
                                $log = $eval->habitLog;
                            @endphp
                            <tr class="hover:bg-surface-soft transition-colors h-12">
                                <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                                    {{ $eval->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs whitespace-nowrap">
                                    <span class="font-mono font-semibold text-ink">{{ $eval->user?->nim ?? ('ID-' . $eval->user_id) }}</span>
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs min-w-[140px]">
                                    <div class="flex flex-wrap gap-1 mb-1">
                                        @foreach(($eval->rule_ids ?? []) as $r)
                                            <span class="px-1.5 py-0.5 rounded bg-surface-soft border border-line font-mono text-[11px]">{{ $r }}</span>
                                        @endforeach
                                    </div>
                                    <span class="text-[11px] text-ink-mute whitespace-nowrap">F: {{ $eval->fatigue_score }} · M: {{ $eval->gastric_score }}</span>
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                                    @if($log)
                                        Tidur {{ $log->sleep_hours }}j · Makan {{ $log->meal_freq }}x · Stres {{ $log->stress_level }}/5
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <x-badge-status :level="$eval->final_level" size="sm" />
                                        @if($safetyTriggered)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-status-risk-bg text-status-risk-fg border border-status-risk-fg/30">
                                                {{ $safety['urgency'] ?? 'BAHAYA' }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs font-mono text-ink-mute whitespace-nowrap">
                                    v{{ $eval->rules_version ?? '2.2.0' }}
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs whitespace-nowrap">
                                    @if($eval->cooldown_suppressed)
                                        <span class="text-ink-mute">Modal ditekan (snooze/aktif)</span>
                                    @else
                                        <span class="text-ink font-medium">Alert aktif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-data-table>
                </div>

                <div class="pt-2">
                    {{ $evaluations->links() }}
                </div>
            @endif
        @else
            <div class="overflow-x-auto rounded-card-sm">
                <x-data-table :headers="[
                    'Waktu',
                    'Pelaku',
                    'Aksi',
                    'Objek',
                    'Detail',
                    'IP',
                ]">
                    @forelse($systemLogs as $log)
                        @php
                            $detailItems = $formatAuditDetails($log->details);
                        @endphp
                        <tr class="hover:bg-surface-soft transition-colors">
                            <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                                {{ $log->created_at?->translatedFormat('d M Y, H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 sm:px-5 py-3.5 text-xs whitespace-nowrap">
                                <p class="font-semibold text-ink">{{ $log->actor?->name ?? 'Sistem' }}</p>
                                <p class="text-ink-mute uppercase text-[10px]">{{ $log->actor?->role ?? 'system' }}</p>
                            </td>
                            <td class="px-4 sm:px-5 py-3.5 text-xs font-mono text-ink whitespace-nowrap">
                                {{ $log->action }}
                            </td>
                            <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                                {{ $log->object_type }} {{ $log->object_id ? '#' . $log->object_id : '' }}
                            </td>
                            <td class="px-4 sm:px-5 py-3.5 text-xs min-w-[220px]">
                                @if(empty($detailItems))
                                    <span class="text-ink-mute">-</span>
                                @else
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($detailItems as $badgeText)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-surface-soft border border-line text-[11px] text-ink-soft">
                                                {{ $badgeText }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 sm:px-5 py-3.5 text-xs font-mono text-ink-mute whitespace-nowrap">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-xs text-ink-mute">
                                Belum ada log administrasi tercatat.
                            </td>
                        </tr>
                    @endforelse
                </x-data-table>
            </div>

            <div class="pt-2">
                {{ $systemLogs->links() }}
            </div>
        @endif
    </div>
</x-layouts.staff>