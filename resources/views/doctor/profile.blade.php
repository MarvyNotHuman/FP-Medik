<x-layouts.staff title="Profil Dokter - CampusWell" headerTitle="Profil Dokter">
    @push('styles')
        <style>
            .pf-wrap,
            .pf-wrap *,
            .pf-wrap *::before,
            .pf-wrap *::after {
                box-sizing: border-box;
            }
            .pf-wrap button,
            .pf-wrap input,
            .pf-wrap textarea {
                font-family: inherit;
            }
            .pf-hidden {
                display: none !important;
            }

            /* Layout Utama */
            .pf-layout {
                display: grid;
                grid-template-columns: 1fr;
                gap: 20px;
                align-items: start;
            }
            @media (min-width: 1024px) {
                .pf-layout {
                    grid-template-columns: 312px minmax(0, 1fr);
                    gap: 24px;
                }
                .pf-aside {
                    position: sticky;
                    top: 84px;
                }
            }
            .pf-main-col {
                display: flex;
                flex-direction: column;
                gap: 20px;
                min-width: 0;
            }

            /* Kartu */
            .pf-card {
                background: #FFFFFF;
                border: 1px solid #E6E4DD;
                border-radius: 16px;
                padding: 20px;
                box-shadow: 0 1px 2px rgba(24, 24, 23, 0.04);
                min-width: 0;
            }
            @media (min-width: 640px) {
                .pf-card {
                    padding: 24px;
                }
            }
            .pf-card-head {
                padding-bottom: 14px;
                margin-bottom: 18px;
                border-bottom: 1px solid #ECEAE3;
            }
            .pf-card-title {
                margin: 0;
                font-size: 15px;
                font-weight: 600;
                letter-spacing: -0.01em;
                color: #181817;
                line-height: 1.35;
            }
            .pf-card-desc {
                margin: 4px 0 0;
                font-size: 12.5px;
                color: #78756E;
                line-height: 1.5;
            }

            /* Kartu Ringkasan Kiri */
            .pf-summary {
                text-align: center;
            }
            .pf-avatar-shell {
                position: relative;
                width: 92px;
                height: 92px;
                margin: 0 auto;
            }
            .pf-avatar-lg {
                width: 92px;
                height: 92px;
                border-radius: 9999px;
                background: #FBF2D5;
                border: 3px solid #FFFFFF;
                box-shadow: 0 0 0 1px #E6E4DD, 0 4px 12px rgba(24, 24, 23, 0.06);
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .pf-avatar-lg img,
            .pf-avatar-md img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }
            .pf-avatar-initials-lg {
                font-size: 28px;
                font-weight: 700;
                letter-spacing: -0.02em;
                color: #292524;
                line-height: 1;
                user-select: none;
            }
            .pf-presence-dot {
                position: absolute;
                right: 3px;
                bottom: 3px;
                width: 18px;
                height: 18px;
                border-radius: 9999px;
                border: 3px solid #FFFFFF;
                background: #A8A29E;
            }
            .pf-presence-dot.is-online {
                background: #3F6235;
            }
            .pf-doc-name {
                margin: 14px 0 0;
                font-size: 17px;
                font-weight: 700;
                letter-spacing: -0.015em;
                color: #181817;
                line-height: 1.3;
            }
            .pf-doc-spec {
                margin: 4px 0 0;
                font-size: 13px;
                font-weight: 500;
                color: #57534E;
                line-height: 1.4;
            }
            .pf-doc-email {
                margin: 3px 0 0;
                font-size: 12px;
                color: #78756E;
                overflow-wrap: anywhere;
            }
            .pf-meta-box {
                margin-top: 18px;
                padding: 4px 14px;
                border-radius: 12px;
                background: #F8F7F3;
                border: 1px solid #ECEAE3;
                text-align: left;
            }
            .pf-meta-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 10px 0;
                font-size: 12.5px;
            }
            .pf-meta-row + .pf-meta-row {
                border-top: 1px solid #ECEAE3;
            }
            .pf-meta-label {
                color: #78756E;
                flex-shrink: 0;
            }
            .pf-meta-val {
                color: #181817;
                font-weight: 600;
                text-align: right;
                font-variant-numeric: tabular-nums;
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .pf-meta-val.is-empty {
                color: #9C988F;
                font-weight: 400;
                font-style: italic;
            }
            .pf-status-badge {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 3px 10px;
                border-radius: 9999px;
                font-size: 11.5px;
                font-weight: 600;
                line-height: 1.4;
                white-space: nowrap;
            }
            .pf-status-badge.is-online {
                background: #E7F1E4;
                color: #3F6235;
                border: 1px solid rgba(63, 98, 53, 0.2);
            }
            .pf-status-badge.is-offline {
                background: #ECEAE3;
                color: #57534E;
                border: 1px solid #DDDAD1;
            }
            .pf-status-dot {
                width: 6px;
                height: 6px;
                border-radius: 9999px;
                background: currentColor;
            }
            .pf-summary-cta {
                margin-top: 16px;
            }
            .pf-summary-note {
                margin: 9px 0 0;
                font-size: 11.5px;
                color: #78756E;
                line-height: 1.45;
            }

            /* Upload Foto */
            .pf-photo-box {
                display: flex;
                flex-direction: column;
                gap: 14px;
                padding: 16px;
                border-radius: 12px;
                background: #FAF9F5;
                border: 1px dashed #D6D3C9;
            }
            @media (min-width: 640px) {
                .pf-photo-box {
                    flex-direction: row;
                    align-items: center;
                    gap: 16px;
                }
            }
            .pf-avatar-md {
                width: 68px;
                height: 68px;
                border-radius: 9999px;
                background: #FBF2D5;
                border: 2px solid #FFFFFF;
                box-shadow: 0 0 0 1px #E6E4DD;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }
            .pf-avatar-initials-md {
                font-size: 20px;
                font-weight: 700;
                color: #292524;
                line-height: 1;
                user-select: none;
            }
            .pf-photo-info {
                flex: 1;
                min-width: 0;
            }
            .pf-photo-title {
                display: block;
                font-size: 13px;
                font-weight: 600;
                color: #181817;
                margin: 0;
            }
            .pf-photo-hint {
                margin: 2px 0 10px;
                font-size: 12px;
                color: #78756E;
                line-height: 1.4;
            }
            .pf-photo-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px;
            }
            .pf-file-name {
                font-size: 12px;
                color: #78756E;
                max-width: 220px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .pf-remove-photo {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-size: 12px;
                font-weight: 500;
                color: #A63A2E;
                cursor: pointer;
                margin-left: auto;
            }
            .pf-remove-photo input {
                width: 14px;
                height: 14px;
                accent-color: #A63A2E;
                cursor: pointer;
            }

            /* Form Controls */
            .pf-form {
                display: flex;
                flex-direction: column;
                gap: 18px;
            }
            .pf-grid-2 {
                display: grid;
                grid-template-columns: 1fr;
                gap: 16px;
            }
            @media (min-width: 640px) {
                .pf-grid-2 {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }
            .pf-field {
                min-width: 0;
            }
            .pf-label {
                display: block;
                margin: 0 0 6px;
                font-size: 12.5px;
                font-weight: 600;
                color: #292524;
                line-height: 1.35;
            }
            .pf-req {
                color: #A63A2E;
            }
            .pf-input,
            .pf-textarea {
                width: 100%;
                display: block;
                border: 1px solid #DDDAD1;
                border-radius: 10px;
                background: #FFFFFF;
                color: #181817;
                font-size: 13.5px;
                line-height: 1.45;
                outline: none;
                transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
            }
            .pf-input {
                height: 42px;
                padding: 0 14px;
            }
            .pf-textarea {
                min-height: 98px;
                padding: 11px 14px;
                resize: vertical;
            }
            .pf-input::placeholder,
            .pf-textarea::placeholder {
                color: #9C988F;
            }
            .pf-input:focus,
            .pf-textarea:focus {
                border-color: #181817;
                box-shadow: 0 0 0 3px rgba(24, 24, 23, 0.08);
            }
            .pf-input:disabled {
                background: #F4F2EC;
                color: #6B675F;
                border-color: #E6E4DD;
                cursor: not-allowed;
            }
            .pf-tabular {
                font-variant-numeric: tabular-nums;
            }
            .pf-help-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                margin-top: 6px;
            }
            .pf-help {
                margin: 5px 0 0;
                font-size: 11.5px;
                color: #78756E;
                line-height: 1.4;
            }
            .pf-help-row .pf-help {
                margin-top: 0;
            }
            .pf-char-count {
                font-size: 11.5px;
                color: #78756E;
                font-variant-numeric: tabular-nums;
                flex-shrink: 0;
            }
            .pf-error {
                margin: 5px 0 0;
                font-size: 11.5px;
                font-weight: 500;
                color: #A63A2E;
            }
            .pf-alert-error {
                padding: 11px 14px;
                margin-bottom: 16px;
                border-radius: 10px;
                background: #FCE9E7;
                border: 1px solid rgba(166, 58, 46, 0.24);
                color: #A63A2E;
                font-size: 12.5px;
                font-weight: 500;
                line-height: 1.45;
            }

            /* Input Kata Sandi dengan Ikon Mata */
            .pf-pw-wrap {
                position: relative;
                width: 100%;
            }
            .pf-pw-input {
                padding-right: 46px;
            }
            .pf-pw-toggle {
                position: absolute;
                top: 50%;
                right: 5px;
                transform: translateY(-50%);
                width: 32px;
                height: 32px;
                padding: 0;
                border: 0;
                border-radius: 8px;
                background: transparent;
                color: #78756E;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: background-color 0.15s ease, color 0.15s ease;
            }
            .pf-pw-toggle:hover {
                background: #F1EFEA;
                color: #181817;
            }
            .pf-pw-toggle svg {
                width: 16px;
                height: 16px;
            }

            /* Tombol */
            .pf-actions {
                display: flex;
                justify-content: flex-end;
                padding-top: 4px;
            }
            .pf-btn {
                height: 40px;
                padding: 0 22px;
                border-radius: 9999px;
                font-size: 13px;
                font-weight: 600;
                line-height: 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                cursor: pointer;
                text-decoration: none;
                white-space: nowrap;
                transition: opacity 0.15s ease, background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
            }
            .pf-btn-sm {
                height: 34px;
                padding: 0 14px;
                font-size: 12px;
            }
            .pf-btn-block {
                width: 100%;
            }
            .pf-btn-primary {
                background: #181817;
                color: #FFFFFF;
                border: 1px solid #181817;
            }
            .pf-btn-primary:hover {
                opacity: 0.9;
            }
            .pf-btn-outline {
                background: #FFFFFF;
                color: #181817;
                border: 1px solid #D6D3C9;
            }
            .pf-btn-outline:hover {
                background: #F4F2EC;
                border-color: #B8B4A8;
            }
            .pf-btn-outline-dark:hover {
                background: #181817;
                color: #FFFFFF;
                border-color: #181817;
            }
            @media (max-width: 639px) {
                .pf-actions .pf-btn {
                    width: 100%;
                }
            }

            /* Preferensi Notifikasi */
            .pf-notif-list {
                display: flex;
                flex-direction: column;
            }
            .pf-notif-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                padding: 13px 0;
            }
            .pf-notif-row:first-child {
                padding-top: 2px;
            }
            .pf-notif-row:last-child {
                padding-bottom: 2px;
            }
            .pf-notif-row + .pf-notif-row {
                border-top: 1px solid #ECEAE3;
            }
            .pf-notif-text {
                min-width: 0;
                flex: 1;
            }
            .pf-notif-title {
                display: block;
                font-size: 13px;
                font-weight: 600;
                color: #181817;
                line-height: 1.35;
                cursor: pointer;
            }
            .pf-notif-desc {
                margin: 2px 0 0;
                font-size: 12px;
                color: #78756E;
                line-height: 1.45;
            }
            .pf-toggle {
                position: relative;
                display: inline-block;
                width: 44px;
                height: 24px;
                flex-shrink: 0;
            }
            .pf-toggle input {
                position: absolute;
                opacity: 0;
                width: 0;
                height: 0;
            }
            .pf-toggle-track {
                position: absolute;
                inset: 0;
                border-radius: 9999px;
                background: #D6D3C9;
                cursor: pointer;
                transition: background-color 0.2s ease;
            }
            .pf-toggle-track::before {
                content: "";
                position: absolute;
                left: 3px;
                top: 3px;
                width: 18px;
                height: 18px;
                border-radius: 9999px;
                background: #FFFFFF;
                box-shadow: 0 1px 3px rgba(24, 24, 23, 0.2);
                transition: transform 0.2s ease;
            }
            .pf-toggle input:checked + .pf-toggle-track {
                background: #181817;
            }
            .pf-toggle input:checked + .pf-toggle-track::before {
                transform: translateX(20px);
            }
            .pf-toggle input:focus-visible + .pf-toggle-track {
                outline: 2px solid #181817;
                outline-offset: 2px;
            }
        </style>
    @endpush

    @php
        $initials = collect(explode(' ', trim($user->name)))
            ->filter(fn ($part) => $part !== '' && ! str_ends_with($part, '.'))
            ->take(2)
            ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        if ($initials === '') {
            $initials = strtoupper(mb_substr($user->name, 0, 2));
        }

        $notifOptions = [
            [
                'key' => 'red_flag_alert',
                'title' => 'Peringatan Tanda Bahaya (Red Flag)',
                'desc' => 'Notifikasi prioritas saat ada tiket masuk dengan indikator URGENT atau SEGERA.',
            ],
            [
                'key' => 'new_request',
                'title' => 'Permintaan Konsultasi Baru',
                'desc' => 'Beri tahu saat mahasiswa mengajukan permintaan sesi konsultasi baru.',
            ],
            [
                'key' => 'incoming_chat',
                'title' => 'Pesan Chat Masuk',
                'desc' => 'Notifikasi untuk setiap pesan baru pada ruang konsultasi yang sedang aktif.',
            ],
            [
                'key' => 'email_alerts',
                'title' => 'Salinan Notifikasi ke Email',
                'desc' => 'Kirim pemberitahuan penting ke alamat email staf yang terdaftar.',
            ],
            [
                'key' => 'daily_summary',
                'title' => 'Ringkasan Aktivitas Harian',
                'desc' => 'Rekap jumlah sesi selesai, antrean tertunda, dan kasus perlu perhatian setiap akhir hari.',
            ],
        ];
    @endphp

    <div class="pf-wrap">
        <div class="pf-layout">
            <!-- Kolom Kiri: Ringkasan Profil -->
            <aside class="pf-aside">
                <div class="pf-card pf-summary">
                    <div class="pf-avatar-shell">
                        <div class="pf-avatar-lg">
                            <img
                                id="summaryAvatarImg"
                                src="{{ $profile->photo_url ?? '' }}"
                                alt="Foto {{ $user->name }}"
                                class="{{ $profile->photo_url ? '' : 'pf-hidden' }}"
                            >
                            <span
                                id="summaryAvatarFallback"
                                class="pf-avatar-initials-lg {{ $profile->photo_url ? 'pf-hidden' : '' }}"
                            >{{ $initials }}</span>
                        </div>
                        <span
                            class="pf-presence-dot {{ $profile->is_online ? 'is-online' : '' }}"
                            title="{{ $profile->is_online ? 'Online' : 'Offline' }}"
                        ></span>
                    </div>

                    <h2 class="pf-doc-name">{{ $user->name }}</h2>
                    <p class="pf-doc-spec">{{ $profile->specialization ?? 'Dokter Umum Klinik' }}</p>
                    <p class="pf-doc-email">{{ $user->email }}</p>

                    <div class="pf-meta-box">
                        <div class="pf-meta-row">
                            <span class="pf-meta-label">Status Praktik</span>
                            <span class="pf-status-badge {{ $profile->is_online ? 'is-online' : 'is-offline' }}">
                                <span class="pf-status-dot"></span>
                                {{ $profile->is_online ? 'Online' : 'Offline' }}
                            </span>
                        </div>
                        <div class="pf-meta-row">
                            <span class="pf-meta-label">Nomor SIP</span>
                            <span class="pf-meta-val {{ $profile->sip_number ? '' : 'is-empty' }}">
                                {{ $profile->sip_number ?: 'Belum diisi' }}
                            </span>
                        </div>
                        <div class="pf-meta-row">
                            <span class="pf-meta-label">Telepon / WA</span>
                            <span class="pf-meta-val {{ $profile->phone ? '' : 'is-empty' }}">
                                {{ $profile->phone ?: 'Belum diisi' }}
                            </span>
                        </div>
                    </div>

                    <div class="pf-summary-cta">
                        <a href="{{ route('doctor.schedule') }}" class="pf-btn pf-btn-outline pf-btn-block">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>
                            </svg>
                            <span>Atur Jadwal & Status Online</span>
                        </a>
                        <p class="pf-summary-note">
                            Jadwal praktik dikelola terpisah pada menu Jadwal & Status.
                        </p>
                    </div>
                </div>
            </aside>

            <!-- Kolom Kanan: Formulir -->
            <div class="pf-main-col">
                <!-- 1. Data Diri, Spesialisasi & Foto Profil -->
                <section class="pf-card">
                    <div class="pf-card-head">
                        <h3 class="pf-card-title">Data Diri, Spesialisasi & Foto Profil</h3>
                        <p class="pf-card-desc">Informasi ini ditampilkan pada kartu dokter dan ruang konsultasi mahasiswa.</p>
                    </div>

                    @if($errors->profile->any())
                        <div class="pf-alert-error">
                            {{ $errors->profile->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('doctor.profile.update') }}" enctype="multipart/form-data" class="pf-form">
                        @csrf
                        @method('PUT')

                        <div class="pf-photo-box">
                            <div class="pf-avatar-md">
                                <img
                                    id="previewAvatarImg"
                                    src="{{ $profile->photo_url ?? '' }}"
                                    alt="Preview Foto"
                                    class="{{ $profile->photo_url ? '' : 'pf-hidden' }}"
                                >
                                <span
                                    id="previewAvatarFallback"
                                    class="pf-avatar-initials-md {{ $profile->photo_url ? 'pf-hidden' : '' }}"
                                >{{ $initials }}</span>
                            </div>

                            <div class="pf-photo-info">
                                <p class="pf-photo-title">Foto Profil</p>
                                <p class="pf-photo-hint">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>

                                <div class="pf-photo-actions">
                                    <label for="photoInput" class="pf-btn pf-btn-outline pf-btn-sm">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>
                                        </svg>
                                        <span>Pilih Foto</span>
                                    </label>
                                    <input
                                        id="photoInput"
                                        type="file"
                                        name="photo"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="pf-hidden"
                                    >
                                    <span id="photoFileName" class="pf-file-name">Belum ada file dipilih</span>

                                    @if($profile->photo_path)
                                        <label class="pf-remove-photo">
                                            <input type="checkbox" name="remove_photo" value="1" id="removePhotoCheck">
                                            <span>Hapus foto saat ini</span>
                                        </label>
                                    @endif
                                </div>
                                @error('photo', 'profile')
                                    <p class="pf-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="pf-grid-2">
                            <div class="pf-field">
                                <label for="name" class="pf-label">
                                    Nama Lengkap & Gelar <span class="pf-req">*</span>
                                </label>
                                <input
                                    id="name"
                                    type="text"
                                    name="name"
                                    value="{{ old('name', $user->name) }}"
                                    required
                                    class="pf-input"
                                >
                                @error('name', 'profile')
                                    <p class="pf-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="pf-field">
                                <label for="email" class="pf-label">Email Akun Staf</label>
                                <input
                                    id="email"
                                    type="email"
                                    value="{{ $user->email }}"
                                    disabled
                                    class="pf-input"
                                >
                                <p class="pf-help">Hubungi Admin untuk mengubah email login.</p>
                            </div>

                            <div class="pf-field">
                                <label for="specialization" class="pf-label">
                                    Spesialisasi <span class="pf-req">*</span>
                                </label>
                                <input
                                    id="specialization"
                                    type="text"
                                    name="specialization"
                                    value="{{ old('specialization', $profile->specialization) }}"
                                    required
                                    placeholder="Dokter Umum Klinik"
                                    class="pf-input"
                                >
                                @error('specialization', 'profile')
                                    <p class="pf-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="pf-field">
                                <label for="sip_number" class="pf-label">Nomor SIP</label>
                                <input
                                    id="sip_number"
                                    type="text"
                                    name="sip_number"
                                    value="{{ old('sip_number', $profile->sip_number) }}"
                                    placeholder="Contoh: SIP-2026-001"
                                    class="pf-input pf-tabular"
                                >
                                @error('sip_number', 'profile')
                                    <p class="pf-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="pf-field">
                            <label for="phone" class="pf-label">Nomor Telepon / WhatsApp Internal</label>
                            <input
                                id="phone"
                                type="text"
                                name="phone"
                                value="{{ old('phone', $profile->phone) }}"
                                placeholder="0812xxxxxxxx"
                                class="pf-input pf-tabular"
                            >
                            @error('phone', 'profile')
                                <p class="pf-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pf-field">
                            <label for="bio" class="pf-label">Bio Singkat / Fokus Layanan</label>
                            <textarea
                                id="bio"
                                name="bio"
                                rows="3"
                                maxlength="500"
                                placeholder="Contoh: Berpengalaman menangani keluhan kelelahan akademik, stres, dan gangguan lambung mahasiswa."
                                class="pf-textarea"
                            >{{ old('bio', $profile->bio) }}</textarea>
                            <div class="pf-help-row">
                                <p class="pf-help">Ditampilkan sebagai deskripsi singkat pada profil dokter.</p>
                                <span id="bioCounter" class="pf-char-count">0 / 500</span>
                            </div>
                            @error('bio', 'profile')
                                <p class="pf-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pf-actions">
                            <button type="submit" class="pf-btn pf-btn-primary">
                                Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </section>

                <!-- 2. Ubah Kata Sandi -->
                <section class="pf-card">
                    <div class="pf-card-head">
                        <h3 class="pf-card-title">Ubah Kata Sandi</h3>
                        <p class="pf-card-desc">Gunakan kata sandi kuat minimal 8 karakter untuk menjaga keamanan rekam medis.</p>
                    </div>

                    @if($errors->password->any())
                        <div class="pf-alert-error">
                            {{ $errors->password->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('doctor.profile.password') }}" class="pf-form">
                        @csrf
                        @method('PUT')

                        <div class="pf-field">
                            <label for="current_password" class="pf-label">
                                Kata Sandi Saat Ini <span class="pf-req">*</span>
                            </label>
                            <div class="pf-pw-wrap">
                                <input
                                    id="current_password"
                                    type="password"
                                    name="current_password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi saat ini"
                                    class="pf-input pf-pw-input"
                                >
                                <button
                                    type="button"
                                    class="pf-pw-toggle"
                                    data-toggle-pw="current_password"
                                    aria-label="Tampilkan kata sandi"
                                >
                                    <svg data-eye-open viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg data-eye-closed class="pf-hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>
                                    </svg>
                                </button>
                            </div>
                            @error('current_password', 'password')
                                <p class="pf-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pf-grid-2">
                            <div class="pf-field">
                                <label for="new_password" class="pf-label">
                                    Kata Sandi Baru <span class="pf-req">*</span>
                                </label>
                                <div class="pf-pw-wrap">
                                    <input
                                        id="new_password"
                                        type="password"
                                        name="password"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        class="pf-input pf-pw-input"
                                    >
                                    <button
                                        type="button"
                                        class="pf-pw-toggle"
                                        data-toggle-pw="new_password"
                                        aria-label="Tampilkan kata sandi"
                                    >
                                        <svg data-eye-open viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <svg data-eye-closed class="pf-hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('password', 'password')
                                    <p class="pf-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="pf-field">
                                <label for="password_confirmation" class="pf-label">
                                    Konfirmasi Kata Sandi Baru <span class="pf-req">*</span>
                                </label>
                                <div class="pf-pw-wrap">
                                    <input
                                        id="password_confirmation"
                                        type="password"
                                        name="password_confirmation"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Ulangi kata sandi baru"
                                        class="pf-input pf-pw-input"
                                    >
                                    <button
                                        type="button"
                                        class="pf-pw-toggle"
                                        data-toggle-pw="password_confirmation"
                                        aria-label="Tampilkan kata sandi"
                                    >
                                        <svg data-eye-open viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <svg data-eye-closed class="pf-hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pf-actions">
                            <button type="submit" class="pf-btn pf-btn-outline pf-btn-outline-dark">
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </section>

                <!-- 3. Preferensi Notifikasi -->
                <section class="pf-card">
                    <div class="pf-card-head">
                        <h3 class="pf-card-title">Preferensi Notifikasi</h3>
                        <p class="pf-card-desc">Pilih jenis pemberitahuan yang ingin kamu terima saat bertugas di klinik.</p>
                    </div>

                    <form method="POST" action="{{ route('doctor.profile.notifications') }}" class="pf-form">
                        @csrf
                        @method('PUT')

                        <div class="pf-notif-list">
                            @foreach($notifOptions as $opt)
                                <div class="pf-notif-row">
                                    <div class="pf-notif-text">
                                        <label for="notif_{{ $opt['key'] }}" class="pf-notif-title">
                                            {{ $opt['title'] }}
                                        </label>
                                        <p class="pf-notif-desc">{{ $opt['desc'] }}</p>
                                    </div>

                                    <label class="pf-toggle" for="notif_{{ $opt['key'] }}">
                                        <input
                                            type="checkbox"
                                            id="notif_{{ $opt['key'] }}"
                                            name="{{ $opt['key'] }}"
                                            value="1"
                                            {{ ! empty($notifications[$opt['key']]) ? 'checked' : '' }}
                                        >
                                        <span class="pf-toggle-track"></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                        <div class="pf-actions">
                            <button type="submit" class="pf-btn pf-btn-primary">
                                Simpan Preferensi
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                // Live preview foto profil
                const photoInput = document.getElementById('photoInput');
                const photoFileName = document.getElementById('photoFileName');
                const removePhotoCheck = document.getElementById('removePhotoCheck');
                const previewImg = document.getElementById('previewAvatarImg');
                const previewFallback = document.getElementById('previewAvatarFallback');
                const summaryImg = document.getElementById('summaryAvatarImg');
                const summaryFallback = document.getElementById('summaryAvatarFallback');
                const originalSrc = previewImg ? previewImg.getAttribute('src') : '';
                let activeObjectUrl = null;

                const showImage = (src) => {
                    if (previewImg) {
                        previewImg.src = src;
                        previewImg.classList.remove('pf-hidden');
                    }
                    if (previewFallback) previewFallback.classList.add('pf-hidden');
                    if (summaryImg) {
                        summaryImg.src = src;
                        summaryImg.classList.remove('pf-hidden');
                    }
                    if (summaryFallback) summaryFallback.classList.add('pf-hidden');
                };

                const showFallback = () => {
                    if (previewImg) previewImg.classList.add('pf-hidden');
                    if (previewFallback) previewFallback.classList.remove('pf-hidden');
                    if (summaryImg) summaryImg.classList.add('pf-hidden');
                    if (summaryFallback) summaryFallback.classList.remove('pf-hidden');
                };

                if (photoInput) {
                    photoInput.addEventListener('change', (e) => {
                        const file = e.target.files && e.target.files[0];
                        if (!file) return;

                        if (activeObjectUrl) URL.revokeObjectURL(activeObjectUrl);
                        activeObjectUrl = URL.createObjectURL(file);

                        if (photoFileName) photoFileName.textContent = file.name;
                        if (removePhotoCheck) removePhotoCheck.checked = false;
                        showImage(activeObjectUrl);
                    });
                }

                if (removePhotoCheck) {
                    removePhotoCheck.addEventListener('change', (e) => {
                        if (e.target.checked) {
                            if (photoInput) photoInput.value = '';
                            if (photoFileName) photoFileName.textContent = 'Foto akan dihapus saat disimpan';
                            showFallback();
                        } else if (originalSrc) {
                            if (photoFileName) photoFileName.textContent = 'Belum ada file dipilih';
                            showImage(originalSrc);
                        }
                    });
                }

                // Counter karakter bio
                const bioField = document.getElementById('bio');
                const bioCounter = document.getElementById('bioCounter');
                const updateBioCount = () => {
                    if (!bioField || !bioCounter) return;
                    bioCounter.textContent = `${bioField.value.length} / 500`;
                };
                if (bioField) {
                    bioField.addEventListener('input', updateBioCount);
                    updateBioCount();
                }

                // Toggle tampilkan/sembunyikan kata sandi (ikon mata)
                document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const target = document.getElementById(btn.getAttribute('data-toggle-pw'));
                        if (!target) return;
                        const isHidden = target.type === 'password';
                        target.type = isHidden ? 'text' : 'password';
                        btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

                        const eyeOpen = btn.querySelector('[data-eye-open]');
                        const eyeClosed = btn.querySelector('[data-eye-closed]');
                        if (eyeOpen && eyeClosed) {
                            eyeOpen.classList.toggle('pf-hidden', isHidden);
                            eyeClosed.classList.toggle('pf-hidden', !isHidden);
                        }
                    });
                });
            });
        </script>
    @endpush
</x-layouts.staff>
