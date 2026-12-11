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

    protected function scheme(string $siteId): string
    {
        $request = app()->bound('request') ? app('request') : null;

        if ($request instanceof Request && app()->runningInConsole() === false) {
            return $request->getScheme();
        }

        return parse_url(Sites::rootUrl($siteId), PHP_URL_SCHEME) ?: 'https';
    }
}
