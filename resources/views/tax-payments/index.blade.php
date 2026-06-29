@extends('layouts.app')
@section('title', 'Pembayaran Pajak - Aset Kendaraan')
@section('content')
@php
$ico='<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>';
$plus='<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>';
$search='<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>';
$icoEdit='<svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>';
$trash='<svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>';
$showCreateModal = ! $edit && request()->query('open') === 'pay';
$prefillVehicleId = old('vehicle_id', request()->query('vehicle_id', ''));
@endphp
<div id="taxes-viewport" class="space-y" data-client-filter-scope>
    <div class="page-head clean">
        <div>
            <h1 class="title page-title">{!! $ico !!} Pembayaran Pajak Kendaraan Dinas</h1>
            <p class="subtitle">Pencatatan pembayaran STNK tahunan dan 5 tahunan, monitoring jatuh tempo H-60, serta arsip kuitansi digital.</p>
        </div>
        <div class="toolbar">
            @if($edit)
                <a class="btn" href="{{ route('tax-payments.index') }}">Batal Edit</a>
            @endif
            <button class="btn btn-dark" id="add-tax-btn" type="button" data-open-modal="#tax-form-modal">{!! $plus !!} Input Pajak Baru</button>
        </div>
    </div>

    <section class="alert warning" style="display:block;padding:18px">
        <div class="kicker" style="color:#92400e">Status Jatuh Tempo Administrasi Pajak (Hari Ini: {{ \App\Support\AssetNotifications::CURRENT_DATE_STR }})</div>
        <p class="small muted">Kartu hanya tampil untuk kendaraan yang memasuki masa jatuh tempo pajak sampai H-60. Setelah pembayaran lunas disimpan, kartu otomatis hilang dan baru muncul lagi ketika masuk periode H-60 berikutnya.</p>
        @if($alerts->count())
            <div class="grid grid-3" style="margin-top:14px;gap:14px">
                @foreach($alerts as $v)
                    @php $d = $v->tax_due_date ? \App\Support\AssetNotifications::daysUntil($v->tax_due_date) : null; @endphp
                    <div class="mini-card" style="padding:14px;border:1px solid #d9d9d9;background:#fff">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start">
                            <div>
                                <strong class="small">{{ $v->brand_model }}</strong>
                                <div class="mono xsmall muted">{{ $v->police_number }}</div>
                            </div>
                            <span class="tag {{ $d!==null && $d<0?'red':($d!==null && $d<=60?'amber':'green') }}">{{ $d===null?'-':($d<0?'Lewat '.abs($d).' Hari':'H-'.$d) }}</span>
                        </div>
                        <div style="margin-top:10px;display:grid;gap:5px">
                            <div><span class="xsmall muted">Jatuh Tempo Pajak</span><strong class="mono small" style="display:block">{{ $v->tax_due_date?->format('Y-m-d') ?? '-' }}</strong></div>
                            <div><span class="xsmall muted">Pemegang</span><strong class="small" style="display:block">{{ $v->holder?->name ?? '-' }}</strong></div>
                        </div>
                        <div class="card-actions" style="margin-top:12px">
                            <a class="btn btn-dark btn-small" href="{{ route('tax-payments.index', ['open' => 'pay', 'vehicle_id' => $v->id]) }}">Bayar Pajak</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty" style="margin-top:14px">Belum ada kendaraan yang masuk periode jatuh tempo pajak H-60.</div>
        @endif
    </section>

    <section class="filter-panel" style="max-width:430px">
        <div class="local-search">{!! $search !!}<input class="field" data-card-search placeholder="Cari No Polisi, Invoice Pajak, Tipe..."></div>
    </section>

    <section class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kendaraan Dinas</th>
                    <th>No. Invoice / Kuitansi</th>
                    <th>Periode</th>
                    <th>Biaya Pajak</th>
                    <th>Tanggal Pembayaran</th>
                    <th>Status</th>
                    <th>Arsip Kuitansi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($taxPayments as $payment)
                <tr data-card-item data-card-text="{{ $payment->vehicle?->brand_model }} {{ $payment->vehicle?->police_number }} {{ $payment->invoice_no }} {{ $payment->payment_type }} {{ $payment->vehicle?->holder?->name }} {{ $payment->vehicle?->holder?->position }} {{ $payment->vehicle?->holder?->unit }} {{ $payment->vehicle?->holder?->phone }} {{ $payment->vehicle?->holder?->email }}">
                    <td><strong>{{ $payment->vehicle?->brand_model ?? '-' }}</strong></td>
                    <td class="mono">{{ $payment->invoice_no ?? '-' }}</td>
                    <td>{{ $payment->payment_type }}</td>
                    <td class="mono">Rp{{ number_format($payment->amount,0,',','.') }}</td>
                    <td>{{ $payment->payment_date?->format('d/m/Y') }}</td>
                    <td>@include('partials.status-tag',['value'=>$payment->status])</td>
                    <td>
                        @if($payment->receipt_path)
                            <a class="file-pill" href="{{ asset($payment->receipt_path) }}" target="_blank">Buka File</a>
                        @else
                            <span class="small muted">Belum diunggah</span>
                        @endif
                    </td>
                    <td>
                        <div class="row-actions">
                            <a class="mini-action" href="{{ route('tax-payments.index', ['edit'=>$payment->id] + request()->except('page')) }}">{!! $icoEdit !!}</a>
                            <form method="POST" action="{{ route('tax-payments.destroy',$payment) }}" data-confirm="Hapus pembayaran pajak ini?">@csrf @method('DELETE')<button class="mini-action danger">{!! $trash !!}</button></form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty')</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <div class="pagination-wrap">{{ $taxPayments->links() }}</div>
</div>

<div class="modal-layer align-right {{ ($edit || $showCreateModal) ? '' : 'hidden' }}" id="tax-form-modal" data-click-away>
    <section class="modal drawer">
        <div class="modal-head">
            <div>
                <h3>{{ $edit ? 'Ubah Pembayaran Pajak' : 'Input Pembayaran Pajak Baru' }}</h3>
                <p>Pilih kendaraan, masukkan nominal, status, dan nomor kuitansi.</p>
            </div>
            <button class="close" type="button" data-close-modal>×</button>
        </div>
        <form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('tax-payments.update', $edit) : route('tax-payments.store') }}" class="modal-body">
            <div class="form-grid">
                @csrf @if($edit) @method('PUT') @endif
                <div class="form-row">
                    <label>Kendaraan</label>
                    <select class="field" name="vehicle_id" required>
                        <option value="">Pilih kendaraan</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected(old('vehicle_id', $edit->vehicle_id ?? $prefillVehicleId) == $vehicle->id)>{{ $vehicle->police_number }} - {{ $vehicle->brand_model }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row"><label>Tanggal Bayar</label><input class="field" type="date" name="payment_date" value="{{ old('payment_date', optional($edit?->payment_date)->format('Y-m-d') ?? \App\Support\AssetNotifications::anchor()->format('Y-m-d')) }}" required></div>
                <div class="form-row"><label>Nominal</label><input class="field" type="number" name="amount" value="{{ old('amount',$edit->amount ?? 0) }}" required></div>
                <div class="form-row"><label>Jenis Pembayaran</label><select class="field" name="payment_type"><option @selected(old('payment_type',$edit->payment_type ?? 'Tahunan')==='Tahunan')>Tahunan</option><option @selected(old('payment_type',$edit->payment_type ?? '')==='5 Tahunan')>5 Tahunan</option></select></div>
                <div class="form-row"><label>No Invoice / Kuitansi</label><input class="field" name="invoice_no" value="{{ old('invoice_no',$edit->invoice_no ?? '') }}"></div>
                <div class="form-row"><label>Status</label><select class="field" name="status"><option @selected(old('status',$edit->status ?? 'Lunas')==='Lunas')>Lunas</option><option @selected(old('status',$edit->status ?? '')==='Menunggu')>Menunggu</option><option @selected(old('status',$edit->status ?? '')==='Belum Lunas')>Belum Lunas</option></select></div>
                <div class="form-row" style="grid-column:1/-1"><label>Upload Bukti / Kuitansi Pajak</label><div class="upload-box"><input type="file" name="receipt_file" accept=".pdf,image/*"><span>Klik untuk unggah PDF/JPG/PNG/WebP maksimal 5 MB</span></div>@if($edit?->receipt_path)<p class="small muted">File saat ini: <a href="{{ asset($edit->receipt_path) }}" target="_blank">{{ $edit->receipt_path }}</a></p>@endif</div>
            </div>
        </form>
        <div class="modal-foot"><button class="btn" type="button" data-close-modal>Batal</button><button class="btn btn-dark" type="button" onclick="this.closest('.modal').querySelector('form').requestSubmit()">Simpan Pembayaran</button></div>
    </section>
</div>
@endsection
