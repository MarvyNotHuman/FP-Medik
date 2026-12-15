<x-layouts.staff title="Aturan CDS - CampusWell" headerTitle="Konfigurasi & Matriks Aturan CDS">
    <div class="space-y-5">
        <!-- Ringkasan Versi Aturan Aktif -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-card :bordered="true" rounded="card-sm">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Versi Mesin CDS</span>
                <p class="text-2xl font-semibold text-ink mt-1.5 font-mono">v{{ $activeVersion }}</p>
                <p class="text-xs text-ink-mute mt-1">Mode deterministik & transparan</p>
            </x-card>

            <x-card :bordered="true" rounded="card-sm">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Total Evaluasi Tercatat</span>
                <p class="text-2xl font-semibold text-ink mt-1.5">{{ $ruleStats['total_evaluations'] }}</p>
                <p class="text-xs text-ink-mute mt-1">Seluruh log skrining mahasiswa</p>
            </x-card>

            <x-card :bordered="true" rounded="card-sm">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Kasus Tinjauan Dokter</span>
                <p class="text-2xl font-semibold text-ink mt-1.5">{{ $ruleStats['learning_cases_count'] }}</p>
                <p class="text-xs text-ink-mute mt-1">Ditandai valid untuk kalibrasi aturan</p>
            </x-card>
        </div>

        <!-- Navigasi Tab -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('admin.cds-rules', ['tab' => 'rules']) }}"
               class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'rules' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                Matriks Aturan Skoring (F & M)
            </a>
            <a href="{{ route('admin.cds-rules', ['tab' => 'safety']) }}"
               class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'safety' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                Tanda Bahaya (Red Flags) & Kebijakan Alert
            </a>
            <a href="{{ route('admin.cds-rules', ['tab' => 'learning']) }}"
               class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'learning' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                Kasus Pembelajaran Dokter ({{ $ruleStats['learning_cases_count'] }})
            </a>
            <a href="{{ route('admin.cds-rules', ['tab' => 'config']) }}"
               class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'config' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                Konfigurasi & Versioning
            </a>
        </div>

        @if($tab === 'rules')
            <div class="space-y-5">
                @foreach($ruleGroups as $group)
                    <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-ink">{{ $group['domain'] }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-surface-soft border border-line text-ink-soft">
                                {{ $group['badge'] }}
                            </span>
                        </div>

                        <div class="overflow-x-auto rounded-control border border-line">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="bg-surface-soft text-ink-mute border-b border-line">
                                    <tr>
                                        <th class="px-4 py-2.5 font-semibold whitespace-nowrap">ID</th>
                                        <th class="px-4 py-2.5 font-semibold whitespace-nowrap">Nama Aturan</th>
                                        <th class="px-4 py-2.5 font-semibold">Kondisi Pemicu</th>
                                        <th class="px-4 py-2.5 font-semibold">Dampak Evaluasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line bg-surface">
                                    @foreach($group['rules'] as $rule)
                                        <tr class="hover:bg-surface-soft/60">
                                            <td class="px-4 py-3 font-mono font-semibold text-ink whitespace-nowrap">{{ $rule['id'] }}</td>
                                            <td class="px-4 py-3 font-semibold text-ink whitespace-nowrap">{{ $rule['name'] }}</td>
                                            <td class="px-4 py-3 text-ink-soft min-w-[220px]">{{ $rule['condition'] }}</td>
                                            <td class="px-4 py-3 text-ink min-w-[200px]">{{ $rule['impact'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @elseif($tab === 'safety')
            <div class="space-y-5">
                <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">Daftar Tanda Bahaya Klinis (Safety Net)</h3>
                        <p class="text-xs text-ink-mute mt-0.5">Aturan keselamatan selalu menimpa mekanisme cooldown/snooze dan langsung menampilkan layar keselamatan.</p>
                    </div>

                    <div class="overflow-x-auto rounded-control border border-line">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-surface-soft text-ink-mute border-b border-line">
                                <tr>
                                    <th class="px-4 py-2.5 font-semibold whitespace-nowrap">Kode</th>
                                    <th class="px-4 py-2.5 font-semibold">Gejala / Indikator</th>
                                    <th class="px-4 py-2.5 font-semibold whitespace-nowrap">Urgensi</th>
                                    <th class="px-4 py-2.5 font-semibold">Tindakan Sistem</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach($safetyRules as $rf)
                                    <tr class="hover:bg-surface-soft/60">
                                        <td class="px-4 py-3 font-mono font-semibold text-ink whitespace-nowrap">{{ $rf['code'] }}</td>
                                        <td class="px-4 py-3 text-ink min-w-[220px]">{{ $rf['symptom'] }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $rf['urgency'] === 'URGENT' ? 'bg-status-risk-bg text-status-risk-fg' : 'bg-status-self-bg text-status-self-fg' }}">
                                                {{ $rf['urgency'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-ink-soft min-w-[220px]">{{ $rf['action'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>

                <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                    <h3 class="text-sm font-semibold text-ink">Kebijakan Anti Alert-Fatigue & Batas Konsultasi</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-control bg-surface-soft border border-line space-y-1">
                            <span class="font-semibold text-ink block">Cooldown Modal Alert</span>
                            <p class="text-ink-soft">
                                Penolakan pertama menunda modal selama {{ $alertPolicy['snooze_days'][0] ?? 3 }} hari;
                                penolakan kedua selama {{ $alertPolicy['snooze_days'][1] ?? 7 }} hari.
                                Memburuk atau Red Flag baru tetap menembus cooldown.
                            </p>
                        </div>
                        <div class="p-3.5 rounded-control bg-surface-soft border border-line space-y-1">
                            <span class="font-semibold text-ink block">Batas Waktu Respons Tiket</span>
                            <p class="text-ink-soft">Dokter Online memiliki batas respons 30 menit; dokter Offline bertahan sampai jam praktik berikutnya.</p>
                        </div>
                        <div class="p-3.5 rounded-control bg-surface-soft border border-line space-y-1">
                            <span class="font-semibold text-ink block">Disclaimer Skrining Awal</span>
                            <p class="text-ink-soft">Setiap keluaran CDS wajib menampilkan keterangan bahwa hasil merupakan skrining awal dan bukan diagnosis medis.</p>
                        </div>
                    </div>
                </x-card>
            </div>
        @elseif($tab === 'config')
            <x-card :bordered="true" rounded="card-sm" class="space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-ink">Versi Konfigurasi CDS Aktif</h3>
                    <p class="text-xs text-ink-mute mt-1">
                        Perubahan disimpan sebagai versi baru dan langsung menjadi konfigurasi aktif. Gunakan JSON valid dan pertahankan struktur kontrak v2.2.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.cds-rules.update') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="config-version" class="block text-xs font-semibold text-ink mb-1">Versi baru</label>
                            <input
                                id="config-version"
                                name="version"
                                value="{{ old('version', $activeVersion) }}"
                                class="w-full h-11 rounded-control border border-line bg-surface px-3 text-sm text-ink"
                                required
                            >
                            @error('version')
                                <p class="text-xs text-status-risk-fg mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="config-notes" class="block text-xs font-semibold text-ink mb-1">Catatan perubahan</label>
                            <input
                                id="config-notes"
                                name="notes"
                                value="{{ old('notes') }}"
                                class="w-full h-11 rounded-control border border-line bg-surface px-3 text-sm text-ink"
                            >
                            @error('notes')
                                <p class="text-xs text-status-risk-fg mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="config-json" class="block text-xs font-semibold text-ink mb-1">Konfigurasi JSON</label>
                        <textarea
                            id="config-json"
                            name="config_json"
                            rows="24"
                            class="w-full rounded-control border border-line bg-ink text-white font-mono text-xs p-4"
                            required
                        >{{ old('config_json', $configJson) }}</textarea>
                        @error('config_json')
                            <p class="text-xs text-status-risk-fg mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-ink px-5 text-xs font-semibold text-white">
                        Simpan & Aktifkan Versi
                    </button>
                </form>
            </x-card>
        @else
            @if($learningCases->isEmpty())
                <x-card :bordered="true" rounded="card-sm" class="text-center py-12">
                    <p class="text-sm font-semibold text-ink">Belum ada kasus yang ditandai dokter</p>
                    <p class="text-xs text-ink-mute mt-1">Kasus akan muncul di sini saat dokter mencentang opsi validasi pembelajaran CDS ketika menutup sesi konsultasi.</p>
                </x-card>
            @else
                <div class="overflow-x-auto rounded-card-sm">
                    <x-data-table :headers="[
                        'Tanggal',
                        'Tiket & NIM',
                        'Dokter Pemeriksa',
                        'Evaluasi CDS Awal',
                        'Catatan & Diagnosis Akhir',
                    ]">
                        @foreach($learningCases as $case)
                            <tr class="hover:bg-surface-soft transition-colors">
                                <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                                    {{ $case->created_at?->translatedFormat('d M Y') ?? '-' }}
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs whitespace-nowrap">
                                    <p class="font-mono font-semibold text-ink">{{ $case->ticket?->ticket_number ?? '-' }}</p>
                                    <p class="text-ink-mute">NIM {{ $case->student?->nim ?? '-' }}</p>
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs font-medium text-ink whitespace-nowrap">
                                    {{ $case->doctor?->name ?? '-' }}
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs whitespace-nowrap">
                                    @if($case->ticket?->evaluation)
                                        <x-badge-status :level="$case->ticket->evaluation->final_level" size="sm" />
                                        <span class="block text-[11px] text-ink-mute mt-1">
                                            F: {{ $case->ticket->evaluation->fatigue_score }} · M: {{ $case->ticket->evaluation->gastric_score }}
                                        </span>
                                    @else
                                        <span class="text-ink-mute">Konsultasi langsung</span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft max-w-md whitespace-pre-line">
                                    {{ \Illuminate\Support\Str::limit($case->clinical_notes, 180) }}
                                </td>
                            </tr>
                        @endforeach
                    </x-data-table>
                </div>

                <div class="pt-2">
                    {{ $learningCases->links() }}
                </div>
            @endif
        @endif
    </div>
</x-layouts.staff>