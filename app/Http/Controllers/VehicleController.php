<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Holder;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Vehicle::with(['holder', 'documents'])->latest();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('asset_code', 'like', "%{$q}%")
                    ->orWhere('brand_model', 'like', "%{$q}%")
                    ->orWhere('police_number', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%")
                    ->orWhere('status', 'like', "%{$q}%")
                    ->orWhereHas('holder', fn ($h) => $h->where('name', 'like', "%{$q}%"));
            });
        }

        $vehicles = $query->paginate(10)->withQueryString();
        $holders = Holder::orderBy('name')->get();
        $edit = $request->filled('edit') ? Vehicle::with('documents')->find($request->edit) : null;

        return view('vehicles.index', compact('vehicles', 'holders', 'edit'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $vehicleData = $this->vehicleOnlyData($data);

        $vehicle = Vehicle::create($vehicleData);
        $this->storeInlineDocument($request, $vehicle, $data);

        AuditLog::create([
            'activity' => 'Tambah Kendaraan',
            'details' => "Menambahkan {$vehicle->brand_model} ({$vehicle->police_number}).",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Data kendaraan berhasil ditambahkan.');
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $this->validated($request, $vehicle->id);
        $vehicleData = $this->vehicleOnlyData($data);

        $vehicle->update($vehicleData);
        $this->storeInlineDocument($request, $vehicle, $data);

        AuditLog::create([
            'activity' => 'Update Kendaraan',
            'details' => "Memperbarui {$vehicle->brand_model} ({$vehicle->police_number}).",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Data kendaraan berhasil diperbarui.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $label = $vehicle->brand_model.' '.$vehicle->police_number;
        $vehicle->delete();

        AuditLog::create([
            'activity' => 'Hapus Kendaraan',
            'details' => "Menghapus data {$label}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Data kendaraan berhasil dihapus.');
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'holder_id' => ['nullable', 'exists:holders,id'],
            'asset_code' => ['required', 'string', 'max:255', 'unique:vehicles,asset_code,'.($id ?? 'NULL').',id'],
            'brand_model' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'police_number' => ['required', 'string', 'max:255', 'unique:vehicles,police_number,'.($id ?? 'NULL').',id'],
            'bpkb_number' => ['nullable', 'string', 'max:255'],
            'chassis_number' => ['nullable', 'string', 'max:255'],
            'engine_number' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'color' => ['nullable', 'string', 'max:255'],
            'fuel_type' => ['nullable', 'string', 'max:255'],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'tax_due_date' => ['nullable', 'date'],
            'plate_due_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'document_title' => ['nullable', 'string', 'max:255'],
            'document_file_type' => ['nullable', 'string', 'max:255'],
            'document_upload_date' => ['nullable', 'date'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function vehicleOnlyData(array $data): array
    {
        unset(
            $data['document_title'],
            $data['document_file_type'],
            $data['document_upload_date'],
            $data['document_file']
        );

        return $data;
    }

    private function storeInlineDocument(Request $request, Vehicle $vehicle, array $data): void
    {
        $hasDocumentData = $request->hasFile('document_file')
            || filled($data['document_title'] ?? null)
            || filled($data['document_file_type'] ?? null)
            || filled($data['document_upload_date'] ?? null);

        if (! $hasDocumentData) {
            return;
        }

        $upload = Uploads::publicFile($request->file('document_file'), 'uploads/documents');
        $title = $data['document_title']
            ?? ($upload['name'] ?? null)
            ?? 'Dokumen '.$vehicle->police_number;

        $documentData = [
            'vehicle_id' => $vehicle->id,
            'title' => $title,
            'file_type' => ($data['document_file_type'] ?? null) ?: 'Lainnya',
            'upload_date' => $data['document_upload_date'] ?? now()->toDateString(),
        ];

        if ($upload) {
            $documentData['file_path'] = $upload['path'];
            $documentData['file_name'] = $upload['name'];
            $documentData['file_size'] = $upload['size'];
        }

        $document = VehicleDocument::create($documentData);

        AuditLog::create([
            'activity' => 'Unggah Dokumen Kendaraan',
            'details' => "Menambahkan dokumen {$document->title} ke {$vehicle->brand_model} ({$vehicle->police_number}).",
            'user_name' => auth()->user()?->name,
        ]);
    }
}
