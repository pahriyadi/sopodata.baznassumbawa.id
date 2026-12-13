@php
    $logoBase64 = null;
    if (! empty($kop->logo_path)) {
        $fullPath = storage_path('app/public/'.$kop->logo_path);
        if (file_exists($fullPath)) {
            $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
            $logoBase64 = 'data:image/'.$ext.';base64,'.base64_encode(file_get_contents($fullPath));
        }
    }
@endphp
<div style="text-align: center; margin-bottom: 12px;">
    @if ($logoBase64)
        <img src="{{ $logoBase64 }}" style="height: {{ (int) ($kop->logo_height ?? 110) }}px; width: auto; display: inline-block;" alt="Logo BAZNAS">
    @endif
</div>
