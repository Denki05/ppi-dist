<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Code</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #f3f4f6; margin: 0; padding: 24px; color: #111827; }
        .card { max-width: 480px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,.08); padding: 24px; text-align: center; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .url { font-size: 12px; color: #6b7280; word-break: break-all; margin-bottom: 20px; }
        .qr-box { display: inline-block; padding: 12px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; }
        .qr-box img { display: block; width: 280px; height: 280px; }
        .actions { margin-top: 20px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        .empty { color: #b91c1c; font-size: 14px; }
        .note { margin-top: 16px; font-size: 12px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="card">
        <h1>QR Code Statis</h1>

        @if ($url === '')
            <p class="empty">Parameter <code>url</code> belum diisi.<br>Contoh: <code>/qr/preview?url=https://example.com</code></p>
        @else
            <div class="url">{{ $url }}</div>

            <div class="qr-box">
                <img src="{{ url('/qr') }}?{{ http_build_query(['url' => $url, 'format' => 'png', 'size' => 600, 'margin' => 10]) }}"
                     alt="QR Code">
            </div>

            <div class="actions">
                <a class="btn btn-primary"
                   href="{{ url('/qr') }}?{{ http_build_query(['url' => $url, 'format' => 'png', 'size' => 1000, 'margin' => 20]) }}"
                   download="qrcode.png">Download PNG</a>
                <a class="btn btn-secondary"
                   href="{{ url('/qr') }}?{{ http_build_query(['url' => $url, 'format' => 'svg', 'margin' => 10]) }}"
                   download="qrcode.svg">Download SVG</a>
            </div>

            <p class="note">QR ini statis &amp; tidak memiliki masa berlaku. Selama halaman tujuan masih aktif, QR akan selalu valid.</p>
        @endif
    </div>
</body>
</html>
