<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Holder;
use App\Models\PlateRenewal;
use App\Models\ServiceLabor;
use App\Models\ServicePart;
use App\Models\Setting;
use App\Models\TaxPayment;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $logs = AuditLog::latest()->limit(60)->get();

        return view('settings.index', compact('settings', 'logs'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'instansi_name' => ['required', 'string', 'max:255'],
            'instansi_address' => ['nullable', 'string'],
            'instansi_head_name' => ['nullable', 'string', 'max:255'],
            'instansi_head_nip' => ['nullable', 'string', 'max:255'],
            'instansi_phone' => ['nullable', 'string', 'max:255'],
            'instansi_email' => ['nullable', 'email', 'max:255'],
            'app_footer' => ['nullable', 'string'],
            'instansi_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
        ]);

        if ($request->hasFile('instansi_logo')) {
            $data['instansi_logo_path'] = $this->storePublicFile($request->file('instansi_logo'), 'uploads/logos');
        }

        unset($data['instansi_logo']);

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        AuditLog::create([
            'activity' => 'Update Pengaturan',
            'details' => 'Memperbarui profil instansi, logo, dan konfigurasi aplikasi.',
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('settings.index')->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function exportBackup()
    {
        $payload = [
            'version' => '2.0-laravel-blade-mysql',
            'timestamp' => now()->toIso8601String(),
            'vehicles' => Vehicle::with('holder')->get()->toArray(),
            'holders' => Holder::with('vehicles')->get()->toArray(),
            'taxPayments' => TaxPayment::all()->toArray(),
            'plateRenewals' => PlateRenewal::all()->toArray(),
            'services' => VehicleService::with(['parts', 'labors'])->get()->toArray(),
            'serviceParts' => ServicePart::all()->toArray(),
            'serviceLabors' => ServiceLabor::all()->toArray(),
            'documents' => VehicleDocument::all()->toArray(),
            'settings' => Setting::pluck('value', 'key')->toArray(),
            'auditLogs' => AuditLog::latest()->get()->toArray(),
        ];

        AuditLog::create([
            'activity' => 'Backup Database',
            'details' => 'Mengunduh salinan database JSON sistem.',
            'user_name' => auth()->user()?->name,
        ]);

        $filename = 'backup-database-disnav-'.now()->format('Y-m-d-His').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function importBackup(Request $request): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
        ]);

        $payload = json_decode(file_get_contents($request->file('backup_file')->getRealPath()), true);
        if (! is_array($payload) || ! array_key_exists('vehicles', $payload) || ! array_key_exists('holders', $payload)) {
            return back()->withErrors(['backup_file' => 'Format backup tidak valid.']);
        }

        DB::transaction(function () use ($payload) {
            Schema::disableForeignKeyConstraints();

            foreach (['service_labors', 'service_parts', 'vehicle_services', 'vehicle_documents', 'plate_renewals', 'tax_payments', 'vehicles', 'holders', 'settings', 'audit_logs'] as $table) {
                DB::table($table)->truncate();
            }

            $insertRows = function (string $table, array $rows, array $columns): void {
                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $clean = [];
                    foreach ($columns as $column) {
                        if (array_key_exists($column, $row)) {
                            $clean[$column] = is_array($row[$column]) ? null : $row[$column];
                        }
                    }

                    if ($clean) {
                        DB::table($table)->insert($clean);
                    }
                }
            };

            $insertRows('holders', $payload['holders'] ?? [], ['id','name','nip','sk_number','assignment_date','sk_document_path','sk_file_name','position','unit','phone','email','created_at','updated_at']);
            $insertRows('vehicles', $payload['vehicles'] ?? [], ['id','holder_id','asset_code','brand_model','category','police_number','bpkb_number','chassis_number','engine_number','year','color','fuel_type','odometer','tax_due_date','plate_due_date','status','location','description','created_at','updated_at']);
            $insertRows('tax_payments', $payload['taxPayments'] ?? [], ['id','vehicle_id','payment_date','amount','payment_type','invoice_no','receipt_path','status','created_at','updated_at']);
            $insertRows('plate_renewals', $payload['plateRenewals'] ?? [], ['id','vehicle_id','renewal_date','new_plate_due_date','invoice_no','cost','tnkb_document_path','created_at','updated_at']);
            $insertRows('vehicle_documents', $payload['documents'] ?? [], ['id','vehicle_id','title','file_type','upload_date','file_path','file_name','file_size','created_at','updated_at']);
            $insertRows('vehicle_services', $payload['services'] ?? [], ['id','vehicle_id','service_date','odometer','workshop_name','total_cost','before_photo_path','after_photo_path','invoice_document_path','receipt_document_path','notes','created_at','updated_at']);
            $insertRows('service_parts', $payload['serviceParts'] ?? collect($payload['services'] ?? [])->flatMap(fn ($s) => $s['parts'] ?? [])->values()->all(), ['id','vehicle_service_id','name','qty','price','created_at','updated_at']);
            $insertRows('service_labors', $payload['serviceLabors'] ?? collect($payload['services'] ?? [])->flatMap(fn ($s) => $s['labors'] ?? [])->values()->all(), ['id','vehicle_service_id','name','price','created_at','updated_at']);

            foreach (($payload['settings'] ?? []) as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value]);
            }

            $insertRows('audit_logs', $payload['auditLogs'] ?? [], ['id','activity','details','user_name','created_at','updated_at']);

            Schema::enableForeignKeyConstraints();

            AuditLog::create([
                'activity' => 'Restore Database',
                'details' => 'Memulihkan database dari berkas backup JSON eksternal.',
                'user_name' => auth()->user()?->name,
            ]);
        });

        return redirect()->route('settings.index')->with('success', 'Database berhasil dipulihkan dari file backup.');
    }

    private function storePublicFile($file, string $directory): string
    {
        $destination = public_path($directory);
        if (! is_dir($destination)) {
            mkdir($destination, 0775, true);
        }

        $name = now()->format('YmdHis').'_'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$file->getClientOriginalExtension();
        $file->move($destination, $name);

        return trim($directory, '/').'/'.$name;
    }
}
