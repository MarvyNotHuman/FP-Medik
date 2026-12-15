<x-layouts.staff title="Kasus CBR - CampusWell" headerTitle="Tinjauan Kasus CBR">
    <div class="space-y-5">
        <x-card :bordered="true" rounded="card-sm" class="space-y-2">
            <h2 class="text-sm font-semibold text-ink">Kasus pembelajaran berbasis konsultasi</h2>
            <p class="text-xs text-ink-soft">
                Setujui hanya jika snapshot fitur dan hasil evaluasi sesuai dengan kondisi konsultasi. Kasus yang ditolak tidak digunakan oleh CBR.
            </p>
        </x-card>

        @if($cases->isEmpty())
            <x-card :bordered="true" rounded="card-sm" class="py-12 text-center">
                <p class="text-sm font-semibold text-ink">Belum ada kasus CBR</p>
                <p class="text-xs text-ink-mute mt-1">Kasus dibuat saat dokter menandai rekam medis untuk pembelajaran.</p>
            </x-card>
        @else
            <div class="space-y-3">
                @foreach($cases as $case)
                    <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-semibold text-ink">{{ $case->case_id }}</p>
                                <p class="text-xs text-ink-mute mt-1">
                                    {{ $case->source === 'consultation' ? 'Konsultasi' : 'Data sintetis — bukan data klinis' }} ·
                                    {{ $case->created_at?->translatedFormat('d M Y H:i') }} ·
                                    Versi {{ $case->rules_version }}
                                </p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold
                                {{ $case->status === 'approved' ? 'bg-status-normal-bg text-status-normal-fg' : ($case->status === 'rejected' ? 'bg-status-risk-bg text-status-risk-fg' : 'bg-status-self-bg text-status-self-fg') }}">
                                {{ $case->source === 'synthetic' ? 'Label sintetis (demo)' : ($case->status === 'pending_review' ? 'Menunggu tinjauan dokter' : ucfirst($case->status)) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                            @foreach($case->features as $key => $value)
                                <div class="rounded-control border border-line bg-surface-soft px-3 py-2">
                                    <span class="block text-[10px] text-ink-mute">{{ $key }}</span>
                                    <span class="font-semibold text-ink">{{ number_format((float) $value, 2) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <p class="text-xs text-ink-soft">
                            Hasil CDS awal: <span class="font-semibold text-ink">{{ $case->outcome }}</span>
                            @if($case->doctor_diagnosis)
                                · Diagnosis dokter: <span class="font-semibold text-ink">{{ $case->doctor_diagnosis }}</span>
                            @endif
                            @if($case->expert_label)
                                · {{ $case->expert_label }}
                            @endif
                        </p>

                        @if($case->status === 'pending_review')
                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('doctor.cbr-cases.approve', $case) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <label class="sr-only" for="outcome-{{ $case->id }}">Klasifikasi hasil skrining setelah tinjauan dokter</label>
                                    <select id="outcome-{{ $case->id }}" name="outcome" required class="h-10 rounded-control border border-line bg-surface px-3 text-xs">
                                        <option value="">Pilih klasifikasi skrining</option>
                                        <option value="NORMAL">Normal</option>
                                        <option value="PERHATIAN_MANDIRI">Perhatian Mandiri</option>
                                        <option value="PERLU_PERHATIAN">Perlu Perhatian</option>
                                    </select>
                                    <input name="expert_label" maxlength="80" placeholder="Label dokter (opsional)" class="h-10 rounded-control border border-line bg-surface px-3 text-xs">
                                    <button type="submit" class="h-10 rounded-full bg-ink px-4 text-xs font-semibold text-white">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('doctor.cbr-cases.reject', $case) }}">
                                    @csrf
                                    <button type="submit" class="h-10 rounded-full border border-line bg-surface px-4 text-xs font-semibold text-ink">Tolak</button>
                                </form>
                            </div>
                        @endif
                    </x-card>
                @endforeach
            </div>
            <div>{{ $cases->links() }}</div>
        @endif
    </div>
</x-layouts.staff>
