@extends('layouts.app')

@section('title', 'Kendaraan Dinas - Aset Kendaraan')

@section('content')
@php
    $icons = [
        'car' => '<svg viewBox="0 0 24 24"><path d="M5 11l1.6-4.2A3 3 0 0 1 9.4 5h5.2a3 3 0 0 1 2.8 1.8L19 11"/><path d="M4 11h16v6H4z"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg>',
        'plus' => '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>',
        'search' => '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>',
        'file' => '<svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>',
        'edit' => '<svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>',
        'trash' => '<svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>',
        'eye' => '<svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>',
    ];
    $typeMap = ['Invoice' => 'Kuitansi / Invoice', 'Lainnya' => 'Dokumen Lainnya'];
@endphp

<div id="vehicles-viewport" data-client-filter-scope class="space-y">
    <div class="page-head clean">
        <div>
            <h1 class="title page-title">{!! $icons['car'] !!} Inventaris &amp; Data Kendaraan Dinas</h1>
            <p class="subtitle">Informasi kendaraan dan dokumen legal dijadikan satu. Gunakan tombol <strong>Lihat Detail</strong> untuk melihat arsip STNK, BPKB, KIR, SK Pemegang, kuitansi, dan dokumen lain milik kendaraan.</p>
        </div>
        <div class="toolbar">
            @if($edit)<a class="btn" href="{{ route('vehicles.index') }}">Batal Edit</a>@endif
            <button class="btn btn-dark" type="button" id="add-vehicle-btn" data-open-modal="#vehicle-form-modal">{!! $icons['plus'] !!} Registrasi Kendaraan</button>
        </div>
    </div>

    <section class="filter-panel">
        <div class="filter-row">
            @if(request('q'))
                <div class="tag blue">Menyaring hasil pencarian global: <strong class="mono">"{{ request('q') }}"</strong></div>
            @else
                <div class="local-search">
                    {!! $icons['search'] !!}
                    <input class="field" id="vehicle-local-search" data-card-search placeholder="Cari Merk, NoPol, Kode, atau Nama Pemegang...">
                </div>
            @endif
            <div class="filter-controls">
                <label class="filter-control"><span>Footprint:</span><select id="filter-category" class="studio-select category-select" data-filter-category><option value="Semua">Semua Kategori</option><option value="Roda 2">Roda 2 (Motor)</option><option value="Roda 4">Roda 4 (Mobil/D-Cab)</option><option value="Roda 6">Roda 6 (Truk/Bus)</option></select></label>
                <label class="filter-control"><span>Status:</span><select id="filter-status" class="studio-select status-select" data-filter-status><option value="Semua">Semua Status</option><option value="Aktif">Aktif</option><option value="Servis">Servis</option><option value="Rusak / Grounded">Rusak / Grounded</option></select></label>
            </div>
        </div>
    </section>

    <section class="vehicle-grid">
        @forelse($vehicles as $vehicle)
            @php
                $daysToTax = $vehicle->tax_due_date ? \App\Support\AssetNotifications::daysUntil($vehicle->tax_due_date) : null;
                $isTaxOverdue = $daysToTax !== null && $daysToTax < 0;
                $isTaxUrgent = $daysToTax !== null && $daysToTax >= 0 && $daysToTax <= 30;
                $docsCount = $vehicle->documents?->count() ?? 0;
                $accent = $vehicle->category === 'Roda 2' ? 'motor' : ($vehicle->category === 'Roda 6' ? 'truck' : '');
                $statusClass = $vehicle->status === 'Aktif' ? 'green' : ($vehicle->status === 'Servis' ? 'purple' : ($vehicle->status === 'Rusak / Grounded' ? 'red' : 'slate'));
            @endphp
            <article class="vehicle-card" data-card-item data-card-category="{{ $vehicle->category }}" data-card-status="{{ $vehicle->status }}" data-card-text="{{ $vehicle->brand_model }} {{ $vehicle->police_number }} {{ $vehicle->asset_code }} {{ $vehicle->engine_number }} {{ $vehicle->holder?->name }}">
                <div class="vehicle-accent {{ $accent }}"></div>
                <div>
                    <div class="vehicle-top">
                        <span class="tag blue">{{ $vehicle->asset_code }}</span>
                        <span class="tag {{ $statusClass }}">{{ $vehicle->status }}</span>
                    </div>
                    <h2 class="vehicle-title">{{ $vehicle->brand_model }}</h2>
                    <div class="vehicle-plate">{{ $vehicle->police_number }}</div>
                    <div class="vehicle-meta">
                        <div class="vehicle-meta-row"><span>No Rangka/Mesin:</span><strong class="mono">{{ $vehicle->engine_number ?: ($vehicle->chassis_number ?: '-') }}</strong></div>
                        <div class="vehicle-meta-row"><span>Kategori / Thn:</span><strong>{{ $vehicle->category ?: '-' }} ({{ $vehicle->year ?: '-' }})</strong></div>
                        <div class="vehicle-meta-row"><span>Pemegang Aktif:</span><strong>{{ $vehicle->holder?->name ? \Illuminate\Support\Str::before($vehicle->holder->name, ',') : 'Belum Dipilih/Kosong' }}</strong></div>
                    </div>
                    <div class="vehicle-date-row">
                        <div><span>Jatuh Tempo Pajak:</span><strong style="color:{{ $isTaxOverdue ? '#b91c1c' : ($isTaxUrgent ? '#92400e' : '#525252') }}">{{ $vehicle->tax_due_date?->format('Y-m-d') ?? '-' }}</strong></div>
                        <div style="text-align:right"><span>Valid Plat TNKB:</span><strong>{{ $vehicle->plate_due_date?->format('Y-m-d') ?? '-' }}</strong></div>
                    </div>
                </div>
                <div class="vehicle-foot">
                    <button class="vehicle-doc-link detail-link" type="button" data-open-modal="#vehicle-detail-{{ $vehicle->id }}">{!! $icons['eye'] !!}<span>Lihat Detail</span></button>
                    <span class="file-pill">Dokumen {{ $docsCount }}</span>
                    <div class="card-actions">
                        <a class="mini-action" title="Edit Data Kendaraan" href="{{ route('vehicles.index', ['edit'=>$vehicle->id] + request()->except('page')) }}">{!! $icons['edit'] !!}</a>
                        <form method="POST" action="{{ route('vehicles.destroy',$vehicle) }}" data-confirm="Apakah Anda yakin ingin menghapus data kendaraan dinas ini?">
                            @csrf @method('DELETE')
                            <button class="mini-action danger" title="Hapus Kendaraan">{!! $icons['trash'] !!}</button>
                        </form>
                    </div>
                </div>
            </article>

            <div class="modal-layer hidden" id="vehicle-detail-{{ $vehicle->id }}" data-click-away>
                <section class="modal wide vehicle-detail-modal">
                    <div class="modal-head">
                        <div>
                            <h3>Detail Kendaraan Dinas</h3>
                            <p>{{ $vehicle->asset_code }} • {{ $vehicle->brand_model }} • {{ $vehicle->police_number }}</p>
                        </div>
                        <button class="close" type="button" data-close-modal>×</button>
                    </div>
                    <div class="modal-body">
                        <div class="detail-grid">
                            <div class="detail-panel">
                                <h4>Informasi Kendaraan</h4>
                                <div class="detail-kv"><span>Kode Aset</span><strong>{{ $vehicle->asset_code }}</strong></div>
                                <div class="detail-kv"><span>Merk / Tipe</span><strong>{{ $vehicle->brand_model }}</strong></div>
                                <div class="detail-kv"><span>Nomor Polisi</span><strong class="mono">{{ $vehicle->police_number }}</strong></div>
                                <div class="detail-kv"><span>Kategori</span><strong>{{ $vehicle->category ?: '-' }}</strong></div>
                                <div class="detail-kv"><span>Tahun</span><strong>{{ $vehicle->year ?: '-' }}</strong></div>
                                <div class="detail-kv"><span>Status</span><strong>{{ $vehicle->status }}</strong></div>
                                <div class="detail-kv"><span>No Mesin</span><strong class="mono">{{ $vehicle->engine_number ?: '-' }}</strong></div>
                                <div class="detail-kv"><span>No Rangka</span><strong class="mono">{{ $vehicle->chassis_number ?: '-' }}</strong></div>
                                <div class="detail-kv"><span>No BPKB</span><strong>{{ $vehicle->bpkb_number ?: '-' }}</strong></div>
                                <div class="detail-kv"><span>Warna / BBM</span><strong>{{ $vehicle->color ?: '-' }} / {{ $vehicle->fuel_type ?: '-' }}</strong></div>
                                <div class="detail-kv"><span>Odometer</span><strong>{{ number_format((int) $vehicle->odometer, 0, ',', '.') }} Km</strong></div>
                                <div class="detail-kv"><span>Lokasi</span><strong>{{ $vehicle->location ?: '-' }}</strong></div>
                                <div class="detail-kv"><span>Jatuh Tempo Pajak</span><strong>{{ $vehicle->tax_due_date?->format('Y-m-d') ?? '-' }}</strong></div>
                                <div class="detail-kv"><span>Masa Berlaku TNKB</span><strong>{{ $vehicle->plate_due_date?->format('Y-m-d') ?? '-' }}</strong></div>
                            </div>
                            <div class="detail-panel">
                                <h4>Pemegang &amp; Dokumen Kendaraan</h4>
                                <div class="detail-kv"><span>Pemegang</span><strong>{{ $vehicle->holder?->name ?? '-' }}</strong></div>
                                <div class="detail-kv"><span>NIP</span><strong class="mono">{{ $vehicle->holder?->nip ?? '-' }}</strong></div>
                                <div class="detail-kv"><span>No. SK</span><strong>{{ $vehicle->holder?->sk_number ?? '-' }}</strong></div>
                                <div class="detail-kv"><span>Unit/Jabatan</span><strong>{{ $vehicle->holder?->unit ?? '-' }} {{ $vehicle->holder?->position ? '• '.$vehicle->holder->position : '' }}</strong></div>

                                <div class="detail-doc-list">
                                    <div class="detail-doc-title">Dokumen Legal Tersimpan</div>
                                    @forelse($vehicle->documents as $document)
                                        @php $displayType = $typeMap[$document->file_type] ?? $document->file_type; @endphp
                                        <div class="detail-doc-item">
                                            <div>
                                                <span class="document-icon compact">{{ $displayType }}</span>
                                            </div>
                                            <div class="detail-doc-copy">
                                                <strong>{{ $document->title }}</strong>
                                                <span>{{ $document->upload_date?->format('Y-m-d') ?? '-' }} • {{ $document->file_name ?? 'Metadata tanpa file' }}</span>
                                                <div class="detail-doc-actions">
                                                    @if($document->file_path)
                                                        <a class="btn btn-mini btn-dark" target="_blank" href="{{ asset($document->file_path) }}">Buka Berkas</a>
                                                    @endif
                                                    <form method="POST" action="{{ route('documents.destroy', $document) }}" data-confirm="Hapus dokumen ini dari kendaraan?">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-mini btn-danger" type="submit">Hapus</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="empty compact-empty">Belum ada dokumen kendaraan yang tersimpan.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                        @if($vehicle->description)
                            <div class="detail-panel detail-note"><h4>Keterangan</h4><p>{{ $vehicle->description }}</p></div>
                        @endif
                    </div>
                    <div class="modal-foot">
                        <a class="btn" href="{{ route('vehicles.index', ['edit' => $vehicle->id]) }}">Edit Data & Upload Dokumen</a>
                        <button class="btn btn-dark" type="button" data-close-modal>Tutup Detail</button>
                    </div>
                </section>
            </div>
        @empty
            <div class="empty" style="grid-column:1/-1">Tidak ada kendaraan terdaftar yang memenuhi kriteria pencarian.</div>
        @endforelse
    </section>
    <div class="pagination-wrap">{{ $vehicles->links() }}</div>
</div>

<div class="modal-layer align-right {{ $edit ? '' : 'hidden' }}" id="vehicle-form-modal" data-click-away>
    <section class="modal drawer">
        <div class="modal-head">
            <div>
                <h3>{{ $edit ? 'Edit Data Kendaraan Dinas' : 'Registrasi Kendaraan Dinas Baru' }}</h3>
                <p>Lengkapi parameter kendaraan. Upload dokumen legal dilakukan di formulir ini agar menyatu dengan data kendaraan.</p>
            </div>
            <button class="close" type="button" data-close-modal>×</button>
        </div>
        <form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('vehicles.update', $edit) : route('vehicles.store') }}" class="modal-body">
            @csrf
            @if($edit) @method('PUT') @endif
            <div class="form-grid">
                <div class="form-row"><label>Merk / Tipe Kendaraan *</label><input class="field" name="brand_model" value="{{ old('brand_model', $edit->brand_model ?? '') }}" placeholder="Contoh: Toyota Hilux Double Cabin 4x4" required></div>
                <div class="form-row"><label>Nomor Polisi (NoPol) *</label><input class="field" name="police_number" value="{{ old('police_number', $edit->police_number ?? '') }}" placeholder="Contoh: BG 8245 OP" required></div>
                <div class="form-row"><label>Nomor Mesin</label><input class="field" name="engine_number" value="{{ old('engine_number', $edit->engine_number ?? '') }}" placeholder="Masukkan nomor mesin"></div>
                <div class="form-row"><label>Kode Lambung / Registrasi Dinas</label><input class="field" name="asset_code" value="{{ old('asset_code', $edit->asset_code ?? '') }}" required></div>
                <div class="form-row"><label>Kategori Kendaraan</label><select class="field" name="category"><option value="">Pilih Kategori</option><option value="Roda 2" @selected(old('category', $edit->category ?? '') === 'Roda 2')>Roda 2 (Motor)</option><option value="Roda 4" @selected(old('category', $edit->category ?? '') === 'Roda 4')>Roda 4 (Mobil/D-Cab)</option><option value="Roda 6" @selected(old('category', $edit->category ?? '') === 'Roda 6')>Roda 6 (Truk/Bus)</option></select></div>
                <div class="form-row"><label>Tahun Perolehan</label><input class="field" name="year" type="number" value="{{ old('year', $edit->year ?? '') }}"></div>
                <div class="form-row"><label>Status Kendaraan saat ini</label><select class="field" name="status"><option value="Aktif" @selected(old('status', $edit->status ?? 'Aktif') === 'Aktif')>Aktif</option><option value="Servis" @selected(old('status', $edit->status ?? '') === 'Servis')>Servis</option><option value="Rusak / Grounded" @selected(old('status', $edit->status ?? '') === 'Rusak / Grounded')>Rusak / Grounded</option></select></div>
                <div class="form-row"><label>Pemegang Kendaraan Aktif</label><select class="field" name="holder_id"><option value="">-- Tanpa Pemegang / Parkir Pool --</option>@foreach($holders as $holder)<option value="{{ $holder->id }}" @selected(old('holder_id', $edit->holder_id ?? '') == $holder->id)>{{ $holder->name }} - (NIP {{ $holder->nip }})</option>@endforeach</select></div>
                <div class="form-row"><label>Jatuh Tempo Pajak</label><input class="field" name="tax_due_date" type="date" value="{{ old('tax_due_date', optional($edit?->tax_due_date)->format('Y-m-d') ?? '') }}"></div>
                <div class="form-row"><label>Masa Berlaku Plat TNKB</label><input class="field" name="plate_due_date" type="date" value="{{ old('plate_due_date', optional($edit?->plate_due_date)->format('Y-m-d') ?? '') }}"></div>
                <div class="form-row"><label>Odometer</label><input class="field" name="odometer" type="number" value="{{ old('odometer', $edit->odometer ?? 0) }}"></div>
                <div class="form-row"><label>Warna</label><input class="field" name="color" value="{{ old('color', $edit->color ?? '') }}"></div>
                <div class="form-row"><label>Jenis BBM</label><input class="field" name="fuel_type" value="{{ old('fuel_type', $edit->fuel_type ?? '') }}"></div>
                <div class="form-row"><label>No BPKB</label><input class="field" name="bpkb_number" value="{{ old('bpkb_number', $edit->bpkb_number ?? '') }}"></div>
                <div class="form-row"><label>No Rangka</label><input class="field" name="chassis_number" value="{{ old('chassis_number', $edit->chassis_number ?? '') }}"></div>
                <div class="form-row"><label>Lokasi</label><input class="field" name="location" value="{{ old('location', $edit->location ?? '') }}"></div>
                <div class="form-row" style="grid-column:1/-1"><label>Keterangan</label><textarea class="textarea" name="description">{{ old('description', $edit->description ?? '') }}</textarea></div>

                <div class="form-section-title" style="grid-column:1/-1">Upload Dokumen Kendaraan {{ $edit ? 'Tambahan' : '(Opsional)' }}</div>
                <div class="form-row"><label>Judul Dokumen</label><input class="field" name="document_title" value="{{ old('document_title') }}" placeholder="Contoh: SK Pemegang / STNK / BPKB"></div>
                <div class="form-row"><label>Jenis Dokumen</label><select class="field" name="document_file_type"><option value="">Pilih Jenis Dokumen</option><option value="STNK" @selected(old('document_file_type')==='STNK')>STNK</option><option value="BPKB" @selected(old('document_file_type')==='BPKB')>BPKB</option><option value="KIR" @selected(old('document_file_type')==='KIR')>KIR</option><option value="SK Pemegang" @selected(old('document_file_type')==='SK Pemegang')>SK Pemegang</option><option value="Invoice" @selected(old('document_file_type')==='Invoice')>Kuitansi / Invoice</option><option value="Lainnya" @selected(old('document_file_type')==='Lainnya')>Dokumen Lainnya</option></select></div>
                <div class="form-row"><label>Tanggal Dokumen / Upload</label><input class="field" type="date" name="document_upload_date" value="{{ old('document_upload_date') }}"></div>
                <div class="form-row"><label>Upload File Dokumen</label><div class="upload-box"><input type="file" name="document_file" accept=".pdf,image/*"><span>Klik untuk unggah PDF/JPG/PNG/WebP maksimal 5 MB</span></div></div>

                @if($edit && $edit->documents->count())
                    <div class="form-row" style="grid-column:1/-1">
                        <label>Dokumen yang sudah tersimpan</label>
                        <div class="inline-doc-summary">
                            @foreach($edit->documents as $document)
                                @php $displayType = $typeMap[$document->file_type] ?? $document->file_type; @endphp
                                <span class="file-pill">{{ $displayType }} — {{ $document->title }}</span>
                            @endforeach
                        </div>
                        <p class="small muted">Untuk melihat atau menghapus dokumen, buka tombol <strong>Lihat Detail</strong> pada kartu kendaraan.</p>
                    </div>
                @endif
            </div>
        </form>
        <div class="modal-foot">
            <button class="btn" type="button" data-close-modal>Batal</button>
            <button class="btn btn-dark" type="button" onclick="this.closest('.modal').querySelector('form').requestSubmit()">Simpan Aset Kendaraan</button>
        </div>
    </section>
</div>
@endsection
