@extends('layouts.app')
@section('title', 'Pengaturan Sistem - Aset Kendaraan')
@section('content')
@php
$icoSettings='<svg viewBox="0 0 24 24"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3"/><path d="M1 14h6M9 8h6M17 16h6"/></svg>';
$icoBuilding='<svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>';
$icoHistory='<svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 3v6h6"/><path d="M12 7v5l4 2"/></svg>';
$logoPath=$settings['instansi_logo_path'] ?? null;
$logoSrc=$logoPath ? asset($logoPath) : asset('images/logo-djpl.png');
@endphp
<div id="settings-viewport" class="space-y">
    <div class="page-head clean">
        <div>
            <h1 class="title page-title">{!! $icoSettings !!} Pengaturan Sistem</h1>
            <p class="subtitle">Ubah identitas administratif instansi, unggah logo, dan pantau jejak audit sistem.</p>
        </div>
    </div>

    <div class="settings-grid single-settings-grid">
        <section class="card card-pad">
            <div style="display:flex;align-items:center;gap:8px;border-bottom:1px solid #f1f1f0;padding-bottom:12px;margin-bottom:16px">
                {!! $icoBuilding !!}<h2 style="margin:0;font-size:14px;font-style:normal;font-weight:900;text-transform:uppercase;letter-spacing:.09em">Profil &amp; Atribut Instansi</h2>
            </div>
            <form method="POST" enctype="multipart/form-data" action="{{ route('settings.update') }}" class="form-grid">
                @csrf @method('PUT')
                <div class="form-row"><label>Nama Lengkap Dinas / Instansi *</label><input class="field" name="instansi_name" value="{{ old('instansi_name', $settings['instansi_name'] ?? 'Distrik Navigasi Tipe A Kelas I Palembang') }}" required></div>
                <div class="form-row"><label>Nama Kepala Distrik Navigasi</label><input class="field" name="instansi_head_name" value="{{ old('instansi_head_name', $settings['instansi_head_name'] ?? '') }}"></div>
                <div class="form-row"><label>NIP Kepala</label><input class="field mono" name="instansi_head_nip" value="{{ old('instansi_head_nip', $settings['instansi_head_nip'] ?? '') }}"></div>
                <div class="form-row"><label>Telepon</label><input class="field mono" name="instansi_phone" value="{{ old('instansi_phone', $settings['instansi_phone'] ?? '') }}"></div>
                <div class="form-row"><label>Email</label><input class="field" type="email" name="instansi_email" value="{{ old('instansi_email', $settings['instansi_email'] ?? '') }}"></div>
                <div class="form-row" style="grid-column:1/-1"><label>Alamat Fisik Komplek Kantor</label><textarea class="field textarea" name="instansi_address">{{ old('instansi_address', $settings['instansi_address'] ?? '') }}</textarea></div>
                <div class="form-row" style="grid-column:1/-1"><label>Footer Laporan</label><textarea class="field textarea" name="app_footer">{{ old('app_footer', $settings['app_footer'] ?? 'Sistem Pemeliharaan Aset Kendaraan Dinas Disnav Palembang') }}</textarea></div>
                <div class="form-row" style="grid-column:1/-1">
                    <label>Lambang / Logo Dinas</label>
                    <div class="logo-setting-box">
                        <img class="settings-logo-preview" src="{{ $logoSrc }}" alt="Logo Instansi" style="width:120px!important;height:120px!important;max-width:120px!important;max-height:120px!important;object-fit:contain!important;display:block!important;">
                        <div style="flex:1">
                            <div class="upload-box"><input type="file" name="instansi_logo" accept="image/*"><span>Klik untuk unggah logo PNG/JPG/WebP/SVG</span></div>
                            <p class="small muted">Logo otomatis muncul pada sidebar, login, dan identitas sistem.</p>
                        </div>
                    </div>
                </div>
                <div style="grid-column:1/-1" class="toolbar"><button class="btn btn-dark">Simpan Profil Institusi</button></div>
            </form>
        </section>

    </div>

    <section class="card card-pad" style="margin-top:24px">
        <div style="display:flex;align-items:center;gap:8px;border-bottom:1px solid #f1f1f0;padding-bottom:12px;margin-bottom:16px">
            {!! $icoHistory !!}<h2 style="margin:0;font-size:14px;font-style:normal;font-weight:900;text-transform:uppercase;letter-spacing:.09em">Arsip Kronologis Jejak Audit Log</h2>
        </div>
        <div class="table-wrap"><table><thead><tr><th>Waktu Aktivitas</th><th>Modul Aktivitas</th><th>Detail Perubahan Informasi</th><th>Otoritas Pelaksana</th></tr></thead><tbody>
            @forelse($logs as $log)
            <tr><td class="mono small muted">{{ $log->created_at?->toIso8601String() }}</td><td><span class="tag blue">{{ $log->activity }}</span></td><td>{{ $log->details }}</td><td class="mono" style="text-align:right">{{ $log->user_name ?? '-' }}</td></tr>
            @empty<tr><td colspan="4">@include('partials.empty')</td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
@endsection
