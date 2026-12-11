<?php

namespace Dashed\DashedCore\Classes;

/**
 * URL's voor talen die op een eigen domein wonen (dashed__site_domains met
 * een vaste taal). Zo'n taal heeft geen prefix in het pad: /de/over-ons
 * wordt /over-ons op het duitse domein.
 *
 * Twee stappen, bewust los van elkaar:
 *
 * - stripPrefix() haalt de prefix uit een pad en blijft een pad. Dat is wat
 *   getUrl() van een model teruggeeft, dus geneste aanroepen (een ouder
 *   waar het pad van het kind achter komt) blijven kloppen.
 * - absolute() zet dat pad op het domein van de taal. Alleen plekken die
 *   over domeinen heen wijzen (hreflang, sitemap, taalwissel) hebben dat
 *   nodig; links binnen het domein blijven relatief.
 */
class LocaleUrl
{
    /**
     * De taal die in het pad geen prefix krijgt: de taal van het domein
     * waarop dit verzoek (of deze sitemap) draait, anders de eerste taal.
     */
    public static function unprefixedLocale(): string
    {
        return app(SiteContext::class)->ensureResolved()->locale ?: Locales::getFirstLocale()['id'];
    }

    /**
     * Zet een pad van getUrl() goed voor een taal met een eigen domein: de
     * prefix gaat eruit, en is dat domein niet het domein waarop we nu
     * draaien, dan wordt het een absolute URL op dat domein. Een taal zonder
     * eigen domein en een al absolute URL blijven zoals ze zijn.
     */
    public static function stripPrefix(string $url, ?string $locale): string
    {
        if (! $locale || str_starts_with($url, 'http')) {
            return $url;
        }

        $domains = app(SiteLocaleDomains::class);
        $origin = $domains->originFor($locale);

        if ($origin === null) {
            // Een taal zonder eigen domein woont met prefix op het domein van de eerste taal.
            $home = $domains->homeOriginFor($locale);
            $current = app(SiteContext::class)->ensureResolved()->host;

            return ($home !== null && $current && SiteDomains::normalizeHost($home) !== $current)
                ? rtrim($home, '/') . $url
                : $url;
        }

        $stripped = preg_replace('#^/' . preg_quote($locale, '#') . '(?=/|$)#', '', $url);
        $path = ($stripped === null || $stripped === '') ? '/' : $stripped;

        $current = app(SiteContext::class)->ensureResolved()->host;

        return ($current && SiteDomains::normalizeHost($origin) === $current)
            ? $path
            : rtrim($origin, '/') . $path;
    }

    /**
     * Een pad op het domein van de taal; een absolute URL of een taal zonder
     * eigen domein blijft zoals hij is (dan maakt de aanroeper hem absoluut
     * op de manier waarop hij dat altijd deed).
     */
    public static function absolute(string $url, ?string $locale): string
    {
        if (! $locale || str_starts_with($url, 'http')) {
            return $url;
        }

        $origin = app(SiteLocaleDomains::class)->originFor($locale);

        if ($origin === null) {
            return $url;
        }

        $stripped = preg_replace('#^/' . preg_quote($locale, '#') . '(?=/|$)#', '', $url);

        return rtrim($origin, '/') . '/' . ltrim((string) $stripped, '/');
    }

    /**
     * Het deel van een URL na de host (pad en query). Een relatief pad blijft
     * zoals het is. Redirects en de URL-geschiedenis bewaren alleen dit deel:
     * een absolute URL op het Duitse domein zou nooit matchen op een verzoek.
     */
    public static function path(string $url): string
    {
        if (! preg_match('#^(https?:)?//#i', $url)) {
            return $url;
        }

        $parts = parse_url($url);
        $path = ($parts['path'] ?? '') === '' ? '/' : $parts['path'];

        return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }

    /**
     * Sleutelstuk voor caches met een URL erin. getUrl() geeft een pad op het
     * domein van de taal zelf en een absolute URL op een ander domein, en
     * buiten een verzoek (queue, scheduler) altijd de absolute vorm. Zonder
     * dit stuk in de sleutel bepaalt wie de cache het eerst vult wat de rest krijgt.
     */
    public static function cacheScope(): string
    {
        $host = app()->runningInConsole() ? '' : (app(SiteContext::class)->ensureResolved()->host ?? '');

        return $host === '' ? 'cli' : $host;
    }

    public static function hasOwnDomain(string $locale): bool
    {
        return app(SiteLocaleDomains::class)->originFor($locale) !== null;
    }
}
