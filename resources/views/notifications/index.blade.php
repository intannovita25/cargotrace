@extends('layouts.app')

@section('title', 'Notifikasi — CargoTrace')
@section('page-title', 'Notifikasi Sistem & Pengiriman')
@section('page-subtitle', 'Pembaruan status, peringatan keterlambatan, dan laporan gangguan')

@section('content')
<div class="flex justify-end">
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-xs font-semibold transition cursor-pointer">
            Tandai Semua Sudah Dibaca
        </button>
    </form>
</div>

<div class="space-y-3">
    @forelse($notifications as $notif)
        <div class="rounded-2xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $notif->read_at ? 'bg-white border-slate-200' : 'bg-cyan-50/60 border-cyan-300' }}">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <x-status-badge :value="$notif->type" />
                    <span class="text-xs font-mono text-slate-400">{{ $notif->created_at->diffForHumans() }}</span>
                    @if(! $notif->read_at)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-600 text-white">BARU</span>
                    @endif
                </div>
                <p class="text-sm font-bold text-slate-900">{{ $notif->title }}</p>
                <p class="text-xs text-slate-600">{{ $notif->message }}</p>
                @if($notif->shipment)
                    <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="inline-block text-xs font-semibold text-cyan-700 hover:underline mt-1">
                        Buka {{ $notif->shipment->shipment_number }} &rarr;
                    </a>
                @endif
            </div>
            @if(! $notif->read_at)
                <form method="POST" action="{{ route('notifications.read', $notif) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Tandai Dibaca
                    </button>
                </form>
            @endif
        </div>
    @empty
        <div class="rounded-2xl bg-white border border-slate-200 p-10 text-center text-sm text-slate-500">
            Belum ada notifikasi.
        </div>
    @endforelse
</div>

<div>{{ $notifications->links() }}</div>
@endsection
