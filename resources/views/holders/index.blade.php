@extends('layouts.app')
@section('title', 'Pemegang Kendaraan - Aset Kendaraan')
@section('content')
@php
$icoUser='<svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2"/><path d="M16 11l2 2 4-4"/></svg>';
$icoPlus='<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>';
$icoSearch='<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>';
$icoEdit='<svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>';
$icoTrash='<svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>';
$icoFile='<svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>';
$icoPhone='<svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.08 4.18 2 2 0 0 1 4.06 2h3a2 2 0 0 1 2 1.72c.12.9.33 1.77.63 2.61a2 2 0 0 1-.45 2.11L8 9.68a16 16 0 0 0 6.32 6.32l1.24-1.24a2 2 0 0 1 2.11-.45c.84.3 1.71.51 2.61.63A2 2 0 0 1 22 16.92z"/></svg>';
@endphp
<div id="holders-viewport" class="space-y" data-client-filter-scope>
    <div class="page-head clean">
        <div>
            <h1 class="title page-title">{!! $icoUser !!} Daftar Pemegang &amp; Penanggung Jawab Kendaraan</h1>
            <p class="subtitle">Arsip lengkap Aparatur Sipil Negara pemegang kendaraan dinas, nomor SK Kepala Kantor, tanggal penyerahan, dokumen pendukung, dan aset yang sedang dikuasai.</p>
        </div>
        <div class="toolbar">
            @if($edit)<a class="btn" href="{{ route('holders.index') }}">Batal Edit</a>@endif
            <button class="btn btn-dark" type="button" id="add-holder-btn" data-open-modal="#holder-form-modal">{!! $icoPlus !!} Tambah Pemegang SK</button>
        </div>
    </div>

    @if(request('q'))
        <section class="notice">Menyaring hasil pemegang berdasarkan pencarian global: <strong class="mono">"{{ request('q') }}"</strong></section>
    @else
        <section class="filter-panel" style="max-width:430px"><div class="local-search">{!! $icoSearch !!}<input class="field" id="holder-local-search" data-card-search placeholder="Cari Nama, NIP, No SK, atau No HP..."></div></section>
    @endif

    <section class="table-wrap holders-separated-table">
        <table>
            <thead>
                <tr>
                    <th>No Polisi</th>
                    <th>Nama Pemegang</th>
                    <th>Jabatan</th>
                    <th>Unit Kerja</th>
                    <th>No. HP</th>
                    <th>Email</th>
                    <th>NIP Staff</th>
                    <th>No. SK Pembagian</th>
                    <th>Tanggal SK Diserahkan</th>
                    <th>Berkas SK</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($holders as $holder)
                    <tr data-card-item data-card-text="{{ $holder->name }} {{ $holder->nip }} {{ $holder->sk_number }} {{ $holder->phone }} {{ $holder->email }} {{ $holder->position }} {{ $holder->unit }} {{ $holder->vehicles->pluck('police_number')->join(' ') }}">
                        <td>
                            @if($holder->vehicles->count())
                                <div class="chip-list">
                                    @foreach($holder->vehicles as $vehicle)
                                        <span class="tag blue" title="{{ $vehicle->brand_model }}">{{ $vehicle->police_number }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="muted small" style="font-style:italic">Belum ada kendaraan</span>
                            @endif
                        </td>
                        <td><strong>{{ $holder->name ?: '-' }}</strong></td>
                        <td>{{ $holder->position ?: '-' }}</td>
                        <td>{{ $holder->unit ?: '-' }}</td>
                        <td><span class="inline-icon">{!! $icoPhone !!}<span class="mono">{{ $holder->phone ?: '-' }}</span></span></td>
                        <td>{{ $holder->email ?: '-' }}</td>
                        <td class="mono">{{ $holder->nip ?? '-' }}</td>
                        <td><strong class="small">{{ $holder->sk_number ?: '-' }}</strong></td>
                        <td>{{ $holder->assignment_date?->format('Y-m-d') ?? '-' }}</td>
                        <td>
                            @if($holder->sk_document_path)
                                <a class="file-pill" href="{{ asset($holder->sk_document_path) }}" download>{!! $icoFile !!}<span>{{ $holder->sk_file_name ?: 'Unduh SK' }}</span></a>
                            @else
                                <span class="muted small" style="font-style:italic">Belum diunggah</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="mini-action" title="Edit Data Pemegang" href="{{ route('holders.index', ['edit'=>$holder->id] + request()->except('page')) }}">{!! $icoEdit !!}</a>
                                <form method="POST" action="{{ route('holders.destroy',$holder) }}" data-confirm="Hapus pemegang ini? Kendaraan yang ditugaskan akan kembali ke pool.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="mini-action danger">{!! $icoTrash !!}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11">@include('partials.empty')</td></tr>
                @endforelse
            </tbody>
        </table>
    </section><div class="pagination-wrap">{{ $holders->links() }}</div>
</div>
<div class="modal-layer align-right {{ $edit ? '' : 'hidden' }}" id="holder-form-modal" data-click-away><section class="modal drawer"><div class="modal-head"><div><h3>{{ $edit ? 'Ubah Informasi Pemegang Aset' : 'Tambah Pemegang Kendaraan Baru' }}</h3><p>Registrasi aparatur sipil negara penanggung jawab fisik aset dinas.</p></div><button class="close" type="button" data-close-modal>×</button></div><form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('holders.update', $edit) : route('holders.store') }}" class="modal-body"><div class="form-grid">@csrf @if($edit) @method('PUT') @endif
    <div class="form-row"><label>Nama Lengkap Pemegang *</label><input class="field" name="name" value="{{ old('name',$edit->name ?? '') }}" placeholder="Contoh: Drs. Sugiyanto, M.M." required></div>
    <div class="form-row"><label>NIP Staff *</label><input class="field mono" name="nip" value="{{ old('nip',$edit->nip ?? '') }}" placeholder="196904121994031005" required></div>
    <div class="form-row"><label>Nomor SK Pembagian Aset</label><input class="field" name="sk_number" value="{{ old('sk_number',$edit->sk_number ?? '') }}" placeholder="KP.104/I/08/DN.PLB-2024"></div>
    <div class="form-row"><label>Mulai Berlaku / Tanggal SK</label><input class="field" type="date" name="assignment_date" value="{{ old('assignment_date', optional($edit?->assignment_date)->format('Y-m-d') ?? '') }}"></div>
    <div class="form-row"><label>Jabatan</label><input class="field" name="position" value="{{ old('position',$edit->position ?? '') }}"></div>
    <div class="form-row"><label>Unit Kerja</label><input class="field" name="unit" value="{{ old('unit',$edit->unit ?? '') }}"></div>
    <div class="form-row"><label>No. Handphone / WhatsApp</label><input class="field mono" name="phone" value="{{ old('phone',$edit->phone ?? '') }}"></div>
    <div class="form-row"><label>Email</label><input class="field" name="email" type="email" value="{{ old('email',$edit->email ?? '') }}"></div>
    <div class="form-row" style="grid-column:1/-1"><label>Unggah Dokumen SK Pendukung</label><div class="upload-box"><input type="file" name="sk_document" accept="image/*,application/pdf"><span>Klik untuk memilih file PDF/JPG/PNG/WebP maksimal 5 MB</span></div>@if($edit?->sk_document_path)<p class="small muted">File saat ini: {{ $edit->sk_file_name ?: $edit->sk_document_path }}</p>@endif</div>
</div></form><div class="modal-foot"><button class="btn" type="button" data-close-modal>Batal</button><button class="btn btn-dark" type="button" onclick="this.closest('.modal').querySelector('form').requestSubmit()">Simpan Pemegang SK</button></div></section></div>
@endsection
