<?php

namespace App\Http\Controllers;

use App\Models\Asnaf;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Mustahik;
use App\Services\AdminNotificationService;
use App\Support\DataTableHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MustahikController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('tab') === 'calon' ? 'calon' : 'resmi';

        return $this->listByStatus($request, $status, 'Data Mustahik & Calon Mustahik');
    }

    public function calonIndex(Request $request): View
    {
        return $this->listByStatus($request, 'calon', 'Data Mustahik & Calon Mustahik');
    }

    private function listByStatus(Request $request, string $status, string $pageTitle): View
    {
        $asnafs = Asnaf::orderBy('id')->get();
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();
        $countResmi = Mustahik::where('status_kepesertaan', 'resmi')->count();
        $countCalon = Mustahik::where('status_kepesertaan', 'calon')->count();

        return view('mustahik.index', compact(
            'asnafs',
            'kecamatans',
            'status',
            'pageTitle',
            'countResmi',
            'countCalon'
        ));
    }

    public function show(Mustahik $mustahik): View
    {
        $mustahik->load([
            'desa.kecamatan',
            'asnaf',
            'permohonans' => fn ($q) => $q->with(['jenisPermohonan', 'programBantuan', 'statusBerkas', 'latestKeputusanPleno'])->latest(),
            'penyalurans' => fn ($q) => $q->with(['programBantuan', 'petugasPenyalur'])->latest(),
        ]);

        return view('mustahik.show', compact('mustahik'));
    }

    public function data(Request $request): JsonResponse
    {
        $status = $request->query('status', 'resmi') === 'calon' ? 'calon' : 'resmi';
        $asnafId = $request->query('asnaf_id');
        $kecamatanId = $request->query('kecamatan_id');

        $query = Mustahik::query()
            ->with(['desa.kecamatan', 'asnaf'])
            ->withCount('permohonans')
            ->where('status_kepesertaan', $status)
            ->when($asnafId, fn ($q) => $q->where('asnaf_id', $asnafId))
            ->when($kecamatanId, fn ($q) => $q->whereHas('desa', fn ($d) => $d->where('kecamatan_id', $kecamatanId)));

        return DataTableHelper::make(
            $request,
            $query,
            ['nik', 'nama_lengkap', 'kode_mustahik', 'kode_calon', 'no_hp'],
            ['created_at', 'nama_lengkap', null, null, null, null],
            function (Mustahik $m) {
                return [
                    'id' => $m->id,
                    'kode' => $m->status_kepesertaan === 'resmi' ? $m->kode_mustahik : $m->kode_calon,
                    'nik' => $m->nik,
                    'tipe_mustahik' => $m->tipe_mustahik ?? 'perorangan',
                    'kategori_lembaga' => $m->kategori_lembaga,
                    'status_kepesertaan' => $m->status_kepesertaan,
                    'nama_lengkap' => $m->nama_lengkap,
                    'no_hp' => $m->no_hp ?: '-',
                    'desa' => $m->desa->nama_desa ?? '-',
                    'kecamatan' => $m->desa->kecamatan->nama_kecamatan ?? '-',
                    'asnaf' => $m->asnaf->nama_asnaf ?? '-',
                    'permohonans_count' => $m->permohonans_count,
                    'show_url' => route('mustahik.show', $m),
                    'edit_url' => route('mustahik.edit', $m),
                    'can_edit' => $m->canBeEditedBy(auth()->user()),
                    'can_delete' => $m->canBeDeletedBy(auth()->user()),
                    'destroy_url' => route('mustahik.destroy', $m),
                ];
            }
        );
    }

    public function edit(Mustahik $mustahik): View|RedirectResponse
    {
        if (! $mustahik->canBeEditedBy(auth()->user())) {
            return redirect()
                ->route('mustahik.show', $mustahik)
                ->with('error', 'Edit data mustahik terkunci. Silakan ajukan izin edit kepada Admin / Pimpinan terlebih dahulu.');
        }

        $kecamatans = Kecamatan::with(['desas' => fn ($q) => $q->orderBy('nama_desa')])->orderBy('nama_kecamatan')->get();
        $asnafs = Asnaf::orderBy('id')->get();

        return view('mustahik.edit', compact('mustahik', 'kecamatans', 'asnafs'));
    }

    public function update(Request $request, Mustahik $mustahik): RedirectResponse
    {
        if (! $mustahik->canBeEditedBy(auth()->user())) {
            return redirect()
                ->route('mustahik.show', $mustahik)
                ->with('error', 'Perubahan data mustahik terkunci. Silakan ajukan izin edit kepada Admin / Pimpinan terlebih dahulu.');
        }
        $isLembaga = ($request->input('tipe_mustahik', $mustahik->tipe_mustahik) === 'lembaga');
        $validated = $request->validate([
            'tipe_mustahik' => ['nullable', 'in:perorangan,lembaga'],
            'kategori_lembaga' => [$isLembaga ? 'required' : 'nullable', 'string', 'max:60'],
            'nik' => [$isLembaga ? 'nullable' : 'required', 'digits:16', 'unique:mustahiks,nik,'.$mustahik->id],
            'no_kk' => [$isLembaga ? 'nullable' : 'required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => [$isLembaga ? 'nullable' : 'required', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['required', 'string'],
            'desa_id' => ['required', 'exists:desas,id'],
            'asnaf_id' => ['nullable', 'exists:asnafs,id'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
        ]);

        if ($isLembaga) {
            $validated['nik'] = null;
            $validated['no_kk'] = null;
            $validated['jenis_kelamin'] = null;
        } else {
            $validated['kategori_lembaga'] = null;
        }
        $validated['tipe_mustahik'] = $isLembaga ? 'lembaga' : 'perorangan';

        $mustahik->update($validated);

        if ($request->boolean('_embed')) {
            return redirect()->route('mustahik.show', ['mustahik' => $mustahik, 'embed' => 1])->with('success', 'Data mustahik berhasil diperbarui.');
        }

        return redirect()->route('mustahik.show', $mustahik)->with('success', 'Data mustahik berhasil diperbarui.');
    }

    public function destroy(Request $request, Mustahik $mustahik): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($mustahik->permohonans()->exists() || $mustahik->penyalurans()->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Data mustahik tidak dapat dihapus karena masih memiliki riwayat permohonan atau penyaluran.'], 422);
            }

            return back()->with('error', 'Data mustahik tidak dapat dihapus karena masih memiliki riwayat permohonan atau penyaluran.');
        }

        if (! $mustahik->canBeDeletedBy(auth()->user())) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Penghapusan data mustahik terkunci. Silakan ajukan izin hapus kepada Admin / Pimpinan terlebih dahulu.'], 403);
            }

            return back()->with('error', 'Penghapusan data mustahik terkunci. Silakan ajukan izin hapus kepada Admin / Pimpinan terlebih dahulu.');
        }

        $redirectParams = $mustahik->status_kepesertaan === 'calon' ? ['tab' => 'calon'] : [];
        $mustahik->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Data mustahik berhasil dihapus.']);
        }

        return redirect()->route('mustahik.index', $redirectParams)->with('success', 'Data mustahik berhasil dihapus.');
    }

    public function requestUnlock(Request $request, Mustahik $mustahik): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $requester = auth()->user();

        AdminNotificationService::dispatch(
            'koreksi_mustahik',
            "Permintaan Izin Edit Mustahik: {$mustahik->nama_lengkap}",
            "{$requester->name} meminta izin edit data mustahik {$mustahik->nama_lengkap} (NIK: {$mustahik->nik}). Alasan: {$validated['alasan']}",
            route('mustahik.show', $mustahik),
            'Admin / Pimpinan'
        );

        return back()->with('success', 'Permintaan izin edit data mustahik berhasil dikirim ke notifikasi Admin / Pimpinan.');
    }

    public function unlockEdit(Request $request, Mustahik $mustahik): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang membuka kunci edit data mustahik.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $mustahik->update([
            'edit_unlocked_at' => now(),
            'edit_unlocked_by' => $user->id,
            'edit_unlock_reason' => $validated['alasan'],
        ]);

        AdminNotificationService::dispatch(
            'koreksi_mustahik',
            "Izin Edit Mustahik Dibuka: {$mustahik->nama_lengkap}",
            "{$user->name} membuka izin edit data mustahik {$mustahik->nama_lengkap}. Alasan: {$validated['alasan']}",
            route('mustahik.show', $mustahik),
            'Admin / Pimpinan'
        );

        return back()->with('success', 'Izin edit data mustahik dibuka.');
    }

    public function lockEdit(Mustahik $mustahik): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang mengunci kembali izin edit.');
        }

        $mustahik->update([
            'edit_unlocked_at' => null,
            'edit_unlocked_by' => null,
            'edit_unlock_reason' => null,
        ]);

        return back()->with('success', 'Izin edit data mustahik telah dikunci kembali.');
    }

    public function requestDelete(Request $request, Mustahik $mustahik): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $requester = auth()->user();

        AdminNotificationService::dispatch(
            'izin_hapus_mustahik',
            "Permintaan Izin Hapus Mustahik: {$mustahik->nama_lengkap}",
            "{$requester->name} meminta izin menghapus data mustahik {$mustahik->nama_lengkap} (NIK: {$mustahik->nik}). Alasan: {$validated['alasan']}",
            route('mustahik.show', $mustahik),
            'Admin / Pimpinan'
        );

        return back()->with('success', 'Permintaan izin hapus data mustahik berhasil dikirim ke notifikasi Admin / Pimpinan.');
    }

    public function approveDelete(Request $request, Mustahik $mustahik): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang memberi izin hapus data mustahik.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $mustahik->update([
            'delete_unlocked_at' => now(),
            'delete_unlocked_by' => $user->id,
            'delete_unlock_reason' => $validated['alasan'],
        ]);

        AdminNotificationService::dispatch(
            'izin_hapus_mustahik',
            "Izin Hapus Mustahik Disetujui: {$mustahik->nama_lengkap}",
            "{$user->name} menyetujui izin hapus data mustahik {$mustahik->nama_lengkap}. Alasan: {$validated['alasan']}",
            route('mustahik.show', $mustahik),
            'Admin / Pimpinan'
        );

        return back()->with('success', 'Izin hapus data mustahik telah dibuka.');
    }

    public function revokeDelete(Mustahik $mustahik): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang mencabut izin hapus.');
        }

        $mustahik->update([
            'delete_unlocked_at' => null,
            'delete_unlocked_by' => null,
            'delete_unlock_reason' => null,
        ]);

        return back()->with('success', 'Izin hapus data mustahik telah dikunci kembali.');
    }

    public function lookupByNik(Request $request): JsonResponse
    {
        $nik = preg_replace('/\D/', '', (string) $request->query('nik', ''));
        if (strlen($nik) !== 16) {
            return response()->json(['found' => false]);
        }

        $mustahik = Mustahik::with('desa.kecamatan')->where('nik', $nik)->first();
        if (! $mustahik) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'data' => [
                'id' => $mustahik->id,
                'kode_mustahik' => $mustahik->kode_mustahik,
                'kode_calon' => $mustahik->kode_calon,
                'tipe_mustahik' => $mustahik->tipe_mustahik ?? 'perorangan',
                'kategori_lembaga' => $mustahik->kategori_lembaga,
                'status_kepesertaan' => $mustahik->status_kepesertaan,
                'nik' => $mustahik->nik,
                'no_kk' => $mustahik->no_kk,
                'nama_lengkap' => $mustahik->nama_lengkap,
                'jenis_kelamin' => $mustahik->jenis_kelamin,
                'tempat_lahir' => $mustahik->tempat_lahir,
                'tanggal_lahir' => $mustahik->tanggal_lahir?->format('Y-m-d'),
                'no_hp' => $mustahik->no_hp,
                'alamat' => $mustahik->alamat,
                'desa_id' => $mustahik->desa_id,
                'kecamatan_id' => $mustahik->desa?->kecamatan_id,
                'asnaf_id' => $mustahik->asnaf_id,
                'pekerjaan' => $mustahik->pekerjaan,
            ],
        ]);
    }

    public function lookupLembaga(Request $request): JsonResponse
    {
        $nama = trim((string) $request->query('nama', ''));
        $desaId = (int) $request->query('desa_id', 0);

        if (strlen($nama) < 3 || $desaId <= 0) {
            return response()->json(['found' => false]);
        }

        $mustahik = Mustahik::with('desa.kecamatan')
            ->where('tipe_mustahik', 'lembaga')
            ->where('desa_id', $desaId)
            ->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [mb_strtolower($nama)])
            ->first();

        if (! $mustahik) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'data' => [
                'id' => $mustahik->id,
                'kode_mustahik' => $mustahik->kode_mustahik,
                'kode_calon' => $mustahik->kode_calon,
                'tipe_mustahik' => $mustahik->tipe_mustahik,
                'kategori_lembaga' => $mustahik->kategori_lembaga,
                'nama_lengkap' => $mustahik->nama_lengkap,
                'no_hp' => $mustahik->no_hp,
                'alamat' => $mustahik->alamat,
                'desa_id' => $mustahik->desa_id,
                'kecamatan_id' => $mustahik->desa?->kecamatan_id,
            ],
        ]);
    }
}
