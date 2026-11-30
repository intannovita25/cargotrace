@extends('layouts.app')

@section('title', 'Dashboard Global — CargoTrace')
@section('page-title', 'Pusat Kendali Pengiriman Global')
@section('page-subtitle', 'Metrik operasional langsung dari database, rute antarbenua, keterlambatan, dan gangguan')

@section('content')
    <!-- Kartu KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pengiriman</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $totalShipments }}</p>
            <p class="text-xs text-slate-400 mt-1">Data aktual database</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-cyan-600">Dalam Perjalanan</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $inTransit }}</p>
            <p class="text-xs text-slate-400 mt-1">Koridor aktif dunia</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Terkirim</p>
            <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $delivered }}</p>
            <p class="text-xs text-emerald-600 font-semibold mt-1">{{ $onTimeRate }}% Tepat Waktu</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Terlambat</p>
            <p class="text-3xl font-extrabold text-amber-600 mt-2">{{ $delayed }}</p>
            <p class="text-xs text-slate-400 mt-1">Rasio telat {{ $delayRate }}% (&gt; {{ $thresholdHours }} jam)</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-rose-600">Exception Terbuka</p>
            <p class="text-3xl font-extrabold text-rose-600 mt-2">{{ $openExceptions }}</p>
            <p class="text-xs text-slate-400 mt-1">Rasio gangguan {{ $exceptionRate }}%</p>
        </div>
    </div>

    <!-- Peta Dunia Interaktif -->
    <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Peta Koridor Pengiriman Seluruh Dunia</h2>
                <p class="text-xs text-slate-500">Klik penanda lokasi untuk melihat detail nomor resi, rute asal/tujuan, dan status terkini.</p>
            </div>
            <div class="flex items-center gap-4 text-xs font-semibold">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Tepat Waktu</span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Terlambat</span>
            </div>
        </div>
        <div id="dashboard-world-map" class="w-full h-96 rounded-xl border border-slate-200 overflow-hidden"></div>
    </div>

    <!-- Grafik Chart.js -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4">Pengiriman Berdasarkan Status</h3>
            <div class="h-64 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4">Pengiriman Berdasarkan Carrier</h3>
            <div class="h-64">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-4">Tujuan Pengiriman per Benua</h3>
            <div class="h-64">
                <canvas id="continentChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Exception Terbaru & Daftar Pengiriman Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Peringatan Gangguan (Exception) Terbaru</h3>
                <a href="{{ route('shipments.index', ['is_delayed' => 1]) }}" class="text-xs font-semibold text-cyan-700 hover:underline">Lihat yang Terlambat &rarr;</a>
            </div>
            @forelse($recentExceptions as $ex)
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="font-mono text-xs font-bold text-cyan-700 hover:underline">{{ $ex->shipment->shipment_number }}</a>
                            <x-status-badge :value="$ex->severity" />
                            <x-status-badge :value="$ex->status" />
                        </div>
                        <p class="text-sm font-semibold text-slate-900 mt-1">{{ $ex->title }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $ex->description }}</p>
                    </div>
                    <span class="text-[11px] font-mono text-slate-400 whitespace-nowrap">{{ $ex->detected_at->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-4 text-center">Belum ada exception yang tercatat.</p>
            @endforelse
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Pengiriman Global Terbaru</h3>
                <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-cyan-700 hover:underline">Semua Pengiriman &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($mapShipments->take(5) as $s)
                    <a href="{{ route('shipments.show', $s) }}" class="py-3 flex items-center justify-between gap-3 hover:bg-slate-50 px-2 rounded-lg transition">
                        <div>
                            <p class="font-mono text-xs font-bold text-slate-900">{{ $s->shipment_number }}</p>
                            <p class="text-xs text-slate-500">{{ $s->origin->code }} ({{ $s->origin->country }}) &rarr; {{ $s->destination->code }} ({{ $s->destination->country }})</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($s->is_delayed)
                                <span class="text-[11px] font-bold text-rose-600">+{{ round($s->delay_minutes / 60, 1) }} jam</span>
                            @endif
                            <x-status-badge :value="$s->current_status" />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const shipments = @json($mapShipments);
    const map = L.map('dashboard-world-map', { worldCopyJump: true }).setView([18, 12], 2);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    shipments.forEach(s => {
        if (!s.origin || !s.destination) return;
        const curr = s.current_location || s.origin;
        const color = s.is_delayed ? '#e11d48' : '#10b981';

        L.polyline(
            [
                [s.origin.latitude, s.origin.longitude],
                [curr.latitude, curr.longitude],
                [s.destination.latitude, s.destination.longitude]
            ],
            { color: color, weight: 2, opacity: 0.6, dashArray: '5, 5' }
        ).addTo(map);

        L.circleMarker([curr.latitude, curr.longitude], {
            radius: 7,
            fillColor: color,
            color: '#ffffff',
            weight: 2,
            fillOpacity: 0.95
        }).addTo(map).bindPopup(
            `<div class="text-xs space-y-1">
                <strong class="font-mono">${s.shipment_number}</strong><br>
                <span>${s.origin.city} &rarr; ${s.destination.city}</span><br>
                <span>Status: <b>${s.current_status}</b></span><br>
                <a href="/shipments/${s.id}" style="color:#0284c7;font-weight:600;">Lihat Detail &rarr;</a>
            </div>`
        );
    });

        // ===== Pengaturan umum grafik =====
    const fontFamily = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.family = fontFamily;
    Chart.defaults.color = '#64748b';

    const tooltipStyle = {
        backgroundColor: '#0f172a',
        padding: 10,
        cornerRadius: 8,
        titleFont: { weight: '600' },
        displayColors: true,
        boxPadding: 4
    };

    // Angka di ujung batang
    const valueLabels = {
        id: 'valueLabels',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            const horizontal = chart.options.indexAxis === 'y';
            ctx.save();
            ctx.fillStyle = '#334155';
            ctx.font = '600 12px ' + fontFamily;
            chart.getDatasetMeta(0).data.forEach((bar, i) => {
                const v = chart.data.datasets[0].data[i];
                if (horizontal) {
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(v, bar.x + 8, bar.y);
                } else {
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(v, bar.x, bar.y - 6);
                }
            });
            ctx.restore();
        }
    };

    // Gradasi warna batang (kiri ke kanan)
    const barGradient = (from, to) => (context) => {
        const { chart } = context;
        const { ctx, chartArea } = chart;
        if (!chartArea) return to;
        const g = ctx.createLinearGradient(chartArea.left, 0, chartArea.right, 0);
        g.addColorStop(0, from);
        g.addColorStop(1, to);
        return g;
    };

    // ===== 1. Status pengiriman (donat dengan total di tengah) =====
    const statusColors = {
        CREATED: '#94a3b8', BOOKED: '#0ea5e9', PICKED_UP: '#6366f1',
        IN_TRANSIT: '#8b5cf6', CUSTOMS: '#f59e0b', OUT_FOR_DELIVERY: '#14b8a6',
        DELIVERED: '#10b981', CANCELLED: '#ef4444'
    };

    const centerText = {
        id: 'centerText',
        afterDraw(chart) {
            const { ctx, chartArea: { left, right, top, bottom } } = chart;
            const total = chart.data.datasets[0].data.reduce((a, b) => a + Number(b), 0);
            const x = (left + right) / 2;
            const y = (top + bottom) / 2;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#0f172a';
            ctx.font = '700 30px ' + fontFamily;
            ctx.fillText(total, x, y - 8);
            ctx.fillStyle = '#64748b';
            ctx.font = '500 12px ' + fontFamily;
            ctx.fillText('Pengiriman', x, y + 16);
            ctx.restore();
        }
    };

    const statusData = @json($statusCounts);
    const statusLabels = Object.keys(statusData);
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: Object.values(statusData),
                backgroundColor: statusLabels.map(s => statusColors[s] || '#cbd5e1'),
                borderColor: '#ffffff',
                borderWidth: 3,
                borderRadius: 6,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            animation: { duration: 900, easing: 'easeOutQuart' },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 14, font: { size: 11 } }
                },
                tooltip: tooltipStyle
            }
        },
        plugins: [centerText]
    });

    // ===== 2. Pengiriman per carrier (batang horizontal) =====
    const carrierData = @json($carrierCounts);
    new Chart(document.getElementById('carrierChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(carrierData),
            datasets: [{
                label: 'Jumlah Pengiriman',
                data: Object.values(carrierData),
                backgroundColor: barGradient('#38bdf8', '#2563eb'),
                borderRadius: 8,
                borderSkipped: false,
                maxBarThickness: 26
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 900, easing: 'easeOutQuart' },
            plugins: { legend: { display: false }, tooltip: tooltipStyle },
            scales: {
                x: { beginAtZero: true, grace: '12%', ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                y: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 12 } } }
            }
        },
        plugins: [valueLabels]
    });

    // ===== 3. Tujuan per benua (batang horizontal) =====
    const continentData = @json($continentCounts);
    new Chart(document.getElementById('continentChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(continentData),
            datasets: [{
                label: 'Tujuan Pengiriman',
                data: Object.values(continentData),
                backgroundColor: barGradient('#2dd4bf', '#0f766e'),
                borderRadius: 8,
                borderSkipped: false,
                maxBarThickness: 26
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 900, easing: 'easeOutQuart' },
            plugins: { legend: { display: false }, tooltip: tooltipStyle },
            scales: {
                x: { beginAtZero: true, grace: '12%', ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                y: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 12 } } }
            }
        },
        plugins: [valueLabels]
    });
});
</script>
@endpush
