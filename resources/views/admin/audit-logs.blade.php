@extends('layouts.app')

@section('title', 'Log Audit — CargoTrace')
@section('page-title', 'Log Audit Keamanan & Operasional')
@section('page-subtitle', 'Catatan aktor, aksi, waktu, dan entitas yang berubah')

@section('content')
<form method="GET" action="{{ route('admin.audit-logs') }}" class="flex gap-3 max-w-md">
    <input type="text" name="action" value="{{ request('action') }}" placeholder="Filter aksi (mis. TRACKING, SHIPMENT)..." class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-semibold cursor-pointer">Filter</button>
</form>

<div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Waktu (UTC)</th>
                    <th class="px-4 py-3 text-left">Aktor</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                    <th class="px-4 py-3 text-left">Entitas</th>
                    <th class="px-4 py-3 text-left">Nilai Baru</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($logs as $log)
                    <tr>
                        <td class="px-4 py-3 font-mono text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-3">
                            <span class="font-semibold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</span>
                            <span class="block text-slate-400">{{ $log->user?->role ?? '-' }}</span>
                        </td>
                        <td class="px-4 py-3 font-mono font-bold text-cyan-700">{{ $log->action }}</td>
                        <td class="px-4 py-3 font-mono text-slate-600">{{ class_basename($log->entity_type) }} #{{ $log->entity_id ?? '-' }}</td>
                        <td class="px-4 py-3 font-mono text-slate-500 max-w-md truncate">{{ json_encode($log->new_values) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-slate-200">{{ $logs->links() }}</div>
</div>
@endsection
