<?php

namespace App\Http\Controllers;

use App\Models\Permohonan;
use App\Models\StatusBerkas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTrackingController extends Controller
{
    public function index(Request $request): View
    {
        $kode = trim((string) $request->query('kode', ''));
        $permohonan = null;
        $notFound = false;

        if ($kode !== '') {
            $permohonan = Permohonan::with([
                'mustahik.desa.kecamatan',
                'pemohon',
                'jenisPermohonan',
                'programBantuan',
                'statusBerkas',
                'trackingBerkas' => fn ($q) => $q->where('tampil_ke_publik', true)->with('statusBerkas')->orderBy('created_at'),
            ])
                ->where('kode_tracking', $kode)
                ->orWhere('nomor_registrasi', $kode)
                ->first();

            if (! $permohonan) {
                $notFound = true;
            }
        }

        $tahapan = StatusBerkas::where('kode_status', '!=', 'DITOLAK')
            ->orderBy('urutan')
            ->get();

        return view('public.tracking', compact('kode', 'permohonan', 'notFound', 'tahapan'));
    }

    public function lookup(Request $request): JsonResponse
    {
        $kode = trim((string) $request->query('kode', ''));

        if ($kode === '') {
            return response()->json([
                'ok' => false,
                'found' => false,
                'message' => 'Masukkan Kode Tracking atau Nomor Registrasi.',
            ], 400)->header('Access-Control-Allow-Origin', '*');
        }

        $permohonan = Permohonan::with([
            'mustahik.desa.kecamatan',
            'jenisPermohonan',
            'programBantuan',
            'statusBerkas',
            'trackingBerkas' => fn ($q) => $q->where('tampil_ke_publik', true)->with('statusBerkas')->orderBy('created_at'),
        ])
            ->where('kode_tracking', $kode)
            ->orWhere('nomor_registrasi', $kode)
            ->first();

        if (! $permohonan) {
            return response()->json([
                'ok' => false,
                'found' => false,
                'message' => "Berkas dengan kode \"{$kode}\" tidak ditemukan. Pastikan kode tracking atau nomor registrasi sudah sesuai.",
            ], 404)->header('Access-Control-Allow-Origin', '*');
        }

        $tahapan = StatusBerkas::where('kode_status', '!=', 'DITOLAK')
            ->orderBy('urutan')
            ->get()
            ->map(fn ($st) => [
                'id' => $st->id,
                'kode' => $st->kode_status,
                'nama' => $st->nama_status,
                'urutan' => (int) $st->urutan,
                'selesai' => (int) $st->urutan <= (int) ($permohonan->statusBerkas->urutan ?? 0),
                'aktif' => (int) $st->id === (int) $permohonan->status_berkas_id,
            ])->values();

        $riwayat = $permohonan->trackingBerkas->map(fn ($t) => [
            'status' => $t->statusBerkas?->nama_status ?? '-',
            'keterangan' => $t->keterangan ?: '-',
            'waktu' => $t->created_at?->format('d/m/Y H:i') ?? '-',
        ])->values();

        return response()->json([
            'ok' => true,
            'found' => true,
            'data' => [
                'kode_tracking' => $permohonan->kode_tracking,
                'nomor_registrasi' => $permohonan->nomor_registrasi,
                'tanggal_pengajuan' => $permohonan->tanggal_pengajuan?->format('d/m/Y') ?? '-',
                'mustahik_nama' => $permohonan->mustahik?->nama_lengkap ?? '-',
                'wilayah' => trim(($permohonan->mustahik?->desa?->nama_desa ? 'Desa '.$permohonan->mustahik->desa->nama_desa.', ' : '').($permohonan->mustahik?->desa?->kecamatan?->nama_kecamatan ? 'Kec. '.$permohonan->mustahik->desa->kecamatan->nama_kecamatan : ''), ', ') ?: '-',
                'program' => $permohonan->programBantuan?->nama_program ?? '-',
                'jenis' => $permohonan->jenisPermohonan?->nama_jenis ?? '-',
                'status_saat_ini' => $permohonan->statusBerkas?->nama_status ?? '-',
                'status_kode' => $permohonan->statusBerkas?->kode_status ?? '-',
                'tahapan' => $tahapan,
                'riwayat' => $riwayat,
                'detail_url' => route('public.tracking.cek', ['kode' => $permohonan->kode_tracking]),
            ],
        ])->header('Access-Control-Allow-Origin', '*');
    }
}
