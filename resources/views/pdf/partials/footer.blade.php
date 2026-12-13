@php
    $footerText = collect([$kop->alamat_kop, $kop->kontak_kop])->filter()->implode(' | ');
@endphp
@if ($footerText !== '')
    <div style="position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 8.5px; color: #475569; padding-top: 6px;">
        {{ $footerText }}
    </div>
@endif
