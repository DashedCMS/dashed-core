<?php

declare(strict_types=1);

use Dashed\DashedCore\Webhooks\Outgoing\UrlGuard;

// De weigering is een __()-tekst, dus de applicatie moet draaien.
uses(\Tests\TestCase::class);

/**
 * filter_var() met GLOBAL_RANGE weigert ::127.0.0.1, maar laat dezelfde
 * IPv4-compatibele vorm in hexadecimale schrijfwijze (::7f00:1) door, net als
 * het SIIT-bereik ::ffff:0:0/96 en het lokale NAT64-voorvoegsel 64:ff9b:1::/48.
 * Elk van die vormen verpakt een IPv4-adres dat intern kan zijn.
 */
afterEach(fn () => UrlGuard::resolveUsing(null));

it('weigert IPv6-vormen die een intern IPv4-adres verpakken', function (string $ip) {
    expect(UrlGuard::check('https://['.$ip.']/hook'))->not->toBeNull();

    UrlGuard::resolveUsing(fn () => [$ip]);
    expect(UrlGuard::check('https://rebind.example/hook'))->not->toBeNull();
})->with([
    'ipv4-compatibel loopback' => '::7f00:1',
    'ipv4-compatibel metadata' => '::a9fe:a9fe',
    'siit loopback' => '::ffff:0:7f00:1',
    'lokale nat64' => '64:ff9b:1::7f00:1',
]);

it('laat een gewoon publiek IPv6-adres door', function () {
    UrlGuard::resolveUsing(fn () => ['2606:4700:4700::1111']);

    expect(UrlGuard::check('https://publiek.example/hook'))->toBeNull();
});
