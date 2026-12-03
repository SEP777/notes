<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\LinkPreview;
use Illuminate\Support\Facades\Http;

function previewWith(array $dns): LinkPreview
{
    $preview = new LinkPreview(fn (string $host) => $dns[$host] ?? []);
    app()->instance(LinkPreview::class, $preview);

    return $preview;
}

it('reads title and description of a public page', function () {
    previewWith(['example.org' => ['93.184.215.14']]);
    Http::fake(['example.org/*' => Http::response(
        '<html><head><title>Fallback</title><meta property="og:title" content="Saftiger Schokokuchen &amp; Kirschen">'
        .'<meta name="description" content="  Ein   einfaches Rezept. "></head></html>',
        200,
        ['Content-Type' => 'text/html; charset=utf-8'],
    )]);

    $this->actingAs(User::factory()->create())
        ->getJson(route('link-preview', ['url' => 'https://example.org/kuchen']))
        ->assertOk()
        ->assertExactJson(['title' => 'Saftiger Schokokuchen & Kirschen', 'description' => 'Ein einfaches Rezept.']);
});

it('never fetches internal addresses', function (string $url, array $dns) {
    $preview = previewWith($dns);
    Http::fake();

    expect($preview->fetch($url))->toBeNull();
    Http::assertNothingSent();
})->with([
    'localhost' => ['http://localhost/admin', []],
    'loopback ip' => ['http://127.0.0.1:8080/', []],
    'cloud metadata' => ['http://169.254.169.254/latest/meta-data', []],
    'private network' => ['http://10.0.0.5/', []],
    'ipv6 loopback' => ['http://[::1]/', []],
    'name pointing inside' => ['https://intern.example.org/', ['intern.example.org' => ['192.168.1.20']]],
    'ipv4 mapped into ipv6' => ['https://mapped.example.org/', ['mapped.example.org' => ['::ffff:127.0.0.1']]],
    'ipv4 mapped literal' => ['http://[::ffff:7f00:1]/', []],
    'carrier-grade nat' => ['https://cgnat.example.org/', ['cgnat.example.org' => ['100.64.1.1']]],
    'mixed public and private' => ['https://both.example.org/', ['both.example.org' => ['93.184.215.14', '10.0.0.1']]],
    'unknown host' => ['https://gibtsnicht.example/', []],
    'other scheme' => ['file:///etc/passwd', []],
    'credentials in url' => ['https://user:pw@example.org/', ['example.org' => ['93.184.215.14']]],
]);

it('checks every redirect target again', function () {
    $preview = previewWith(['example.org' => ['93.184.215.14']]);
    Http::fake(['example.org/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);

    expect($preview->fetch('https://example.org/weiter'))->toBeNull();
    Http::assertSentCount(1);
});

it('ignores pages that are not html', function () {
    $preview = previewWith(['example.org' => ['93.184.215.14']]);
    Http::fake(['example.org/*' => Http::response('%PDF-1.7', 200, ['Content-Type' => 'application/pdf'])]);

    expect($preview->fetch('https://example.org/datei.pdf'))->toBeNull();
});

it('needs a login and a web address', function () {
    $this->getJson(route('link-preview', ['url' => 'https://example.org']))->assertUnauthorized();
    $this->actingAs(User::factory()->create())
        ->getJson(route('link-preview', ['url' => 'kein link']))
        ->assertUnprocessable();
});
