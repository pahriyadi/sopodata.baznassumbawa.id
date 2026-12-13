@extends('layouts.app')

@section('title', $mustahik->nama_lengkap.' — Satu Data Mustahik')
@section('header', 'Profil Satu Data Mustahik')

@section('content')
@php
    $isAdminOrPimpinan = auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']);
    $canEditMustahik = $mustahik->canBeEditedBy(auth()->user());
    $hasHistory = $mustahik->permohonans->isNotEmpty() || $mustahik->penyalurans->isNotEmpty();
    $canDeleteMustahik = $mustahik->canBeDeletedBy(auth()->user());
@endphp

<div class="mb-6 rounded-2xl border border-slate-200 bg-white divide-y divide-slate-100 text-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
        <div class="flex items-center gap-2">
            <a href="{{ route('mustahik.index', $mustahik->status_kepesertaan === 'calon' ? ['tab' => 'calon'] : []) }}" title="Kembali" class="inline-flex items-center rounded-lg border border-slate-300 p-2 text-slate-700 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
            </a>
            <div>
                <div class="font-bold text-slate-900">{{ $mustahik->nama_lengkap }}</div>
                <div class="text-[11px] text-slate-500">Kontrol Akses Edit &amp; Hapus Satu Data Mustahik</div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($canEditMustahik)
                <a href="{{ route('mustahik.edit', $mustahik) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 font-semibold text-amber-800 hover:bg-amber-100">
                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i> Edit Biodata
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 font-semibold text-slate-500">
                    <i data-lucide="lock" class="h-3.5 w-3.5"></i> Edit Terkunci
                </span>
            @endif
        </div>
    </div>

    <!-- Baris Kontrol Edit -->
    <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between {{ $mustahik->edit_unlocked_at ? 'bg-amber-50/70' : 'bg-slate-50/60' }}">
        <div class="flex items-start gap-2.5">
            <i data-lucide="{{ $mustahik->edit_unlocked_at ? 'unlock' : 'shield-alert' }}" class="mt-0.5 h-4 w-4 shrink-0 {{ $mustahik->edit_unlocked_at ? 'text-amber-700' : 'text-slate-600' }}"></i>
            <div>
                <div class="font-bold text-slate-900">
                    {{ $mustahik->edit_unlocked_at ? 'Izin Edit Data Mustahik Sedang Terbuka' : 'Edit Data Mustahik Terproteksi' }}
                </div>
                @if ($mustahik->edit_unlocked_at)
                    <p class="mt-0.5 text-slate-600">
                        Dibuka oleh <strong>{{ $mustahik->editUnlockedBy?->name ?? 'Admin/Pimpinan' }}</strong>
                        ({{ $mustahik->edit_unlocked_at->format('d/m/Y H:i') }}) &bull; Alasan: <em>{{ $mustahik->edit_unlock_reason }}</em>
                    </p>
                @else
                    <p class="mt-0.5 text-slate-500">
                        Perubahan biodata Satu Data Mustahik memerlukan persetujuan <strong>Admin / Pimpinan</strong>.
                    </p>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($isAdminOrPimpinan)
                @if ($mustahik->edit_unlocked_at)
                    <form method="POST" action="{{ route('mustahik.lock-edit', $mustahik) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">
                            <i data-lucide="lock" class="h-3.5 w-3.5"></i> Kunci Kembali Edit
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('mustahik.unlock-edit', $mustahik) }}" class="flex flex-wrap items-center gap-2" onsubmit="return confirm('Berikan izin edit data mustahik ini untuk staf?')">
                        @csrf
                        <input type="text" name="alasan" required placeholder="Alasan izin edit..." class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700">
                            <i data-lucide="unlock" class="h-3.5 w-3.5"></i> Izinkan Edit Staf
                        </button>
                    </form>
                @endif
            @elseif (! $mustahik->edit_unlocked_at)
                <form method="POST" action="{{ route('mustahik.request-unlock', $mustahik) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="alasan" required placeholder="Alasan edit (kirim ke Admin)..." class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900">
                        <i data-lucide="bell-ring" class="h-3.5 w-3.5"></i> Minta Izin Edit
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Baris Kontrol Hapus -->
    @if (! $hasHistory)
        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between {{ $mustahik->delete_unlocked_at ? 'bg-rose-50/50' : 'bg-white' }}">
            <div class="flex items-start gap-2.5">
                <i data-lucide="trash-2" class="mt-0.5 h-4 w-4 shrink-0 {{ $mustahik->delete_unlocked_at ? 'text-rose-600' : 'text-slate-500' }}"></i>
                <div>
                    <div class="font-bold text-slate-900">
                        {{ $mustahik->delete_unlocked_at ? 'Izin Hapus Data Mustahik Aktif' : 'Penghapusan Data Mustahik Terproteksi' }}
                    </div>
                    @if ($mustahik->delete_unlocked_at)
                        <p class="mt-0.5 text-slate-600">
                            Diizinkan oleh <strong>{{ $mustahik->deleteUnlockedBy?->name ?? 'Admin/Pimpinan' }}</strong>
                            ({{ $mustahik->delete_unlocked_at->format('d/m/Y H:i') }}) &bull; Alasan: <em>{{ $mustahik->delete_unlock_reason }}</em>
                        </p>
                    @else
                        <p class="mt-0.5 text-slate-500">
                            Penghapusan data mustahik dikunci agar tidak terhapus sembarangan. Wajib meminta izin Admin / Pimpinan.
                        </p>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if ($isAdminOrPimpinan)
                    @if ($mustahik->delete_unlocked_at)
                        <form method="POST" action="{{ route('mustahik.revoke-delete', $mustahik) }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">
                                <i data-lucide="lock" class="h-3.5 w-3.5"></i> Kunci Kembali Hapus
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('mustahik.approve-delete', $mustahik) }}" class="flex flex-wrap items-center gap-2" onsubmit="return confirm('Berikan izin hapus data mustahik ini?')">
                            @csrf
                            <input type="text" name="alasan" required placeholder="Alasan izin hapus..." class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-white px-3 py-1.5 font-semibold text-rose-700 hover:bg-rose-50">
                                <i data-lucide="shield-check" class="h-3.5 w-3.5"></i> Izinkan Hapus
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('mustahik.destroy', $mustahik) }}" onsubmit="return confirm('Yakin ingin menghapus data mustahik ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Hapus
                        </button>
                    </form>
                @elseif ($canDeleteMustahik)
                    <form method="POST" action="{{ route('mustahik.destroy', $mustahik) }}" onsubmit="return confirm('Yakin ingin menghapus data mustahik ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Hapus (Diizinkan)
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('mustahik.request-delete', $mustahik) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="text" name="alasan" required placeholder="Alasan hapus (kirim ke Admin)..." class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900">
                            <i data-lucide="bell-ring" class="h-3.5 w-3.5"></i> Minta Izin Hapus
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex items-center justify-between gap-2">
            <div class="text-xs font-semibold text-emerald-700">{{ $mustahik->status_kepesertaan === 'resmi' ? $mustahik->kode_mustahik : $mustahik->kode_calon }}</div>
            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $mustahik->status_kepesertaan === 'resmi' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $mustahik->status_kepesertaan === 'resmi' ? 'Mustahik Resmi BAZNAS' : 'Calon Mustahik' }}
            </span>
        </div>
        <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $mustahik->nama_lengkap }}</h2>
        @if ($mustahik->tanggal_resmi)
            <div class="mt-0.5 text-[11px] text-emerald-700">Resmi sejak: {{ $mustahik->tanggal_resmi->format('d/m/Y') }}</div>
        @endif
        <div class="mt-4 space-y-2.5 text-xs">
            <div class="flex justify-between border-b border-slate-100 pb-2"><span class="text-slate-500">NIK</span><span class="font-mono font-semibold">{{ $mustahik->nik }}</span></div>
            <div class="flex justify-between border-b border-slate-100 pb-2"><span class="text-slate-500">No. KK</span><span class="font-mono">{{ $mustahik->no_kk ?: '-' }}</span></div>
            <div class="flex justify-between border-b border-slate-100 pb-2"><span class="text-slate-500">Asnaf</span><span class="font-semibold">{{ $mustahik->asnaf->nama_asnaf ?? '-' }}</span></div>
            <div class="flex justify-between border-b border-slate-100 pb-2"><span class="text-slate-500">No. HP</span><span>{{ $mustahik->no_hp ?: '-' }}</span></div>
            <div class="flex justify-between border-b border-slate-100 pb-2"><span class="text-slate-500">Pekerjaan</span><span>{{ $mustahik->pekerjaan ?: '-' }}</span></div>
            <div class="pt-1">
                <span class="text-slate-500 block">Alamat</span>
                <span class="text-slate-800">{{ $mustahik->alamat }}, Desa {{ $mustahik->desa->nama_desa ?? '-' }}, Kec. {{ $mustahik->desa->kecamatan->nama_kecamatan ?? '-' }}</span>
            </div>
        </div>
    </div>

    <div class="space-y-6 lg:col-span-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Riwayat Permohonan</h3>
            <div class="space-y-2">
                @forelse ($mustahik->permohonans as $p)
                    <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $p->nomor_registrasi }} ({{ $p->kode_tracking }})</div>
                            <div class="text-slate-600">{{ $p->perihal }}</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full bg-white px-2.5 py-1 font-semibold text-slate-700 border border-slate-200">{{ $p->statusBerkas->nama_status }}</span>
                            <a href="{{ route('permohonan.show', $p) }}" title="Buka Permohonan" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]">
                                <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada riwayat permohonan.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Riwayat Penyaluran Diterima</h3>
            <div class="space-y-2">
                @forelse ($mustahik->penyalurans as $pen)
                    <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $pen->kode_penyaluran }} — {{ $pen->programBantuan->nama_program }}</div>
                            <div class="text-slate-500">{{ $pen->tanggal_penyaluran->format('d/m/Y') }} | {{ $pen->metode_penyaluran }}</div>
                        </div>
                        <div class="font-bold text-emerald-700">Rp {{ number_format($pen->nominal_disalurkan, 0, ',', '.') }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum pernah menerima penyaluran.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
