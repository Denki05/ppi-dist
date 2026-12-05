<?php

namespace App\Http\Controllers;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;

/**
 * Generator QR code STATIS.
 *
 * QR statis = data (URL) ditanam langsung di dalam gambar QR, sehingga
 * tidak punya masa berlaku / tidak pernah expired. Selama halaman tujuan
 * masih hidup, QR akan selalu valid.
 */
class QrCodeController extends Controller
{
    /**
     * Endpoint publik: GET /qr?url=...&format=png|svg&size=300&margin=10&label=...
     */
    public function generate(Request $request)
    {
        $url = trim((string) $request->query('url', ''));

        if ($url === '') {
            return response('Parameter "url" wajib diisi.', 400)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        // Batasi panjang data (QR maksimum ~2953 byte untuk koreksi error H).
        if (strlen($url) > 2000) {
            return response('Parameter "url" terlalu panjang (maks 2000 karakter).', 400)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $format = strtolower((string) $request->query('format', 'png'));
        $size   = (int) $request->query('size', 300);
        $margin = (int) $request->query('margin', 10);
        $label  = trim((string) $request->query('label', ''));

        // Batas aman ukuran agar tidak membebani server.
        $size   = max(100, min($size, 2000));
        $margin = max(0, min($margin, 100));

        $writer = $format === 'svg' ? new SvgWriter() : new PngWriter();

        $builder = Builder::create()
            ->writer($writer)
            ->data($url)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->size($size)
            ->margin($margin);

        if ($label !== '') {
            $builder->labelText($label);
        }

        $result = $builder->build();

        return response($result->getString(), 200)
            ->header('Content-Type', $result->getMimeType())
            // QR statis boleh di-cache lama oleh browser/CDN.
            ->header('Cache-Control', 'public, max-age=31536000');
    }

    /**
     * Halaman pratinjau sederhana: GET /qr/preview?url=...
     * Menampilkan QR + tombol download, berguna untuk cetak / simpan.
     */
    public function preview(Request $request)
    {
        $url = trim((string) $request->query('url', ''));

        return view('qr.preview', [
            'url' => $url,
        ]);
    }
}
