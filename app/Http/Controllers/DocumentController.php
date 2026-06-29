<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('vehicles.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->attachDocument($request, $data);

        $document = VehicleDocument::create($data);
        AuditLog::create([
            'activity' => 'Unggah Dokumen',
            'details' => "Mencatat dokumen {$document->title}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Dokumen kendaraan berhasil ditambahkan.');
    }

    public function update(Request $request, VehicleDocument $document): RedirectResponse
    {
        $data = $this->validated($request);
        $data['file_path'] = $document->file_path;
        $data['file_name'] = $document->file_name;
        $data['file_size'] = $document->file_size;
        $this->attachDocument($request, $data);

        $document->update($data);
        AuditLog::create([
            'activity' => 'Update Dokumen',
            'details' => "Memperbarui dokumen {$document->title}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Dokumen kendaraan berhasil diperbarui.');
    }

    public function destroy(VehicleDocument $document): RedirectResponse
    {
        $title = $document->title;
        $document->delete();

        AuditLog::create([
            'activity' => 'Hapus Dokumen',
            'details' => "Menghapus dokumen {$title}.",
            'user_name' => auth()->user()?->name,
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Dokumen kendaraan berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'title' => ['required', 'string', 'max:255'],
            'file_type' => ['required', 'string', 'max:255'],
            'upload_date' => ['nullable', 'date'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function attachDocument(Request $request, array &$data): void
    {
        unset($data['document_file']);
        $upload = Uploads::publicFile($request->file('document_file'), 'uploads/documents');
        if ($upload) {
            $data['file_path'] = $upload['path'];
            $data['file_name'] = $upload['name'];
            $data['file_size'] = $upload['size'];
        }
    }
}
