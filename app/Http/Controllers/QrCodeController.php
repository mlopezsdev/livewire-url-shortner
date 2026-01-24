<?php

namespace App\Http\Controllers;

use App\Models\Url;
use App\Services\QrCodeService;
use Illuminate\Http\Response;

class QrCodeController extends Controller
{
    public function __construct(
        private QrCodeService $qrCodeService
    ) {}

    /**
     * Download the QR code for a URL as a PNG file.
     */
    public function download(int $urlId): Response
    {
        $url = Url::findOrFail($urlId);

        // Verify ownership
        if ($url->user_id !== auth()->id()) {
            abort(403, 'You are not authorized to download this QR code.');
        }

        $qrCodePng = $this->qrCodeService->generateQrCodePngForUrl($url, 400);

        $filename = 'qr-'.$url->short_code.'.png';

        return response($qrCodePng, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => strlen($qrCodePng),
        ]);
    }
}
