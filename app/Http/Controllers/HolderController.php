<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Holder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HolderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Holder::with('vehicles')->withCount('vehicles')->latest();
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('nip', 'like', "%{$q}%")
                    ->orWhere('sk_number', 'like', "%{$q}%")
                    ->orWhere('position', 'like', "%{$q}%")
                    ->orWhere('unit', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }
        $holders = $query->paginate(10)->withQueryString();
        $edit = $request->filled('edit') ? Holder::find($request->edit) : null;
        return view('holders.index', compact('holders', 'edit'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->attachSkDocument($request, $data);
        $holder = Holder::create($data);
        AuditLog::create(['activity' => 'Tambah Pemegang', 'details' => "Menambahkan {$holder->name} sebagai pemegang kendaraan berdasarkan SK {$holder->sk_number}.", 'user_name' => auth()->user()?->name]);
        return redirect()->route('holders.index')->with('success', 'Data pemegang berhasil ditambahkan.');
    }

    public function update(Request $request, Holder $holder): RedirectResponse
    {
        $data = $this->validated($request);
        if (! array_key_exists('sk_document_path', $data)) {
            $data['sk_document_path'] = $holder->sk_document_path;
            $data['sk_file_name'] = $holder->sk_file_name;
        }
        $this->attachSkDocument($request, $data);
        $holder->update($data);
        AuditLog::create(['activity' => 'Update Pemegang', 'details' => "Memperbarui data {$holder->name} dan arsip SK pembagian kendaraan.", 'user_name' => auth()->user()?->name]);
        return redirect()->route('holders.index')->with('success', 'Data pemegang berhasil diperbarui.');
    }

    public function destroy(Holder $holder): RedirectResponse
    {
        $name = $holder->name;
        $assignedCount = $holder->vehicles()->count();
        $holder->vehicles()->update(['holder_id' => null]);
        $holder->delete();
        AuditLog::create(['activity' => 'Hapus Pemegang', 'details' => "Menghapus pemegang {$name} dan melepas {$assignedCount} aset dari penanggung jawab tersebut.", 'user_name' => auth()->user()?->name]);
        return redirect()->route('holders.index')->with('success', 'Data pemegang berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:255'],
            'sk_number' => ['nullable', 'string', 'max:255'],
            'assignment_date' => ['nullable', 'date'],
            'position' => ['nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'sk_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function attachSkDocument(Request $request, array &$data): void
    {
        unset($data['sk_document']);
        if (! $request->hasFile('sk_document')) {
            return;
        }
        $file = $request->file('sk_document');
        $directory = public_path('uploads/holders');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $name = now()->format('YmdHis').'_'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$file->getClientOriginalExtension();
        $file->move($directory, $name);
        $data['sk_document_path'] = 'uploads/holders/'.$name;
        $data['sk_file_name'] = $file->getClientOriginalName();
    }
}
