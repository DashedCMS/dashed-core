<?php

/*
 * Toegankelijkheid van de losse pagina's die het pakket zelf rendert:
 * de foutpagina zonder layout, de onderhoudspagina en de tevredenheidsvraag.
 * Ze worden als bestand gerenderd, zodat de test de views van dit pakket leest
 * en niet een kopie in een klantproject.
 */

use Illuminate\Support\ViewErrorBag;

uses(\Tests\TestCase::class);

function a11yRenderPackageView(string $relative, array $data): string
{
    view()->share('errors', new ViewErrorBag());

    return view()->file(dirname(__DIR__, 2) . '/resources/views/' . $relative, $data)->render();
}

function a11yErrorData(array $branding = []): array
{
    return [
        'statusCode' => 404,
        'title' => 'Pagina niet gevonden',
        'message' => 'Deze pagina bestaat niet (meer).',
        'homeUrl' => 'https://example.test',
        'cmsUrl' => null,
        'isCms' => false,
        'branding' => $branding + [
            'siteName' => 'Testwinkel',
            'logoUrl' => null,
            'primaryColor' => '#facc15',
            'onPrimaryColor' => '#111827',
            'primaryTextColor' => '#374151',
            'contactEmail' => null,
        ],
    ];
}

it('geeft de losse foutpagina een taal, een main, een h1 en leesbare knoptekst', function () {
    app()->setLocale('nl');

    $html = a11yRenderPackageView('errors/standalone.blade.php', a11yErrorData());

    expect($html)
        ->toContain('<html lang="nl">')
        ->toContain('<main')
        ->toContain('<h1 class="dve-title">Pagina niet gevonden</h1>')
        ->toContain('--dve-on-primary: #111827')
        ->toContain('--dve-primary-text: #374151')
        ->toContain('color: var(--dve-on-primary)')
        ->toContain(':focus-visible')
        ->not->toContain('outline: none')
        ->not->toContain('outline:none');
});

it('geeft de onderhoudspagina een main, een h1 en een zichtbare focus', function () {
    $html = a11yRenderPackageView('errors/maintenance.blade.php', a11yErrorData() + ['statusCode' => 503]);

    expect($html)
        ->toContain('<main class="dvm-card">')
        ->toContain('<h1>')
        ->toContain('.dvm-button:focus-visible');
});

it('koppelt de scores van de tevredenheidsvraag aan de vraag en houdt de schaal leesbaar', function () {
    $rating = new class {
        public string $source = 'delivery';

        public ?string $comment = null;
    };

    $html = a11yRenderPackageView('satisfaction/page.blade.php', [
        'branding' => ['siteName' => 'Testwinkel', 'siteLogo' => null, 'primaryColor' => '#facc15', 'backgroundColor' => '#f3f4f6'],
        'saved' => false,
        'rating' => $rating,
        'score' => null,
        'action' => 'https://example.test/rate',
    ]);

    expect($html)
        ->toContain('id="dsf-question"')
        ->toContain('aria-labelledby="dsf-question"')
        ->toContain('id="dsf-scale"')
        ->toContain('color: #6b7280')
        ->not->toContain('color: #9ca3af')
        // Geel is te licht voor tekst op wit: de cijfers vallen terug op grijs.
        ->toContain('--dsf-primary-text: #374151')
        ->toContain('--dsf-on-primary: #111827');
});
