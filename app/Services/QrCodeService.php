<?php

namespace App\Services;

use App\Models\Url;
use BaconQrCode\Renderer\Image\ImagickImageBackEnd;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Generate a QR code as SVG for a Url model instance.
     * Includes the ?qr=1 parameter for tracking.
     */
    public function generateQrCodeForUrl(Url $url, int $size = 300): string
    {
        $fullUrl = $this->buildQrUrl($url);

        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($fullUrl);
    }

    /**
     * Generate a PNG QR code for a Url model instance.
     * Includes the ?qr=1 parameter for tracking.
     */
    public function generateQrCodePngForUrl(Url $url, int $size = 300): string
    {
        $fullUrl = $this->buildQrUrl($url);

        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new ImagickImageBackEnd
        );

        return (new Writer($renderer))->writeString($fullUrl);
    }

    /**
     * Build the full URL with the QR tracking parameter.
     */
    public function buildQrUrl(Url $url): string
    {
        return url($url->short_code).'?qr=1';
    }
}
