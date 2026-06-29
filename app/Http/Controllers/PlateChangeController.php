<?php

namespace App\Http\Controllers;

use App\Models\PlateChange;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class PlateChangeController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = Vehicle::with('holder')->orderBy('asset_code')->get();
        $query = PlateChange::with('vehicle')->latest('registration_date');
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn($w) => $w->where('invoice_number','like',"%{$q}%")->orWhereHas('vehicle', fn($v)=>$v->where('plate_number','like',"%{$q}%")->orWhere('brand_type','like',"%{$q}%")));
        }
        $changes = $query->get();
        $edit = $request->filled('edit') ? PlateChange::find($request->edit) : null;
        return view('plates.index', compact('vehicles','changes','edit'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($path = $this->uploadFile($request, 'receipt_file', 'tnkb-baru')) $data['receipt_file'] = $path;
        $change = PlateChange::create($data);
        $change->vehicle?->update(['plate_due_at' => $change->valid_until]);
        $this->logActivity('INPUT GANTI PLAT', 'Mencatat pergantian plat TNKB '.$change->invoice_number.' senilai '.rupiah($change->amount).'.');
        return back()->with('ok','Catatan pergantian plat disimpan.');
    }

    public function update(Request $request, PlateChange $plateChange)
    {
        $data = $this->validated($request);
        if ($path = $this->uploadFile($request, 'receipt_file', 'tnkb-baru')) $data['receipt_file'] = $path;
        $plateChange->update($data);
        $plateChange->vehicle?->update(['plate_due_at' => $plateChange->valid_until]);
        $this->logActivity('UPDATE GANTI PLAT', 'Mengubah catatan ganti plat '.$plateChange->invoice_number.'.');
        return redirect()->route('plates.index')->with('ok','Catatan ganti plat diperbarui.');
    }

    public function destroy(PlateChange $plateChange)
    {
        $invoice = $plateChange->invoice_number;
        $plateChange->delete();
        $this->logActivity('HAPUS GANTI PLAT', 'Menghapus catatan ganti plat '.$invoice.'.');
        return back()->with('ok','Catatan ganti plat dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vehicle_id'=>'required|exists:vehicles,id', 'invoice_number'=>'required|string|max:120', 'registration_date'=>'required|date',
            'valid_until'=>'required|date', 'amount'=>'required|integer|min:0', 'receipt_file'=>'nullable|file|max:4096', 'notes'=>'nullable|string|max:800'
        ]);
    }
}
