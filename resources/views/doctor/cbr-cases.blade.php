<x-layouts.staff title="Kasus CBR - CampusWell" headerTitle="Tinjauan Kasus CBR">
    @push('styles')
        <style>
            .cbr-card {
                background: #FFFFFF;
                border: 1px solid #E6E4DD;
                border-radius: 16px;
                padding: 16px;
                box-shadow: 0 1px 2px rgba(24, 24, 23, 0.04);
            }
            @media (min-width: 640px) {
                .cbr-card {
                    padding: 20px;
                }
            }
            .cbr-card-header {
                display: flex;
                flex-wrap: wrap;
                align-items: flex-start;
                justify-content: space-between;
                gap: 10px;
                padding-bottom: 12px;
                border-bottom: 1px solid #E6E4DD;
            }
            .cbr-badge {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 11px;
                border-radius: 9999px;
                font-size: 11px;
                font-weight: 600;
                line-height: 1.4;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .cbr-badge-normal {
                background: #E7F1E4;
                color: #3F6235;
                border: 1px solid rgba(63, 98, 53, 0.22);
            }
            .cbr-badge-self {
                background: #FBF2D5;
                color: #8A6514;
                border: 1px solid rgba(138, 101, 20, 0.22);
            }
            .cbr-badge-risk {
                background: #FCE9E7;
                color: #A63A2E;
                border: 1px solid rgba(166, 58, 46, 0.22);
            }
            .cbr-badge-neutral {
                background: #F1EFEA;
                color: #57534E;
                border: 1px solid #E6E4DD;
            }
            .cbr-feature-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }
            @media (min-width: 768px) {
                .cbr-feature-grid {
                    grid-template-columns: repeat(4, minmax(0, 1fr));
                    gap: 10px;
                }
            }
            .cbr-feature-item {
                border: 1px solid #E6E4DD;
                border-radius: 10px;
                background: #F8F7F3;
                padding: 10px 12px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                gap: 8px;
                min-width: 0;
            }
            .cbr-feature-label {
                font-size: 11px;
                font-weight: 500;
                color: #57534E;
                line-height: 1.3;
                display: block;
            }
            .cbr-feature-value {
                font-size: 14px;
                font-weight: 600;
                color: #181817;
                font-variant-numeric: tabular-nums;
                line-height: 1;
                display: block;
            }
            .cbr-bar-track {
                width: 100%;
                height: 5px;
                border-radius: 9999px;
                background: #E6E4DD;
                overflow: hidden;
                margin-top: 6px;
            }
            .cbr-bar-fill {
                height: 100%;
                width: 0%;
                border-radius: 9999px;
                background: #181817;
                transition: width 0.25s ease;
            }
            .cbr-compare-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 8px;
            }
            @media (min-width: 640px) {
                .cbr-compare-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 10px;
                }
            }
            .cbr-compare-box {
                border: 1px solid #E6E4DD;
                border-radius: 10px;
                background: #FFFFFF;
                padding: 10px 14px;
            }
            .cbr-action-wrap {
                padding-top: 12px;
                border-top: 1px solid #E6E4DD;
            }
            .cbr-action-row {
                display: flex;
                flex-direction: column;
                gap: 8px;
                margin-top: 10px;
            }
            .cbr-field {
                width: 100%;
                height: 40px;
                border-radius: 10px;
                border: 1px solid #E6E4DD;
                background: #FFFFFF;
                padding: 0 12px;
                font-size: 12px;
                color: #181817;
                outline: none;
            }
            .cbr-field:focus {
                border-color: #181817;
                box-shadow: 0 0 0 2px rgba(24, 24, 23, 0.12);
            }
            .cbr-btn-group {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }
            .cbr-btn {
                height: 40px;
                padding: 0 18px;
                border-radius: 9999px;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
                white-space: nowrap;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: opacity 0.15s ease, background-color 0.15s ease, color 0.15s ease;
            }
            .cbr-btn-primary {
                background: #181817;
                color: #FFFFFF;
                border: 1px solid #181817;
            }
            .cbr-btn-primary:hover {
                opacity: 0.9;
            }
            .cbr-btn-secondary {
                background: #FFFFFF;
                color: #181817;
                border: 1px solid #E6E4DD;
            }
            .cbr-btn-secondary:hover {
                background: #FCE9E7;
                color: #A63A2E;
                border-color: rgba(166, 58, 46, 0.28);
            }
            .cbr-hidden-form {
                display: none;
            }
            @media (min-width: 768px) {
                .cbr-action-row {
                    flex-direction: row;
                    flex-wrap: wrap;
                    align-items: center;
                }
                .cbr-select {
                    flex: 0 0 220px;
                }
                .cbr-input {
                    flex: 1 1 180px;
                    min-width: 0;
                }
                .cbr-btn-group {
                    display: flex;
                    flex: 0 0 auto;
                }
            }
        </style>
    @endpush

    @php
        $featureLabels = [
            'avg_sleep'               => 'Rata-rata Durasi Tidur',
            'avg_stress'              => 'Rata-rata Tingkat Stres',
            'avg_freshness'           => 'Rata-rata Tingkat Kebugaran',
            'avg_meal_freq'           => 'Frekuensi Makan',
            'max_sleep_streak'        => 'Rangkaian Kurang Tidur',
            'late_eating_ratio'       => 'Rasio Makan Larut',
            'trigger_day_ratio'       => 'Rasio Hari Pemicu',
            'gastric_complaint_ratio' => 'Rasio Keluhan Lambung',
        ];
    @endphp

    <div class="space-y-4">
        <!-- Info Header -->
        <div class="cbr-card space-y-1">
            <h2 class="text-sm font-semibold text-ink">Kasus pembelajaran berbasis konsultasi</h2>
            <p class="text-xs text-ink-soft">
                Setujui hanya jika snapshot fitur dan hasil evaluasi sesuai dengan kondisi konsultasi. Kasus yang ditolak tidak digunakan oleh CBR.
            </p>
        </div>

        @if(isset($errors) && $errors->any())
            <div class="p-3 rounded-control bg-status-risk-bg border border-status-risk-fg/25 text-status-risk-fg text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        @if($cases->isEmpty())
            <div class="cbr-card py-12 text-center">
                <p class="text-sm font-semibold text-ink">Belum ada kasus CBR</p>
                <p class="text-xs text-ink-mute mt-1">Kasus dibuat saat dokter menandai rekam medis untuk pembelajaran.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($cases as $case)
                    @php
                        if ($case->source === 'synthetic') {
                            $statusLabel = 'Label sintetis (demo)';
                        } else {
                            $statusLabel = match ($case->status) {
                                'pending_review' => 'Menunggu tinjauan dokter',
                                'approved'       => 'Disetujui',
                                'rejected'       => 'Ditolak',
                                default          => ucfirst(str_replace('_', ' ', (string) $case->status)),
                            };
                        }

                        $statusClass = match ($case->status) {
                            'approved' => 'cbr-badge-normal',
                            'rejected' => 'cbr-badge-risk',
                            default    => 'cbr-badge-self',
                        };

                        $outcomeMeta = match (strtoupper((string) $case->outcome)) {
                            'NORMAL'            => ['label' => 'Normal', 'class' => 'cbr-badge-normal'],
                            'PERHATIAN_MANDIRI' => ['label' => 'Perhatian Mandiri', 'class' => 'cbr-badge-self'],
                            'PERLU_PERHATIAN'   => ['label' => 'Perlu Perhatian', 'class' => 'cbr-badge-risk'],
                            default             => ['label' => str_replace('_', ' ', (string) ($case->outcome ?: '-')), 'class' => 'cbr-badge-neutral'],
                        };

                        $features = is_iterable($case->features) ? $case->features : [];
                    @endphp

                    <div class="cbr-card space-y-4">
                        <!-- 1. Header Kasus -->
                        <div class="cbr-card-header">
                            <div class="min-w-0">
                                <p class="font-mono text-sm font-bold text-ink tracking-tight break-all">
                                    {{ $case->case_id }}
                                </p>
                                <p class="text-xs text-ink-mute mt-0.5">
                                    {{ $case->source === 'consultation' ? 'Konsultasi' : 'Data sintetis — bukan data klinis' }} ·
                                    {{ $case->created_at?->translatedFormat('d M Y H:i') }} ·
                                    Versi {{ $case->rules_version }}
                                </p>
                            </div>

                            <span class="cbr-badge {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <!-- 2. Grid 8 Snapshot Fitur -->
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">
                                    Snapshot Fitur Evaluasi
                                </span>
                                <span class="text-[11px] text-ink-mute">
                                    Skor ternormalisasi (0.00 – 1.00)
                                </span>
                            </div>

                            <div class="cbr-feature-grid">
                                @foreach($features as $key => $value)
                                    @php
                                        $numericVal = is_numeric($value) ? (float) $value : null;
                                        $barPercent = $numericVal !== null
                                            ? max(0, min(100, (int) round($numericVal * 100)))
                                            : 0;
                                        $label = $featureLabels[$key] ?? ucfirst(str_replace('_', ' ', (string) $key));
                                    @endphp
                                    <div class="cbr-feature-item" title="{{ $key }}">
                                        <span class="cbr-feature-label">{{ $label }}</span>
                                        <div>
                                            <span class="cbr-feature-value font-mono">
                                                {{ $numericVal !== null ? number_format($numericVal, 2) : $value }}
                                            </span>
                                            @if($numericVal !== null)
                                                <div class="cbr-bar-track">
                                                    <div class="cbr-bar-fill" data-cbr-width="{{ $barPercent }}"></div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 3. Perbandingan Hasil CDS vs Diagnosis Dokter -->
                        <div class="cbr-compare-grid">
                            <div class="cbr-compare-box">
                                <span class="block text-[11px] font-medium text-ink-mute">Hasil CDS Awal</span>
                                <div class="mt-1.5">
                                    <span class="cbr-badge {{ $outcomeMeta['class'] }}">
                                        {{ $outcomeMeta['label'] }}
                                    </span>
                                </div>
                            </div>

                            <div class="cbr-compare-box">
                                <span class="block text-[11px] font-medium text-ink-mute">Diagnosis Dokter</span>
                                <p class="text-xs font-semibold text-ink mt-1.5">
                                    {{ $case->doctor_diagnosis ?: '-' }}
                                </p>
                                @if($case->expert_label)
                                    <p class="text-[11px] text-ink-mute mt-0.5">
                                        Label dokter: <span class="font-medium text-ink">{{ $case->expert_label }}</span>
                                    </p>
                                @endif
                            </div>
                        </div>

                        <!-- 4. Form Tinjauan Dokter -->
                        @if($case->status === 'pending_review')
                            <div class="cbr-action-wrap">
                                <label for="outcome-{{ $case->id }}" class="block text-xs font-semibold text-ink">
                                    Klasifikasi hasil skrining setelah tinjauan dokter
                                </label>
                                <p class="text-[11px] text-ink-mute mt-0.5">
                                    Tentukan label akhir sebelum menyimpan kasus ini ke basis pengetahuan CBR.
                                </p>

                                <form
                                    method="POST"
                                    action="{{ route('doctor.cbr-cases.approve', $case) }}"
                                    class="cbr-action-row"
                                >
                                    @csrf
                                    <select
                                        id="outcome-{{ $case->id }}"
                                        name="outcome"
                                        required
                                        class="cbr-field cbr-select"
                                    >
                                        <option value="">Pilih klasifikasi skrining</option>
                                        <option value="NORMAL">Normal</option>
                                        <option value="PERHATIAN_MANDIRI">Perhatian Mandiri</option>
                                        <option value="PERLU_PERHATIAN">Perlu Perhatian</option>
                                    </select>

                                    <input
                                        type="text"
                                        name="expert_label"
                                        maxlength="80"
                                        placeholder="Label dokter (opsional)"
                                        class="cbr-field cbr-input"
                                    >

                                    <div class="cbr-btn-group">
                                        <button type="submit" class="cbr-btn cbr-btn-primary">
                                            Setujui
                                        </button>
                                        <button
                                            type="submit"
                                            form="reject-form-{{ $case->id }}"
                                            class="cbr-btn cbr-btn-secondary"
                                        >
                                            Tolak
                                        </button>
                                    </div>
                                </form>

                                <form
                                    id="reject-form-{{ $case->id }}"
                                    method="POST"
                                    action="{{ route('doctor.cbr-cases.reject', $case) }}"
                                    class="cbr-hidden-form"
                                >
                                    @csrf
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="pt-2">{{ $cases->links() }}</div>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-cbr-width]').forEach((el) => {
                    el.style.width = `${el.dataset.cbrWidth}%`;
                });
            });
        </script>
    @endpush
</x-layouts.staff>
