<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PlateRenewal;
use App\Models\Vehicle;
use App\Support\AssetNotifications;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlateRenewalController extends Controller
{
    public function index(Request $request): View
    {
        $query = PlateRenewal::with('vehicle.holder')->latest('renewal_date')->latest();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('invoice_no', 'like', "%{$q}%")
                    ->orWhereHas('vehicle', fn ($v) => $v->where('brand_model', 'like', "%{$q}%")->orWhere('police_number', 'like', "%{$q}%"));
            });
        }

        $plateRenewals = $query->paginate(10)->withQueryString();
        $vehicles = Vehicle::orderBy('brand_model')->get();
        $edit = $request->filled('edit') ? PlateRenewal::find($request->edit) : null;
        $alerts = Vehicle::with('holder')
            ->whereNotNull('plate_due_date')
            ->whereDate('plate_due_date', '<=', AssetNotifications::anchor()->addDays(60))
            ->orderBy('plate_due_date')
            ->get();

        return view('plate-renewals.index', compact('plateRenewals', 'vehicles', 'edit', 'alerts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->attachDocument($request, $data);

        $renewal = PlateRenewal::create($data);
        $this->syncVehiclePlate($renewal);

        AuditLog::create([
            'activity' => 'Input Plat Baru',
            'details' => "Mencatat pergantian plat invoice {$renewal->invoice_no}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('plate-renewals.index')->with('success', 'Pergantian plat berhasil ditambahkan.');
    }

    public function update(Request $request, PlateRenewal $plateRenewal): RedirectResponse
    {
        $data = $this->validated($request);
        $data['tnkb_document_path'] = $plateRenewal->tnkb_document_path;
        $this->attachDocument($request, $data);

        $plateRenewal->update($data);
        $this->syncVehiclePlate($plateRenewal);

        AuditLog::create([
            'activity' => 'Update Plat',
            'details' => "Memperbarui pergantian plat invoice {$plateRenewal->invoice_no}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('plate-renewals.index')->with('success', 'Pergantian plat berhasil diperbarui.');
    }

    public function destroy(PlateRenewal $plateRenewal): RedirectResponse
    {
        $label = $plateRenewal->invoice_no;
        $plateRenewal->delete();

        AuditLog::create([
            'activity' => 'Hapus Plat',
            'details' => "Menghapus riwayat plat {$label}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('plate-renewals.index')->with('success', 'Pergantian plat berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'renewal_date' => ['required', 'date'],
            'new_plate_due_date' => ['required', 'date'],
            'invoice_no' => ['nullable', 'string', 'max:255'],
            'cost' => ['required', 'integer', 'min:0'],
            'tnkb_document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function attachDocument(Request $request, array &$data): void
    {
        unset($data['tnkb_document_file']);
        $upload = Uploads::publicFile($request->file('tnkb_document_file'), 'uploads/tnkb');
        if ($upload) {
            $data['tnkb_document_path'] = $upload['path'];
        }
    }

    private function syncVehiclePlate(PlateRenewal $renewal): void
    {
        $vehicle = $renewal->vehicle;
        if ($vehicle) {
            $vehicle->plate_due_date = $renewal->new_plate_due_date;
            $vehicle->save();
        }
    }
}
