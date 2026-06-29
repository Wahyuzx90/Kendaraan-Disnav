<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Holder;
use App\Models\PlateRenewal;
use App\Models\Setting;
use App\Models\TaxPayment;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleService;
use Illuminate\Http\JsonResponse;

class DataController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'vehicles' => Vehicle::with('holder')->get(),
            'holders' => Holder::withCount('vehicles')->get(),
            'taxPayments' => TaxPayment::with('vehicle')->get(),
            'plateRenewals' => PlateRenewal::with('vehicle')->get(),
            'services' => VehicleService::with(['vehicle', 'parts', 'labors'])->get(),
            'documents' => VehicleDocument::with('vehicle')->get(),
            'settings' => Setting::pluck('value', 'key'),
            'auditLogs' => AuditLog::latest()->get(),
        ]);
    }
}
