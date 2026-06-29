<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\TaxPayment;
use App\Models\Vehicle;
use App\Support\AssetNotifications;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = TaxPayment::with('vehicle.holder')->latest('payment_date')->latest();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('invoice_no', 'like', "%{$q}%")
                    ->orWhere('payment_type', 'like', "%{$q}%")
                    ->orWhere('status', 'like', "%{$q}%")
                    ->orWhereHas('vehicle', fn ($v) => $v->where('brand_model', 'like', "%{$q}%")->orWhere('police_number', 'like', "%{$q}%"));
            });
        }

        $taxPayments = $query->paginate(10)->withQueryString();
        $vehicles = Vehicle::orderBy('brand_model')->get();
        $edit = $request->filled('edit') ? TaxPayment::find($request->edit) : null;
        $alerts = Vehicle::with('holder')
            ->whereNotNull('tax_due_date')
            ->whereDate('tax_due_date', '<=', AssetNotifications::anchor()->addDays(60))
            ->orderBy('tax_due_date')
            ->get();

        return view('tax-payments.index', compact('taxPayments', 'vehicles', 'edit', 'alerts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->attachReceipt($request, $data);

        $payment = TaxPayment::create($data);
        $this->syncVehicleDueDate($payment);

        AuditLog::create([
            'activity' => 'Input Pajak',
            'details' => "Mencatat pembayaran pajak invoice {$payment->invoice_no}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('tax-payments.index')->with('success', 'Pembayaran pajak berhasil ditambahkan.');
    }

    public function update(Request $request, TaxPayment $taxPayment): RedirectResponse
    {
        $data = $this->validated($request);
        $data['receipt_path'] = $taxPayment->receipt_path;
        $this->attachReceipt($request, $data);

        $taxPayment->update($data);
        $this->syncVehicleDueDate($taxPayment);

        AuditLog::create([
            'activity' => 'Update Pajak',
            'details' => "Memperbarui pembayaran pajak invoice {$taxPayment->invoice_no}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('tax-payments.index')->with('success', 'Pembayaran pajak berhasil diperbarui.');
    }

    public function destroy(TaxPayment $taxPayment): RedirectResponse
    {
        $label = $taxPayment->invoice_no;
        $taxPayment->delete();

        AuditLog::create([
            'activity' => 'Hapus Pajak',
            'details' => "Menghapus pembayaran pajak {$label}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('tax-payments.index')->with('success', 'Pembayaran pajak berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:0'],
            'payment_type' => ['required', 'string', 'max:255'],
            'invoice_no' => ['nullable', 'string', 'max:255'],
            'receipt_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', 'string', 'max:255'],
        ]);
    }

    private function attachReceipt(Request $request, array &$data): void
    {
        unset($data['receipt_file']);
        $upload = Uploads::publicFile($request->file('receipt_file'), 'uploads/tax-receipts');
        if ($upload) {
            $data['receipt_path'] = $upload['path'];
        }
    }

    private function syncVehicleDueDate(TaxPayment $payment): void
    {
        if ($payment->status !== 'Lunas' || ! $payment->payment_date) {
            return;
        }

        $vehicle = $payment->vehicle;
        if (! $vehicle) {
            return;
        }

        $years = $payment->payment_type === '5 Tahunan' ? 5 : 1;
        $next = $payment->payment_date->copy()->addYears($years)->format('Y-m-d');
        $vehicle->tax_due_date = $next;

        if ($payment->payment_type === '5 Tahunan') {
            $vehicle->plate_due_date = $next;
        }

        $vehicle->save();
    }
}
