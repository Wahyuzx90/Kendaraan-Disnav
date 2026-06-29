@extends('layouts.app')
@section('title', 'Laporan - Aset Kendaraan')
@section('content')
@php
$chart='<svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 16l3-3 3 2 5-7"/></svg>';
$download='<svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>';
$print='<svg viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>';
$yearLabel = match($yearFilter) { 'current' => 'Tahun Berjalan ('.$anchorYear.')', '2025' => 'Tahun Lama (2025)', '2024' => 'Tahun Lama (2024)', default => 'Semua Tahun' };
@endphp
<div id="reports-viewport" class="space-y">
    <div class="page-head clean">
        <div>
            <h1 class="title page-title">{!! $chart !!} Rekapitulasi Biaya &amp; Laporan Pemeliharaan</h1>
            <p class="subtitle">Pelaporan komparatif anggaran dinas per kendaraan, akumulasi pengeluaran pajak SAMSAT, pergantian TNKB, serta perawatan suku cadang.</p>
        </div>
        <div class="toolbar">
            <a class="btn" href="{{ route('reports.index', array_merge(request()->query(), ['export' => 1])) }}">{!! $download !!} Export Excel (CSV)</a>
            <button class="btn btn-dark" onclick="window.print()">{!! $print !!} Cetak Laporan</button>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="filter-panel report-filter-panel">
        <div class="filter-row">
            <div class="filter-controls">
                <label class="filter-control"><span>Tahun Anggaran:</span><select name="year" class="studio-select year-select" onchange="this.form.submit()"><option value="all" @selected($yearFilter === 'all')>Semua Tahun</option><option value="current" @selected($yearFilter === 'current')>Tahun Berjalan ({{ $anchorYear }})</option><option value="2025" @selected($yearFilter === '2025')>Tahun Lama (2025)</option><option value="2024" @selected($yearFilter === '2024')>Tahun Lama (2024)</option></select></label>
                <label class="filter-control"><span>Saring Kategori:</span><select name="category" class="studio-select category-select" onchange="this.form.submit()"><option value="Semua" @selected($categoryFilter === 'Semua')>Semua Kategori</option><option value="Roda 2" @selected($categoryFilter === 'Roda 2')>Roda 2 (Motor)</option><option value="Roda 4" @selected($categoryFilter === 'Roda 4')>Roda 4 (Mobil/D-Cab)</option><option value="Roda 6" @selected($categoryFilter === 'Roda 6')>Roda 6 (Truk/Bus)</option></select></label>
            </div>
            <div class="tag blue">Total Terpilih: {{ $summary['vehicles'] }} Unit</div>
        </div>
    </form>

    <div class="grid grid-4 report-summary-grid">
        <div class="stat"><div class="stat-label">Akumulasi Pajak @if($selectedYear) ({{ $selectedYear }}) @endif</div><div class="stat-value money">Rp {{ number_format($summary['taxTotal'],0,',','.') }}</div></div>
        <div class="stat amber"><div class="stat-label">Akumulasi TNKB / Plat</div><div class="stat-value money">Rp {{ number_format($summary['plateTotal'],0,',','.') }}</div></div>
        <div class="stat gray"><div class="stat-label">Akumulasi Servis</div><div class="stat-value money">Rp {{ number_format($summary['serviceTotal'],0,',','.') }}</div></div>
        <div class="stat"><div class="stat-label">Rekap Grand Total Biaya</div><div class="stat-value money">Rp {{ number_format($summary['grandTotal'],0,',','.') }}</div><div class="stat-note">{{ $yearLabel }}</div></div>
    </div>

    <section class="table-wrap">
        <table class="report-table">
            <thead><tr><th>Kode Aset</th><th>Nama Kendaraan</th><th>No. Registrasi Polisi</th><th>Kategori</th><th>Total Pajak (IDR)</th><th>Total Plat (IDR)</th><th>Total Servis (IDR)</th><th>Jumlah Total Aset</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="mono strong">{{ $row['vehicle']->asset_code }}</td>
                    <td>{{ $row['vehicle']->brand_model }}</td>
                    <td class="mono">{{ $row['vehicle']->police_number }}</td>
                    <td>{{ $row['vehicle']->category }}</td>
                    <td>Rp {{ number_format($row['taxTotal'],0,',','.') }}</td>
                    <td>Rp {{ number_format($row['plateTotal'],0,',','.') }}</td>
                    <td>Rp {{ number_format($row['serviceTotal'],0,',','.') }}</td>
                    <td class="strong">Rp {{ number_format($row['grandTotal'],0,',','.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty')</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    <section class="card card-pad report-print">
        <div class="kicker">Validasi Cetak</div>
        <p class="muted">Distrik Navigasi Tipe A Kelas I Palembang • {{ \App\Support\AssetNotifications::CURRENT_DATE_STR }} UTC • {{ $yearLabel }}</p>
    </section>
</div>
@endsection
