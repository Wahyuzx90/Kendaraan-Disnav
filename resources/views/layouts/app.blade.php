<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Pemeliharaan Aset Kendaraan Dinas')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=holder-table-final-terpisah-v3">
</head>
<body>
@php
    $active = request()->route()?->getName() ?? '';
    $q = request('q', '');
    $settingsMap = collect();
    try { $settingsMap = \App\Models\Setting::pluck('value', 'key'); } catch (Throwable $e) { $settingsMap = collect(); }
    $logoPath = $settingsMap->get('instansi_logo_path');
    $logoSrc = $logoPath ? asset($logoPath) : asset('images/logo-djpl.png');
    $vehiclesForNotifications = collect();
    $servicesForNotifications = collect();
    try {
        $vehiclesForNotifications = \App\Models\Vehicle::with('holder')->orderBy('asset_code')->get();
        $servicesForNotifications = \App\Models\VehicleService::query()->get();
    } catch (Throwable $e) {
        $vehiclesForNotifications = collect();
        $servicesForNotifications = collect();
    }
    $notificationItems = \App\Support\AssetNotifications::generate($vehiclesForNotifications, $servicesForNotifications);
    $notificationCount = $notificationItems->count();
    $criticalCount = $notificationItems->where('severity', 'critical')->count();
    $warningCount = $notificationItems->where('severity', 'warning')->count();
    $taxCount = $notificationItems->where('type', 'tax')->count();
    $plateCount = $notificationItems->where('type', 'plate')->count();
    $serviceCount = $notificationItems->where('type', 'service')->count();
    $menus = [
        ['route' => 'dashboard.index', 'label' => 'Dashboard', 'icon' => 'dashboard', 'key' => null],
        ['route' => 'vehicles.index', 'label' => 'Kendaraan Dinas', 'icon' => 'car', 'key' => null],
        ['route' => 'holders.index', 'label' => 'Pemegang Kendaraan', 'icon' => 'usercheck', 'key' => null],
        ['route' => 'tax-payments.index', 'label' => 'Pembayaran Pajak', 'icon' => 'creditcard', 'key' => 'tax'],
        ['route' => 'plate-renewals.index', 'label' => 'Pergantian Plat', 'icon' => 'refresh', 'key' => 'plate'],
        ['route' => 'services.index', 'label' => 'Transaksi Servis', 'icon' => 'wrench', 'key' => 'service'],
        ['route' => 'reports.index', 'label' => 'Laporan', 'icon' => 'trending', 'key' => null],
        ['route' => 'settings.index', 'label' => 'Pengaturan', 'icon' => 'sliders', 'key' => null],
    ];
    $countFor = fn ($key) => $key === 'tax' ? $taxCount : ($key === 'plate' ? $plateCount : ($key === 'service' ? $serviceCount : 0));
    $svg = [
        'dashboard' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="8" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="15" width="7" height="6" rx="1"/></svg>',
        'car' => '<svg viewBox="0 0 24 24"><path d="M5 11l1.6-4.2A3 3 0 0 1 9.4 5h5.2a3 3 0 0 1 2.8 1.8L19 11"/><path d="M4 11h16v6H4z"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg>',
        'usercheck' => '<svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2"/><path d="M16 11l2 2 4-4"/></svg>',
        'creditcard' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M7 15h4"/></svg>',
        'refresh' => '<svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 16h5v5"/><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 8h-5V3"/></svg>',
        'wrench' => '<svg viewBox="0 0 24 24"><path d="M14.7 6.3a5 5 0 0 0 6.1 6.1L10 23 1 14 11.6 3.2a5 5 0 0 0 3.1 3.1z"/></svg>',
        'file' => '<svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>',
        'trending' => '<svg viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>',
        'sliders' => '<svg viewBox="0 0 24 24"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3"/><path d="M1 14h6M9 8h6M17 16h6"/></svg>',
    ];
@endphp
<div class="workspace" id="app-workspace">
    <aside class="sidebar" id="sidebar-container">
        <div class="brand">
            <img class="brand-logo-img" src="{{ $logoSrc }}" alt="Logo DJPL">
            <div class="brand-copy">
                <h1>DISNAV TIPE A</h1>
                <p class="brand-city">Kelas I Palembang</p>
                <p class="brand-system">Sistem Aset Pemeliharaan</p>
            </div>
        </div>

        <div class="side-label">Menu Administrasi</div>
        <nav class="nav">
            @foreach ($menus as $menu)
                @php
                    $rootName = explode('.', $menu['route'])[0];
                    $isActive = str_starts_with($active, $rootName);
                    $badgeCount = $countFor($menu['key']);
                @endphp
                <a class="nav-item {{ $isActive ? 'active' : '' }}" id="sidebar-tab-{{ \Illuminate\Support\Str::slug($menu['label']) }}" href="{{ route($menu['route']) }}">
                    <span class="nav-left">
                        <span class="nav-icon">{!! $svg[$menu['icon']] !!}</span>
                        <span class="nav-text">{{ $menu['label'] }}</span>
                    </span>
                    @if ($badgeCount > 0)
                        <span class="badge">{{ $badgeCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="sidebar-foot">
            <div class="foot-anchor">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 2v20M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
            </div>
            <p>Kementerian Perhubungan RI</p>
            <span>Sistem Pengendali Aset v1.0</span>
        </div>
    </aside>

    <main class="main">
        <header class="topbar topbar-compact" id="app-header">
            <div class="topbar-spacer" aria-hidden="true"></div>

            <div class="top-actions">
                <div class="time-badge"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg><span>{{ \App\Support\AssetNotifications::CURRENT_DATE_STR }} UTC</span></div>
                <div class="notif-wrap">
                    <button class="icon-btn" id="notifications-bell-btn" type="button" title="Peringatan aset" data-toggle-notifications>
                        <svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 7h18s-3 0-3-7"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        @if ($notificationCount > 0)<span class="notif-dot">{{ $notificationCount }}</span>@endif
                    </button>
                    <div class="notif-dropdown hidden" id="notifications-dropdown-menu">
                        <div class="notif-head">
                            <div>
                                <h3>Peringatan Aset</h3>
                                <p>Pantauan jatuh tempo &amp; servis berkala</p>
                            </div>
                            <div class="notif-stats">
                                @if($criticalCount > 0)<span class="tag red">{{ $criticalCount }} Urgent</span>@endif
                                @if($warningCount > 0)<span class="tag amber">{{ $warningCount }} Warning</span>@endif
                            </div>
                        </div>
                        <div class="notif-list">
                            @forelse($notificationItems->take(8) as $notif)
                                <a class="notif-item" href="{{ route($notif['route'], ['q' => $notif['vehicle']->police_number]) }}">
                                    <span class="notif-mark {{ $notif['severity'] === 'critical' ? 'critical' : ($notif['severity'] === 'warning' ? 'warning' : '') }}">{{ $notif['severity'] === 'critical' ? '!' : ($notif['severity'] === 'warning' ? '*' : '#') }}</span>
                                    <span class="notif-copy">
                                        <span class="notif-row"><strong>{{ $notif['vehicle_label'] }}</strong><em>{{ $notif['type_label'] }}</em></span>
                                        <span class="notif-msg">{{ $notif['message'] }}</span>
                                        <span class="notif-meta"><b>{{ $notif['days'] < 0 ? 'Lewat '.abs($notif['days']).' hari' : ($notif['days'] === 0 ? 'HARI INI' : 'H-'.$notif['days']) }}</b> Jatuh tempo: {{ $notif['due'] }}</span>
                                    </span>
                                </a>
                            @empty
                                <div class="empty notif-empty">Tidak ada notifikasi saat ini. Semua aset berada dalam kondisi aman.</div>
                            @endforelse
                        </div>
                        <div class="notif-foot">Klik notifikasi untuk memproses administrasi</div>
                    </div>
                </div>
                <button class="icon-btn print-btn" onclick="window.print()" title="Cetak halaman"><svg viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg></button>
                <div class="top-divider"></div>
                <div class="user-badge" id="user-profile-badge">
                    <div class="avatar"><svg viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg></div>
                    <div class="user-copy">
                        <p>Petugas Admin</p>
                        <span>Logistik &amp; Aset</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-icon" type="submit" title="Keluar dari Sistem"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg></button>
                    </form>
                </div>
            </div>
        </header>

        <section class="content">
            <div class="watermark-compass" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 2v20M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
            </div>
            <div class="container">
                @if (session('success'))
                    <div class="notice" style="margin-bottom:14px">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="notice error" style="margin-bottom:14px">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                @yield('content')
            </div>
        </section>
    </main>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
