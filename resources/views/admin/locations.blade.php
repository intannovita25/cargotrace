@extends('layouts.app')

@section('title', 'Pelabuhan & Hub Dunia — CargoTrace')
@section('page-title', 'Lokasi Pelabuhan, Bandara & Hub Dunia')
@section('page-subtitle', 'Jangkauan seluruh benua dengan pencarian koordinat otomatis (Nominatim Geocoding API)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm h-fit space-y-4">
        <h2 class="text-sm font-bold text-slate-900">Tambah Hub Global</h2>

        <div class="p-3 rounded-xl bg-cyan-50 border border-cyan-200 space-y-2">
            <label class="block text-xs font-bold text-cyan-900">Cari Koordinat Otomatis (Nominatim API)</label>
            <div class="flex gap-2">
                <input type="text" id="geocode-query" placeholder="mis. Port of Busan" class="flex-1 rounded-lg border border-cyan-300 bg-white px-2.5 py-1.5 text-xs">
                <button type="button" onclick="lookupCoordinates()" class="px-3 py-1.5 rounded-lg bg-cyan-600 text-white text-xs font-semibold cursor-pointer">Cari</button>
            </div>
            <p id="geocode-status" class="text-[11px] text-cyan-800"></p>
        </div>

        <form method="POST" action="{{ route('admin.locations.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Lokasi / Hub *</label>
                <input type="text" id="loc-name" name="name" required placeholder="Pelabuhan Busan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Kode UN/LOCODE *</label>
                    <input type="text" name="code" required placeholder="KRPUS" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Tipe *</label>
                    <select name="type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="PORT">PORT</option>
                        <option value="AIRPORT">AIRPORT</option>
                        <option value="HUB">HUB</option>
                        <option value="WAREHOUSE">WAREHOUSE</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Kota *</label>
                    <input type="text" id="loc-city" name="city" required placeholder="Busan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Negara *</label>
                    <input type="text" id="loc-country" name="country" required placeholder="Korea Selatan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Benua / Wilayah *</label>
                <select name="continent" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($continents as $continent)
                        <option value="{{ $continent }}">{{ $continent }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Latitude *</label>
                    <input type="number" step="0.000001" id="loc-lat" name="latitude" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Longitude *</label>
                    <input type="number" step="0.000001" id="loc-lon" name="longitude" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-sm font-semibold transition cursor-pointer">
                Simpan Lokasi Dunia
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Lokasi</th>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Benua / Wilayah</th>
                        <th class="px-4 py-3 text-left">Koordinat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($locations as $loc)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900">{{ $loc->name }}</p>
                                <p class="text-xs text-slate-500">{{ $loc->city }}, {{ $loc->country }} ({{ $loc->type }})</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs font-bold text-cyan-700">{{ $loc->code }}</td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-700">{{ $loc->continent }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-200">{{ $locations->links() }}</div>
    </div>
</div>

@push('scripts')
<script>
async function lookupCoordinates() {
    const q = document.getElementById('geocode-query').value.trim();
    const status = document.getElementById('geocode-status');
    if (!q) return;

    status.textContent = 'Mencari koordinat via OpenStreetMap Nominatim...';
    try {
        const res = await fetch(`{{ route('admin.locations.geocode') }}?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        if (data.available && data.results && data.results.length > 0) {
            const first = data.results[0];
            document.getElementById('loc-lat').value = first.latitude;
            document.getElementById('loc-lon').value = first.longitude;
            if (first.city) document.getElementById('loc-city').value = first.city;
            if (first.country) document.getElementById('loc-country').value = first.country;
            if (!document.getElementById('loc-name').value) document.getElementById('loc-name').value = q;
            status.textContent = `Ditemukan: ${first.display_name}`;
        } else {
            status.textContent = data.message || 'Lokasi tidak ditemukan (isi koordinat secara manual).';
        }
    } catch (err) {
        status.textContent = 'Layanan geocoding sedang offline atau timeout — isi koordinat manual.';
    }
}
</script>
@endpush
@endsection
