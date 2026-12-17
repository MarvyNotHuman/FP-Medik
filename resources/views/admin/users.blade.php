<x-layouts.staff title="Manajemen Pengguna - CampusWell" headerTitle="Manajemen Pengguna & Verifikasi NIM">
    <div
        x-data="{
            selectedIds: [],
            rejectUrl: '',
            rejectUserName: '',
            toggleAll(checked) {
                if (checked) {
                    this.selectedIds = Array.from(document.querySelectorAll('.pending-checkbox')).map(el => el.value);
                } else {
                    this.selectedIds = [];
                }
            },
            openReject(url, name) {
                this.rejectUrl = url;
                this.rejectUserName = name;
                $dispatch('open-modal', 'reject-user-modal');
            }
        }"
        class="space-y-5"
    >
        <!-- Bar Navigasi Tab & Tombol Tambah Dokter -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 w-full sm:w-auto">
                <a href="{{ route('admin.users', ['tab' => 'student']) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors inline-flex items-center gap-2 shrink-0 {{ $tab === 'student' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    <span>Mahasiswa ({{ $counts['student'] }})</span>
                    @if($counts['pending_students'] > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $tab === 'student' ? 'bg-white text-ink' : 'bg-status-self-bg text-status-self-fg' }}">
                            {{ $counts['pending_students'] }} menunggu
                        </span>
                    @endif
                </a>

                <a href="{{ route('admin.users', ['tab' => 'doctor']) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'doctor' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    Dokter ({{ $counts['doctor'] }})
                </a>

                <a href="{{ route('admin.users', ['tab' => 'admin']) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $tab === 'admin' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft hover:text-ink' }}">
                    Admin ({{ $counts['admin'] }})
                </a>
            </div>

            <button
                type="button"
                @click="$dispatch('open-modal', 'create-doctor-modal')"
                class="w-full sm:w-auto justify-center px-4 py-2.5 rounded-full bg-ink text-white text-xs font-semibold inline-flex items-center gap-1.5 hover:opacity-90 shrink-0"
            >
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Tambah Akun Dokter</span>
            </button>
        </div>

        <!-- Filter Status & Pencarian -->
        <x-card :bordered="true" rounded="card-sm">
            <form method="GET" action="{{ route('admin.users') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1 min-w-0">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari nama, NIM, atau email..."
                        class="h-10 w-full sm:w-72 rounded-control border border-line bg-surface-soft px-3.5 text-sm text-ink focus:bg-surface focus:outline-none focus:ring-2 focus:ring-ink"
                    >

                    <div class="flex items-center gap-2">
                        <select
                            name="status"
                            onchange="this.form.submit()"
                            class="h-10 flex-1 sm:flex-initial rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                        >
                            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                            <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                            <option value="verified" {{ $statusFilter === 'verified' ? 'selected' : '' }}>Aktif / Terverifikasi</option>
                            <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Ditolak / Nonaktif</option>
                        </select>

                        <button type="submit" class="h-10 px-4 rounded-control border border-line bg-surface hover:bg-surface-soft text-xs font-semibold text-ink shrink-0">
                            Cari
                        </button>
                    </div>
                </div>

                <!-- Aksi Massal Verifikasi Mahasiswa -->
                <div x-show="selectedIds.length > 0" x-cloak class="w-full sm:w-auto">
                    <form method="POST" action="{{ route('admin.users.bulk-approve') }}">
                        @csrf
                        <template x-for="id in selectedIds" :key="id">
                            <input type="hidden" name="user_ids[]" :value="id">
                        </template>
                        <button type="submit" class="w-full sm:w-auto h-10 px-4 rounded-full bg-status-normal-bg text-status-normal-fg border border-status-normal-fg/20 text-xs font-semibold hover:opacity-90">
                            Setujui Terpilih (<span x-text="selectedIds.length"></span>)
                        </button>
                    </form>
                </div>
            </form>
        </x-card>

        @if($errors->any())
            <div class="p-3.5 rounded-control bg-status-risk-bg text-status-risk-fg text-xs font-medium border border-status-risk-fg/20">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Tabel Pengguna -->
        @if($users->isEmpty())
            <x-card :bordered="true" rounded="card-sm" class="text-center py-12">
                <p class="text-sm font-semibold text-ink">Tidak ada pengguna ditemukan</p>
                <p class="text-xs text-ink-mute mt-1">Coba ubah filter status atau kata kunci pencarian.</p>
            </x-card>
        @else
            <div class="overflow-x-auto rounded-card-sm">
                <x-data-table :headers="[
                    $tab === 'student' ? 'Pilih' : '#',
                    'Nama & Email',
                    $tab === 'doctor' ? 'Spesialisasi & SIP' : 'NIM',
                    'Status',
                    'Tanggal Daftar',
                    ['label' => 'Aksi', 'align' => 'right'],
                ]">
                    @foreach($users as $item)
                        <tr class="hover:bg-surface-soft transition-colors h-12">
                            <td class="px-4 sm:px-5 py-3.5 w-12">
                                @if($tab === 'student' && $item->verification_status === 'pending')
                                    <input
                                        type="checkbox"
                                        value="{{ $item->id }}"
                                        x-model="selectedIds"
                                        class="pending-checkbox rounded border-line text-ink focus:ring-ink"
                                    >
                                @else
                                    <span class="text-xs text-ink-mute">{{ $loop->iteration }}</span>
                                @endif
                            </td>

                            <td class="px-4 sm:px-5 py-3.5 min-w-[180px]">
                                <p class="font-semibold text-ink">{{ $item->name }}</p>
                                <p class="text-xs text-ink-mute">{{ $item->email }}</p>
                            </td>

                            <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                                @if($tab === 'doctor')
                                    <p class="font-medium text-ink">{{ $item->doctorProfile?->specialization ?? 'Dokter Umum' }}</p>
                                    <p class="text-ink-mute">SIP: {{ $item->doctorProfile?->sip_number ?? '-' }}</p>
                                @else
                                    <span class="font-mono text-ink">{{ $item->nim ?? '-' }}</span>
                                @endif
                            </td>

                            <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                @if($item->verification_status === 'verified')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-status-normal-bg text-status-normal-fg">
                                        Aktif
                                    </span>
                                @elseif($item->verification_status === 'pending')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-status-self-bg text-status-self-fg">
                                        Menunggu Verifikasi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-status-risk-bg text-status-risk-fg">
                                        Nonaktif / Ditolak
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 sm:px-5 py-3.5 text-xs text-ink-soft whitespace-nowrap">
                                {{ $item->created_at?->translatedFormat('d M Y') ?? '-' }}
                            </td>

                            <td class="px-4 sm:px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if($item->verification_status !== 'verified')
                                        <form method="POST" action="{{ route('admin.users.approve', $item) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90">
                                                Setujui
                                            </button>
                                        </form>
                                    @endif

                                    @if($item->verification_status !== 'rejected' && $item->id !== auth()->id())
                                        <button
                                            type="button"
                                            @click="openReject('{{ route('admin.users.reject', $item) }}', '{{ addslashes($item->name) }}')"
                                            class="px-3 py-1.5 rounded-full border border-line bg-surface hover:bg-status-risk-bg hover:text-status-risk-fg text-ink-soft text-xs font-semibold transition-colors"
                                        >
                                            {{ $item->verification_status === 'pending' ? 'Tolak' : 'Nonaktifkan' }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-data-table>
            </div>

            <div class="pt-2">
                {{ $users->links() }}
            </div>
        @endif

        <!-- Modal Tambah Akun Dokter -->
        <x-modal name="create-doctor-modal" title="Tambah Akun Dokter Klinik" subtitle="Akun dokter langsung aktif setelah dibuat.">
            <form method="POST" action="{{ route('admin.users.doctors.store') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">Nama Lengkap & Gelar <span class="text-status-risk-fg">*</span></label>
                    <input type="text" name="name" required placeholder="dr. Ahmad Fauzi" class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">Email Staf <span class="text-status-risk-fg">*</span></label>
                    <input type="email" name="email" required placeholder="dr.ahmad@campuswell.ac.id" class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Spesialisasi <span class="text-status-risk-fg">*</span></label>
                        <input type="text" name="specialization" required value="Dokter Umum Klinik" class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Nomor SIP (Opsional)</label>
                        <input type="text" name="sip_number" placeholder="SIP-123456" class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">Jadwal Praktik Default</label>
                    <input type="text" name="practice_schedule" value="Senin - Jumat, 08:00 - 15:00" class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1">Kata Sandi Sementara <span class="text-status-risk-fg">*</span></label>
                    <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink">
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2">
                    <button type="button" @click="$dispatch('close-modal', 'create-doctor-modal')" class="w-full sm:w-auto px-4 py-2.5 rounded-full border border-line bg-surface text-ink text-xs font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90">
                        Simpan Akun Dokter
                    </button>
                </div>
            </form>
        </x-modal>

        <!-- Modal Tolak / Nonaktifkan Akun -->
        <x-modal name="reject-user-modal" title="Tolak / Nonaktifkan Akun" subtitle="Alasan akan dicatat pada log audit sistem.">
            <form method="POST" :action="rejectUrl" class="space-y-4">
                @csrf
                <p class="text-xs text-ink-soft">
                    Akun: <strong class="text-ink" x-text="rejectUserName"></strong>
                </p>

                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Alasan <span class="text-status-risk-fg">*</span></label>
                    <textarea
                        name="reason"
                        rows="3"
                        required
                        minlength="5"
                        placeholder="Contoh: NIM tidak terdaftar pada database mahasiswa aktif semester berjalan."
                        class="w-full rounded-control border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                    ></textarea>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                    <button type="button" @click="$dispatch('close-modal', 'reject-user-modal')" class="w-full sm:w-auto px-4 py-2.5 rounded-full border border-line bg-surface text-ink text-xs font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-status-risk-bg text-status-risk-fg text-xs font-semibold">
                        Konfirmasi
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.staff>