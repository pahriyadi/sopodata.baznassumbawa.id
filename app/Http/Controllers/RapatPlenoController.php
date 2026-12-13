<?php

namespace App\Http\Controllers;

use App\Models\Asnaf;
use App\Models\KeputusanPleno;
use App\Models\Permohonan;
use App\Models\ProgramBantuan;
use App\Models\RapatPleno;
use App\Models\StatusBerkas;
use App\Models\SystemSetting;
use App\Models\TrackingBerkas;
use App\Support\DataTableHelper;
use App\Services\AdminNotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RapatPlenoController extends Controller
{
    private function ensurePlenoScheduleOpen(): ?RedirectResponse
    {
        $setting = SystemSetting::first();
        $isOpen = $setting
            ? $setting->isPlenoOpenFor(auth()->user())
            : (auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']) || now('Asia/Makassar')->dayOfWeekIso === 3);

        if (! $isOpen) {
            $hari = SystemSetting::namaHari((int) ($setting?->pleno_hari ?: 3));

            return redirect()
                ->route('dashboard')
                ->with('error', "Menu Rapat Pleno hanya dibuka setiap hari {$hari} (Waktu Makassar / Sumbawa Besar). Hubungi Admin / Pimpinan jika ada jadwal pleno mendadak.");
        }

        return null;
    }

    public function index(): View|RedirectResponse
    {
        if ($redirect = $this->ensurePlenoScheduleOpen()) {
            return $redirect;
        }
        $rapats = RapatPleno::with('pimpinanRapat')
            ->withCount([
                'keputusans',
                'keputusans as disetujui_count' => fn ($q) => $q->where('keputusan', 'Disetujui'),
                'keputusans as pending_count' => fn ($q) => $q->where('keputusan', 'Pending'),
                'keputusans as ditolak_count' => fn ($q) => $q->where('keputusan', 'Ditolak'),
            ])
            ->latest('tanggal_pleno')
            ->paginate(12);

        $antreanPlenoCount = Permohonan::whereHas('statusBerkas', fn ($q) => $q->whereIn('kode_status', ['REGISTRASI', 'VERIFIKASI', 'DISPOSISI', 'SURVEY', 'PLENO_PENDING']))
            ->count();

        return view('pleno.index', compact('rapats', 'antreanPlenoCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->ensurePlenoScheduleOpen()) {
            return $redirect;
        }
        $validated = $request->validate([
            'tanggal_pleno' => ['required', 'date'],
            'judul_rapat' => ['required', 'string', 'max:150'],
            'catatan' => ['nullable', 'string'],
        ]);

        $urut = RapatPleno::whereYear('tanggal_pleno', date('Y'))->count() + 1;
        $nomorPleno = sprintf('PLENO/%s/%s/%03d', date('Y'), date('m'), $urut);

        $rapat = RapatPleno::create([
            'nomor_pleno' => $nomorPleno,
            'tanggal_pleno' => $validated['tanggal_pleno'],
            'judul_rapat' => $validated['judul_rapat'],
            'pimpinan_rapat_id' => auth()->id(),
            'catatan' => $validated['catatan'] ?? null,
            'status_rapat' => 'Draft',
        ]);

        return redirect()->route('pleno.show', $rapat)->with('success', "Sesi Rapat Pleno {$nomorPleno} berhasil dibuat.");
    }

    public function show(RapatPleno $rapatPleno): View|RedirectResponse
    {
        if ($redirect = $this->ensurePlenoScheduleOpen()) {
            return $redirect;
        }
        if ($rapatPleno->status_rapat === 'Selesai' && ! auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            return redirect()
                ->route('pleno.index')
                ->with('error', 'Sesi Rapat Pleno sudah selesai dan dikunci. Hanya Admin / Pimpinan yang dapat membukanya.');
        }

        $rapatPleno->load([
            'pimpinanRapat',
            'keputusans.permohonan.mustahik.desa.kecamatan',
            'keputusans.permohonan.mustahik.asnaf',
            'keputusans.permohonan.programBantuan',
            'keputusans.permohonan.jenisPermohonan',
            'keputusans.pemutus',
        ]);

        $sudahDiputuskanIds = $rapatPleno->keputusans->pluck('permohonan_id')->all();

        $kandidatPermohonans = Permohonan::with(['mustahik.desa.kecamatan', 'mustahik.asnaf', 'programBantuan', 'jenisPermohonan', 'statusBerkas'])
            ->whereNotIn('id', $sudahDiputuskanIds)
            ->whereHas('statusBerkas', fn ($q) => $q->whereIn('kode_status', ['REGISTRASI', 'VERIFIKASI', 'DISPOSISI', 'SURVEY', 'PLENO_PENDING']))
            ->latest()
            ->get();

        $asnafs = Asnaf::orderBy('id')->get();
        $programs = ProgramBantuan::where('is_active', true)->orderBy('nama_program')->get();

        return view('pleno.show', compact('rapatPleno', 'kandidatPermohonans', 'asnafs', 'programs'));
    }

    public function decide(Request $request, RapatPleno $rapatPleno): RedirectResponse
    {
        if ($rapatPleno->status_rapat === 'Selesai') {
            return back()->with('error', 'Sesi Rapat Pleno sudah selesai dan tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'permohonan_id' => ['required', 'exists:permohonans,id'],
            'keputusan' => ['required', 'in:Disetujui,Pending,Ditolak,Survey'],
            'asnaf_id' => ['required_if:keputusan,Disetujui', 'nullable', 'exists:asnafs,id'],
            'program_bantuan_id' => ['required', 'exists:program_bantuans,id'],
            'nominal_disetujui' => ['required_if:keputusan,Disetujui', 'nullable', 'numeric', 'min:0'],
            'bentuk_bantuan' => ['required', 'string', 'max:100'],
            'catatan_pleno' => ['nullable', 'string'],
        ], [
            'asnaf_id.required_if' => 'Kategori Asnaf wajib dipilih saat permohonan Disetujui.',
        ]);

        if (Permohonan::whereKey($validated['permohonan_id'])->whereHas('closingItem')->exists()) {
            return back()->with('error', 'Keputusan tidak dapat diubah karena berkas sudah masuk Closing Mingguan Bendahara.');
        }

        DB::transaction(function () use ($rapatPleno, $validated) {
            $permohonan = Permohonan::with('mustahik')->findOrFail($validated['permohonan_id']);

            $permohonan->update([
                'program_bantuan_id' => $validated['program_bantuan_id'],
            ]);

            if (! empty($validated['asnaf_id'])) {
                $permohonan->mustahik->update([
                    'asnaf_id' => $validated['asnaf_id'],
                ]);
            }

            KeputusanPleno::updateOrCreate(
                [
                    'rapat_pleno_id' => $rapatPleno->id,
                    'permohonan_id' => $permohonan->id,
                ],
                [
                    'keputusan' => $validated['keputusan'],
                    'nominal_disetujui' => in_array($validated['keputusan'], ['Ditolak', 'Survey'], true) ? 0 : ($validated['nominal_disetujui'] ?? 0),
                    'bentuk_bantuan' => $validated['bentuk_bantuan'],
                    'catatan_pleno' => $validated['catatan_pleno'] ?? null,
                    'diputuskan_oleh' => auth()->id(),
                ]
            );

            $statusCode = match ($validated['keputusan']) {
                'Disetujui' => 'PLENO_DISETUJUI',
                'Pending' => 'PLENO_PENDING',
                'Ditolak' => 'PLENO_DITOLAK',
                'Survey' => 'SURVEY',
            };

            $status = StatusBerkas::where('kode_status', $statusCode)->first();
            if ($status) {
                $permohonan->update(['status_berkas_id' => $status->id]);
                $nominalTxt = $validated['keputusan'] === 'Disetujui'
                    ? ' sebesar Rp '.number_format((float) $validated['nominal_disetujui'], 0, ',', '.')
                    : '';

                TrackingBerkas::create([
                    'permohonan_id' => $permohonan->id,
                    'status_berkas_id' => $status->id,
                    'user_id' => auth()->id(),
                    'keterangan' => "Hasil Rapat Pleno ({$rapatPleno->nomor_pleno}): {$validated['keputusan']}{$nominalTxt}.",
                    'tampil_ke_publik' => true,
                    'created_at' => now(),
                ]);
            }
        });

        AdminNotificationService::dispatch(
            'pleno',
            "Keputusan Pleno: {$validated['keputusan']}",
            "Permohonan telah diputuskan ({$validated['keputusan']}) pada {$rapatPleno->nomor_pleno}.",
            route('pleno.show', $rapatPleno)
        );

        return back()->with('success', 'Keputusan Rapat Pleno berhasil disimpan.');
    }

    public function destroyKeputusan(RapatPleno $rapatPleno, KeputusanPleno $keputusanPleno): RedirectResponse
    {
        if ($rapatPleno->status_rapat === 'Selesai') {
            return back()->with('error', 'Sesi Rapat Pleno sudah selesai dan tidak dapat diubah lagi.');
        }

        abort_unless((int) $keputusanPleno->rapat_pleno_id === (int) $rapatPleno->id, 404);

        if ($keputusanPleno->permohonan?->closingItem()->exists()) {
            return back()->with('error', 'Keputusan tidak dapat dihapus karena berkas sudah masuk Closing Bendahara.');
        }

        $keputusanPleno->delete();

        return back()->with('success', 'Keputusan pleno berhasil dihapus dan berkas dikembalikan ke antrean.');
    }

    public function finish(RapatPleno $rapatPleno): RedirectResponse
    {
        $rapatPleno->update(['status_rapat' => 'Selesai']);

        return back()->with('success', 'Rapat Pleno ditandai selesai dan sesi dikunci untuk staf biasa.');
    }

    public function reopen(RapatPleno $rapatPleno): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Pimpinan'])) {
            abort(403, 'Hanya Admin atau Pimpinan yang berwenang membuka kembali sesi Rapat Pleno selesai.');
        }

        $rapatPleno->update(['status_rapat' => 'Draft']);

        return back()->with('success', "Sesi Rapat Pleno dibuka kembali oleh {$user->name}. Anda sekarang dapat menambah atau memperbarui keputusan.");
    }

    public function data(Request $request): JsonResponse
    {
        $setting = SystemSetting::first();
        $isOpen = $setting
            ? $setting->isPlenoOpenFor(auth()->user())
            : (auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']) || now('Asia/Makassar')->dayOfWeekIso === 3);

        if (! $isOpen) {
            return response()->json(['message' => 'Jadwal Rapat Pleno sedang tutup.'], 403);
        }
        $isAdminOrPimpinan = (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']);
        $query = RapatPleno::query()
            ->with('pimpinanRapat')
            ->withCount([
                'keputusans as disetujui_count' => fn ($q) => $q->where('keputusan', 'Disetujui'),
                'keputusans as pending_count' => fn ($q) => $q->where('keputusan', 'Pending'),
                'keputusans as ditolak_count' => fn ($q) => $q->where('keputusan', 'Ditolak'),
                'keputusans as survey_count' => fn ($q) => $q->where('keputusan', 'Survey'),
            ]);

        return DataTableHelper::make(
            $request,
            $query,
            ['nomor_pleno', 'judul_rapat', 'status_rapat'],
            ['tanggal_pleno', 'judul_rapat', null, 'status_rapat', null],
            function (RapatPleno $r) use ($isAdminOrPimpinan) {
                $isSelesai = $r->status_rapat === 'Selesai';

                return [
                    'nomor_pleno' => $r->nomor_pleno,
                    'tanggal' => $r->tanggal_pleno->format('d/m/Y'),
                    'judul_rapat' => $r->judul_rapat,
                    'pimpinan' => $r->pimpinanRapat->name,
                    'ringkasan' => "Setuju: {$r->disetujui_count} | Pending: {$r->pending_count} | Tolak: {$r->ditolak_count} | Survey: {$r->survey_count}",
                    'status' => $r->status_rapat,
                    'can_open' => ! $isSelesai || $isAdminOrPimpinan,
                    'can_delete' => ! $isSelesai,
                    'preview_ba_url' => route('preview.berita-acara-pleno', $r),
                    'show_url' => route('pleno.show', $r),
                    'destroy_url' => route('pleno.destroy', $r),
                ];
            }
        );
    }

    public function pdfBeritaAcara(Request $request, RapatPleno $rapatPleno): Response|JsonResponse
    {
        $rapatPleno->load([
            'pimpinanRapat',
            'keputusans' => fn ($q) => $q->orderBy('id'),
            'keputusans.permohonan.mustahik.desa.kecamatan',
            'keputusans.permohonan.programBantuan',
        ]);

        $pdf = Pdf::loadView('pdf.berita-acara-pleno', compact('rapatPleno'))->setPaper('a4', 'landscape');
        $safe = str_replace(['/', '\\'], '-', $rapatPleno->nomor_pleno);
        $filename = "Berita-Acara-Pleno-{$safe}.pdf";

        if ($request->boolean('base64')) {
            return response()->json([
                'filename' => $filename,
                'pdf' => base64_encode($pdf->output()),
            ]);
        }

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function destroy(Request $request, RapatPleno $rapatPleno): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($rapatPleno->status_rapat === 'Selesai' || $rapatPleno->keputusans()->whereHas('closingItem')->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Sesi Rapat Pleno yang sudah selesai atau memiliki berkas cair tidak dapat dihapus.'], 422);
            }

            return back()->with('error', 'Sesi Rapat Pleno yang sudah selesai atau memiliki berkas cair tidak dapat dihapus.');
        }

        $rapatPleno->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Sesi Rapat Pleno berhasil dihapus.']);
        }

        return back()->with('success', 'Sesi Rapat Pleno berhasil dihapus.');
    }
}
