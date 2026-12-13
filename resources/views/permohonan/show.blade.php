@extends('layouts.app')

@section('title', $permohonan->nomor_registrasi.' — Detail Permohonan')
@section('header', 'Kelola Berkas Permohonan')

@section('content')
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-emerald-700 px-3 py-1 text-xs font-bold text-white">{{ $permohonan->kode_tracking }}</span>
                <span class="text-sm font-bold text-slate-900">{{ $permohonan->nomor_registrasi }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                    {{ $permohonan->statusBerkas->nama_status }}
                </span>
            </div>
            <h2 class="mt-2 text-base font-bold text-slate-900">{{ $permohonan->perihal }}</h2>
            <p class="mt-1 text-xs text-slate-500">
                Program: <strong>{{ $permohonan->programBantuan->nama_program }}</strong> •
                Jenis: <strong>{{ $permohonan->jenisPermohonan->nama_jenis }}</strong> •
                Tanggal Pengajuan: <strong>{{ $permohonan->tanggal_pengajuan->format('d/m/Y') }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('preview.tracking-card', $permohonan) }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="printer" class="h-3.5 w-3.5"></i> Preview Kode Tracking
            </a>
            @if (! $permohonan->isLockedForEdit(auth()->user()))
                <a href="{{ route('permohonan.edit', $permohonan) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i> Edit
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-500" title="Terkunci: sudah selesai Rapat Pleno">
                    <i data-lucide="lock" class="h-3.5 w-3.5"></i> Terkunci
                </span>
            @endif
            <a href="{{ route('public.tracking.cek', ['kode' => $permohonan->kode_tracking]) }}" target="_blank"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i> Tracking Publik
            </a>
        </div>
    </div>
</div>

@php
    $isAdminOrPimpinan = auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']);
    $showEditLockPanel = $permohonan->isBaseLockedAfterPleno();
    $showDeleteLockPanel = ! $permohonan->closingItem()->exists() && ! $permohonan->penyaluran()->exists();
@endphp

@if ($showEditLockPanel || $showDeleteLockPanel)
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white divide-y divide-slate-100 text-xs overflow-hidden">
        @if ($showEditLockPanel)
            <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between {{ $permohonan->edit_unlocked_at ? 'bg-amber-50/70' : 'bg-slate-50/60' }}">
                <div class="flex items-start gap-2.5">
                    <i data-lucide="{{ $permohonan->edit_unlocked_at ? 'unlock' : 'shield-alert' }}" class="mt-0.5 h-4 w-4 shrink-0 {{ $permohonan->edit_unlocked_at ? 'text-amber-700' : 'text-slate-600' }}"></i>
                    <div>
                        <div class="font-bold text-slate-900">
                            {{ $permohonan->edit_unlocked_at ? 'Akses Koreksi Darurat Pasca-Pleno Sedang Terbuka' : 'Edit Berkas Terkunci (Pasca Rapat Pleno)' }}
                        </div>
                        @if ($permohonan->edit_unlocked_at)
                            <p class="mt-0.5 text-slate-600">
                                Dibuka oleh <strong>{{ $permohonan->editUnlockedBy?->name ?? 'Admin/Pimpinan' }}</strong>
                                ({{ $permohonan->edit_unlocked_at->format('d/m/Y H:i') }}) &bull; Alasan: <em>{{ $permohonan->edit_unlock_reason }}</em>
                            </p>
                        @else
                            <p class="mt-0.5 text-slate-500">
                                Perubahan data dikunci setelah Rapat Pleno selesai. Koreksi darurat hanya dapat dibuka oleh <strong>Admin / Pimpinan</strong>.
                            </p>
                        @endif
                    </div>
                </div>

                @if ($isAdminOrPimpinan)
                    @if ($permohonan->edit_unlocked_at)
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="{{ route('permohonan.edit', $permohonan) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-3 py-1.5 font-semibold text-white hover:bg-[#005331]">
                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i> Edit Sekarang
                            </a>
                            <form method="POST" action="{{ route('permohonan.lock-edit', $permohonan) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">
                                    <i data-lucide="lock" class="h-3.5 w-3.5"></i> Kunci Kembali
                                </button>
                            </form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('permohonan.unlock-edit', $permohonan) }}" class="flex flex-wrap items-center gap-2 shrink-0" onsubmit="return confirm('Buka kunci edit darurat untuk berkas pasca-pleno ini?')">
                            @csrf
                            <input type="text" name="alasan" required placeholder="Alasan koreksi darurat..." class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700">
                                <i data-lucide="unlock" class="h-3.5 w-3.5"></i> Buka Kunci Edit
                            </button>
                        </form>
                    @endif
                @else
                    <form method="POST" action="{{ route('permohonan.request-unlock', $permohonan) }}" class="flex flex-wrap items-center gap-2 shrink-0">
                        @csrf
                        <input type="text" name="alasan" required placeholder="Alasan koreksi (kirim ke Admin)..." class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900">
                            <i data-lucide="bell-ring" class="h-3.5 w-3.5"></i> Minta Akses Edit
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @if ($showDeleteLockPanel)
            <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between {{ $permohonan->delete_unlocked_at ? 'bg-rose-50/50' : 'bg-white' }}">
                <div class="flex items-start gap-2.5">
                    <i data-lucide="trash-2" class="mt-0.5 h-4 w-4 shrink-0 {{ $permohonan->delete_unlocked_at ? 'text-rose-600' : 'text-slate-500' }}"></i>
                    <div>
                        <div class="font-bold text-slate-900">
                            {{ $permohonan->delete_unlocked_at ? 'Izin Hapus Permohonan Sedang Aktif' : 'Penghapusan Permohonan Terproteksi' }}
                        </div>
                        @if ($permohonan->delete_unlocked_at)
                            <p class="mt-0.5 text-slate-600">
                                Diizinkan oleh <strong>{{ $permohonan->deleteUnlockedBy?->name ?? 'Admin/Pimpinan' }}</strong>
                                ({{ $permohonan->delete_unlocked_at->format('d/m/Y H:i') }}) &bull; Alasan: <em>{{ $permohonan->delete_unlock_reason }}</em>
                            </p>
                        @else
                            <p class="mt-0.5 text-slate-500">
                                Penghapusan berkas dikunci agar tidak terhapus sembarangan. Staf wajib meminta izin Admin / Pimpinan.
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($isAdminOrPimpinan)
                        @if ($permohonan->delete_unlocked_at)
                            <form method="POST" action="{{ route('permohonan.revoke-delete', $permohonan) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">
                                    <i data-lucide="lock" class="h-3.5 w-3.5"></i> Kunci Kembali Hapus
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('permohonan.approve-delete', $permohonan) }}" class="flex flex-wrap items-center gap-2" onsubmit="return confirm('Berikan izin hapus permohonan ini?')">
                                @csrf
                                <input type="text" name="alasan" required placeholder="Alasan izin hapus..." class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-white px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-50">
                                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i> Izinkan Hapus
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('permohonan.destroy', $permohonan) }}" onsubmit="return confirm('Yakin ingin menghapus permohonan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Hapus
                            </button>
                        </form>
                    @elseif ($permohonan->delete_unlocked_at)
                        <form method="POST" action="{{ route('permohonan.destroy', $permohonan) }}" onsubmit="return confirm('Yakin ingin menghapus permohonan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Hapus (Diizinkan)
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('permohonan.request-delete', $permohonan) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="alasan" required placeholder="Alasan hapus (kirim ke Admin)..." class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900">
                                <i data-lucide="bell-ring" class="h-3.5 w-3.5"></i> Minta Izin Hapus
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        @if ($isAdminOrPimpinan && $showDeleteLockPanel)
            <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between bg-amber-50/40">
                <div class="flex items-start gap-2.5">
                    <i data-lucide="zap" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"></i>
                    <div>
                        <div class="font-bold text-slate-900">
                            {{ $permohonan->is_jalur_harian ? 'Sudah Masuk Antrean Closing Harian (Jalur Mendesak)' : 'Jalur Harian / Mendesak (Perintah Pimpinan Tanpa Pleno)' }}
                        </div>
                        @if ($permohonan->is_jalur_harian)
                            <p class="mt-0.5 text-slate-600">
                                Disetujui oleh <strong>{{ $permohonan->jalurHarianBy?->name ?? 'Admin/Pimpinan' }}</strong>
                                &bull; Estimasi: <strong>Rp {{ number_format((float) $permohonan->jalur_harian_nominal, 0, ',', '.') }}</strong>
                                &bull; Alasan: <em>{{ $permohonan->jalur_harian_alasan }}</em>
                            </p>
                        @else
                            <p class="mt-0.5 text-slate-500">
                                Khusus permohonan mendesak/perintah pimpinan langsung agar bisa dicairkan via <strong>Closing Harian</strong> tanpa menunggu Rapat Pleno.
                            </p>
                        @endif
                    </div>
                </div>
                @if (! $permohonan->is_jalur_harian)
                    <form method="POST" action="{{ route('permohonan.jalur-harian', $permohonan) }}" class="flex flex-wrap items-center gap-2 shrink-0" onsubmit="return confirm('Setujui berkas ini masuk Closing Harian tanpa melalui Rapat Pleno?')">
                        @csrf
                        <input type="number" name="nominal_estimasi" min="0" step="1000" required placeholder="Estimasi Rp..." class="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <input type="text" name="alasan" required placeholder="Alasan perintah pimpinan..." class="w-48 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700">
                            <i data-lucide="zap" class="h-3.5 w-3.5"></i> Setujui Jalur Harian
                        </button>
                    </form>
                @else
                    <a href="{{ route('closing.index', ['tab' => 'harian']) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700 shrink-0">
                        <i data-lucide="external-link" class="h-3.5 w-3.5"></i> Buka Closing Harian
                    </a>
                @endif
            </div>
        @endif
    </div>
@endif

@php
    $isLembaga = $permohonan->mustahik->isLembaga();
    $showRumahSinggahTab = ! $isLembaga && ($permohonan->jenisPermohonan?->butuh_rumah_singgah || $permohonan->rumahSinggah);
    $allowedTabs = $isLembaga
        ? ['progres', 'disposisi', 'penyaluran']
        : ['progres', 'dokumen', 'disposisi', 'rekomendasi', 'penyaluran'];
    if ($showRumahSinggahTab) {
        $allowedTabs[] = 'rumah_singgah';
    }
    $initialTab = in_array(request('tab'), $allowedTabs, true) ? request('tab') : 'progres';
@endphp
<div class="grid gap-6 lg:grid-cols-3" x-data="{ tab: '{{ $initialTab }}' }">
    <!-- Kolom Kiri: Identitas Subjek & Lampiran Fisik -->
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Data Mustahik & Pemohon</h3>
            <div class="space-y-2 border-b border-slate-100 pb-3">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Mustahik (Penerima Manfaat)</div>
                <div class="font-bold text-slate-900">{{ $permohonan->mustahik->nama_lengkap }}</div>
                @if ($isLembaga)
                    <div class="inline-block rounded bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700">{{ $permohonan->mustahik->kategori_lembaga ?: 'Masjid / Lembaga / Kegiatan' }}</div>
                @else
                    <div class="font-mono text-slate-600">NIK: {{ $permohonan->mustahik->nik ?: '-' }}</div>
                @endif
                <div class="text-slate-600">Asnaf: {{ $permohonan->mustahik->asnaf->nama_asnaf ?? '-' }}</div>
                <div class="text-slate-600">{{ $permohonan->mustahik->alamat }}, Desa {{ $permohonan->mustahik->desa->nama_desa ?? '-' }}, Kec. {{ $permohonan->mustahik->desa->kecamatan->nama_kecamatan ?? '-' }}</div>
            </div>
            <div class="mt-3 space-y-1.5">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Pemohon / Pendamping</div>
                <div class="font-bold text-slate-900">{{ $permohonan->pemohon->nama_lengkap }}</div>
                <div class="text-slate-600">Hubungan: {{ $permohonan->pemohon->hubungan_mustahik }} {{ $permohonan->pemohon->nama_lembaga ? "({$permohonan->pemohon->nama_lembaga})" : '' }}</div>
                <div class="text-slate-600">No. HP: {{ $permohonan->pemohon->no_hp }}</div>
            </div>
        </div>

        <!-- Lampiran Syarat -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Checklist Lampiran Syarat</h3>
            <div class="space-y-2">
                @forelse ($permohonan->lampirans as $lamp)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 p-2.5">
                        <div>
                            <div class="font-semibold text-slate-800">{{ $lamp->nama_dokumen }}</div>
                            @if ($lamp->file_path)
                                <a href="{{ asset('storage/'.$lamp->file_path) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] text-emerald-700 hover:underline">
                                    <i data-lucide="external-link" class="h-3 w-3"></i> Lihat File
                                </a>
                            @else
                                <span class="text-[11px] text-slate-400">Fisik (tanpa scan)</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('lampiran.verify', $lamp) }}" onsubmit="return confirm('Ubah status verifikasi lampiran ini?')">
                            @csrf
                            @method('PATCH')
                            <button type="submit" title="{{ $lamp->is_verified ? 'Terverifikasi (klik untuk ubah)' : 'Belum Verif (klik untuk verifikasi)' }}" class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-[11px] font-semibold {{ $lamp->is_verified ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                <i data-lucide="{{ $lamp->is_verified ? 'check-circle-2' : 'clock' }}" class="h-3 w-3"></i>
                                {{ $lamp->is_verified ? 'Terverifikasi' : 'Belum Verif' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-500">Tidak ada lampiran tercatat.</p>
                @endforelse
            </div>
        </div>

    </div>

    <!-- Kolom Kanan: Progres Berkas & Dokumen Administrasi -->
    <div class="space-y-6 lg:col-span-2">
        <div class="flex flex-wrap gap-1.5 rounded-2xl border border-slate-200 bg-white p-2 text-xs font-semibold">
            <button type="button" @click="tab = 'progres'" :class="tab === 'progres' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 transition">
                <i data-lucide="activity" class="h-3.5 w-3.5"></i>
                <span>Progres Berkas</span>
            </button>
            @if (! $isLembaga)
                <button type="button" @click="tab = 'dokumen'" :class="tab === 'dokumen' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 transition">
                    <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                    <span>Surat Permohonan</span>
                </button>
            @endif
            <button type="button" @click="tab = 'disposisi'" :class="tab === 'disposisi' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 transition">
                <i data-lucide="send" class="h-3.5 w-3.5"></i>
                <span>Disposisi ({{ $permohonan->lembarDisposisis->count() }})</span>
            </button>
            @if (! $isLembaga)
                <button type="button" @click="tab = 'rekomendasi'" :class="tab === 'rekomendasi' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 transition">
                    <i data-lucide="file-check-2" class="h-3.5 w-3.5"></i>
                    <span>Rekomendasi</span>
                </button>
            @endif
            <button type="button" @click="tab = 'penyaluran'" :class="tab === 'penyaluran' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 transition">
                <i data-lucide="hand-heart" class="h-3.5 w-3.5"></i>
                <span>Penyaluran</span>
            </button>
            @if ($showRumahSinggahTab)
                <button type="button" @click="tab = 'rumah_singgah'" :class="tab === 'rumah_singgah' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 transition">
                    <i data-lucide="building-2" class="h-3.5 w-3.5"></i>
                    <span>Rumah Singgah</span>
                </button>
            @endif
        </div>

        <!-- TAB 0: Progres Berkas & Riwayat Tracking (Terpisah Jelas dari Dokumen) -->
        <div x-show="tab === 'progres'" class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Perbarui Progres Berkas</h3>
                    <p class="text-xs text-slate-500">Kelola tahapan status berkas &amp; pantau riwayat perjalanan dokumen secara terpisah.</p>
                </div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-[#005331] border border-emerald-200">
                    Saat ini: {{ $permohonan->statusBerkas->nama_status }}
                </span>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <form method="POST" action="{{ route('permohonan.status', $permohonan) }}" onsubmit="return confirm('Yakin ingin memperbarui tahapan status berkas ini?')" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700">Tahapan Status *</label>
                        <select name="status_berkas_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->id }}" @selected($permohonan->status_berkas_id === $st->id)>{{ $st->urutan }}. {{ $st->nama_status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Keterangan Progres</label>
                        <textarea name="keterangan" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs" placeholder="Catatan untuk log internal / pemohon..."></textarea>
                    </div>
                    <label class="inline-flex items-center gap-2 text-slate-700 cursor-pointer">
                        <input type="checkbox" name="tampil_ke_publik" value="1" checked class="rounded border-slate-300 text-emerald-700">
                        Tampilkan ke halaman Cek Progres Pemohon
                    </label>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                        <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan Progres Berkas
                    </button>
                </form>

                <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="font-bold text-slate-900">Riwayat Tracking Berkas</span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ $permohonan->trackingBerkas->count() }} log</span>
                    </div>
                    <div class="max-h-80 space-y-3 overflow-y-auto pr-1">
                        @foreach ($permohonan->trackingBerkas as $tr)
                            <div class="border-l-2 border-[#00812E] pl-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-900">{{ $tr->statusBerkas->nama_status }}</span>
                                    @if (! $tr->tampil_ke_publik)
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">Internal</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500">{{ $tr->created_at->format('d/m/Y H:i') }} &bull; {{ $tr->user->name }}</div>
                                @if ($tr->keterangan)
                                    <div class="mt-0.5 text-[11px] text-slate-700">{{ $tr->keterangan }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 1: Surat Permohonan -->
        <div x-show="tab === 'dokumen'" class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900">Data Surat Permohonan</h3>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('preview.surat-permohonan', $permohonan) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
                        <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Preview Surat Permohonan
                    </a>
                    @if ($permohonan->jenisPermohonan->butuh_rekomendasi_eksternal)
                        <a href="{{ route('preview.permohonan-rekomendasi', $permohonan) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                            <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Preview Permohonan Rekomendasi
                        </a>
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('dokumen.surat-permohonan.save', $permohonan) }}" onsubmit="return confirm('Yakin ingin menyimpan data Surat Permohonan ini?')" class="grid gap-4 sm:grid-cols-2 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700">Nomor Surat (jika ada)</label>
                    <input type="text" name="nomor_surat" value="{{ $permohonan->suratPermohonan->nomor_surat ?? '' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Tanggal Surat *</label>
                    <input type="date" name="tanggal_surat" value="{{ $permohonan->suratPermohonan?->tanggal_surat?->format('Y-m-d') ?? $permohonan->tanggal_pengajuan->format('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Asal Surat / Pengirim</label>
                    <input type="text" name="asal_surat" value="{{ $permohonan->suratPermohonan->asal_surat ?? $permohonan->pemohon->nama_lengkap }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Perihal *</label>
                    <input type="text" name="perihal" value="{{ $permohonan->suratPermohonan->perihal ?? $permohonan->perihal }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Sakit / Diagnosa (untuk Permohonan Dana Pasien)</label>
                    <input type="text" name="diagnosa_sakit" value="{{ $permohonan->suratPermohonan->diagnosa_sakit ?? '' }}" placeholder="Contoh: Jantung / Gagal Ginjal" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Status Perawatan</label>
                    <input type="text" name="tindakan_perawatan" value="{{ $permohonan->suratPermohonan->tindakan_perawatan ?? '' }}" placeholder="Contoh: rawat inap / rujuk" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Rumah Sakit Tujuan</label>
                    <input type="text" name="rumah_sakit" value="{{ $permohonan->suratPermohonan->rumah_sakit ?? $permohonan->rumahSinggah?->rumah_sakit_rujukan ?? '' }}" placeholder="Contoh: RSUD Provinsi NTB" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Lokasi Usaha (untuk Modal Usaha / Gerobak)</label>
                    <input type="text" name="lokasi_usaha" value="{{ $permohonan->suratPermohonan->lokasi_usaha ?? '' }}" placeholder="Contoh: Pasar Seketeng, Sumbawa" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700">Isi Ringkas Permohonan</label>
                    <textarea name="isi_ringkas" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $permohonan->suratPermohonan->isi_ringkas ?? '' }}</textarea>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Simpan Surat Permohonan</button>
                </div>
            </form>
        </div>

        <!-- TAB 2: Lembar Disposisi -->
        <div x-show="tab === 'disposisi'" class="rounded-2xl border border-slate-200 bg-white p-6" style="display:none;">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Lembar Disposisi Pimpinan</h3>
                <a href="{{ route('preview.disposisi', $permohonan) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
                    <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Preview PDF Lembar Disposisi
                </a>
            </div>
            <form method="POST" action="{{ route('dokumen.disposisi.store', $permohonan) }}" onsubmit="return confirm('Yakin ingin menerbitkan Lembar Disposisi ini?')" class="grid gap-4 sm:grid-cols-2 text-xs border-b border-slate-200 pb-6">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700">Judul Lembar Disposisi (Sesuai Tujuan Permohonan)</label>
                    <input type="text" name="judul_disposisi"
                        value="{{ $permohonan->lembarDisposisis->first()?->judul_disposisi ?? $permohonan->jenisPermohonan->judul_disposisi ?? ($permohonan->jenisPermohonan->butuh_rumah_singgah ? 'LEMBAR DISPOSISI RUMAH SINGGAH' : 'LEMBAR DISPOSISI '.strtoupper($permohonan->jenisPermohonan->nama_jenis)) }}"
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Nomor Agenda</label>
                    <input type="text" name="nomor_agenda" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: AGD/2026/001">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Tanggal Disposisi *</label>
                    <input type="date" name="tanggal_disposisi" value="{{ date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Diteruskan Kepada (Jabatan)</label>
                    <select name="kepada_jabatan_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach ($jabatans as $jab)
                            <option value="{{ $jab->id }}">{{ $jab->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Sifat Disposisi *</label>
                    <select name="sifat_disposisi" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="Biasa">Biasa</option>
                        <option value="Segera">Segera</option>
                        <option value="Sangat Segera">Sangat Segera</option>
                        <option value="Rahasia">Rahasia</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Dengan Hormat Harap</label>
                    <select name="instruksi_harap" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- Pilih Harapan Disposisi --</option>
                        @foreach (\App\Models\PengaturanDokumen::current()->instruksiList() as $inst)
                            <option value="{{ $inst }}">{{ $inst }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Lama untuk Menempati (jika Rumah Singgah)</label>
                    <input type="text" name="lama_menempati" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: 7 Hari">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Catatan Ketua</label>
                    <input type="text" name="catatan_ketua" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Catatan Waka</label>
                    <input type="text" name="catatan_waka" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700">Isi / Instruksi Disposisi *</label>
                    <textarea name="isi_disposisi" rows="3" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: Mohon dilakukan verifikasi dan survey lapangan..."></textarea>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Terbitkan Disposisi</button>
                </div>
            </form>

            <div class="mt-5 space-y-3">
                @forelse ($permohonan->lembarDisposisis as $disp)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span class="font-bold text-slate-900">{{ $disp->sifat_disposisi }} — Kepada: {{ $disp->kepadaJabatan->nama_jabatan ?? '-' }}</span>
                            <span class="text-slate-500">{{ $disp->tanggal_disposisi->format('d/m/Y') }}</span>
                        </div>
                        <p class="mt-1 text-slate-700">{{ $disp->isi_disposisi }}</p>
                        <div class="mt-1 text-[11px] text-slate-500">Oleh: {{ $disp->dariUser->name }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada lembar disposisi.</p>
                @endforelse
            </div>
        </div>

        <!-- TAB 3: Surat Rekomendasi -->
        <div x-show="tab === 'rekomendasi'" class="rounded-2xl border border-slate-200 bg-white p-6" style="display:none;">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Surat Rekomendasi Persetujuan Bantuan</h3>
                @if ($permohonan->suratRekomendasi)
                    <a href="{{ route('preview.rekomendasi', $permohonan) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
                        <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Preview PDF Surat Rekomendasi
                    </a>
                @endif
            </div>
            @if (! $permohonan->closingItem)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 space-y-1.5">
                    <div class="flex items-center gap-2 font-bold">
                        <i data-lucide="clock" class="h-4 w-4 text-amber-600"></i>
                        Penerbitan Surat Rekomendasi Menunggu Closing Mingguan
                    </div>
                    <p>Surat Rekomendasi diterbitkan setelah permohonan disetujui di <strong>Rapat Pleno</strong> dan masuk <strong>Closing Mingguan Bendahara</strong> agar nominal bantuan terisi otomatis.</p>
                </div>
            @else
                @php
                    $nominalRekomDefault = $permohonan->suratRekomendasi?->nominal_disetujui
                        ?? $permohonan->closingItem->nominal_cair
                        ?? 0;
                @endphp
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-[#005331]">
                    Closing Mingguan: <strong>{{ $permohonan->closingItem->closingMingguan->kode_closing ?? '-' }}</strong> • Nominal Disetujui: <strong>Rp {{ number_format((float) $permohonan->closingItem->nominal_cair, 0, ',', '.') }}</strong>
                </div>
                <form method="POST" action="{{ route('dokumen.rekomendasi.save', $permohonan) }}" onsubmit="return confirm('Yakin ingin menyimpan Surat Rekomendasi ini?')" class="grid gap-4 sm:grid-cols-2 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700">Nomor Rekomendasi *</label>
                        <input type="text" name="nomor_rekomendasi" value="{{ $permohonan->suratRekomendasi->nomor_rekomendasi ?? $permohonan->id.'/ADM/REKOM/BAZNAS/'.date('m').'/'.date('Y') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Tanggal Rekomendasi *</label>
                        <input type="date" name="tanggal_rekomendasi" value="{{ $permohonan->suratRekomendasi?->tanggal_rekomendasi?->format('Y-m-d') ?? date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Jenis Rekomendasi *</label>
                        <select name="jenis_rekomendasi" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Eksternal (BAZNAS Provinsi NTB / Lainnya)" @selected(($permohonan->suratRekomendasi->jenis_rekomendasi ?? 'Eksternal (BAZNAS Provinsi NTB / Lainnya)') === 'Eksternal (BAZNAS Provinsi NTB / Lainnya)')>Eksternal (BAZNAS Provinsi NTB / Lainnya)</option>
                            <option value="Internal Penyaluran" @selected(($permohonan->suratRekomendasi->jenis_rekomendasi ?? '') === 'Internal Penyaluran')>Internal Penyaluran BAZNAS Sumbawa</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Tujuan Instansi (jika Eksternal)</label>
                        <input type="text" name="tujuan_instansi" value="{{ $permohonan->suratRekomendasi->tujuan_instansi ?? 'BAZNAS Prov. NTB' }}" placeholder="Contoh: BAZNAS Prov. NTB" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Nominal Disetujui (Rp) — Otomatis dari Closing</label>
                        <input type="number" step="1000" min="0" name="nominal_disetujui" value="{{ (int) $nominalRekomDefault }}" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Bentuk Bantuan *</label>
                        <input type="text" name="bentuk_bantuan" value="{{ $permohonan->suratRekomendasi->bentuk_bantuan ?? ($permohonan->latestKeputusanPleno?->bentuk_bantuan ?? 'Uang Tunai') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Status Persetujuan *</label>
                        <select name="status_persetujuan" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach (['Draft', 'Disetujui', 'Ditolak'] as $st)
                                <option value="{{ $st }}" @selected(($permohonan->suratRekomendasi->status_persetujuan ?? 'Disetujui') === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700">Isi / Pertimbangan Rekomendasi *</label>
                        <textarea name="isi_rekomendasi" rows="3" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $permohonan->suratRekomendasi->isi_rekomendasi ?? ($permohonan->suratPermohonan?->diagnosa_sakit ?: 'Permohonan rekomendasi bantuan pengobatan/biaya pendamping ke BAZNAS Provinsi NTB.') }}</textarea>
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Simpan Surat Rekomendasi</button>
                    </div>
                </form>
            @endif
        </div>

        <!-- TAB 4: Penyaluran -->
        <div x-show="tab === 'penyaluran'" class="rounded-2xl border border-slate-200 bg-white p-6" style="display:none;">
            <h3 class="mb-4 text-sm font-bold text-slate-900">Realisasi Penyaluran Bantuan</h3>
            @php
                $nominalOtomatis = $permohonan->closingItem?->nominal_cair
                    ?? $permohonan->latestKeputusanPleno?->nominal_disetujui
                    ?? $permohonan->suratRekomendasi?->nominal_disetujui
                    ?? ($permohonan->is_jalur_harian ? $permohonan->jalur_harian_nominal : 0)
                    ?? 0;
                $penyaluranTerbuka = $permohonan->is_jalur_harian
                    || ($permohonan->closingItem && $permohonan->latestKeputusanPleno?->keputusan === 'Disetujui');
            @endphp

            @if ($permohonan->penyaluran)
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-[#005331]">{{ $permohonan->penyaluran->kode_penyaluran }}</span>
                        <span class="rounded-full bg-[#00812E] px-2.5 py-0.5 font-semibold text-white">{{ $permohonan->penyaluran->status_penyaluran }}</span>
                    </div>
                    <div>Nominal: <strong>Rp {{ number_format($permohonan->penyaluran->nominal_disalurkan, 0, ',', '.') }}</strong> ({{ $permohonan->penyaluran->metode_penyaluran }})</div>
                    <div>Penerima Aktual: <strong>{{ $permohonan->penyaluran->nama_penerima_aktual }}</strong></div>
                    <div>Tanggal: {{ $permohonan->penyaluran->tanggal_penyaluran->format('d/m/Y') }}</div>
                    <div class="pt-2 flex flex-wrap gap-2">
                        <a href="{{ route('penyaluran.show', $permohonan->penyaluran) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i> Detail Lengkap Penyaluran
                        </a>
                        <a href="{{ route('preview.berita-acara', $permohonan->penyaluran) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">
                            <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Preview PDF Berita Acara Penyaluran
                        </a>
                    </div>
                </div>
            @else
                <!-- Ringkasan Data Otomatis (Registrasi -> Pleno -> Closing) -->
                <div class="mb-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                    <div class="mb-2 font-bold text-[#005331]">Ringkasan Data Otomatis (Registrasi s.d. Closing Bendahara)</div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <div><span class="text-slate-500">Mustahik:</span> <strong>{{ $permohonan->mustahik->nama_lengkap }}</strong> ({{ $permohonan->mustahik->kode_mustahik ?? $permohonan->mustahik->kode_calon }})</div>
                        <div><span class="text-slate-500">Asnaf:</span> <strong>{{ $permohonan->mustahik->asnaf->nama_asnaf ?? '-' }}</strong></div>
                        <div><span class="text-slate-500">Program:</span> <strong>{{ $permohonan->programBantuan->nama_program }}</strong></div>
                        <div>
                            <span class="text-slate-500">Rapat Pleno:</span>
                            @if ($permohonan->is_jalur_harian)
                                <strong class="text-amber-700">Direktif Pimpinan (Tanpa Pleno)</strong>
                            @else
                                <strong>{{ $permohonan->latestKeputusanPleno?->rapatPleno?->nomor_pleno ?? 'Belum Pleno' }}</strong> ({{ $permohonan->latestKeputusanPleno?->keputusan ?? '-' }})
                            @endif
                        </div>
                        <div><span class="text-slate-500">Closing Bendahara:</span> <strong>{{ $permohonan->closingItem?->closingMingguan?->kode_closing ?? ($permohonan->is_jalur_harian ? 'Jalur Harian (Langsung)' : 'Belum Closing') }}</strong></div>
                        <div><span class="text-slate-500">Nominal Siap Disalurkan:</span> <strong class="text-[#00812E]">Rp {{ number_format($nominalOtomatis, 0, ',', '.') }}</strong></div>
                    </div>
                </div>

                @if (! $penyaluranTerbuka)
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900 space-y-2">
                        <div class="flex items-center gap-2 font-bold">
                            <i data-lucide="shield-alert" class="h-4 w-4 text-rose-600"></i>
                            Pencatatan Penyaluran Belum Dibuka
                        </div>
                        <p>Untuk menjaga integritas data, pencatatan penyaluran hanya terbuka jika tahapan berikut sudah terpenuhi:</p>
                        <ul class="space-y-1 pl-1">
                            <li class="flex items-center gap-1.5">
                                <span class="font-bold">{{ $permohonan->latestKeputusanPleno?->keputusan === 'Disetujui' ? '✓' : '✗' }}</span>
                                Rapat Pleno: <strong>{{ $permohonan->latestKeputusanPleno?->keputusan ?? 'Belum Diputuskan' }}</strong>
                                <a href="{{ route('pleno.index') }}" class="ml-1 font-semibold text-[#00812E] underline">Buka Rapat Pleno</a>
                            </li>
                            <li class="flex items-center gap-1.5">
                                <span class="font-bold">{{ $permohonan->closingItem ? '✓' : '✗' }}</span>
                                Closing Mingguan Bendahara: <strong>{{ $permohonan->closingItem ? 'Sudah Dicairkan' : 'Belum Masuk Closing' }}</strong>
                                <a href="{{ route('closing.index') }}" class="ml-1 font-semibold text-[#00812E] underline">Buka Closing Mingguan</a>
                            </li>
                        </ul>
                    </div>
                @else
                    <form method="POST" action="{{ route('penyaluran.store', $permohonan) }}" enctype="multipart/form-data"
                        onsubmit="return confirm('Yakin ingin mencatat realisasi penyaluran bantuan ini? Data akan langsung masuk ke Data Penyaluran resmi.')"
                        class="grid gap-4 sm:grid-cols-2 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-slate-700">Tanggal Penyaluran *</label>
                            <input type="date" name="tanggal_penyaluran" value="{{ date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Metode Penyaluran *</label>
                            <select name="metode_penyaluran" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="Tunai">Tunai</option>
                                <option value="Transfer">Transfer Bank</option>
                                <option value="Barang">Barang / Sembako</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Status Penyaluran *</label>
                            <select name="status_penyaluran" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="Selesai">Selesai Disalurkan</option>
                                <option value="Disalurkan">Dalam Proses Disalurkan</option>
                                <option value="Terjadwal">Terjadwal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Foto Bukti Penyaluran</label>
                            <input type="file" name="bukti_foto" accept="image/*" class="mt-1 w-full text-xs">
                        </div>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-5 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                                <i data-lucide="check-circle-2" class="h-4 w-4"></i> Simpan & Masukkan ke Data Penyaluran
                            </button>
                        </div>
                    </form>
                @endif
            @endif
        </div>

        <!-- TAB 5: Rumah Singgah Mataram -->
        <div x-show="tab === 'rumah_singgah'" class="rounded-2xl border border-slate-200 bg-white p-6" style="display:none;">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Layanan Rumah Singgah BAZNAS Sumbawa di Mataram</h3>
                    <p class="text-xs text-slate-500">Menerbitkan Formulir Penghuni, Surat Pernyataan Tata Tertib, dan Formulir Perpanjangan.</p>
                </div>
                @if ($permohonan->rumahSinggah)
                    <div class="flex flex-wrap gap-1.5">
                        <a href="{{ route('preview.rumah-singgah.formulir', $permohonan) }}" target="_blank" rel="noopener" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-[#005331] hover:bg-emerald-100">
                            Preview Formulir Penghuni
                        </a>
                        <a href="{{ route('preview.rumah-singgah.pernyataan', $permohonan) }}" target="_blank" rel="noopener" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-[#005331] hover:bg-emerald-100">
                            Preview Surat Pernyataan
                        </a>
                        @if ($permohonan->rumahSinggah->tanggal_perpanjangan_sd)
                            <a href="{{ route('preview.rumah-singgah.perpanjangan', $permohonan) }}" target="_blank" rel="noopener" class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-100">
                                Preview Perpanjangan
                            </a>
                        @endif
                        <a href="{{ route('preview.rumah-singgah.rekomendasi', $permohonan) }}" target="_blank" rel="noopener" class="rounded-lg bg-[#00812E] px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-[#005331]">
                            Preview Rekomendasi
                        </a>
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('dokumen.rumah-singgah.save', $permohonan) }}" onsubmit="return confirm('Yakin ingin menyimpan data penghuni Rumah Singgah Mataram ini?')" class="grid gap-4 sm:grid-cols-2 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700">Nama Penghuni / Pendamping *</label>
                    <input type="text" name="nama_penghuni" value="{{ $permohonan->rumahSinggah->nama_penghuni ?? $permohonan->pemohon->nama_lengkap }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">NIK Penghuni (16 Digit)</label>
                    <input type="text" name="nik_penghuni" maxlength="16" value="{{ $permohonan->rumahSinggah->nik_penghuni ?? $permohonan->pemohon->nik }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">No. HP Penghuni</label>
                    <input type="text" name="no_hp_penghuni" value="{{ $permohonan->rumahSinggah->no_hp_penghuni ?? $permohonan->pemohon->no_hp }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Status Penghuni *</label>
                    <select name="status_penghuni" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="Pendamping" @selected(($permohonan->rumahSinggah->status_penghuni ?? '') === 'Pendamping')>Pendamping</option>
                        <option value="Pasien" @selected(($permohonan->rumahSinggah->status_penghuni ?? '') === 'Pasien')>Pasien</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Nomor Kamar (jika perpanjangan)</label>
                    <input type="text" name="nomor_kamar" value="{{ $permohonan->rumahSinggah->nomor_kamar ?? '' }}" placeholder="Contoh: Kamar 02" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Hubungan dengan Pasien *</label>
                    <input type="text" name="hubungan_dengan_pasien" value="{{ $permohonan->rumahSinggah->hubungan_dengan_pasien ?? $permohonan->pemohon->hubungan_mustahik }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Rumah Sakit Rujukan</label>
                    <input type="text" name="rumah_sakit_rujukan" value="{{ $permohonan->rumahSinggah->rumah_sakit_rujukan ?? '' }}" placeholder="Contoh: RSUD Provinsi NTB" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Status Hunian *</label>
                    <select name="status_hunian" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (['Aktif', 'Diperpanjang', 'Selesai'] as $sh)
                            <option value="{{ $sh }}" @selected(($permohonan->rumahSinggah->status_hunian ?? 'Aktif') === $sh)>{{ $sh }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Tanggal Masuk *</label>
                    <input type="date" name="tanggal_masuk" value="{{ $permohonan->rumahSinggah?->tanggal_masuk?->format('Y-m-d') ?? date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Rencana Tanggal Keluar *</label>
                    <input type="date" name="tanggal_keluar_rencana" value="{{ $permohonan->rumahSinggah?->tanggal_keluar_rencana?->format('Y-m-d') ?? now()->addDays(7)->format('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Perpanjangan Sampai Tanggal (jika perlu)</label>
                    <input type="date" name="tanggal_perpanjangan_sd" value="{{ $permohonan->rumahSinggah?->tanggal_perpanjangan_sd?->format('Y-m-d') ?? '' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Alasan Perpanjangan (opsional)</label>
                    <input type="text" name="alasan_perpanjangan" value="{{ $permohonan->rumahSinggah->alasan_perpanjangan ?? '' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Perpanjangan Ke (opsional)</label>
                    <input type="number" min="1" name="perpanjangan_ke" value="{{ $permohonan->rumahSinggah->perpanjangan_ke ?? '' }}" placeholder="Contoh: 1, 2, 3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="rounded-lg bg-[#00812E] px-5 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                        Simpan Data Rumah Singgah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
