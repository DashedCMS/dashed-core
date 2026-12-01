<?php

use Spatie\Sitemap\Tags\Url;
use Dashed\DashedCore\Classes\Sites;
use Dashed\DashedCore\Classes\Sitemap;
use Dashed\DashedCore\Classes\Seo\LlmsTxt;
use Dashed\DashedCore\Classes\Seo\PageTitle;
use Dashed\DashedCore\Models\Customsetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('geeft llms.txt een 404 zolang hij uit staat', function () {
    expect(LlmsTxt::enabled())->toBeFalse();

    $this->get('/llms.txt')->assertNotFound();
});

it('levert llms.txt als platte tekst zodra hij aan staat', function () {
    $siteId = (string) Sites::getFirstSite()['id'];
    Customsetting::set(LlmsTxt::ENABLED_SETTING, 1, $siteId);
    Customsetting::set(LlmsTxt::INTRO_SETTING, 'Wij verkopen kaarsen.', $siteId);
    Customsetting::set('site_name', 'Testwinkel', $siteId);

    $tekst = LlmsTxt::for($siteId);

    expect($tekst)->toStartWith('# Testwinkel')
        ->and($tekst)->toContain('Wij verkopen kaarsen.');
});

it('zet een paginanummer achter de titel vanaf pagina 2', function () {
    expect(PageTitle::withPageNumber('Kaarsen', 1))->toBe('Kaarsen')
        ->and(PageTitle::withPageNumber('Kaarsen', null))->toBe('Kaarsen')
        ->and(PageTitle::withPageNumber('Kaarsen', 'x'))->toBe('Kaarsen')
        ->and(PageTitle::withPageNumber('Kaarsen', 3))->toContain('Kaarsen')
        ->and(PageTitle::withPageNumber('Kaarsen', 3))->toContain('3')
        ->and(PageTitle::withPageNumber('Kaarsen', 3))->not->toBe('Kaarsen');
});

it('houdt de naam van het eerste sitemapdeel en nummert de rest', function () {
    expect(Sitemap::fileName('nl', 0))->toBe('sitemap-nl.xml')
        ->and(Sitemap::fileName('nl', 1))->toBe('sitemap-nl-2.xml');

    $sitemap = \Spatie\Sitemap\Sitemap::create();
    foreach (range(1, 5) as $i) {
        $sitemap->add(Url::create("https://example.test/p{$i}"));
    }

    $delen = Sitemap::chunk($sitemap, 2);

    expect($delen)->toHaveCount(3)
        ->and(count($delen[2]->getTags()))->toBe(1);
});
