@extends('layouts.app')

@section('title', 'Buat Pengiriman Baru — CargoTrace')
@section('page-title', 'Buat Pengiriman Global Baru')
@section('page-subtitle', 'Daftarkan pengiriman antarnegara beserta daftar barang (manifest)')

@section('content')
<form method="POST" action="{{ route('shipments.store') }}" class="space-y-6">
    @csrf
    <div class="rounded-2xl bg-white border border-slate-200 p-6 shadow-sm space-y-5">
        <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Rute &amp; Pihak Terkait</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Pelanggan (Customer) *</label>
                <select name="customer_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Pilih Pelanggan</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} ({{ $customer->company ?? $customer->email }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Carrier Global *</label>
                <select name="carrier_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Pilih Carrier</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->name }} ({{ $carrier->transport_mode }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nomor Referensi / PO</label>
                <input type="text" name="reference_number" value="{{ old('reference_number') }}" placeholder="mis. PO-GLOBAL-2026" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Lokasi Asal (Origin) *</label>
                <select name="origin_location_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Pilih Pelabuhan/Hub Asal</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_location_id') == $loc->id)>[{{ $loc->continent }}] {{ $loc->city }} — {{ $loc->name }} ({{ $loc->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Lokasi Tujuan (Destination) *</label>
                <select name="destination_location_id" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Pilih Pelabuhan/Hub Tujuan</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id)>[{{ $loc->continent }}] {{ $loc->city }} — {{ $loc->name }} ({{ $loc->code }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Jenis Kargo *</label>
                                @php
                    $cargoTypes = [
                        'Kargo Umum (General Cargo)',
                        'Elektronik',
                        'Peralatan Medis',
                        'Farmasi / Obat-obatan',
                        'Makanan & Minuman',
                        'Produk Pertanian',
                        'Pakaian & Tekstil',
                        'Furnitur',
                        'Suku Cadang Otomotif',
                        'Mesin & Peralatan Industri',
                        'Bahan Kimia',
                        'Barang Berbahaya (Dangerous Goods)',
                        'Kargo Berpendingin (Cold Chain)',
                        'Kargo Curah (Bulk)',
                        'Lainnya',
                    ];
                @endphp
                <select name="cargo_type" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                    <option value="">Pilih Jenis Kargo</option>
                    @foreach($cargoTypes as $type)
                        <option value="{{ $type }}" @selected(old('cargo_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Total Berat (kg)</label>
                <input type="number" step="0.01" name="total_weight_kg" value="{{ old('total_weight_kg', 1500) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Total Volume (CBM)</label>
                <input type="number" step="0.01" name="total_volume_cbm" value="{{ old('total_volume_cbm', 12.5) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Jadwal Berangkat (Expected) *</label>
                <input type="datetime-local" name="expected_departure_at" value="{{ old('expected_departure_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Target Tiba (Expected Arrival) *</label>
                <input type="datetime-local" name="expected_arrival_at" value="{{ old('expected_arrival_at', now()->addDays(10)->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Perkiraan Tiba Awal (ETA)</label>
                <input type="datetime-local" name="estimated_arrival_at" value="{{ old('estimated_arrival_at', now()->addDays(10)->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Catatan Pengiriman</label>
            <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('description') }}</textarea>
        </div>
    </div>

    <!-- Detail Barang -->
    <div class="rounded-2xl bg-white border border-slate-200 p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Detail Barang (Opsional)</h2>
            <button type="button" onclick="addCargoItem()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">+ Tambah Barang</button>
        </div>
        <div id="items-container" class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <input type="text" name="items[0][sku]" placeholder="SKU" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                <input type="text" name="items[0][name]" placeholder="Nama Barang" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                <input type="number" name="items[0][quantity]" value="1" min="1" placeholder="Jumlah" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                <input type="number" step="0.01" name="items[0][weight_kg]" placeholder="Berat (kg)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
        <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-sm font-semibold transition cursor-pointer">Simpan Pengiriman</button>
    </div>
</form>

@push('scripts')
<script>
let itemIndex = 1;
function addCargoItem() {
    const container = document.getElementById('items-container');
    const row = document.createElement('div');
    row.className = 'grid grid-cols-1 md:grid-cols-5 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200';
    row.innerHTML = `
        <input type="text" name="items[${itemIndex}][sku]" placeholder="SKU" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
        <input type="text" name="items[${itemIndex}][name]" placeholder="Nama Barang" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
        <input type="number" name="items[${itemIndex}][quantity]" value="1" min="1" placeholder="Jumlah" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
        <input type="number" step="0.01" name="items[${itemIndex}][weight_kg]" placeholder="Berat (kg)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
    `;
    container.appendChild(row);
    itemIndex++;
}
</script>
@endpush
@endsection
