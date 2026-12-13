<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PengaturanDokumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengaturanDokumenController extends Controller
{
    public function index(): View
    {
        $pengaturan = PengaturanDokumen::current();

        return view('master.pengaturan-dokumen.index', compact('pengaturan'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lembaga' => ['required', 'string', 'max:150'],
            'nama_daerah' => ['required', 'string', 'max:150'],
            'alamat_kop' => ['nullable', 'string', 'max:255'],
            'kontak_kop' => ['nullable', 'string', 'max:255'],
            'nama_ketua' => ['required', 'string', 'max:150'],
            'jabatan_penandatangan' => ['required', 'string', 'max:150'],
            'kota_surat' => ['required', 'string', 'max:100'],
            'logo_height' => ['required', 'integer', 'min:40', 'max:250'],
            'opsi_instruksi_disposisi' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);

        $record = PengaturanDokumen::first() ?? new PengaturanDokumen();

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            if ($record->logo_path && Storage::disk('public')->exists($record->logo_path)) {
                Storage::disk('public')->delete($record->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('kop', 'public');
        }

        unset($validated['logo']);
        $record->fill($validated)->save();

        return back()->with('success', 'Pengaturan KOP & Pimpinan dokumen berhasil disimpan.');
    }
}
