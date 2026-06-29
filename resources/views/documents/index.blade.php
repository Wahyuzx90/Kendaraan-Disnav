@extends('layouts.app')
@section('title', 'Dokumen Kendaraan - Aset Kendaraan')
@section('content')
@php
$ico='<svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>';
$plus='<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>';
$search='<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>';
$eye='<svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>';
$icoEdit='<svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>';
$trash='<svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>';
$typeMap = ['Invoice' => 'Kuitansi / Invoice', 'Lainnya' => 'Dokumen Lainnya'];
@endphp
<div id="documents-viewport" class="space-y" data-client-filter-scope>
    <div class="page-head clean">
        <div>
            <h1 class="title page-title">{!! $ico !!} Repositori Dokumen Kendaraan Dinas</h1>
            <p class="subtitle">Gudang arsip digital terpadu untuk berkas STNK, BPKB, tanda bukti pemeriksaan kelayakan KIR, Surat Keputusan (SK) Pemegang Aset, dan bukti pembayaran pindaian.</p>
        </div>
        <div class="toolbar">
            @if($edit)<a class="btn" href="{{ route('documents.index') }}">Batal Edit</a>@endif
            <button class="btn btn-dark" id="add-document-btn" type="button" data-open-modal="#document-form-modal">{!! $plus !!} Unggah Berkas Baru</button>
        </div>
    </div>

    <section class="filter-panel document-filter-panel">
        <div class="filter-row">
            <div class="filter-controls">
                <label class="filter-control"><span>Tipe Dokumen:</span><select id="filter-document-type" class="studio-select doc-type-select" data-filter-type><option value="Semua">Semua Tipe Berkas</option><option value="STNK">STNK</option><option value="BPKB">BPKB</option><option value="KIR">KIR</option><option value="SK Pemegang">SK Pemegang</option><option value="Invoice">Kuitansi / Invoice</option><option value="Lainnya">Dokumen Lainnya</option></select></label>
            </div>
            <div class="local-search doc-local-search">{!! $search !!}<input class="field" data-card-search placeholder="Cari Dokumen, No Polisi..."></div>
        </div>
    </section>

    <section class="document-grid">
        @forelse($documents as $document)
            @php $displayType = $typeMap[$document->file_type] ?? $document->file_type; @endphp
            <article class="document-card studio-document-card" data-card-item data-card-type="{{ $document->file_type }}" data-card-text="{{ $document->title }} {{ $document->vehicle?->police_number }} {{ $document->vehicle?->brand_model }} {{ $displayType }} {{ $document->file_name }}">
                <div class="document-icon">{{ $document->file_type }}</div>
                <div class="document-copy">
                    <div class="doc-date mono">{{ $document->upload_date?->format('Y-m-d') ?? '-' }}</div>
                    <strong>{{ $document->title }}</strong>
                    <span class="xsmall muted mono">{{ $document->file_name ?? 'metadata_kosong.pdf' }}</span>
                    <span class="small muted">Aset Terkait: <b>{{ $document->vehicle?->police_number ?? '-' }}</b></span>
                </div>
                <div class="document-actions">
                    <button class="mini-action" type="button" title="Intip arsip" data-open-modal="#preview-document-{{ $document->id }}">{!! $eye !!}</button>
                    <a class="mini-action" title="Ubah metadata" href="{{ route('documents.index', ['edit'=>$document->id] + request()->except('page')) }}">{!! $icoEdit !!}</a>
                    <form method="POST" action="{{ route('documents.destroy',$document) }}" data-confirm="Hapus dokumen ini?">@csrf @method('DELETE')<button class="mini-action danger" title="Hapus dokumen">{!! $trash !!}</button></form>
                </div>
            </article>

            <div class="modal-layer hidden" id="preview-document-{{ $document->id }}" data-click-away>
                <section class="modal wide">
                    <div class="modal-head"><div><h3>Pratinjau Arsip Digital</h3><p>{{ $document->title }}</p></div><button class="close" type="button" data-close-modal>×</button></div>
                    <div class="modal-body">
                        <div class="doc-preview">
                            <div>
                                <strong class="font-serif" style="display:block;font-size:18px;margin-bottom:8px">{{ $document->title }}</strong>
                                <p class="muted" style="margin:0">@if($document->file_path)<a class="btn btn-dark" target="_blank" href="{{ asset($document->file_path) }}">Buka / Unduh Berkas</a>@else Belum ada file fisik yang diunggah. @endif</p>
                                <p class="mono xsmall" style="margin-top:12px">{{ $document->file_name ?? '-' }} • {{ $document->file_size ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="modal-foot"><button class="btn btn-dark" type="button" data-close-modal>Kembali ke Dokumen</button></div>
                </section>
            </div>
        @empty
            <div class="empty" style="grid-column:1/-1">Belum ada dokumen kendaraan yang diunggah.</div>
        @endforelse
    </section><div class="pagination-wrap">{{ $documents->links() }}</div>
</div>
<div class="modal-layer align-right {{ $edit ? '' : 'hidden' }}" id="document-form-modal" data-click-away><section class="modal drawer"><div class="modal-head"><div><h3>{{ $edit ? 'Ubah Dokumen' : 'Tambah Dokumen Kendaraan' }}</h3><p>Simpan metadata file dokumen legal kendaraan dinas.</p></div><button class="close" type="button" data-close-modal>×</button></div><form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('documents.update', $edit) : route('documents.store') }}" class="modal-body"><div class="form-grid">@csrf @if($edit) @method('PUT') @endif
<div class="form-row"><label>Kendaraan</label><select class="field" name="vehicle_id" required><option value="">Pilih kendaraan</option>@foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected(old('vehicle_id',$edit->vehicle_id ?? '') == $vehicle->id)>{{ $vehicle->police_number }} - {{ $vehicle->brand_model }}</option>@endforeach</select></div><div class="form-row"><label>Judul Dokumen</label><input class="field" name="title" value="{{ old('title',$edit->title ?? '') }}" required></div><div class="form-row"><label>Jenis Dokumen</label><select class="field" name="file_type"><option value="STNK" @selected(old('file_type',$edit->file_type ?? 'STNK')==='STNK')>STNK</option><option value="BPKB" @selected(old('file_type',$edit->file_type ?? '')==='BPKB')>BPKB</option><option value="KIR" @selected(old('file_type',$edit->file_type ?? '')==='KIR')>KIR</option><option value="SK Pemegang" @selected(old('file_type',$edit->file_type ?? '')==='SK Pemegang')>SK Pemegang</option><option value="Invoice" @selected(old('file_type',$edit->file_type ?? '')==='Invoice')>Kuitansi / Invoice</option><option value="Lainnya" @selected(old('file_type',$edit->file_type ?? '')==='Lainnya')>Dokumen Lainnya</option></select></div><div class="form-row"><label>Tanggal Upload</label><input class="field" type="date" name="upload_date" value="{{ old('upload_date', optional($edit?->upload_date)->format('Y-m-d') ?? '') }}"></div><div class="form-row" style="grid-column:1/-1"><label>Upload File Dokumen</label><div class="upload-box"><input type="file" name="document_file" accept=".pdf,image/*"><span>Klik untuk unggah PDF/JPG/PNG/WebP maksimal 5 MB</span></div>@if($edit?->file_path)<p class="small muted">File saat ini: <a href="{{ asset($edit->file_path) }}" target="_blank">{{ $edit->file_name ?: $edit->file_path }}</a></p>@endif</div>
</div></form><div class="modal-foot"><button class="btn" type="button" data-close-modal>Batal</button><button class="btn btn-dark" type="button" onclick="this.closest('.modal').querySelector('form').requestSubmit()">Simpan Dokumen</button></div></section></div>
@endsection
