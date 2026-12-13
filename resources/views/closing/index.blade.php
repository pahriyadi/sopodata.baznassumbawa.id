@extends('layouts.app')

@section('title', 'Closing Transaksi — SopoData')
@section('header', 'Closing Transaksi (Mingguan & Harian)')

@section('content')
<div x-data="{ tab: @js($activeTab) }" class="space-y-6">
    <!-- Tab Navigasi Closing Transaksi -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 text-xs font-semibold">
            @if ($canMingguan)
                <button type="button" @click="tab = 'mingguan'; window.switchClosingTab('mingguan')"
                    :class="tab === 'mingguan' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 transition">
                    <i data-lucide="{{ $closingMingguanOpen ? 'calendar-check-2' : 'lock' }}" class="h-4 w-4"></i>
                    <span>Closing Mingguan</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px]" :class="tab === 'mingguan' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $siapClosing->count() }}</span>
                </button>
            @endif
            @if ($canHarian)
                <button type="button" @click="tab = 'harian'; window.switchClosingTab('harian')"
                    :class="tab === 'harian' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 transition">
                    <i data-lucide="zap" class="h-4 w-4"></i>
                    <span>Closing Harian (Amil, SPPD &amp; Mendesak)</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px]" :class="tab === 'harian' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $siapHarianDanaAmil->count() + $siapHarianPermohonan->count() + $siapHarianSppd->count() }}</span>
                </button>
            @endif
        </div>
    </div>

    <!-- TAB 1: CLOSING MINGGUAN -->
    <div x-show="tab === 'mingguan'" class="space-y-6" style="display:none;">
        @if (! $closingMingguanOpen)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-xs text-amber-900">
                <div class="flex items-start gap-3">
                    <i data-lucide="lock" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700"></i>
                    <div>
                        <div class="text-sm font-bold">Closing Mingguan Sedang Terkunci</div>
                        <p class="mt-1">Tab Closing Mingguan hanya dibuka setiap hari <strong>Kamis mulai pukul 08.00 WITA</strong> (Waktu Makassar / Sumbawa Besar), kecuali dibuka darurat oleh Admin / Pimpinan.</p>
                        <p class="mt-1">Silakan gunakan tab <strong>Closing Harian</strong> untuk memproses Pengajuan Dana Amil atau berkas mendesak.</p>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                    <i data-lucide="calendar-check-2" class="h-4 w-4 text-[#00812E]"></i>
                    Pilih Berkas Disetujui Pleno untuk Dicairkan Minggu Ini
                </h2>
                <p class="mt-1 text-xs text-slate-500">Calon Mustahik yang dipilih pada Closing Mingguan akan otomatis ditetapkan menjadi <strong>Mustahik Resmi BAZNAS</strong>.</p>

                @if ($siapClosing->isNotEmpty())
                    <form method="POST" action="{{ route('closing.store') }}" onsubmit="return confirm('Yakin ingin memproses Closing Mingguan ini? Calon Mustahik yang dipilih akan otomatis menjadi Mustahik Resmi BAZNAS.')" class="mt-4 space-y-4">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-3 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-700">Tanggal Closing *</label>
                                <input type="date" name="tanggal_closing" value="{{ date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700">Periode Awal *</label>
                                <input type="date" name="periode_awal" value="{{ now()->startOfWeek()->format('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700">Periode Akhir *</label>
                                <input type="date" name="periode_akhir" value="{{ now()->endOfWeek()->format('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2.5 w-10">Pilih</th>
                                        <th class="px-3 py-2.5">Calon Mustahik &amp; NIK</th>
                                        <th class="px-3 py-2.5">No. Reg &amp; Pleno</th>
                                        <th class="px-3 py-2.5">Program</th>
                                        <th class="px-3 py-2.5">Asnaf</th>
                                        <th class="px-3 py-2.5">Jenis Dana &amp; Atribut</th>
                                        <th class="px-3 py-2.5 text-center">Titipan</th>
                                        <th class="px-3 py-2.5 text-right">Nominal Pleno</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($siapClosing as $kep)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-3 py-2.5">
                                                <input type="checkbox" name="keputusan_ids[]" value="{{ $kep->id }}" class="rounded border-slate-300 text-[#00812E]">
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <div class="font-semibold text-slate-900">{{ $kep->permohonan->mustahik->nama_lengkap }}</div>
                                                <div class="text-[11px] font-mono text-slate-500">{{ $kep->permohonan->mustahik->isLembaga() ? ($kep->permohonan->mustahik->kategori_lembaga ?: 'Lembaga') : $kep->permohonan->mustahik->nik }}</div>
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <div>{{ $kep->permohonan->nomor_registrasi }}</div>
                                                <div class="text-[11px] text-slate-500">{{ $kep->rapatPleno->nomor_pleno }}</div>
                                            </td>
                                            <td class="px-3 py-2.5">{{ $kep->permohonan->programBantuan->nama_program }}</td>
                                            <td class="px-3 py-2.5">
                                                <select name="items[{{ $kep->id }}][asnaf_id]" class="w-full rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px]">
                                                    <option value="">-- Pilih Asnaf --</option>
                                                    @foreach ($asnafs as $a)
                                                        <option value="{{ $a->id }}" @selected($kep->permohonan->mustahik->asnaf_id === $a->id)>{{ $a->nama_asnaf }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="px-3 py-2.5 space-y-1">
                                                <select name="items[{{ $kep->id }}][jenis_dana]" class="w-full rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px]">
                                                    @foreach ($jenisDanaOptions as $val => $label)
                                                        <option value="{{ $val }}">{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="grid grid-cols-2 gap-1">
                                                    <select name="items[{{ $kep->id }}][sifat_penyaluran]" class="rounded-md border border-slate-300 bg-white px-1.5 py-1 text-[10px]">
                                                        @foreach ($sifatOptions as $val => $label)
                                                            <option value="{{ $val }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="items[{{ $kep->id }}][program_prioritas_ikk]" class="rounded-md border border-slate-300 bg-white px-1.5 py-1 text-[10px]">
                                                        @foreach ($ikkOptions as $val => $label)
                                                            <option value="{{ $val }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="grid grid-cols-3 gap-1">
                                                    <select name="items[{{ $kep->id }}][jenis_hewan_kurban]" class="col-span-2 rounded-md border border-slate-300 bg-white px-1.5 py-1 text-[10px]">
                                                        @foreach ($kurbanOptions as $val => $label)
                                                            <option value="{{ $val }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input type="number" name="items[{{ $kep->id }}][jumlah_ekor_kurban]" min="0" value="0" class="rounded-md border border-slate-300 bg-white px-1.5 py-1 text-[10px]">
                                                </div>
                                            </td>
                                            <td class="px-3 py-2.5 text-center">
                                                <input type="checkbox" name="items[{{ $kep->id }}][is_dana_titipan]" value="1" class="rounded border-slate-300 text-[#00812E]">
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-bold text-[#00812E]">
                                                Rp {{ number_format($kep->nominal_disetujui, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <input type="text" name="catatan" placeholder="Catatan closing mingguan (opsional)..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
                                <i data-lucide="check-circle-2" class="h-4 w-4"></i>
                                Proses Closing &amp; Tetapkan Mustahik Resmi
                            </button>
                        </div>
                    </form>
                @else
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-500">
                        Belum ada berkas berstatus <strong>Disetujui Rapat Pleno</strong> yang menunggu closing pencairan.
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- TAB 2: CLOSING HARIAN (DANA AMIL & PERMOHONAN MENDESAK) -->
    <div x-show="tab === 'harian'" x-data="{ detailModal: null, formatRp(val) { return 'Rp ' + Number(val || 0).toLocaleString('id-ID'); } }" class="space-y-6" style="display:none;">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                <i data-lucide="zap" class="h-4 w-4 text-amber-600"></i>
                Antrean Closing Harian (Dana Amil, SPPD &amp; Permohonan Mendesak / Perintah Pimpinan)
            </h2>
            <p class="mt-1 text-xs text-slate-500">Terbuka setiap hari. Sesuaikan nominal realisasi pencairan pada kolom yang tersedia sebelum diproses.</p>

            @if ($siapHarianDanaAmil->isNotEmpty() || $siapHarianPermohonan->isNotEmpty() || $siapHarianSppd->isNotEmpty())
                <form method="POST" action="{{ route('closing.store-harian') }}" onsubmit="return confirm('Proses Closing Harian untuk item terpilih?')" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-3 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700">Tanggal Closing Harian *</label>
                            <input type="date" name="tanggal_closing" value="{{ date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-700">Catatan Closing Harian</label>
                            <input type="text" name="catatan" placeholder="Contoh: Pencairan operasional & bantuan mendesak hari ini..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                                <tr>
                                    <th class="px-3 py-2.5 w-10">Pilih</th>
                                    <th class="px-3 py-2.5">Jenis Antrean</th>
                                    <th class="px-3 py-2.5">Nomor &amp; Subjek / Mustahik</th>
                                    <th class="px-3 py-2.5">Kategori / Keterangan</th>
                                    <th class="px-3 py-2.5 text-center w-28">Detail</th>
                                    <th class="px-3 py-2.5 text-right w-48">Nominal Realisasi (Rp) *</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($siapHarianDanaAmil as $amil)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-3 py-2.5">
                                            <input type="checkbox" name="dana_amil_ids[]" value="{{ $amil->id }}" class="rounded border-slate-300 text-amber-600">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Dana Amil</span>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-slate-900">{{ $amil->nomor_surat }}</div>
                                            <div class="text-[11px] text-slate-600">{{ $amil->perihal }}</div>
                                            <div class="text-[11px] text-slate-400">Pengaju: {{ $amil->pengaju_nama }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-[11px] text-slate-600">
                                            {{ $amil->kategori_pengeluaran ?: 'Operasional Amil' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                            @php
                                                $amilPayload = [
                                                    'type' => 'amil',
                                                    'badge' => 'Dana Amil',
                                                    'title' => $amil->nomor_surat,
                                                    'subtitle' => $amil->perihal,
                                                    'url' => route('dana-amil.show', $amil),
                                                    'meta' => [
                                                        ['label' => 'Tanggal Surat', 'value' => $amil->tanggal_surat?->format('d/m/Y') ?? '-'],
                                                        ['label' => 'Diajukan Oleh', 'value' => $amil->pengaju_nama.' ('.$amil->pengaju_jabatan.')'],
                                                        ['label' => 'Kategori Pengeluaran', 'value' => $amil->kategori_pengeluaran ?: 'Operasional Amil'],
                                                        ['label' => 'Status', 'value' => $amil->status_pengajuan],
                                                    ],
                                                    'catatan' => $amil->paragraf_pembuka,
                                                    'items' => collect($amil->items ?? [])->map(fn ($it) => ['label' => $it['uraian'] ?? '-', 'sub' => '', 'nominal' => (float) ($it['nominal'] ?? 0)])->values()->all(),
                                                    'total' => (float) $amil->total_nominal,
                                                ];
                                            @endphp
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" @click="detailModal = @js($amilPayload)" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                                    <i data-lucide="eye" class="h-3 w-3"></i> Lihat
                                                </button>
                                                <a href="{{ route('dana-amil.show', $amil) }}" target="_blank" rel="noopener" title="Buka di tab baru" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-1 text-slate-500 hover:text-[#005331]">
                                                    <i data-lucide="external-link" class="h-3 w-3"></i>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <input type="number" name="dana_amil_nominal[{{ $amil->id }}]" value="{{ (int) $amil->total_nominal }}" min="0" step="1000"
                                                class="w-40 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right text-xs font-bold text-slate-900">
                                        </td>
                                    </tr>
                                @endforeach

                                @foreach ($siapHarianPermohonan as $perm)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-3 py-2.5">
                                            <input type="checkbox" name="permohonan_ids[]" value="{{ $perm->id }}" class="rounded border-slate-300 text-amber-600">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Mendesak (Non-Pleno)</span>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-slate-900">{{ $perm->mustahik->nama_lengkap }}</div>
                                            <div class="text-[11px] text-slate-600">{{ $perm->nomor_registrasi }} &bull; {{ $perm->programBantuan->nama_program }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-[11px] text-slate-600">
                                            {{ $perm->jalur_harian_alasan ?: 'Perintah Pimpinan Langsung' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                            @php
                                                $permPayload = [
                                                    'type' => 'permohonan',
                                                    'badge' => 'Mendesak (Non-Pleno)',
                                                    'title' => $perm->nomor_registrasi,
                                                    'subtitle' => $perm->mustahik->nama_lengkap,
                                                    'url' => route('permohonan.show', $perm),
                                                    'meta' => [
                                                        ['label' => 'NIK / Identitas', 'value' => $perm->mustahik->isLembaga() ? ($perm->mustahik->kategori_lembaga ?: 'Lembaga') : ($perm->mustahik->nik ?: '-')],
                                                        ['label' => 'Wilayah', 'value' => trim(($perm->mustahik->desa?->nama_desa ? 'Desa '.$perm->mustahik->desa->nama_desa.', ' : '').($perm->mustahik->desa?->kecamatan?->nama_kecamatan ? 'Kec. '.$perm->mustahik->desa->kecamatan->nama_kecamatan : ''), ', ') ?: '-'],
                                                        ['label' => 'Asnaf', 'value' => $perm->mustahik->asnaf?->nama_asnaf ?? '-'],
                                                        ['label' => 'Program Bantuan', 'value' => $perm->programBantuan?->nama_program ?? '-'],
                                                        ['label' => 'Diinput Jalur Harian Oleh', 'value' => $perm->jalurHarianBy?->name ?? '-'],
                                                    ],
                                                    'catatan' => $perm->jalur_harian_alasan ?: ($perm->uraian_permohonan ?? '-'),
                                                    'items' => [],
                                                    'total' => (float) ($perm->jalur_harian_nominal ?? 0),
                                                ];
                                            @endphp
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" @click="detailModal = @js($permPayload)" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                                    <i data-lucide="eye" class="h-3 w-3"></i> Lihat
                                                </button>
                                                <a href="{{ route('permohonan.show', $perm) }}" target="_blank" rel="noopener" title="Buka di tab baru" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-1 text-slate-500 hover:text-[#005331]">
                                                    <i data-lucide="external-link" class="h-3 w-3"></i>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <input type="number" name="permohonan_nominal[{{ $perm->id }}]" value="{{ (int) ($perm->jalur_harian_nominal ?? 0) }}" min="0" step="1000"
                                                class="w-40 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right text-xs font-bold text-slate-900">
                                        </td>
                                    </tr>
                                @endforeach

                                @foreach ($siapHarianSppd as $sppd)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-3 py-2.5">
                                            <input type="checkbox" name="sppd_ids[]" value="{{ $sppd->id }}" class="rounded border-slate-300 text-amber-600">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ ($sppd->sumber_dana ?? 'AMIL') === 'APBD' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                SPPD ({{ $sppd->sumber_dana ?? 'AMIL' }})
                                            </span>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-slate-900">{{ $sppd->nomor_sppd }}</div>
                                            <div class="text-[11px] text-slate-600">{{ $sppd->pegawai_nama }} &rarr; {{ $sppd->tempat_tujuan }}</div>
                                            <div class="text-[11px] text-slate-400">ST: {{ $sppd->nomor_surat_tugas }} &bull; {{ $sppd->tanggal_berangkat->format('d/m/Y') }} ({{ $sppd->lama_hari }} hari)</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-[11px] text-slate-600">
                                            <div>Perjalanan Dinas {{ $sppd->kategori_perjalanan ?? 'Dalam Daerah' }}</div>
                                            <div class="text-slate-400">({{ 1 + count($sppd->pengikut ?? []) }} orang)</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                            @php
                                                $sppdPersonItems = array_merge(
                                                    [['label' => $sppd->pegawai_nama, 'sub' => $sppd->pegawai_jabatan.' (Pegawai Utama)', 'nominal' => (float) ($sppd->nominal_pegawai ?? 0)]],
                                                    collect($sppd->pengikut ?? [])->map(fn ($p) => [
                                                        'label' => $p['nama'] ?? '-',
                                                        'sub' => ($p['jabatan'] ?? '-').' (Pengikut)',
                                                        'nominal' => (float) ($p['nominal'] ?? 0),
                                                    ])->values()->all()
                                                );
                                                $sppdPayload = [
                                                    'type' => 'sppd',
                                                    'badge' => 'SPPD ('.($sppd->sumber_dana ?? 'AMIL').')',
                                                    'title' => $sppd->nomor_sppd,
                                                    'subtitle' => 'ST: '.$sppd->nomor_surat_tugas,
                                                    'url' => route('sppd.show', $sppd),
                                                    'meta' => [
                                                        ['label' => 'Kategori Perjalanan', 'value' => 'Perjalanan Dinas '.($sppd->kategori_perjalanan ?? 'Dalam Daerah')],
                                                        ['label' => 'Rute Perjalanan', 'value' => $sppd->tempat_berangkat.' → '.$sppd->tempat_tujuan],
                                                        ['label' => 'Tanggal Pelaksanaan', 'value' => $sppd->tanggal_berangkat->format('d/m/Y').' s/d '.$sppd->tanggal_kembali->format('d/m/Y').' ('.$sppd->lama_hari.' hari)'],
                                                        ['label' => 'Alat Angkut', 'value' => $sppd->alat_angkut],
                                                        ['label' => 'Pembebanan Anggaran', 'value' => $sppd->pembebanan_anggaran],
                                                        ['label' => 'Status SPPD', 'value' => $sppd->status_sppd],
                                                    ],
                                                    'catatan' => $sppd->maksud_perjalanan,
                                                    'items' => $sppdPersonItems,
                                                    'total' => (float) $sppd->biaya_perjalanan,
                                                ];
                                            @endphp
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" @click="detailModal = @js($sppdPayload)" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                                    <i data-lucide="eye" class="h-3 w-3"></i> Lihat
                                                </button>
                                                <a href="{{ route('sppd.show', $sppd) }}" target="_blank" rel="noopener" title="Buka di tab baru" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-1 text-slate-500 hover:text-[#005331]">
                                                    <i data-lucide="external-link" class="h-3 w-3"></i>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <input type="number" name="sppd_nominal[{{ $sppd->id }}]" value="{{ (int) $sppd->biaya_perjalanan }}" min="0" step="1000"
                                                class="w-40 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-right text-xs font-bold text-slate-900">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-amber-700">
                            <i data-lucide="check-circle-2" class="h-4 w-4"></i>
                            Proses Closing Harian
                        </button>
                    </div>
                </form>
            @else
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-500">
                    Belum ada pengajuan Dana Amil, SPPD, atau permohonan Jalur Harian yang menunggu closing hari ini.
                </div>
            @endif
        </div>

        <!-- Right Drawer Detail Antrean Closing Harian -->
        <x-right-drawer show="detailModal" title="Detail Antrean Closing Harian" max-width="max-w-xl">
            <x-slot:headerExtra>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="inline-block rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-[#005331]" x-text="detailModal?.badge"></span>
                    <span class="text-xs font-bold text-slate-900" x-text="detailModal?.title"></span>
                    <span class="text-xs text-slate-500" x-text="detailModal?.subtitle"></span>
                </div>
            </x-slot:headerExtra>

            <div class="text-xs space-y-4">
                <div class="grid gap-3 sm:grid-cols-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <template x-for="(m, idx) in (detailModal?.meta || [])" :key="idx">
                        <div>
                            <div class="text-[10px] font-semibold uppercase text-slate-400" x-text="m.label"></div>
                            <div class="mt-0.5 font-semibold text-slate-800" x-text="m.value"></div>
                        </div>
                    </template>
                </div>

                <template x-if="detailModal?.catatan">
                    <div>
                        <div class="mb-1 text-[11px] font-bold text-slate-700">Uraian / Maksud / Alasan:</div>
                        <p class="rounded-xl border border-slate-200 bg-white p-3 leading-relaxed text-slate-700" x-text="detailModal.catatan"></p>
                    </div>
                </template>

                <template x-if="detailModal?.items && detailModal.items.length > 0">
                    <div>
                        <div class="mb-1.5 text-[11px] font-bold text-slate-700" x-text="detailModal.type === 'sppd' ? 'Rincian Nominal Per Orang:' : 'Rincian Kebutuhan:'"></div>
                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                                    <tr>
                                        <th class="px-3 py-2">Uraian / Nama</th>
                                        <th class="px-3 py-2 text-right">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(it, i) in detailModal.items" :key="i">
                                        <tr>
                                            <td class="px-3 py-2">
                                                <div class="font-semibold text-slate-800" x-text="it.label"></div>
                                                <div class="text-[11px] text-slate-500" x-show="it.sub" x-text="it.sub"></div>
                                            </td>
                                            <td class="px-3 py-2 text-right font-semibold text-slate-900" x-text="formatRp(it.nominal)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                <div class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3 text-[#005331]">
                    <span class="font-bold">Total Estimasi / Nominal</span>
                    <span class="text-sm font-bold" x-text="formatRp(detailModal?.total)"></span>
                </div>
            </div>

            <x-slot:footer>
                <a :href="detailModal?.url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-[#00812E] bg-white px-3.5 py-2 text-xs font-semibold text-[#005331] hover:bg-emerald-50">
                    <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                    Buka Halaman Penuh
                </a>
                <button type="button" @click="detailModal = null" class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                    Tutup
                </button>
            </x-slot:footer>
        </x-right-drawer>
    </div>

    <!-- Riwayat Closing Transaksi (Menyesuaikan Tab Aktif) -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-4 text-sm font-bold text-slate-900" x-text="tab === 'harian' ? 'Riwayat Closing Harian Bendahara' : 'Riwayat Closing Mingguan Bendahara'"></h2>
        <table id="closingTable" class="display responsive nowrap w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode &amp; Tanggal</th>
                    <th>Periode</th>
                    <th>Bendahara</th>
                    <th>Jumlah</th>
                    <th>Total Pencairan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    let activeClosingJenis = @json($activeTab);

    const table = $('#closingTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: @json(route('closing.data')),
            data: function (d) {
                d.jenis = activeClosingJenis;
            }
        },
        order: [[0, 'desc']],
        columns: [
            {
                data: 'kode_closing',
                render: (d, t, r) => `<div class="font-bold text-[#005331]">${r.kode_closing}</div><div class="text-[11px] text-slate-500">${r.tanggal}</div>`
            },
            { data: 'periode', orderable: false },
            { data: 'bendahara', orderable: false },
            { data: 'jumlah_berkas' },
            { data: 'total_nominal', className: 'font-bold text-slate-900' },
            {
                data: null,
                orderable: false,
                className: 'text-right whitespace-nowrap',
                render: (d, t, r) => {
                    const tabs = [
                        { key: 'detail', label: 'Detail & Edit Item Closing', url: r.show_url + '?embed=1' },
                        { key: 'pdf', label: 'Cetak PDF Closing', url: r.preview_url }
                    ];
                    const cfg = JSON.stringify({ title: r.kode_closing, subtitle: r.tanggal + ' • ' + r.total_nominal, badge: r.jumlah_berkas, width: 'max-w-5xl', tabs, activeTab: 'detail' }).replace(/"/g, '&quot;');
                    return `
                    <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfg}" title="Lihat Detail, Edit &amp; Cetak" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]">
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                        </button>
                        <span title="${r.can_modify ? 'Kelola/edit item lewat tombol Detail di samping' : 'Terkunci: Riwayat closing hanya untuk Admin/Pimpinan'}" class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400">
                            <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                        </span>
                    </div>`;
                }
            }
        ],
        drawCallback: () => { if (window.lucide) lucide.createIcons(); }
    });
    window.sopoRegisterTable(table);

    window.switchClosingTab = function (nextTab) {
        activeClosingJenis = nextTab;
        const url = new URL(window.location.href);
        url.searchParams.set('tab', nextTab);
        window.history.replaceState({}, '', url.toString());
        table.ajax.reload();
    };
});
</script>
@endpush
