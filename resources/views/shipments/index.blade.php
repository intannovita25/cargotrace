@extends('layouts.app')

@section('title', 'Daftar Pengiriman — CargoTrace')
@section('page-title', 'Daftar Pengiriman Global')
@section('page-subtitle', 'Cari, filter berdasarkan status, carrier, asal, tujuan, benua, rentang tanggal, & keterlambatan')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="text-sm text-slate-600">
            Menampilkan <span class="font-bold text-slate-900">{{ $shipments->total() }}</span> pengiriman
        </div>
        @if(auth()->user()->canManageOperations())
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-sm font-semibold transition shadow-sm">
                <span>+ Buat Pengiriman Baru</span>
            </a>
        @endif
    </div>

    <!-- Bar Pencarian & Filter -->
    <form method="GET" action="{{ route('shipments.index') }}" class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nomor Resi / Referensi / Kargo..." class="lg:col-span-2 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-cyan-500 focus:outline-none">

        <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-cyan-500 focus:outline-none">
            <option value="">Semua Status</option>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', $status) }}</option>
            @endforeach
        </select>

        <select name="carrier_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-cyan-500 focus:outline-none">
            <option value="">Semua Carrier</option>
            @foreach($carriers as $carrier)
                <option value="{{ $carrier->id }}" @selected((string) request('carrier_id') === (string) $carrier->id)>{{ $carrier->name }}</option>
            @endforeach
        </select>

        <select name="origin_location_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-cyan-500 focus:outline-none">
            <option value="">Semua Asal (Origin)</option>
            @foreach($locations as $loc)
                <option value="{{ $loc->id }}" @selected((string) request('origin_location_id') === (string) $loc->id)>{{ $loc->city }} ({{ $loc->code }})</option>
            @endforeach
        </select>

        <select name="destination_location_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-cyan-500 focus:outline-none">
            <option value="">Semua Tujuan (Destination)</option>
            @foreach($locations as $loc)
                <option value="{{ $loc->id }}" @selected((string) request('destination_location_id') === (string) $loc->id)>{{ $loc->city }} ({{ $loc->code }})</option>
            @endforeach
        </select>

        <select name="continent" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-cyan-500 focus:outline-none">
            <option value="">Semua Benua</option>
            @foreach($continents as $continent)
                <option value="{{ $continent }}" @selected(request('continent') === $continent)>{{ $continent }}</option>
            @endforeach
        </select>

        <select name="is_delayed" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-cyan-500 focus:outline-none">
            <option value="">Semua Ketepatan</option>
            <option value="1" @selected(request('is_delayed') === '1')>Terlambat Saja</option>
            <option value="0" @selected(request('is_delayed') === '0')>Tepat Waktu</option>
        </select>

        <div class="lg:col-span-2 flex items-center gap-2">
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <span class="text-slate-400 text-xs">s/d</span>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
        </div>

        <div class="flex items-center gap-2">
            <select name="sort_by" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                <option value="created_at" @selected(request('sort_by', 'created_at') === 'created_at')>Urut: Terbaru</option>
                <option value="expected_arrival_at" @selected(request('sort_by') === 'expected_arrival_at')>Urut: Target Tiba</option>
                <option value="delay_minutes" @selected(request('sort_by') === 'delay_minutes')>Urut: Durasi Telat</option>
            </select>
            <select name="sort_dir" class="rounded-xl border border-slate-300 px-2 py-2 text-xs bg-white">
                <option value="desc" @selected(request('sort_dir', 'desc') === 'desc')>Turun</option>
                <option value="asc" @selected(request('sort_dir') === 'asc')>Naik</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold transition cursor-pointer">Terapkan Filter</button>
            <a href="{{ route('shipments.index') }}" class="py-2 px-3 rounded-xl border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <!-- Tabel Pengiriman -->
    <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5 text-left">Nomor Pengiriman</th>
                        <th class="px-5 py-3.5 text-left">Rute Global</th>
                        <th class="px-5 py-3.5 text-left">Carrier</th>
                        <th class="px-5 py-3.5 text-left">Status</th>
                        <th class="px-5 py-3.5 text-left">ETA / Keterlambatan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4">
                                <a href="{{ route('shipments.show', $shipment) }}" class="font-mono font-bold text-cyan-700 hover:underline">{{ $shipment->shipment_number }}</a>
                                <p class="text-xs text-slate-500">{{ $shipment->cargo_type }}</p>
                                @if(auth()->user()->canManageOperations())
                                    <p class="text-[11px] text-slate-400">Pelanggan: {{ $shipment->customer->name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $shipment->origin->city }} ({{ $shipment->origin->code }}) &rarr; {{ $shipment->destination->city }} ({{ $shipment->destination->code }})</p>
                                <p class="text-xs text-slate-500">{{ $shipment->origin->continent }} &rarr; {{ $shipment->destination->continent }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="font-medium text-slate-800">{{ $shipment->carrier->name }}</span>
                                <span class="block text-xs text-slate-400">{{ $shipment->carrier->transport_mode }}</span>
                            </td>
                            <td class="px-5 py-4 space-y-1">
                                <x-status-badge :value="$shipment->current_status" />
                                @if($shipment->open_exceptions_count > 0)
                                    <span class="block text-[11px] font-bold text-rose-600">{{ $shipment->open_exceptions_count }} Gangguan Aktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-xs font-mono text-slate-700">ETA: {{ $shipment->estimated_arrival_at?->format('d M Y H:i') ?? 'Menunggu' }}</p>
                                @if($shipment->is_delayed)
                                    <x-status-badge :value="$shipment->delay_severity" />
                                    <span class="text-xs font-semibold text-rose-600 ml-1">+{{ round($shipment->delay_minutes / 60, 1) }} jam</span>
                                @else
                                    <span class="text-xs font-semibold text-emerald-600">Tepat Waktu</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('shipments.show', $shipment) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-cyan-600 text-white text-xs font-semibold transition">
                                    Lacak &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-slate-500">Tidak ada pengiriman yang cocok dengan filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
            {{ $shipments->links() }}
        </div>
    </div>
@endsection
