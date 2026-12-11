<?php

namespace Dashed\DashedCore\Classes;

use Illuminate\Http\Request;
use Dashed\LaravelLocalization\Interfaces\LocaleDomainResolver;

/**
 * Vertelt dashed-localization welke taal de host vastlegt en op welk domein
 * een taal van de actieve site woont. Alleen rijen met een vaste taal tellen:
 * een domein zonder taal gebruikt de pad-prefix.
 */
class SiteLocaleDomains implements LocaleDomainResolver
{
    public function fixedLocale(Request $request): ?string
    {
        return app(SiteContext::class)->ensureResolved()->locale ?: null;
    }

    public function originFor(string $locale): ?string
    {
        $siteId = Sites::getActive();

        if ($siteId === '') {
            return null;
        }

        $row = collect(SiteDomains::all())
            ->where('site_id', (string) $siteId)
            ->where('locale', $locale)
            ->sortByDesc('is_primary')
            ->first();

        if (! $row) {
            return null;
        }

        return $this->scheme($siteId) . '://' . $row['host'];
    }

    /**
     * Het domein waar een taal woont die geen eigen domein heeft: dat van de
     * eerste taal van de site (bij Lovora lovora.nl voor het Engels). Alleen
     * als die taal zelf een domein heeft; zonder rij blijft een taal met
     * prefix op elk domein werken, zoals voor domeinen bestonden.
     */
    public function homeOriginFor(string $locale): ?string
    {
        if ($this->originFor($locale) !== null) {
            return null;
        }

        $first = Locales::getFirstLocale()['id'] ?? null;

        return $first && $first !== $locale ? $this->originFor($first) : null;
    }

    protected function scheme(string $siteId): string
    {
        $request = app()->bound('request') ? app('request') : null;

        if ($request instanceof Request && app()->runningInConsole() === false) {
            return $request->getScheme();
        }

        return parse_url(Sites::rootUrl($siteId), PHP_URL_SCHEME) ?: 'https';
    }
}
