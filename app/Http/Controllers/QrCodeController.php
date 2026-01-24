<?php

namespace App\Http\Controllers;

use App\Models\Url;
use App\Services\QrCodeService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class QrCodeController extends Controller
{
    public function __construct(
        private QrCodeService $qrCodeService
    ) {}

    /**
     * Download the QR code for a URL as a PNG file.
     */
    public function download(Url $url): Response
    {
        Gate::authorize('generateQrCode', $url);

        $qrCodePng = $this->qrCodeService->generateQrCodePngForUrl($url, 400);

        $filename = 'qr-'.$url->short_code.'.png';

        return response($qrCodePng, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => strlen($qrCodePng),
        ]);
    }
}
