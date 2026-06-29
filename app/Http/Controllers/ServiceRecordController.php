<?php

namespace App\Http\Controllers;

use App\Models\ServiceRecord;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class ServiceRecordController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = Vehicle::orderBy('asset_code')->get();
        $query = ServiceRecord::with(['vehicle','parts','labours'])->latest('service_date');
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn($w) => $w->where('workshop','like',"%{$q}%")->orWhere('complaint','like',"%{$q}%")->orWhereHas('vehicle', fn($v)=>$v->where('plate_number','like',"%{$q}%")->orWhere('brand_type','like',"%{$q}%")));
        }
        $records = $query->get();
        $edit = $request->filled('edit') ? ServiceRecord::with(['parts','labours'])->find($request->edit) : null;
        return view('services.index', compact('vehicles','records','edit'));
    }

    public function show(ServiceRecord $serviceRecord)
    {
        $serviceRecord->load(['vehicle','parts','labours']);
        return view('services.show', compact('serviceRecord'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $record = $this->saveRecord(new ServiceRecord(), $request, $data);
        $this->logActivity('INPUT SERVIS', 'Mencatat transaksi servis '.$record->vehicle?->plate_number.' senilai '.rupiah($record->total_amount).'.');
        return back()->with('ok','Transaksi servis disimpan.');
    }

    public function update(Request $request, ServiceRecord $serviceRecord)
    {
        $data = $this->validated($request);
        $record = $this->saveRecord($serviceRecord, $request, $data);
        $this->logActivity('UPDATE SERVIS', 'Mengubah catatan kuitansi servis '.$record->vehicle?->plate_number.'.');
        return redirect()->route('services.index')->with('ok','Catatan servis diperbarui.');
    }

    public function destroy(ServiceRecord $serviceRecord)
    {
        $label = $serviceRecord->vehicle?->plate_number.' '.$serviceRecord->workshop;
        $serviceRecord->delete();
        $this->logActivity('HAPUS SERVIS', 'Menghapus transaksi servis '.$label.'.');
        return back()->with('ok','Transaksi servis dihapus.');
    }

    private function saveRecord(ServiceRecord $record, Request $request, array $data): ServiceRecord
    {
        foreach (['receipt_file'=>'kuitansi-servis','before_photo'=>'foto-servis','after_photo'=>'foto-servis'] as $field => $folder) {
            if ($path = $this->uploadFile($request, $field, $folder)) $data[$field] = $path;
        }

        $parts = $request->input('parts', []);
        $labours = $request->input('labours', []);
        $total = 0;
        foreach ($parts as $part) {
            $qty = (int)($part['quantity'] ?? 0); $price = (int)($part['unit_price'] ?? 0);
            if (($part['name'] ?? '') !== '') $total += $qty * $price;
        }
        foreach ($labours as $labour) {
            if (($labour['name'] ?? '') !== '') $total += (int)($labour['price'] ?? 0);
        }
        $data['total_amount'] = $total;
        $record->fill($data)->save();
        $record->parts()->delete();
        $record->labours()->delete();
        foreach ($parts as $part) {
            if (($part['name'] ?? '') !== '') $record->parts()->create(['name'=>$part['name'], 'quantity'=>(int)($part['quantity'] ?? 1), 'unit_price'=>(int)($part['unit_price'] ?? 0)]);
        }
        foreach ($labours as $labour) {
            if (($labour['name'] ?? '') !== '') $record->labours()->create(['name'=>$labour['name'], 'price'=>(int)($labour['price'] ?? 0)]);
        }
        return $record->fresh(['vehicle','parts','labours']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vehicle_id'=>'required|exists:vehicles,id', 'service_date'=>'required|date', 'odometer'=>'nullable|integer|min:0',
            'workshop'=>'required|string|max:180', 'complaint'=>'nullable|string|max:1000', 'status'=>'required|string|max:50',
            'receipt_file'=>'nullable|file|max:4096', 'before_photo'=>'nullable|file|max:4096', 'after_photo'=>'nullable|file|max:4096'
        ]);
    }
}
