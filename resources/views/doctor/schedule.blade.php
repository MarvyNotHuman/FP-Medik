<x-layouts.staff title="Jadwal & Status - CampusWell" headerTitle="Jadwal & Status Praktik">
    <div class="max-w-3xl space-y-6">
        <!-- Kartu Toggle Status Online / Offline -->
        <x-card :bordered="true" rounded="card-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2.5">
                        <span class="w-3 h-3 rounded-full {{ $doctorProfile->is_online ? 'bg-status-normal-fg animate-pulse' : 'bg-ink-mute' }}"></span>
                        <h3 class="text-base font-semibold text-ink">
                            Status Saat Ini: {{ $doctorProfile->is_online ? 'Online' : 'Offline' }}
                        </h3>
                    </div>
                    <p class="text-xs text-ink-soft max-w-lg">
                        {{ $doctorProfile->is_online
                            ? 'Mahasiswa dapat melihat Anda aktif dan mengirim permintaan konsultasi langsung (batas respons 30 menit).'
                            : 'Anda tampil offline. Permintaan konsultasi tetap dapat dikirim secara asinkron dan ditangani pada jam praktik berikutnya.' }}
                    </p>
                </div>

                <form method="POST" action="{{ route('doctor.schedule.toggle-online') }}">
                    @csrf
                    <button
                        type="submit"
                        class="h-11 px-5 rounded-full text-xs font-semibold transition-opacity hover:opacity-90 {{ $doctorProfile->is_online ? 'bg-surface border border-line text-ink' : 'bg-ink text-white' }}"
                    >
                        {{ $doctorProfile->is_online ? 'Ubah ke Offline' : 'Aktifkan Status Online' }}
                    </button>
                </form>
            </div>
        </x-card>

        <!-- Form Jadwal Praktik Mingguan -->
        <x-card :bordered="true" rounded="card-sm">
            <form method="POST" action="{{ route('doctor.schedule.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <h3 class="text-sm font-semibold text-ink">Editor Jadwal Praktik Mingguan</h3>
                    <p class="text-xs text-ink-mute mt-0.5">Jadwal ini ditampilkan kepada mahasiswa pada halaman daftar dokter klinik.</p>
                </div>

                <div class="divide-y divide-line border border-line rounded-control overflow-hidden">
                    @foreach($weeklyRows as $day => $row)
                        <div x-data="{ active: {{ $row['active'] ? 'true' : 'false' }} }" class="px-4 py-3 bg-surface flex flex-wrap items-center justify-between gap-3">
                            <label class="inline-flex items-center gap-2.5 min-w-[130px] cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="days[{{ $day }}][active]"
                                    value="1"
                                    x-model="active"
                                    class="rounded border-line text-ink focus:ring-ink"
                                >
                                <span class="text-sm font-medium text-ink">{{ $day }}</span>
                            </label>

                            <div class="flex items-center gap-2" :class="!active && 'opacity-40 pointer-events-none'">
                                <input
                                    type="time"
                                    name="days[{{ $day }}][start]"
                                    value="{{ $row['start'] }}"
                                    class="h-9 rounded-control border border-line bg-surface-soft px-2.5 text-xs text-ink"
                                >
                                <span class="text-xs text-ink-mute">sampai</span>
                                <input
                                    type="time"
                                    name="days[{{ $day }}][end]"
                                    value="{{ $row['end'] }}"
                                    class="h-9 rounded-control border border-line bg-surface-soft px-2.5 text-xs text-ink"
                                >
                            </div>

                            <span class="text-xs font-medium min-w-[64px] text-right" :class="active ? 'text-status-normal-fg' : 'text-ink-mute'" x-text="active ? 'Praktik' : 'Libur'"></span>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="h-11 px-6 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90">
                        Simpan Jadwal Praktik
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.staff>