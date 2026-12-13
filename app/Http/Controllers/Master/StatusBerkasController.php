<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\StatusBerkas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatusBerkasController extends Controller
{
    public function index(): View
    {
        $statuses = StatusBerkas::withCount('permohonans')->orderBy('urutan')->get();

        return view('master.status.index', compact('statuses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_status' => ['required', 'string', 'max:30', 'unique:status_berkas,kode_status'],
            'nama_status' => ['required', 'string', 'max:100'],
            'urutan' => ['required', 'integer', 'min:1'],
            'warna_badge' => ['required', 'string', 'max:30'],
            'keterangan_publik' => ['required', 'string', 'max:255'],
            'is_final' => ['nullable', 'boolean'],
        ]);

        StatusBerkas::create([
            'kode_status' => strtoupper($validated['kode_status']),
            'nama_status' => $validated['nama_status'],
            'urutan' => $validated['urutan'],
            'warna_badge' => $validated['warna_badge'],
            'keterangan_publik' => $validated['keterangan_publik'],
            'is_final' => $request->boolean('is_final'),
        ]);

        return back()->with('success', 'Tahapan status berkas berhasil ditambahkan.');
    }

    public function destroy(StatusBerkas $statusBerkas): RedirectResponse
    {
        if ($statusBerkas->permohonans()->exists()) {
            return back()->with('error', 'Status tidak dapat dihapus karena masih digunakan pada permohonan.');
        }
        $statusBerkas->delete();

        return back()->with('success', 'Status berkas berhasil dihapus.');
    }
}
