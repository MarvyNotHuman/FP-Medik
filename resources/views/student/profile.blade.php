<x-layouts.student>
    <x-slot:title>Profil Saya - CampusWell</x-slot:title>

    @php
        $riskProfileErrorFields = [
            'p1_gastric_history',
            'p2_smoking',
            'p3_nsaid_usage',
            'p5_ulcer_history',
            'p6_corticosteroid_usage',
            'p7_alcohol_usage',
            'consent',
        ];
        $clinicalErrors = collect($errors->getMessages())
            ->filter(fn ($messages, $field) => preg_match('/^c[2-9][_.]/', $field) === 1
                || in_array($field, ['height_cm', 'weight_kg', 'clinical_consent'], true))
            ->flatten();
        $passwordErrorFields = ['current_password', 'password', 'password_confirmation'];
        $initialProfileSection = match (true) {
            $errors->hasAny($riskProfileErrorFields) => 'bagian-risiko',
            $clinicalErrors->isNotEmpty() => 'bagian-klinis',
            $errors->hasAny($passwordErrorFields) => 'bagian-keamanan',
            default => 'bagian-akun',
        };
    @endphp

    <div
        x-data="{
            activeSection: '{{ $initialProfileSection }}',
            selectSectionFromHash() {
                const sectionId = window.location.hash.slice(1);
                if (['bagian-akun', 'bagian-risiko', 'bagian-klinis', 'bagian-keamanan', 'bagian-privasi'].includes(sectionId)) {
                    this.activeSection = sectionId;
                }
            }
        }"
        x-init="selectSectionFromHash()"
        @hashchange.window="selectSectionFromHash()"
        class="max-w-[960px] mx-auto space-y-5"
    >
        <div>
            <h1 class="text-[28px] leading-[34px] md:text-[30px] md:leading-[38px] lg:text-[32px] lg:leading-[40px] font-semibold text-ink tracking-tight">Profil &amp; Pengaturan</h1>
            <p class="text-xs md:text-sm text-ink-mute mt-0.5">Informasi akun dan profil faktor risiko kesehatan.</p>
        </div>

        <div class="flex flex-col md:flex-row md:items-start gap-5 lg:gap-7">
            {{-- Navigasi Bagian (>= md: 240px di kiri; < md: chip navigasi horizontal ringkas) --}}
            <aside class="w-full md:w-[240px] shrink-0 md:sticky md:top-24">
                <nav aria-label="Navigasi bagian profil" class="flex md:flex-col gap-1.5 overflow-x-auto pb-1 md:pb-0 md:bg-surface md:rounded-card md:border md:border-line md:p-2.5 md:shadow-card">
                    <a
                        id="nav-bagian-akun"
                        href="#bagian-akun"
                        aria-controls="bagian-akun"
                        :aria-current="activeSection === 'bagian-akun' ? 'page' : null"
                        @click="activeSection = 'bagian-akun'"
                        :class="activeSection === 'bagian-akun' ? 'bg-sage/40 md:bg-sage/40 text-ink' : 'hover:bg-surface-soft text-ink-mute'"
                        class="shrink-0 inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-full md:rounded-control border border-line md:border-0 text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="user" class="w-4 h-4 text-ink-soft" aria-hidden="true"></i>
                        <span>Akun Mahasiswa</span>
                    </a>
                    <a
                        id="nav-bagian-risiko"
                        href="#bagian-risiko"
                        aria-controls="bagian-risiko"
                        :aria-current="activeSection === 'bagian-risiko' ? 'page' : null"
                        @click="activeSection = 'bagian-risiko'"
                        :class="activeSection === 'bagian-risiko' ? 'bg-sage/40 md:bg-sage/40 text-ink' : 'hover:bg-surface-soft text-ink-mute'"
                        class="shrink-0 inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-full md:rounded-control border border-line md:border-0 text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="heart-pulse" class="w-4 h-4 text-ink-soft" aria-hidden="true"></i>
                        <span>Profil Faktor Risiko</span>
                    </a>
                    <a
                        id="nav-bagian-klinis"
                        href="#bagian-klinis"
                        aria-controls="bagian-klinis"
                        :aria-current="activeSection === 'bagian-klinis' ? 'page' : null"
                        @click="activeSection = 'bagian-klinis'"
                        :class="activeSection === 'bagian-klinis' ? 'bg-sage/40 md:bg-sage/40 text-ink' : 'hover:bg-surface-soft text-ink-mute'"
                        class="shrink-0 inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-full md:rounded-control border border-line md:border-0 text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="clipboard-plus" class="w-4 h-4 text-ink-soft" aria-hidden="true"></i>
                        <span>Profil Klinis (C1–C9)</span>
                    </a>
                    <a
                        id="nav-bagian-keamanan"
                        href="#bagian-keamanan"
                        aria-controls="bagian-keamanan"
                        :aria-current="activeSection === 'bagian-keamanan' ? 'page' : null"
                        @click="activeSection = 'bagian-keamanan'"
                        :class="activeSection === 'bagian-keamanan' ? 'bg-sage/40 md:bg-sage/40 text-ink' : 'hover:bg-surface-soft text-ink-mute'"
                        class="shrink-0 inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-full md:rounded-control border border-line md:border-0 text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="lock" class="w-4 h-4 text-ink-soft" aria-hidden="true"></i>
                        <span>Keamanan &amp; Sandi</span>
                    </a>
                    <a
                        id="nav-bagian-privasi"
                        href="#bagian-privasi"
                        aria-controls="bagian-privasi"
                        :aria-current="activeSection === 'bagian-privasi' ? 'page' : null"
                        @click="activeSection = 'bagian-privasi'"
                        :class="activeSection === 'bagian-privasi' ? 'bg-sage/40 md:bg-sage/40 text-ink' : 'hover:bg-surface-soft text-ink-mute'"
                        class="shrink-0 inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-full md:rounded-control border border-line md:border-0 text-xs font-semibold transition-colors"
                    >
                        <i data-lucide="shield-check" class="w-4 h-4 text-ink-soft" aria-hidden="true"></i>
                        <span>Privasi &amp; Keluar</span>
                    </a>
                </nav>
            </aside>

            {{-- Kolom Konten Form --}}
            <div class="flex-1 min-w-0 space-y-5">
                <x-card id="bagian-akun" x-show="activeSection === 'bagian-akun'" x-cloak tone="surface" :bordered="true" class="scroll-mt-24 space-y-3">
        <div class="flex items-center gap-3 pb-3 border-b border-line">
            <div class="w-12 h-12 rounded-full bg-sage flex items-center justify-center font-bold text-base text-ink shadow-card">
                {{ strtoupper(substr(auth()->user()->name ?? 'M', 0, 2)) }}
            </div>
            <div>
                <h3 class="text-base font-semibold text-ink">{{ auth()->user()->name }}</h3>
                <p class="text-xs font-mono text-ink-mute">NIM: {{ auth()->user()->nim }}</p>
                <span class="inline-block px-2 py-0.5 mt-1 text-[10px] font-semibold rounded-full bg-status-normal-bg text-status-normal-fg">
                    Terverifikasi
                </span>
            </div>
        </div>

        <div class="text-xs space-y-2">
            <div class="flex justify-between py-1 border-b border-line/60">
                <span class="text-ink-mute">Email Kampus</span>
                <span class="font-medium text-ink">{{ auth()->user()->email }}</span>
            </div>
        </div>
    </x-card>

    @if(session('success'))
        <p role="status" class="rounded-control bg-status-normal-bg px-4 py-3 text-xs font-medium text-status-normal-fg">
            {{ session('success') }}
        </p>
    @endif

    <x-card id="bagian-risiko" x-show="activeSection === 'bagian-risiko'" x-cloak tone="surface" :bordered="true" class="scroll-mt-24 space-y-4">
        <div>
            <h2 class="text-base font-bold text-ink">Profil Faktor Risiko</h2>
            <p class="mt-1 text-xs leading-relaxed text-ink-mute">
                Perubahan profil digunakan pada evaluasi berikutnya. Profil klinis lengkap C1–C9 memiliki persetujuan terpisah.
            </p>
        </div>

        @php
            $riskFactors = [
                'p1_gastric_history' => [
                    'label' => 'P1. Riwayat maag/GERD yang didiagnosis dokter',
                    'options' => ['Ya', 'Tidak', 'Tidak tahu'],
                ],
                'p2_smoking' => [
                    'label' => 'P2. Kebiasaan merokok',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
                'p3_nsaid_usage' => [
                    'label' => 'P3. Pemakaian obat pereda nyeri (NSAID)',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
                'p5_ulcer_history' => [
                    'label' => 'P5. Riwayat tukak/perdarahan lambung atau endoskopi',
                    'options' => ['Ya', 'Tidak', 'Tidak tahu'],
                ],
                'p6_corticosteroid_usage' => [
                    'label' => 'P6. Pemakaian kortikosteroid',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
                'p7_alcohol_usage' => [
                    'label' => 'P7. Konsumsi alkohol',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
            ];
        @endphp

        <dl class="grid grid-cols-1 lg:grid-cols-2 gap-3">
            @foreach($riskFactors as $name => $factor)
                @if(filled($profile->{$name}))
                    <div class="rounded-control border border-line bg-surface-soft p-3.5">
                        <dt class="text-xs font-medium text-ink-mute">{{ $factor['label'] }}</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $profile->{$name} }}</dd>
                    </div>
                @endif
            @endforeach
        </dl>

        <details @if($errors->hasAny($riskProfileErrorFields)) open @endif class="flex flex-col gap-4 rounded-control border border-line p-3.5">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 text-xs font-semibold text-ink">
                <span class="inline-flex items-center gap-2">
                    <i data-lucide="pencil" class="h-4 w-4" aria-hidden="true"></i>
                    Edit Profil Faktor Risiko
                </span>
                <i data-lucide="chevron-down" class="h-4 w-4 text-ink-mute" aria-hidden="true"></i>
            </summary>

            <form method="POST" action="{{ route('student.profile.update') }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($riskFactors as $name => $factor)
                    @php
                        $selectedOption = old($name, $profile->{$name});
                    @endphp
                    <div class="space-y-1.5">
                        <label for="{{ $name }}" class="block text-xs font-semibold text-ink">
                            {{ $factor['label'] }} <span class="text-status-risk-fg">*</span>
                        </label>
                        <select
                            id="{{ $name }}"
                            name="{{ $name }}"
                            required
                            class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-transparent focus:outline-none focus:ring-2 focus:ring-ink"
                        >
                            <option value="" disabled {{ in_array($selectedOption, $factor['options'], true) ? '' : 'selected' }}>
                                Pilih jawaban
                            </option>
                            @foreach($factor['options'] as $option)
                                <option value="{{ $option }}" {{ $selectedOption === $option ? 'selected' : '' }}>
                                    {{ $option }}
                                </option>
                            @endforeach
                        </select>
                        @error($name)
                            <p class="text-xs text-status-risk-fg">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="rounded-control border border-line bg-surface-soft p-3.5">
                <label for="consent" class="flex cursor-pointer items-start gap-2.5">
                    <input
                        type="checkbox"
                        name="consent"
                        id="consent"
                        value="1"
                        {{ old('consent') ? 'checked' : '' }}
                        required
                        class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer accent-ink"
                    >
                    <span class="text-xs leading-relaxed text-ink">
                        Saya menyetujui penyimpanan dan pemrosesan data profil faktor risiko ini untuk evaluasi skrining awal di Klinik Kampus.
                    </span>
                </label>
                @error('consent')
                    <p class="mt-2 text-xs text-status-risk-fg">{{ $message }}</p>
                @enderror
            </div>

            <x-button type="submit" variant="primary" class="w-full">
                <span>Simpan Profil</span>
                <i data-lucide="check" class="h-4 w-4"></i>
            </x-button>
            </form>
        </details>

        <a href="{{ route('student.help') }}" class="inline-flex min-h-11 items-center gap-2 text-xs font-semibold text-ink underline underline-offset-2">
            <i data-lucide="shield-alert" class="h-4 w-4"></i>
            Panduan tanda bahaya dan keselamatan
        </a>
    </x-card>

    @php
        $clinicalChoices = [
            'c4_comorbidities' => [
                'asma' => 'Asma',
                'diabetes' => 'Diabetes',
                'anemia' => 'Anemia',
                'penyakit_hati' => 'Penyakit hati',
                'penyakit_ginjal' => 'Penyakit ginjal',
                'tiroid' => 'Gangguan tiroid',
                'kecemasan' => 'Kecemasan',
                'depresi' => 'Depresi',
            ],
            'c7_other_medications' => [
                'doksisiklin' => 'Doksisiklin',
                'ssri' => 'SSRI',
                'metformin' => 'Metformin',
                'zat_besi' => 'Suplemen zat besi',
                'jamu' => 'Jamu/herbal',
                'lainnya' => 'Obat atau suplemen lainnya',
            ],
            'c8_pain_medications' => [
                'ibuprofen' => 'Ibuprofen',
                'asam_mefenamat' => 'Asam mefenamat',
                'diklofenak' => 'Diklofenak',
                'aspirin' => 'Aspirin',
            ],
            'c9_otc_acid_suppressants' => [
                'antasida' => 'Antasida',
                'ppi' => 'PPI',
                'h2_blocker' => 'H2 blocker',
            ],
        ];
        $selectedComorbidities = old('c4_comorbidities', $profile->c4_comorbidities ?? []);
        $selectedOtherMedications = old('c7_other_medications', $profile->c7_other_medications['medications'] ?? []);
        $selectedPainMedications = old('c8_pain_medications', $profile->c8_pain_medications ?? []);
        $selectedOtcSuppressants = old('c9_otc_acid_suppressants', $profile->c9_otc_acid_suppressants ?? []);
        $c2Value = old('c2_h_pylori_history', $profile->c2_h_pylori_history['history'] ?? '');
        $c3Value = old('c3_family_cancer_history', $profile->c3_family_cancer_history['history'] ?? '');
        $c5Value = old('c5_pregnancy_possibility', $profile->c5_pregnancy_possibility['possibility'] ?? '');
        $c6Value = old('c6_allergy_status', $profile->c6_medication_allergies['status'] ?? '');
        $clinicalSummary = [];

        $heightWeight = $profile->c1_height_weight ?? [];
        if (filled($heightWeight['height_cm'] ?? null) && filled($heightWeight['weight_kg'] ?? null)) {
            $clinicalSummary[] = [
                'label' => 'C1. Tinggi dan berat badan',
                'value' => $heightWeight['height_cm'] . ' cm / ' . $heightWeight['weight_kg'] . ' kg',
            ];
        }

        $hPyloriLabels = [
            'positif' => 'Pernah dites positif',
            'negatif' => 'Pernah dites negatif',
            'pernah_diobati' => 'Pernah menjalani pengobatan',
            'tidak_tahu' => 'Tidak tahu',
            'tidak_pernah' => 'Tidak pernah',
        ];
        $hPyloriValue = $profile->c2_h_pylori_history['history'] ?? null;
        if (filled($hPyloriValue)) {
            $clinicalSummary[] = [
                'label' => 'C2. Riwayat H. pylori',
                'value' => $hPyloriLabels[$hPyloriValue] ?? $hPyloriValue,
            ];
        }

        $familyHistory = $profile->c3_family_cancer_history['history'] ?? null;
        if (filled($familyHistory)) {
            $clinicalSummary[] = [
                'label' => 'C3. Riwayat kanker lambung/esofagus dalam keluarga',
                'value' => $familyHistory,
            ];
        }

        $comorbidityLabels = array_intersect_key(
            $clinicalChoices['c4_comorbidities'],
            array_flip($profile->c4_comorbidities ?? [])
        );
        if ($comorbidityLabels !== []) {
            $clinicalSummary[] = [
                'label' => 'C4. Kondisi kesehatan lain',
                'value' => implode(', ', $comorbidityLabels),
            ];
        }

        $pregnancyValue = $profile->c5_pregnancy_possibility['possibility'] ?? null;
        if (filled($pregnancyValue)) {
            $clinicalSummary[] = [
                'label' => 'C5. Kemungkinan hamil (privat)',
                'value' => $pregnancyValue,
            ];
        }

        $allergy = $profile->c6_medication_allergies ?? [];
        $allergyStatusLabels = [
            'Ya' => 'Ada alergi obat',
            'Tidak' => 'Tidak ada alergi obat yang diketahui',
            'Tidak tahu' => 'Tidak tahu',
        ];
        if (filled($allergy['status'] ?? null)) {
            $allergyValue = $allergyStatusLabels[$allergy['status']] ?? $allergy['status'];
            if (filled($allergy['details'] ?? null)) {
                $allergyValue .= ': ' . $allergy['details'];
            }
            $clinicalSummary[] = [
                'label' => 'C6. Alergi obat',
                'value' => $allergyValue,
            ];
        }

        $otherMedications = $profile->c7_other_medications ?? [];
        $otherMedicationLabels = array_intersect_key(
            $clinicalChoices['c7_other_medications'],
            array_flip($otherMedications['medications'] ?? [])
        );
        $otherMedicationValue = implode(', ', $otherMedicationLabels);
        if (filled($otherMedications['details'] ?? null)) {
            $otherMedicationValue .= ($otherMedicationValue === '' ? '' : ', ') . $otherMedications['details'];
        }
        if ($otherMedicationValue !== '') {
            $clinicalSummary[] = [
                'label' => 'C7. Obat atau suplemen lain',
                'value' => $otherMedicationValue,
            ];
        }

        $painMedicationLabels = array_intersect_key(
            $clinicalChoices['c8_pain_medications'],
            array_flip($profile->c8_pain_medications ?? [])
        );
        if ($painMedicationLabels !== []) {
            $clinicalSummary[] = [
                'label' => 'C8. Obat pereda nyeri',
                'value' => implode(', ', $painMedicationLabels),
            ];
        }

        $acidSuppressantLabels = array_intersect_key(
            $clinicalChoices['c9_otc_acid_suppressants'],
            array_flip($profile->c9_otc_acid_suppressants ?? [])
        );
        if ($acidSuppressantLabels !== []) {
            $clinicalSummary[] = [
                'label' => 'C9. Obat penekan asam lambung tanpa resep',
                'value' => implode(', ', $acidSuppressantLabels),
            ];
        }
    @endphp

    <x-card id="bagian-klinis" x-show="activeSection === 'bagian-klinis'" x-cloak tone="surface" :bordered="true" class="scroll-mt-24 space-y-4">
        <div>
            <h2 class="text-base font-bold text-ink">Profil Klinis Opsional</h2>
            <p class="mt-1 text-xs leading-relaxed text-ink-mute">
                Data C1–C9 opsional, dienkripsi, dan tidak mengubah skor skrining. Persetujuan penyimpanan di bawah ini terpisah dari persetujuan profil faktor risiko.
            </p>
        </div>

        @if($clinicalSummary !== [])
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($clinicalSummary as $item)
                    <div class="rounded-control border border-line bg-surface-soft p-3.5">
                        <dt class="text-xs font-medium text-ink-mute">{{ $item['label'] }}</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $item['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @else
            <p class="rounded-control border border-line bg-surface-soft p-3.5 text-xs text-ink-mute">
                Belum ada data profil klinis yang disimpan.
            </p>
        @endif

        @if($clinicalErrors->isNotEmpty())
            <div role="alert" class="rounded-control bg-status-risk-bg px-4 py-3 text-xs text-status-risk-fg">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach($clinicalErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <details @if($clinicalErrors->isNotEmpty()) open @endif class="flex flex-col gap-4 rounded-control border border-line p-3.5">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 text-xs font-semibold text-ink">
                <span class="inline-flex items-center gap-2">
                    <i data-lucide="pencil" class="h-4 w-4" aria-hidden="true"></i>
                    Edit Profil Klinis
                </span>
                <i data-lucide="chevron-down" class="h-4 w-4 text-ink-mute" aria-hidden="true"></i>
            </summary>

        <form method="POST" action="{{ route('student.profile.clinical.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <fieldset class="space-y-3">
                <legend class="text-xs font-semibold text-ink">C1. Tinggi dan berat badan (IMT)</legend>
                <p class="text-xs text-ink-mute">Isi keduanya atau biarkan kosong. CampusWell tidak menampilkan kategori IMT.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label for="height_cm" class="block text-xs text-ink-mute">Tinggi (cm)</label>
                        <input id="height_cm" name="height_cm" type="number" min="50" max="250" step="0.1"
                            value="{{ old('height_cm', $profile->c1_height_weight['height_cm'] ?? '') }}"
                            class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    </div>
                    <div class="space-y-1.5">
                        <label for="weight_kg" class="block text-xs text-ink-mute">Berat (kg)</label>
                        <input id="weight_kg" name="weight_kg" type="number" min="1" max="400" step="0.1"
                            value="{{ old('weight_kg', $profile->c1_height_weight['weight_kg'] ?? '') }}"
                            class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    </div>
                </div>
            </fieldset>

            <div class="space-y-1.5">
                <label for="c2_h_pylori_history" class="block text-xs font-semibold text-ink">C2. Riwayat tes atau pengobatan H. pylori</label>
                <select id="c2_h_pylori_history" name="c2_h_pylori_history" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="positif" @selected($c2Value === 'positif')>Pernah dites positif</option>
                    <option value="negatif" @selected($c2Value === 'negatif')>Pernah dites negatif</option>
                    <option value="pernah_diobati" @selected($c2Value === 'pernah_diobati')>Pernah menjalani pengobatan</option>
                    <option value="tidak_tahu" @selected($c2Value === 'tidak_tahu')>Tidak tahu</option>
                    <option value="tidak_pernah" @selected($c2Value === 'tidak_pernah')>Tidak pernah</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="c3_family_cancer_history" class="block text-xs font-semibold text-ink">C3. Riwayat kanker lambung atau esofagus dalam keluarga</label>
                <select id="c3_family_cancer_history" name="c3_family_cancer_history" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="Ya" @selected($c3Value === 'Ya')>Ya</option>
                    <option value="Tidak" @selected($c3Value === 'Tidak')>Tidak</option>
                    <option value="Tidak tahu" @selected($c3Value === 'Tidak tahu')>Tidak tahu</option>
                </select>
            </div>

            @foreach(['c4_comorbidities' => 'C4. Kondisi kesehatan lain'] as $name => $label)
                <fieldset class="space-y-2">
                    <legend class="text-xs font-semibold text-ink">{{ $label }} (opsional)</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($clinicalChoices[$name] as $value => $choiceLabel)
                            <label class="flex items-start gap-2 text-xs text-ink">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}"
                                    @checked(is_array($selectedComorbidities) && in_array($value, $selectedComorbidities, true))
                                    class="mt-0.5 h-4 w-4 shrink-0 accent-ink">
                                <span>{{ $choiceLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="space-y-1.5">
                <label for="c5_pregnancy_possibility" class="block text-xs font-semibold text-ink">C5. Kemungkinan hamil (opsional)</label>
                <p class="text-xs text-ink-mute">Jawaban ini bersifat privat dan tidak ditampilkan dalam konteks dokter.</p>
                <select id="c5_pregnancy_possibility" name="c5_pregnancy_possibility" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="Ya" @selected($c5Value === 'Ya')>Ya</option>
                    <option value="Tidak" @selected($c5Value === 'Tidak')>Tidak</option>
                    <option value="Tidak tahu" @selected($c5Value === 'Tidak tahu')>Tidak tahu</option>
                    <option value="Tidak berlaku" @selected($c5Value === 'Tidak berlaku')>Tidak berlaku</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="c6_allergy_status" class="block text-xs font-semibold text-ink">C6. Alergi obat</label>
                <select id="c6_allergy_status" name="c6_allergy_status" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="Ya" @selected($c6Value === 'Ya')>Ada alergi obat</option>
                    <option value="Tidak" @selected($c6Value === 'Tidak')>Tidak ada alergi obat yang diketahui</option>
                    <option value="Tidak tahu" @selected($c6Value === 'Tidak tahu')>Tidak tahu</option>
                </select>
                <label for="c6_allergy_details" class="block pt-1 text-xs text-ink-mute">Jika ada, sebutkan obat dan reaksinya</label>
                <textarea id="c6_allergy_details" name="c6_allergy_details" rows="2" maxlength="1000"
                    class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-ink">{{ old('c6_allergy_details', $profile->c6_medication_allergies['details'] ?? '') }}</textarea>
            </div>

            @foreach(['c7_other_medications' => 'C7. Obat atau suplemen lain yang digunakan'] as $name => $label)
                <fieldset class="space-y-2">
                    <legend class="text-xs font-semibold text-ink">{{ $label }} (opsional)</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($clinicalChoices[$name] as $value => $choiceLabel)
                            <label class="flex items-start gap-2 text-xs text-ink">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}"
                                    @checked(is_array($selectedOtherMedications) && in_array($value, $selectedOtherMedications, true))
                                    class="mt-0.5 h-4 w-4 shrink-0 accent-ink">
                                <span>{{ $choiceLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    <label for="c7_medication_details" class="block pt-1 text-xs text-ink-mute">Rincian untuk pilihan lainnya</label>
                    <textarea id="c7_medication_details" name="c7_medication_details" rows="2" maxlength="1000"
                        class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-ink">{{ old('c7_medication_details', $profile->c7_other_medications['details'] ?? '') }}</textarea>
                </fieldset>
            @endforeach

            @foreach([
                'c8_pain_medications' => 'C8. Obat pereda nyeri yang digunakan',
                'c9_otc_acid_suppressants' => 'C9. Obat penekan asam lambung tanpa resep yang digunakan rutin',
            ] as $name => $label)
                @php
                    $selectedChoices = match ($name) {
                        'c8_pain_medications' => $selectedPainMedications,
                        default => $selectedOtcSuppressants,
                    };
                @endphp
                <fieldset class="space-y-2">
                    <legend class="text-xs font-semibold text-ink">{{ $label }} (opsional)</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($clinicalChoices[$name] as $value => $choiceLabel)
                            <label class="flex items-start gap-2 text-xs text-ink">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}"
                                    @checked(is_array($selectedChoices) && in_array($value, $selectedChoices, true))
                                    class="mt-0.5 h-4 w-4 shrink-0 accent-ink">
                                <span>{{ $choiceLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="rounded-control border border-line bg-surface-soft p-3.5">
                <label for="clinical_consent" class="flex cursor-pointer items-start gap-2.5">
                    <input type="checkbox" name="clinical_consent" id="clinical_consent" value="1"
                        {{ old('clinical_consent') ? 'checked' : '' }} required
                        class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer accent-ink">
                    <span class="text-xs leading-relaxed text-ink">
                        Saya menyetujui penyimpanan dan pemrosesan profil klinis opsional ini. Persetujuan ini tidak berarti saya menyetujui pembagian profil kepada dokter.
                    </span>
                </label>
            </div>

            <x-button type="submit" variant="primary" class="w-full">
                <span>Simpan Profil Klinis</span>
                <i data-lucide="lock-keyhole" class="h-4 w-4"></i>
            </x-button>
        </form>
        </details>
    </x-card>

    <!-- Ganti Password (TEL-08) -->
    <x-card id="bagian-keamanan" x-show="activeSection === 'bagian-keamanan'" x-cloak tone="surface" :bordered="true" class="scroll-mt-24 space-y-4">
        <div>
            <h2 class="text-base font-bold text-ink">Keamanan Akun (Ganti Password)</h2>
            <p class="mt-1 text-xs text-ink-mute">Gunakan minimal 8 karakter untuk menjaga keamanan akun mahasiswa Anda.</p>
        </div>

        <form method="POST" action="{{ route('student.profile.password.update') }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-xs font-semibold text-ink mb-1">Password Saat Ini</label>
                <input id="current_password" type="password" name="current_password" required
                    class="w-full h-10 rounded-control border border-line bg-surface-soft px-3 text-sm text-ink">
                @error('current_password')
                    <p class="text-[11px] text-status-risk-fg mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label for="new_password" class="block text-xs font-semibold text-ink mb-1">Password Baru</label>
                    <input id="new_password" type="password" name="password" required minlength="8"
                        class="w-full h-10 rounded-control border border-line bg-surface-soft px-3 text-sm text-ink">
                </div>
                <div>
                    <label for="new_password_confirmation" class="block text-xs font-semibold text-ink mb-1">Konfirmasi Password Baru</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" required minlength="8"
                        class="w-full h-10 rounded-control border border-line bg-surface-soft px-3 text-sm text-ink">
                </div>
            </div>
            @error('password')
                <p class="text-[11px] text-status-risk-fg">{{ $message }}</p>
            @enderror

            <x-button type="submit" variant="secondary" class="w-full">Perbarui Password</x-button>
        </form>
    </x-card>

    <!-- Privasi & Logout Button -->
    <x-card id="bagian-privasi" x-show="activeSection === 'bagian-privasi'" x-cloak tone="surface-soft" :bordered="true" class="scroll-mt-24 space-y-4">
        <div class="space-y-1">
            <h2 class="text-base font-bold text-ink">Privasi &amp; Sesi Akun</h2>
            <p class="text-xs text-ink-mute leading-relaxed">
                Hasil skrining CampusWell merupakan deteksi dini kebiasaan sehat dan bukan diagnosis medis. Data klinis opsional hanya dibagikan kepada dokter bila kamu menyetujui secara eksplisit sebelum konsultasi.
            </p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button type="submit" variant="danger" class="w-full sm:w-auto">
                <i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i>
                <span>Keluar dari Akun</span>
            </x-button>
        </form>
    </x-card>
            </div>
        </div>
    </div>
</x-layouts.student>
