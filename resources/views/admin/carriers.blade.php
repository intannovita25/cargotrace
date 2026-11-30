@extends('layouts.app')

@section('title', 'Carrier Global — CargoTrace')
@section('page-title', 'Manajemen Carrier Global')
@section('page-subtitle', 'Kelola mitra ekspedisi laut, udara, darat, dan multimoda')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm h-fit space-y-4">
        <h2 class="text-sm font-bold text-slate-900">Tambah Carrier Baru</h2>
        <form method="POST" action="{{ route('admin.carriers.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Carrier *</label>
                <input type="text" name="name" required placeholder="mis. Hapag-Lloyd" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Kode *</label>
                    <input type="text" name="code" required placeholder="HLCU" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Moda *</label>
                    <select name="transport_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="SEA">SEA (Laut)</option>
                        <option value="AIR">AIR (Udara)</option>
                        <option value="LAND">LAND (Darat)</option>
                        <option value="MULTIMODAL">MULTIMODAL</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Negara Asal *</label>
                <input type="text" name="country" required placeholder="Indonesia" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Email Operasional</label>
                <input type="email" name="contact_email" placeholder="ops@carrier.com" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-sm font-semibold transition cursor-pointer">
                Simpan Carrier
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3 text-left">Carrier</th>
                    <th class="px-5 py-3 text-left">Kode</th>
                    <th class="px-5 py-3 text-left">Moda</th>
                    <th class="px-5 py-3 text-left">Negara</th>
                    <th class="px-5 py-3 text-right">Pengiriman</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($carriers as $carrier)
                    <tr>
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $carrier->name }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-cyan-700">{{ $carrier->code }}</td>
                        <td class="px-5 py-3.5"><x-status-badge :value="$carrier->transport_mode" /></td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $carrier->country }}</td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold">{{ $carrier->shipments_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-5 py-3 border-t border-slate-200">{{ $carriers->links() }}</div>
    </div>
</div>
@endsection
