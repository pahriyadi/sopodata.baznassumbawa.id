<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — Preview PDF SopoData</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html, body { margin: 0; padding: 0; height: 100%; overflow: hidden; background: #2b2b2b; }
    </style>
</head>
<body class="flex h-screen flex-col">
    <div id="loading" class="flex flex-1 flex-col items-center justify-center gap-3 text-sm text-neutral-200">
        <div>Memuat dokumen PDF (vektor asli)...</div>
        <a href="{{ $downloadUrl }}" class="rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
            Download PDF Manual
        </a>
    </div>

    <iframe id="pdfViewer" class="hidden h-full w-full border-0" title="{{ $title }}"></iframe>

    <script>
        (async function () {
            try {
                const res = await fetch(@json($base64Url), { credentials: 'same-origin' });
                const json = await res.json();
                const binary = atob(json.pdf);
                const bytes = new Uint8Array(binary.length);
                for (let i = 0; i < binary.length; i++) {
                    bytes[i] = binary.charCodeAt(i);
                }
                const blob = new Blob([bytes], { type: 'application/pdf' });
                const blobUrl = URL.createObjectURL(blob);

                const frame = document.getElementById('pdfViewer');
                frame.src = blobUrl;
                frame.classList.remove('hidden');
                document.getElementById('loading').classList.add('hidden');
            } catch (err) {
                console.error(err);
                document.getElementById('loading').firstElementChild.textContent = 'Gagal memuat preview PDF. Silakan gunakan tombol Download di bawah.';
            }
        })();
    </script>
</body>
</html>
