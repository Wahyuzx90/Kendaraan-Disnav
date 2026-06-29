<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ServiceLabor;
use App\Models\ServicePart;
use App\Models\Vehicle;
use App\Models\VehicleService;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = VehicleService::with(['vehicle', 'parts', 'labors'])->latest('service_date')->latest();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('workshop_name', 'like', "%{$q}%")
                    ->orWhere('notes', 'like', "%{$q}%")
                    ->orWhereHas('vehicle', fn ($v) => $v->where('brand_model', 'like', "%{$q}%")->orWhere('police_number', 'like', "%{$q}%"));
            });
        }

        $services = $query->paginate(10)->withQueryString();
        $vehicles = Vehicle::orderBy('brand_model')->get();
        $edit = $request->filled('edit') ? VehicleService::with(['parts', 'labors'])->find($request->edit) : null;

        return view('services.index', compact('services', 'vehicles', 'edit'));
    }

    public function store(Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $this->validated($request);
            $partsText = $data['parts_text'] ?? '';
            $laborsText = $data['labors_text'] ?? '';
            unset($data['parts_text'], $data['labors_text']);

            $this->attachFiles($request, $data);
            $service = VehicleService::create($data);
            $this->saveDetails($service, $partsText, $laborsText);
            $this->syncVehicle($service);

            AuditLog::create([
                'activity' => 'Tambah Transaksi Servis',
                'details' => "Mencatat servis di {$service->workshop_name}.",
                'user_name' => auth()->user()?->name,
            ]);
        });

        return redirect()->route('services.index')->with('success', 'Transaksi servis berhasil ditambahkan.');
    }

    public function update(Request $request, VehicleService $service): RedirectResponse
    {
        DB::transaction(function () use ($request, $service) {
            $data = $this->validated($request);
            $partsText = $data['parts_text'] ?? '';
            $laborsText = $data['labors_text'] ?? '';
            unset($data['parts_text'], $data['labors_text']);

            foreach (['before_photo_path', 'after_photo_path', 'invoice_document_path', 'receipt_document_path'] as $column) {
                $data[$column] = $service->{$column};
            }

            $this->attachFiles($request, $data);
            $service->update($data);
            $service->parts()->delete();
            $service->labors()->delete();
            $this->saveDetails($service, $partsText, $laborsText);
            $this->syncVehicle($service);

            AuditLog::create([
                'activity' => 'Update Transaksi Servis',
                'details' => "Memperbarui servis di {$service->workshop_name}.",
                'user_name' => auth()->user()?->name,
            ]);
        });

        return redirect()->route('services.index')->with('success', 'Transaksi servis berhasil diperbarui.');
    }

    public function destroy(VehicleService $service): RedirectResponse
    {
        $label = $service->workshop_name;
        $service->delete();

        AuditLog::create([
            'activity' => 'Hapus Transaksi Servis',
            'details' => "Menghapus transaksi servis {$label}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('services.index')->with('success', 'Transaksi servis berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_date' => ['required', 'date'],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'workshop_name' => ['required', 'string', 'max:255'],
            'total_cost' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
            'parts_text' => ['nullable', 'string'],
            'labors_text' => ['nullable', 'string'],
            'before_photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'after_photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'invoice_document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'receipt_document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function attachFiles(Request $request, array &$data): void
    {
        $mapping = [
            'before_photo_file' => ['before_photo_path', 'uploads/service-before'],
            'after_photo_file' => ['after_photo_path', 'uploads/service-after'],
            'invoice_document_file' => ['invoice_document_path', 'uploads/service-invoices'],
            'receipt_document_file' => ['receipt_document_path', 'uploads/service-receipts'],
        ];

        foreach ($mapping as $input => [$column, $directory]) {
            unset($data[$input]);
            $upload = Uploads::publicFile($request->file($input), $directory);
            if ($upload) {
                $data[$column] = $upload['path'];
            }
        }
    }

    private function saveDetails(VehicleService $service, ?string $partsText, ?string $laborsText): void
    {
        $partsTotal = 0;
        $laborsTotal = 0;

        foreach (preg_split('/\r\n|\r|\n/', (string) $partsText) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            [$name, $qty, $price] = array_pad(array_map('trim', explode('|', $line)), 3, null);
            $qty = max(1, (int) ($qty ?: 1));
            $price = max(0, (int) ($price ?: 0));
            $partsTotal += $qty * $price;

            ServicePart::create([
                'vehicle_service_id' => $service->id,
                'name' => $name ?: 'Sparepart',
                'qty' => $qty,
                'price' => $price,
            ]);
        }

        foreach (preg_split('/\r\n|\r|\n/', (string) $laborsText) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            [$name, $price] = array_pad(array_map('trim', explode('|', $line)), 2, null);
            $price = max(0, (int) ($price ?: 0));
            $laborsTotal += $price;

            ServiceLabor::create([
                'vehicle_service_id' => $service->id,
                'name' => $name ?: 'Jasa servis',
                'price' => $price,
            ]);
        }

        if (($service->total_cost ?? 0) <= 0 && ($partsTotal + $laborsTotal) > 0) {
            $service->updateQuietly(['total_cost' => $partsTotal + $laborsTotal]);
        }
    }

    private function syncVehicle(VehicleService $service): void
    {
        $vehicle = $service->vehicle;
        if (! $vehicle) {
            return;
        }

        if (($service->odometer ?? 0) > ($vehicle->odometer ?? 0)) {
            $vehicle->odometer = $service->odometer;
        }

        if ($vehicle->status !== 'Rusak / Grounded') {
            $vehicle->status = 'Servis';
        }

        $vehicle->save();
    }
}
