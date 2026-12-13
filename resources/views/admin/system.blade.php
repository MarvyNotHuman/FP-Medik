<x-layouts.staff title="Status Sistem - CampusWell" headerTitle="Pemantauan & Pemeliharaan Sistem">
    <div class="space-y-6">
        <!-- Kartu Status Koneksi & Runtime -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-card :bordered="true" rounded="card-sm">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Koneksi Database</span>
                <div class="flex items-center gap-2 mt-2">
                    <span class="w-2.5 h-2.5 rounded-full {{ $health['db_connected'] ? 'bg-status-normal-fg' : 'bg-status-risk-fg' }}"></span>
                    <p class="text-lg font-semibold {{ $health['db_connected'] ? 'text-status-normal-fg' : 'text-status-risk-fg' }}">
                        {{ $health['db_connected'] ? 'Terhubung' : 'Terputus' }}
                    </p>
                </div>
                <p class="text-xs text-ink-mute mt-1 font-mono">{{ $health['db_driver'] }} · {{ $health['db_name'] }}</p>
            </x-card>

            <x-card :bordered="true" rounded="card-sm">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Framework & PHP</span>
                <p class="text-lg font-semibold text-ink mt-2 font-mono">Laravel {{ $health['laravel_version'] }}</p>
                <p class="text-xs text-ink-mute mt-1 font-mono">PHP {{ $health['php_version'] }}</p>
            </x-card>

            <x-card :bordered="true" rounded="card-sm">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Lingkungan & Zona Waktu</span>
                <p class="text-lg font-semibold text-ink mt-2 uppercase">{{ $health['environment'] }}</p>
                <p class="text-xs text-ink-mute mt-1">{{ $health['timezone'] }}</p>
            </x-card>

            <x-card :bordered="true" rounded="card-sm">
                <span class="text-xs font-medium text-ink-mute uppercase tracking-wider">Waktu Server</span>
                <p class="text-base font-semibold text-ink mt-2">{{ $health['server_time'] }}</p>
                <p class="text-xs text-ink-mute mt-1">Sinkronisasi SLA tiket 30 menit</p>
            </x-card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Ringkasan Volume Data Tabel Inti (2/3) -->
            <div class="lg:col-span-2">
                <x-card :bordered="true" rounded="card-sm" class="space-y-3">
                    <div>
                        <h3 class="text-sm font-semibold text-ink">Statistik Penyimpanan Data</h3>
                        <p class="text-xs text-ink-mute mt-0.5">Jumlah catatan aktif pada tabel utama aplikasi CampusWell.</p>
                    </div>

                    <div class="overflow-x-auto rounded-control border border-line">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-surface-soft text-ink-mute border-b border-line">
                                <tr>
                                    <th class="px-4 py-2.5 font-semibold">Entitas Data</th>
                                    <th class="px-4 py-2.5 font-semibold">Keterangan</th>
                                    <th class="px-4 py-2.5 font-semibold text-right whitespace-nowrap">Jumlah Baris</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach($tableCounts as $row)
                                    <tr class="hover:bg-surface-soft/60">
                                        <td class="px-4 py-3 font-semibold text-ink whitespace-nowrap">{{ $row['label'] }}</td>
                                        <td class="px-4 py-3 text-ink-soft min-w-[200px]">{{ $row['desc'] }}</td>
                                        <td class="px-4 py-3 text-right font-mono font-semibold text-ink whitespace-nowrap">
                                            {{ number_format($row['count']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            <!-- Panel Pemeliharaan Sistem (1/3) -->
            <x-card :bordered="true" rounded="card-sm" class="space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-ink">Tindakan Pemeliharaan</h3>
                    <p class="text-xs text-ink-mute mt-0.5">Setiap aksi dicatat otomatis ke dalam log audit sistem.</p>
                </div>

                <div class="p-3.5 rounded-control bg-surface-soft border border-line space-y-2.5">
                    <div>
                        <p class="text-xs font-semibold text-ink">Sinkronisasi Tiket Kedaluwarsa</p>
                        <p class="text-[11px] text-ink-soft mt-0.5">
                            Ditemukan <strong class="text-ink">{{ $overdueTicketsCount }} tiket</strong> berstatus menunggu yang melewati batas respons 30 menit.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.system.expire-tickets') }}">
                        @csrf
                        <button type="submit" class="w-full h-9 px-4 rounded-full border border-line bg-surface hover:bg-ink hover:text-white text-xs font-semibold text-ink transition-colors">
                            Perbarui Status Tiket Kedaluwarsa
                        </button>
                    </form>
                </div>

                <div class="p-3.5 rounded-control bg-surface-soft border border-line space-y-2.5">
                    <div>
                        <p class="text-xs font-semibold text-ink">Bersihkan Cache Aplikasi</p>
                        <p class="text-[11px] text-ink-soft mt-0.5">
                            Menghapus cache tampilan Blade dan cache aplikasi sementara tanpa memengaruhi data database.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.system.clear-cache') }}">
                        @csrf
                        <button type="submit" class="w-full h-9 px-4 rounded-full bg-ink text-white text-xs font-semibold hover:opacity-90 transition-opacity">
                            Bersihkan Cache Sekarang
                        </button>
                    </form>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.staff>