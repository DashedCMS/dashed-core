<?php

declare(strict_types=1);

use Spatie\Sitemap\Tags\Url;
use Dashed\DashedCore\Classes\Sitemap;
use Dashed\DashedCore\Classes\Seo\SiteSchemas;
use Dashed\DashedCore\Classes\Seo\SchemaValues;
use Dashed\DashedCore\Classes\Seo\BusinessProfile;

/**
 * SEO-masterplan 29-11 (Lovora): het organisatieschema had addressCountry "Nederland" en telefoon "085 - 732 69 02"
 * (SCHEMA-10), geen foundingDate, en losse routes als /poppetje stonden niet in de sitemap.
 */
it('turns a country name into an ISO code and keeps two letters', function () {
    expect(SchemaValues::countryCode('Nederland'))->toBe('NL')
        ->and(SchemaValues::countryCode('België'))->toBe('BE')
        ->and(SchemaValues::countryCode('Deutschland'))->toBe('DE')
        ->and(SchemaValues::countryCode('nl'))->toBe('NL')
        ->and(SchemaValues::countryCode(''))->toBeNull()
        ->and(SchemaValues::countryCode('Atlantis'))->toBe('Atlantis');
});

it('writes a Dutch phone number in E.164', function () {
    expect(SchemaValues::telephone('085 - 732 69 02'))->toBe('+31857326902')
        ->and(SchemaValues::telephone('06-12345678'))->toBe('+31612345678')
        ->and(SchemaValues::telephone('0031 85 732 69 02'))->toBe('+31857326902')
        ->and(SchemaValues::telephone('+31 (0)85 732 69 02'))->toBe('+31857326902')
        ->and(SchemaValues::telephone('+32 3 123 45 67'))->toBe('+3231234567')
        ->and(SchemaValues::telephone('03 123 45 67', 'BE'))->toBe('03 123 45 67')
        ->and(SchemaValues::telephone('12345'))->toBe('12345')
        ->and(SchemaValues::telephone(null))->toBeNull();
});

it('puts ISO country, E.164 phone and foundingDate in the organization schema', function () {
    $schema = SiteSchemas::organization([
        'type' => 'OnlineStore',
        'id' => 'https://lovora.test/#organization',
        'name' => 'Lovora',
        'url' => 'https://lovora.test/',
        'telephone' => '085 - 732 69 02',
        'foundingDate' => '2021',
        'address' => ['streetAddress' => 'Straat 1', 'addressLocality' => 'Wijchen', 'addressCountry' => 'Nederland'],
    ])->toArray();

    expect($schema['telephone'])->toBe('+31857326902')
        ->and($schema['contactPoint']['telephone'])->toBe('+31857326902')
        ->and($schema['address']['addressCountry'])->toBe('NL')
        ->and($schema['foundingDate'])->toBe('2021');
});

it('only knows all, own and none as rating source and falls back to all', function () {
    expect(BusinessProfile::ratingSource('own'))->toBe('own')
        ->and(BusinessProfile::ratingSource('none'))->toBe('none')
        ->and(BusinessProfile::ratingSource(''))->toBe('all')
        ->and(BusinessProfile::ratingSource(null))->toBe('all')
        ->and(BusinessProfile::ratingSource('iets'))->toBe('all');
});

it('adds hooked urls and puts them in the sitemap of their language', function () {
    $sitemap = \Spatie\Sitemap\Sitemap::create();

    Sitemap::addHookedUrls($sitemap, [['id' => 'nl'], ['id' => 'de']], [
        function (\Spatie\Sitemap\Sitemap $sitemap, array $locales): void {
            $sitemap->add(Url::create('https://lovora.test/poppetje'));
            $sitemap->add(Url::create('https://lovora.test/de/figur'));
        },
        'not callable',
    ]);

    $perLocale = Sitemap::splitPerLocale($sitemap, ['nl', 'de'], 'nl');

    expect(array_map(fn (Url $tag) => $tag->url, $perLocale['nl']->getTags()))->toBe(['https://lovora.test/poppetje'])
        ->and(array_map(fn (Url $tag) => $tag->url, $perLocale['de']->getTags()))->toBe(['https://lovora.test/de/figur']);
});
