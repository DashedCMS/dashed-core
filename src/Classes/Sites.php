<?php

namespace Dashed\DashedCore\Classes;

use Illuminate\Support\Facades\URL;
use Dashed\DashedCore\Models\Customsetting;

class Sites
{
    /** Een site die tijdelijk boven de host gaat, bijvoorbeeld de kassa met een eigen site. */
    protected static ?string $forcedActive = null;

    public static function forceActive(?string $siteId): void
    {
        self::$forcedActive = ($siteId !== null && $siteId !== '' && self::exists($siteId)) ? $siteId : null;
    }

    public static function getActive()
    {
        if (! count(self::getSites())) {
            return '';
        }

        if (self::$forcedActive !== null) {
            return self::$forcedActive;
        }

        // 1. De host van dit verzoek (dashed__site_domains).
        $fromHost = app(SiteContext::class)->ensureResolved()->siteId;
        if ($fromHost !== null) {
            return $fromHost;
        }

        // 2. Een vaste site per installatie. DASHED_SITE_ID komt als
        //    dashed-core.site_id binnen; dashed_site_id blijft gelezen voor
        //    projecten en tests die dat al zetten. Alleen een id die echt
        //    een site is telt, anders valt het terug op de eerste.
        foreach (['dashed-core.dashed_site_id', 'dashed-core.site_id'] as $key) {
            $configured = config($key);
            if ($configured !== null && $configured !== '' && self::isSiteId($configured)) {
                return $configured;
            }
        }

        return self::getSites()[0]['id'];
    }

    protected static function isSiteId($id): bool
    {
        return self::exists($id);
    }

    public static function exists($id): bool
    {
        foreach (self::getSites() as $site) {
            if ((string) $site['id'] === (string) $id) {
                return true;
            }
        }

        return false;
    }

    public static function getSites()
    {
        // Sites uit code, samengevoegd met die uit het CMS (dashed__sites).
        return SiteRegistry::merge(cms()->builder('sites'));
    }

    public static function getAmountOfSites()
    {
        return count(self::getSites());
    }

    public static function getFirstSite()
    {
        return self::getSites()[0];
    }

    public static function get($siteId = null)
    {
        if (! $siteId) {
            return self::getFirstSite();
        }

        foreach (self::getSites() as $site) {
            if ($site['id'] == $siteId) {
                $site['locales'] = self::getLocales($site['id']);

                return $site;
            }
        }
    }

    public static function getLocales($siteId = null)
    {
        if (! $siteId) {
            $site = self::getFirstSite();
        } else {
            foreach (self::getSites() as $allSite) {
                if ($allSite['id'] == $siteId) {
                    $site = $allSite;
                }
            }
        }

        $allLocales = Locales::getLocales();
        $locales = [];
        foreach ($allLocales as $locale) {
            if (in_array($locale['id'], $site['locales'])) {
                $locales[] = $locale;
            }
        }

        return collect($locales);
    }

    /**
     * Het geconfigureerde domein van de site: site_url, anders APP_URL. Nooit
     * de Host-header van het verzoek, want die bepaalt de afzender.
     */
    public static function rootUrl($siteId = null): string
    {
        // Een site met eigen domeinen (dashed__site_domains): het domein van
        // dit verzoek als het bij de site hoort, anders het primaire domein
        // van de site. De host komt uit de tabel en nooit uit de Host-header,
        // het schema uit APP_URL.
        $fromDomains = self::domainRootUrl($siteId);
        if ($fromDomains !== null) {
            return $fromDomains;
        }

        return rtrim((string) (Customsetting::get('site_url', $siteId) ?: config('app.url')), '/');
    }

    protected static function domainRootUrl($siteId = null): ?string
    {
        $context = app(SiteContext::class)->ensureResolved();
        $wanted = $siteId !== null && $siteId !== '' ? (string) $siteId : (string) self::getActive();
        $host = null;

        if ($context->host && (string) $context->siteId === $wanted) {
            $host = $context->host;
        } elseif ($wanted !== '') {
            $host = SiteDomains::primaryFor($wanted, app()->getLocale())['host'] ?? null;
        }

        if (! $host) {
            return null;
        }

        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $scheme . '://' . $host;
    }

    /**
     * Absolute URL op het domein van de site, voor links die de deur uit gaan
     * (mails). Een al-absolute URL houdt pad, query en fragment maar krijgt
     * schema en host van de site.
     */
    public static function url(string $path = '', $siteId = null): string
    {
        if (preg_match('#^https?://#i', $path)) {
            $parts = parse_url($path);
            $path = ($parts['path'] ?? '/')
                . (isset($parts['query']) ? '?' . $parts['query'] : '')
                . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
        }

        return self::rootUrl($siteId) . '/' . ltrim($path, '/');
    }

    /**
     * Laat url()/route()/URL::signedRoute() tijdens de callback het domein van
     * de site gebruiken in plaats van de Host-header van het verzoek. Daarna
     * gaat de root terug naar "niet vastgezet".
     */
    public static function withForcedRootUrl(callable $callback, $siteId = null): mixed
    {
        URL::forceRootUrl(self::rootUrl($siteId));

        try {
            return $callback();
        } finally {
            URL::forceRootUrl(null);
        }
    }

    /**
     * Draait de callback op het domein waarop een bestelling thuishoort
     * (site en taal van de order), voor links die naar een betaalprovider
     * gaan: retour-URL, annuleer-URL en exchange. Zonder eigen domeinen voor
     * die site, of als het verzoek al op dat domein zit, verandert er niets.
     * Zo landt een klant na het betalen op het domein waar hij bestelde, ook
     * als de betaling vanuit het beheer of een betaallink wordt gestart.
     */
    public static function withOrderOrigin($siteId, ?string $locale, callable $callback): mixed
    {
        $siteId = (string) $siteId;
        $row = $siteId !== '' ? SiteDomains::primaryFor($siteId, $locale) : null;

        if (! $row) {
            return $callback();
        }

        $context = app(SiteContext::class)->ensureResolved();
        $sameHost = $context->host
            && (string) $context->siteId === $siteId
            && ($context->locale === null || $locale === null || $context->locale === $locale);

        $previousLocale = app()->getLocale();
        if ($locale) {
            app()->setLocale($locale);
        }

        if (! $sameHost) {
            $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
            URL::forceRootUrl($scheme . '://' . $row['host']);
        }

        try {
            return $callback();
        } finally {
            if (! $sameHost) {
                URL::forceRootUrl(null);
            }
            app()->setLocale($previousLocale);
        }
    }
}
