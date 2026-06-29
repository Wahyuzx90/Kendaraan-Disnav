<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Holder;
use App\Models\PlateRenewal;
use App\Models\TaxPayment;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleService;
use App\Support\AssetNotifications;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $anchorYear = (int) AssetNotifications::anchor()->format('Y');
        $yearFilter = $request->string('year', 'current')->toString();
        $categoryFilter = $request->string('category', 'Semua')->toString();
        $selectedYear = match ($yearFilter) {
            'current' => $anchorYear,
            '2025' => 2025,
            '2024' => 2024,
            default => null,
        };

        $vehicles = Vehicle::with(['holder', 'taxPayments', 'plateRenewals', 'services'])->orderBy('asset_code')->get();
        if ($categoryFilter !== 'Semua') {
            $vehicles = $vehicles->where('category', $categoryFilter)->values();
        }

        $vehicleIds = $vehicles->pluck('id');

        $servicesQuery = VehicleService::with('vehicle')->whereIn('vehicle_id', $vehicleIds)->latest('service_date');
        $taxQuery = TaxPayment::with('vehicle')->whereIn('vehicle_id', $vehicleIds)->latest('payment_date');
        $plateQuery = PlateRenewal::with('vehicle')->whereIn('vehicle_id', $vehicleIds)->latest('renewal_date');

        if ($selectedYear) {
            $servicesQuery->whereYear('service_date', $selectedYear);
            $taxQuery->whereYear('payment_date', $selectedYear);
            $plateQuery->whereYear('renewal_date', $selectedYear);
        }

        $services = $servicesQuery->get();
        $taxPayments = $taxQuery->get();
        $plateRenewals = $plateQuery->get();
        $documents = VehicleDocument::with('vehicle')->whereIn('vehicle_id', $vehicleIds)->latest('upload_date')->get();
        $holders = Holder::withCount('vehicles')->orderBy('name')->get();
        $logs = AuditLog::latest()->limit(30)->get();

        $rows = $vehicles->map(function ($vehicle) use ($taxPayments, $plateRenewals, $services) {
            $taxTotal = $taxPayments->where('vehicle_id', $vehicle->id)->sum('amount');
            $plateTotal = $plateRenewals->where('vehicle_id', $vehicle->id)->sum('cost');
            $serviceTotal = $services->where('vehicle_id', $vehicle->id)->sum('total_cost');
            return [
                'vehicle' => $vehicle,
                'taxTotal' => $taxTotal,
                'plateTotal' => $plateTotal,
                'serviceTotal' => $serviceTotal,
                'grandTotal' => $taxTotal + $plateTotal + $serviceTotal,
            ];
        });

        $summary = [
            'vehicles' => $vehicles->count(),
            'holders' => $holders->count(),
            'taxTotal' => $taxPayments->sum('amount'),
            'serviceTotal' => $services->sum('total_cost'),
            'plateTotal' => $plateRenewals->sum('cost'),
            'grandTotal' => $taxPayments->sum('amount') + $services->sum('total_cost') + $plateRenewals->sum('cost'),
            'documents' => $documents->count(),
        ];

        if ($request->boolean('export')) {
            $filename = 'rekap-biaya-aset-kendaraan-' . ($selectedYear ?: 'semua-tahun') . '.csv';
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Kode Aset', 'Nama Kendaraan', 'No Polisi', 'Kategori', 'Total Pajak', 'Total Plat', 'Total Servis', 'Grand Total']);
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row['vehicle']->asset_code,
                        $row['vehicle']->brand_model,
                        $row['vehicle']->police_number,
                        $row['vehicle']->category,
                        $row['taxTotal'],
                        $row['plateTotal'],
                        $row['serviceTotal'],
                        $row['grandTotal'],
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        return view('reports.index', compact('vehicles', 'services', 'taxPayments', 'plateRenewals', 'documents', 'holders', 'logs', 'summary', 'rows', 'yearFilter', 'categoryFilter', 'selectedYear', 'anchorYear'));
    }
}
