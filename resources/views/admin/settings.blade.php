@extends('layouts.app')

@section('title', 'Aturan Keterlambatan — CargoTrace')
@section('page-title', 'Konfigurasi Aturan ETA & Keterlambatan')
@section('page-subtitle', 'Atur batas toleransi keterlambatan (jam) dan tingkat keparahan secara deterministik')

@section('content')
<div class="max-w-2xl rounded-2xl bg-white border border-slate-200 p-6 shadow-sm space-y-5">
    <div>
        <h2 class="text-base font-bold text-slate-900">Batas Toleransi Keterlambatan (Delay Threshold)</h2>
        <p class="text-xs text-slate-500 mt-1">
            Setiap pengiriman yang waktu perkiraan tiba (ETA) atau aktual tibanya melebihi target jadwal ditambah batas toleransi ini akan otomatis ditandai sebagai <strong>Terlambat (Delayed)</strong>.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Batas Toleransi (Jam)</label>
            <input type="number" step="0.5" min="0" max="168" name="delay_threshold_hours" value="{{ old('delay_threshold_hours', $delayThresholdHours) }}" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-mono">
            <p class="text-xs text-slate-400 mt-1">Contoh: 0 (ketat sesuai jadwal), 12 (toleransi 12 jam), 18, atau 24 jam.</p>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600 space-y-1">
            <p class="font-bold text-slate-800">Tingkat Keparahan Keterlambatan (dari <code>config/cargotrace.php</code>):</p>
            <p>&bull; <strong>LOW</strong>: melebihi batas hingga {{ config('cargotrace.severity_bands.low_max_hours') }} jam</p>
            <p>&bull; <strong>MEDIUM</strong>: &gt; {{ config('cargotrace.severity_bands.low_max_hours') }} jam hingga {{ config('cargotrace.severity_bands.medium_max_hours') }} jam</p>
            <p>&bull; <strong>HIGH</strong>: &gt; {{ config('cargotrace.severity_bands.medium_max_hours') }} jam</p>
        </div>

        <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-sm font-semibold transition cursor-pointer">
            Simpan Aturan &amp; Hitung Ulang Semua Pengiriman
        </button>
    </form>
</div>
@endsection
