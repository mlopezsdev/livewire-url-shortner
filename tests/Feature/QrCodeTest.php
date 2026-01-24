<?php

use App\Models\Url;
use App\Models\User;
use App\Services\QrCodeService;
use Livewire\Livewire;

test('qr code service generates valid svg', function () {
    $url = Url::factory()->create([
        'short_code' => 'svgtest',
    ]);

    $service = new QrCodeService;
    $svg = $service->generateQrCodeForUrl($url, 300);

    expect($svg)->toContain('<svg');
    expect($svg)->toContain('</svg>');
});

test('qr code service generates valid png', function () {
    $url = Url::factory()->create([
        'short_code' => 'pngtest',
    ]);

    $service = new QrCodeService;
    $png = $service->generateQrCodePngForUrl($url, 300);

    // PNG files start with the PNG signature
    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");
});

test('qr code service includes qr tracking parameter', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
        'short_code' => 'abc123',
    ]);

    $service = new QrCodeService;
    $qrUrl = $service->buildQrUrl($url);

    expect($qrUrl)->toContain('abc123');
    expect($qrUrl)->toContain('?qr=1');
});

test('authenticated user can show qr code modal from dashboard', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
        'short_code' => 'qrtest',
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->call('showQrCode', $url->id)
        ->assertSet('showingQrCode', $url->id)
        ->assertSet('qrCodeShortCode', 'qrtest')
        ->assertNotSet('qrCodeSvg', '');
});

test('user can close qr code modal from dashboard', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('dashboard')
        ->call('showQrCode', $url->id)
        ->assertSet('showingQrCode', $url->id)
        ->call('closeQrCode')
        ->assertSet('showingQrCode', null)
        ->assertSet('qrCodeSvg', '')
        ->assertSet('qrCodeUrl', '')
        ->assertSet('qrCodeShortCode', '');
});

test('user cannot show qr code for another users url', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $url = Url::factory()->create([
        'user_id' => $user2->id,
    ]);

    $this->actingAs($user1);

    Livewire::test('dashboard')
        ->call('showQrCode', $url->id)
        ->assertSet('showingQrCode', null);
});

test('authenticated user can show qr code modal from analytics', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
        'short_code' => 'analyt',
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->call('generateQrCode')
        ->assertSet('showQrCodeModal', true)
        ->assertNotSet('qrCodeSvg', '');
});

test('user can close qr code modal from analytics', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    Livewire::test('url-analytics', ['urlId' => $url->id])
        ->call('generateQrCode')
        ->assertSet('showQrCodeModal', true)
        ->call('closeQrModal')
        ->assertSet('showQrCodeModal', false)
        ->assertSet('qrCodeSvg', '');
});

test('guest cannot download qr code', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->get(route('url.qr.download', $url->id));
    $response->assertRedirect(route('login'));
});

test('authenticated user can download qr code for their url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->create([
        'user_id' => $user->id,
        'short_code' => 'dltest',
    ]);

    $this->actingAs($user);

    $response = $this->get(route('url.qr.download', $url->id));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'image/png');
    $response->assertHeader('Content-Disposition', 'attachment; filename="qr-dltest.png"');
});

test('user cannot download qr code for another users url', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $url = Url::factory()->create([
        'user_id' => $user2->id,
    ]);

    $this->actingAs($user1);

    $response = $this->get(route('url.qr.download', $url->id));
    $response->assertForbidden();
});

test('downloading qr code for non-existent url returns 404', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get(route('url.qr.download', 99999));
    $response->assertNotFound();
});

test('qr scan tracking works when visiting url with qr parameter', function () {
    $url = Url::factory()->create([
        'short_code' => 'qrscan',
        'original_url' => 'https://example.com',
    ]);

    // Visit with qr=1 parameter
    $response = $this->get(url($url->short_code).'?qr=1');

    $response->assertRedirect('https://example.com');

    // Check that the click was recorded as a QR scan
    $this->assertDatabaseHas('url_clicks', [
        'url_id' => $url->id,
        'is_qr_scan' => true,
    ]);
});

test('regular click is not marked as qr scan', function () {
    $url = Url::factory()->create([
        'short_code' => 'regclk',
        'original_url' => 'https://example.com',
    ]);

    // Visit without qr parameter
    $response = $this->get(url($url->short_code));

    $response->assertRedirect('https://example.com');

    // Check that the click was NOT recorded as a QR scan
    $this->assertDatabaseHas('url_clicks', [
        'url_id' => $url->id,
        'is_qr_scan' => false,
    ]);
});
