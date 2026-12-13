{{-- Alias ke komponen layout utama mahasiswa agar konsisten di semua layar --}}
<x-layouts.student :title="$title ?? 'CampusWell - Mahasiswa'">
    @isset($headerActions)
        <x-slot:headerActions>{{ $headerActions }}</x-slot:headerActions>
    @endisset
    {{ $slot }}
</x-layouts.student>
