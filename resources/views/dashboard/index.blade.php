@extends('layouts.app')

@section('title', 'Dashboard Administrasi Aset')

@section('content')
@php
    $notifications = $notifications ?? collect();
    $taxDueCount = $notifications->where('type', 'tax')->count();
    $plateDueCount = $notifications->where('type', 'plate')->count();
    $servicingCount = $vehicles->where('status', 'Servis')->count();
    $roda4 = $vehicles->where('category', 'Roda 4')->count();
    $roda2 = $vehicles->where('category', 'Roda 2')->count();
    $roda6 = $vehicles->where('category', 'Roda 6')->count();
@endphp

<x-page-head title="Dashboard Administrasi Aset" subtitle="Sistem Pemeliharaan & Pemantauan Jatuh Tempo Logistik Kendaraan Dinas Distrik Navigasi Tipe A Kelas I Palembang.">
    <span class="time-badge">● Log terakhir: {{ $logs->first()?->created_at?->format('H:i:s') ?? '-' }}</span>
</x-page-head>

<div class="grid grid-5" style="margin-bottom:24px">
    <a class="stat" href="{{ route('vehicles.index') }}">
        <div style="display:flex;justify-content:space-between;gap:10px"><span class="stat-label">Total Kendaraan</span><span class="stat-action">Kelola ↗</span></div>
        <div class="stat-value">{{ $stats['vehicles'] }}</div>
        <div class="stat-note">{{ $roda4 }} Mobil • {{ $roda2 }} Motor • {{ $roda6 }} Truk</div>
    </a>
    <a class="stat red" href="{{ route('tax-payments.index') }}">
        <div style="display:flex;justify-content:space-between;gap:10px"><span class="stat-label" style="color:#b91c1c">Pajak Jatuh Tempo</span><span class="stat-action">Bayar ↗</span></div>
        <div class="stat-value" style="color:{{ $taxDueCount > 0 ? '#b91c1c' : '#121212' }}">{{ $taxDueCount }}</div>
        <div class="stat-note">{{ $taxDueCount > 0 ? 'Perlu tindakan segera' : 'Seluruh pajak terbayar' }}</div>
    </a>
    <a class="stat amber" href="{{ route('plate-renewals.index') }}">
        <div style="display:flex;justify-content:space-between;gap:10px"><span class="stat-label" style="color:#92400e">Plat Jatuh Tempo</span><span class="stat-action">Urus ↗</span></div>
        <div class="stat-value" style="color:{{ $plateDueCount > 0 ? '#92400e' : '#121212' }}">{{ $plateDueCount }}</div>
        <div class="stat-note">H-60 masa berlaku TNKB</div>
    </a>
    <a class="stat gray" href="{{ route('services.index') }}">
        <div style="display:flex;justify-content:space-between;gap:10px"><span class="stat-label">Sedang Servis</span><span class="stat-action">Atur ↗</span></div>
        <div class="stat-value">{{ $servicingCount }}</div>
        <div class="stat-note">Perbaikan atau perawatan aktif</div>
    </a>
    <a class="stat" href="{{ route('reports.index') }}">
        <div style="display:flex;justify-content:space-between;gap:10px"><span class="stat-label">Pemeliharaan YTD</span><span class="stat-action">Detail ↗</span></div>
        <div class="stat-value" style="font-size:17px;font-weight:800">Rp{{ number_format($stats['serviceTotal'],0,',','.') }}</div>
        <div class="stat-note">Tahun {{ \App\Support\AssetNotifications::anchor()->format('Y') }} berjalan</div>
    </a>
</div>

<div class="split">
    <section class="card card-pad">
        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #121212">
            <h2 style="margin:0;font-size:17px">Peta Peringatan & Jatuh Tempo</h2>
            <span class="kicker" style="color:#b91c1c">{{ $alerts->count() }} Perhatian</span>
        </div>
        <div class="list">
            @forelse ($alerts as $notif)
                @php
                    $critical = $notif['severity'] === 'critical';
                    $warning = $notif['severity'] === 'warning';
                    $targetRoute = $notif['type'] === 'plate' ? 'plate-renewals.index' : ($notif['type'] === 'service' ? 'services.index' : 'tax-payments.index');
                @endphp
                <div class="alert {{ $critical ? 'critical' : ($warning ? 'warning' : 'info') }}">
                    <div class="alert-icon">{{ $critical ? '!) URGENT' : ($warning ? '* WARNING' : '# INFO') }}</div>
                    <div style="flex:1">
                        <div class="strong" style="">{{ $notif['vehicle_label'] }}</div>
                        <div class="small muted" style="margin-top:4px"><span class="tag {{ $notif['type'] === 'tax' ? 'red' : ($notif['type'] === 'plate' ? 'amber' : 'blue') }}">{{ $notif['type_label'] }}</span></div>
                        <div class="small" style="margin-top:6px;font-style:italic;color:#525252">{{ $notif['message'] }}</div>
                    </div>
                    <div style="text-align:right;display:flex;flex-direction:column;gap:6px;align-items:flex-end">
                        <span class="tag {{ $critical ? 'red' : ($warning ? 'amber' : 'blue') }}">{{ $notif['days'] < 0 ? 'Lewat '.abs($notif['days']).' hari' : ($notif['days'] === 0 ? 'HARI INI' : 'H-'.$notif['days']) }}</span>
                        <a class="btn btn-small" href="{{ route($targetRoute, ['q' => $notif['vehicle']->police_number]) }}">Proses →</a>
                    </div>
                </div>
            @empty
                <div class="alert info"><div class="alert-icon"># AMAN</div><div>Tidak ada peringatan jatuh tempo saat ini. Semua data pajak dan plat nomor kendaraan dinas berada dalam jangka aman.</div></div>
            @endforelse
        </div>
    </section>

    <section class="card card-pad">
        <div style="border-bottom:1px solid #121212;padding-bottom:10px;margin-bottom:16px">
            <h2 style="margin:0;font-size:15px;font-style:normal;font-weight:800;text-transform:uppercase;letter-spacing:.12em">Anggaran per Kategori</h2>
            <p class="small muted" style="margin:5px 0 0;font-style:italic">Realisasi dan pantauan pemeliharaan tahun berjalan.</p>
        </div>
        <div class="list">
            @foreach (['Roda 4' => $roda4, 'Roda 2' => $roda2, 'Roda 6' => $roda6] as $label => $count)
                @php $percent = max(5, min(100, $stats['vehicles'] > 0 ? round(($count / $stats['vehicles']) * 100) : 0)); @endphp
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
                        <strong style="font-style:italic">{{ $label }}</strong>
                        <span class="mono small">{{ $count }} Aset</span>
                    </div>
                    <div class="bar"><span style="width:{{ $percent }}%"></span></div>
                    <div class="xsmall muted mono" style="display:flex;justify-content:space-between;margin-top:5px"><span>{{ $percent }}% komposisi</span><span>Inventaris</span></div>
                </div>
            @endforeach
        </div>
        <div style="border-top:1px solid #e5e5e5;padding-top:16px;margin-top:18px;display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center">
            <div class="alert info" style="display:block;padding:10px"><strong class="mono">{{ $vehicles->where('status','Aktif')->count() }}</strong><div class="xsmall mono">AKTIF</div></div>
            <div class="alert info" style="display:block;padding:10px"><strong class="mono">{{ $vehicles->where('status','Servis')->count() }}</strong><div class="xsmall mono">SERVIS</div></div>
            <div class="alert critical" style="display:block;padding:10px"><strong class="mono">{{ $vehicles->where('status','Rusak / Grounded')->count() }}</strong><div class="xsmall mono">RUSAK</div></div>
        </div>
    </section>
</div>

<section class="card card-pad" style="margin-top:24px">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #121212">
        <h2 style="margin:0;font-size:13px;font-style:normal;font-weight:800;text-transform:uppercase;letter-spacing:.12em">Daftar Kendaraan Ringkas</h2>
        <a class="btn btn-small" href="{{ route('vehicles.index') }}">Kelola Semua</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Kendaraan</th><th>No Polisi</th><th>Pemegang</th><th>Status</th><th>Pajak</th><th>Plat</th></tr></thead>
            <tbody>
            @forelse ($vehicles as $vehicle)
                <tr>
                    <td class="mono">{{ $vehicle->asset_code }}</td>
                    <td><strong>{{ $vehicle->brand_model }}</strong><div class="small muted">{{ $vehicle->category }} | {{ $vehicle->year }}</div></td>
                    <td class="mono">{{ $vehicle->police_number }}</td>
                    <td>{{ $vehicle->holder?->name ?? '-' }}</td>
                    <td>@include('partials.status-tag', ['value' => $vehicle->status])</td>
                    <td>{{ $vehicle->tax_due_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $vehicle->plate_due_date?->format('d/m/Y') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty')</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card card-pad" style="margin-top:24px">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #121212">
        <h2 style="margin:0;font-size:13px;font-style:normal;font-weight:800;text-transform:uppercase;letter-spacing:.12em">Log Audit & Jejak Aktivitas Terbaru</h2>
        <a class="btn btn-small" href="{{ route('settings.index') }}">Lihat Detail →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Aktivitas</th><th>Rincian Perubahan Data</th><th>Otorisasi</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="mono small muted">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td><span class="tag">{{ $log->activity }}</span></td>
                    <td style="font-style:italic;color:#525252">{{ $log->details }}</td>
                    <td class="mono" style="text-align:right">{{ $log->user_name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4">@include('partials.empty')</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
