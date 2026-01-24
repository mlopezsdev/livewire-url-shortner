<?php

namespace App\Http\Controllers;

use App\Models\Url;
use App\Models\UrlClick;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectController extends Controller
{
    /**
     * Redirect to the original URL and log the click.
     */
    public function redirect(Request $request, string $shortCode): RedirectResponse
    {
        $url = Url::query()
            ->where('short_code', $shortCode)
            ->firstOrFail();

        $isQrScan = $request->query('qr') === '1';

        UrlClick::query()->create([
            'url_id' => $url->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'is_qr_scan' => $isQrScan,
            'clicked_at' => now(),
        ]);

        return redirect()->away($url->original_url, Response::HTTP_FOUND);
    }
}
