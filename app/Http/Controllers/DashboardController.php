<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\TaxPayment;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleService;
use App\Support\AssetNotifications;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $vehicles = Vehicle::with('holder')->orderBy('asset_code')->get();
        $stats = [
            'vehicles' => $vehicles->count(),
            'active' => $vehicles->where('status', 'Aktif')->count(),
            'services' => $vehicles->where('status', 'Servis')->count(),
            'documents' => VehicleDocument::count(),
            'taxTotal' => TaxPayment::sum('amount'),
            'serviceTotal' => VehicleService::whereYear('service_date', AssetNotifications::anchor()->format('Y'))->sum('total_cost'),
        ];

        $allServices = VehicleService::with('vehicle')->latest('service_date')->get();
        $notifications = AssetNotifications::generate($vehicles, $allServices);
        $alerts = $notifications->take(8);

        $recentServices = $allServices->take(5);
        $logs = AuditLog::latest()->limit(8)->get();

        return view('dashboard.index', compact('vehicles', 'stats', 'alerts', 'notifications', 'recentServices', 'logs'));
    }
}
