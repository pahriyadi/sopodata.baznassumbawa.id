<?php

namespace App\Http\Controllers;

use App\Models\ReferensiPegawai;
use App\Models\ReferensiTujuanSppd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterSppdReferensiController extends Controller
{
    public function index(): View
    {
        $pegawais = ReferensiPegawai::orderBy('nama')->get();

        return view('master.sppd-referensi.index', compact('pegawais'));
    }

    public function storePegawai(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:150'],
        ]);

        ReferensiPegawai::create($validated + ['is_active' => true]);

        return back()->with('success', 'Data pegawai berhasil ditambahkan ke referensi.');
    }

    public function togglePegawai(ReferensiPegawai $pegawai): RedirectResponse
    {
        $pegawai->update(['is_active' => ! $pegawai->is_active]);

        return back()->with('success', 'Status pegawai berhasil diperbarui.');
    }

    public function destroyPegawai(ReferensiPegawai $pegawai): RedirectResponse
    {
        $pegawai->delete();

        return back()->with('success', 'Data pegawai berhasil dihapus dari referensi.');
    }

    public function storeTujuan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:tempat_tujuan,maksud_tujuan'],
            'uraian' => ['required', 'string'],
        ]);

        ReferensiTujuanSppd::create($validated + ['is_active' => true]);

        return back()->with('success', 'Referensi tujuan perjalanan berhasil ditambahkan.');
    }

    public function toggleTujuan(ReferensiTujuanSppd $tujuan): RedirectResponse
    {
        $tujuan->update(['is_active' => ! $tujuan->is_active]);

        return back()->with('success', 'Status referensi tujuan berhasil diperbarui.');
    }

    public function destroyTujuan(ReferensiTujuanSppd $tujuan): RedirectResponse
    {
        $tujuan->delete();

        return back()->with('success', 'Referensi tujuan berhasil dihapus.');
    }
}
