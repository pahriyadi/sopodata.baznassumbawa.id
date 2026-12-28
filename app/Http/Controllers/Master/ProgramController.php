<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\JenisPermohonan;
use App\Models\ProgramBantuan;
use App\Models\ReferensiDokumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(): View
    {
        $programs = ProgramBantuan::withCount('jenisPermohonans')->orderBy('kode_program')->get();
        $jenisPermohonans = JenisPermohonan::with(['programBantuan', 'referensiDokumens'])->orderBy('kode_jenis')->get();
        $dokumens = ReferensiDokumen::orderBy('nama_dokumen')->get();

        return view('master.program.index', compact('programs', 'jenisPermohonans', 'dokumens'));
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_program' => ['required', 'string', 'max:20', 'unique:program_bantuans,kode_program'],
            'nama_program' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        ProgramBantuan::create($validated + ['is_active' => true]);

        return back()->with('success', 'Program bantuan berhasil ditambahkan.');
    }

    public function storeJenis(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'program_bantuan_id' => ['required', 'exists:program_bantuans,id'],
            'kode_jenis' => ['required', 'string', 'max:30', 'unique:jenis_permohonans,kode_jenis'],
            'nama_jenis' => ['required', 'string', 'max:150'],
            'judul_disposisi' => ['nullable', 'string', 'max:150'],
            'dokumen_ids' => ['nullable', 'array'],
            'dokumen_ids.*' => ['exists:referensi_dokumens,id'],
        ]);

        $jenis = JenisPermohonan::create([
            'program_bantuan_id' => $validated['program_bantuan_id'],
            'kode_jenis' => $validated['kode_jenis'],
            'nama_jenis' => $validated['nama_jenis'],
            'judul_disposisi' => $validated['judul_disposisi'] ?? null,
            'butuh_rekomendasi_eksternal' => $request->boolean('butuh_rekomendasi_eksternal'),
            'butuh_rumah_singgah' => $request->boolean('butuh_rumah_singgah'),
            'is_active' => true,
        ]);

        if (! empty($validated['dokumen_ids'])) {
            $sync = [];
            foreach ($validated['dokumen_ids'] as $dokId) {
                $sync[$dokId] = ['is_wajib' => true];
            }
            $jenis->referensiDokumens()->sync($sync);
        }

        return back()->with('success', 'Jenis permohonan berhasil ditambahkan.');
    }

    public function updateJenis(Request $request, JenisPermohonan $jenis): RedirectResponse
    {
        $validated = $request->validate([
            'program_bantuan_id' => ['required', 'exists:program_bantuans,id'],
            'kode_jenis' => ['required', 'string', 'max:30', 'unique:jenis_permohonans,kode_jenis,'.$jenis->id],
            'nama_jenis' => ['required', 'string', 'max:150'],
            'judul_disposisi' => ['nullable', 'string', 'max:255'],
            'dokumen_ids' => ['nullable', 'array'],
            'dokumen_ids.*' => ['exists:referensi_dokumens,id'],
        ]);

        $jenis->update([
            'program_bantuan_id' => $validated['program_bantuan_id'],
            'kode_jenis' => $validated['kode_jenis'],
            'nama_jenis' => $validated['nama_jenis'],
            'judul_disposisi' => $validated['judul_disposisi'] ?? null,
            'butuh_rekomendasi_eksternal' => $request->boolean('butuh_rekomendasi_eksternal'),
            'butuh_rumah_singgah' => $request->boolean('butuh_rumah_singgah'),
        ]);

        $sync = [];
        foreach ($validated['dokumen_ids'] ?? [] as $dokId) {
            $sync[$dokId] = ['is_wajib' => true];
        }
        $jenis->referensiDokumens()->sync($sync);

        return back()->with('success', "Jenis permohonan & pemetaan dokumen '{$jenis->nama_jenis}' berhasil diperbarui.");
    }

    public function storeDokumen(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_dokumen' => ['required', 'string', 'max:30', 'unique:referensi_dokumens,kode_dokumen'],
            'nama_dokumen' => ['required', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_wajib_default' => ['nullable', 'boolean'],
        ]);

        ReferensiDokumen::create([
            'kode_dokumen' => strtoupper($validated['kode_dokumen']),
            'nama_dokumen' => $validated['nama_dokumen'],
            'keterangan' => $validated['keterangan'] ?? null,
            'is_wajib_default' => $request->boolean('is_wajib_default'),
            'is_active' => true,
        ]);

        return back()->with('success', 'Referensi dokumen syarat berhasil ditambahkan.');
    }

    public function updateDokumen(Request $request, ReferensiDokumen $dokumen): RedirectResponse
    {
        $validated = $request->validate([
            'kode_dokumen' => ['required', 'string', 'max:30', 'unique:referensi_dokumens,kode_dokumen,'.$dokumen->id],
            'nama_dokumen' => ['required', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $dokumen->update([
            'kode_dokumen' => strtoupper($validated['kode_dokumen']),
            'nama_dokumen' => $validated['nama_dokumen'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return back()->with('success', "Referensi dokumen '{$dokumen->nama_dokumen}' berhasil diperbarui.");
    }

    public function destroyProgram(ProgramBantuan $program): RedirectResponse
    {
        if ($program->permohonans()->exists() || $program->jenisPermohonans()->exists()) {
            return back()->with('error', 'Program tidak dapat dihapus karena masih digunakan.');
        }
        $program->delete();

        return back()->with('success', 'Program bantuan berhasil dihapus.');
    }

    public function destroyJenis(JenisPermohonan $jenis): RedirectResponse
    {
        if ($jenis->permohonans()->exists()) {
            return back()->with('error', 'Jenis permohonan masih digunakan pada transaksi.');
        }
        $jenis->delete();

        return back()->with('success', 'Jenis permohonan berhasil dihapus.');
    }

    public function toggleJenis(JenisPermohonan $jenis): RedirectResponse
    {
        $jenis->update(['is_active' => ! $jenis->is_active]);

        return back()->with('success', 'Status aktif jenis permohonan berhasil diperbarui.');
    }

    public function destroyDokumen(ReferensiDokumen $dokumen): RedirectResponse
    {
        if ($dokumen->jenisPermohonans()->exists()) {
            return back()->with('error', 'Referensi dokumen tidak dapat dihapus karena masih digunakan pada Jenis Permohonan.');
        }

        $dokumen->delete();

        return back()->with('success', 'Referensi dokumen berhasil dihapus.');
    }
}
