@extends('layouts.app')
@section('title', 'Pergantian Plat - Aset Kendaraan')
@section('content')
@php
$ico='<svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 16h5v5"/><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 8h-5V3"/></svg>';
$plus='<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>';
$search='<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>';
$icoEdit='<svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>';
$trash='<svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>';
$showCreateModal = ! $edit && request()->query('open') === 'renew';
$prefillVehicleId = old('vehicle_id', request()->query('vehicle_id', ''));
@endphp
<div id="plates-viewport" class="space-y" data-client-filter-scope>
    <div class="page-head clean">
        <div>
            <h1 class="title page-title">{!! $ico !!} Pergantian Plat / TNKB Kendaraan</h1>
            <p class="subtitle">Kelola perpanjangan TNKB lima tahunan, invoice, biaya administrasi, serta dokumen pendukung dengan kartu aksi H-60.</p>
        </div>
        <div class="toolbar">
            @if($edit)
                <a class="btn" href="{{ route('plate-renewals.index') }}">Batal Edit</a>
            @endif
            <button class="btn btn-dark" id="add-plate-btn" type="button" data-open-modal="#plate-form-modal">{!! $plus !!} Input Pergantian</button>
        </div>
    </div>

    <section class="alert warning" style="display:block;padding:18px">
        <div class="kicker" style="color:#92400e">Status Jatuh Tempo Pergantian Plat / TNKB (Hari Ini: {{ \App\Support\AssetNotifications::CURRENT_DATE_STR }})</div>
        <p class="small muted">Kartu hanya tampil untuk kendaraan yang memasuki masa pergantian plat sampai H-60. Setelah pergantian plat disimpan, kartu otomatis hilang dan akan muncul lagi saat memasuki H-60 berikutnya.</p>
        @if($alerts->count())
            <div class="grid grid-3" style="margin-top:14px;gap:14px">
                @foreach($alerts as $v)
                    @php $d = $v->plate_due_date ? \App\Support\AssetNotifications::daysUntil($v->plate_due_date) : null; @endphp
                    <div class="mini-card" style="padding:14px;border:1px solid #d9d9d9;background:#fff">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start">
                            <div>
                                <strong class="small">{{ $v->brand_model }}</strong>
                                <div class="mono xsmall muted">{{ $v->police_number }}</div>
                            </div>
                            <span class="tag {{ $d!==null && $d<0?'red':($d!==null && $d<=60?'amber':'green') }}">{{ $d===null?'-':($d<0?'Lewat '.abs($d).' Hari':'H-'.$d) }}</span>
                        </div>
                        <div style="margin-top:10px;display:grid;gap:5px">
                            <div><span class="xsmall muted">Jatuh Tempo Plat</span><strong class="mono small" style="display:block">{{ $v->plate_due_date?->format('Y-m-d') ?? '-' }}</strong></div>
                            <div><span class="xsmall muted">Pemegang</span><strong class="small" style="display:block">{{ $v->holder?->name ?? '-' }}</strong></div>
                        </div>
                        <div class="card-actions" style="margin-top:12px">
                            <a class="btn btn-dark btn-small" href="{{ route('plate-renewals.index', ['open' => 'renew', 'vehicle_id' => $v->id]) }}">Bayar / Ganti Plat</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty" style="margin-top:14px">Belum ada kendaraan yang masuk periode jatuh tempo pergantian plat H-60.</div>
        @endif
    </section>

    <section class="filter-panel" style="max-width:430px"><div class="local-search">{!! $search !!}<input class="field" data-card-search placeholder="Cari kendaraan, invoice, atau tanggal..."></div></section>
    <section class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Kendaraan</th><th>Invoice</th><th>Berlaku Sampai</th><th>Biaya</th><th>Dokumen TNKB</th><th>Aksi</th></tr></thead><tbody>
        @forelse($plateRenewals as $renewal)
            <tr data-card-item data-card-text="{{ $renewal->vehicle?->brand_model }} {{ $renewal->vehicle?->police_number }} {{ $renewal->invoice_no }} {{ $renewal->vehicle?->holder?->name }}">
                <td>{{ $renewal->renewal_date?->format('d/m/Y') }}</td>
                <td><strong>{{ $renewal->vehicle?->police_number ?? '-' }}</strong><div class="small muted">{{ $renewal->vehicle?->brand_model }}</div></td>
                <td class="mono">{{ $renewal->invoice_no ?? '-' }}</td>
                <td>{{ $renewal->new_plate_due_date?->format('d/m/Y') }}</td>
                <td class="mono">Rp{{ number_format($renewal->cost,0,',','.') }}</td>
                <td>@if($renewal->tnkb_document_path)<a class="file-pill" href="{{ asset($renewal->tnkb_document_path) }}" target="_blank">Buka File</a>@else<span class="small muted">Belum diunggah</span>@endif</td>
                <td><div class="row-actions"><a class="mini-action" href="{{ route('plate-renewals.index', ['edit'=>$renewal->id] + request()->except('page')) }}">{!! $icoEdit !!}</a><form method="POST" action="{{ route('plate-renewals.destroy',$renewal) }}" data-confirm="Hapus pergantian plat ini?">@csrf @method('DELETE')<button class="mini-action danger">{!! $trash !!}</button></form></div></td>
            </tr>
        @empty<tr><td colspan="7">@include('partials.empty')</td></tr>@endforelse
    </tbody></table></section><div class="pagination-wrap">{{ $plateRenewals->links() }}</div>
</div>
<div class="modal-layer align-right {{ ($edit || $showCreateModal) ? '' : 'hidden' }}" id="plate-form-modal" data-click-away><section class="modal drawer"><div class="modal-head"><div><h3>{{ $edit ? 'Ubah Pergantian Plat' : 'Input Pergantian Plat Baru' }}</h3><p>Masukkan tanggal pergantian, masa berlaku baru, invoice, dan biaya.</p></div><button class="close" type="button" data-close-modal>×</button></div><form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('plate-renewals.update', $edit) : route('plate-renewals.store') }}" class="modal-body"><div class="form-grid">@csrf @if($edit) @method('PUT') @endif
<div class="form-row"><label>Kendaraan</label><select class="field" name="vehicle_id" required><option value="">Pilih kendaraan</option>@foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected(old('vehicle_id',$edit->vehicle_id ?? $prefillVehicleId) == $vehicle->id)>{{ $vehicle->police_number }} - {{ $vehicle->brand_model }}</option>@endforeach</select></div><div class="form-row"><label>Tanggal Pergantian</label><input class="field" type="date" name="renewal_date" value="{{ old('renewal_date', optional($edit?->renewal_date)->format('Y-m-d') ?? \App\Support\AssetNotifications::anchor()->format('Y-m-d')) }}" required></div><div class="form-row"><label>Berlaku Sampai</label><input class="field" type="date" name="new_plate_due_date" value="{{ old('new_plate_due_date', optional($edit?->new_plate_due_date)->format('Y-m-d')) }}" required></div><div class="form-row"><label>Biaya</label><input class="field" type="number" name="cost" value="{{ old('cost',$edit->cost ?? 0) }}" required></div><div class="form-row"><label>No Invoice</label><input class="field" name="invoice_no" value="{{ old('invoice_no',$edit->invoice_no ?? '') }}"></div><div class="form-row" style="grid-column:1/-1"><label>Upload Dokumen TNKB</label><div class="upload-box"><input type="file" name="tnkb_document_file" accept=".pdf,image/*"><span>Klik untuk unggah PDF/JPG/PNG/WebP maksimal 5 MB</span></div>@if($edit?->tnkb_document_path)<p class="small muted">File saat ini: <a href="{{ asset($edit->tnkb_document_path) }}" target="_blank">{{ $edit->tnkb_document_path }}</a></p>@endif</div>
</div></form><div class="modal-foot"><button class="btn" type="button" data-close-modal>Batal</button><button class="btn btn-dark" type="button" onclick="this.closest('.modal').querySelector('form').requestSubmit()">Simpan Pergantian</button></div></section></div>
@endsection
