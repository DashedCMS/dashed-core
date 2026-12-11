<?php

namespace Dashed\DashedCore\Middleware;

use Closure;
use Illuminate\Http\Request;
use Dashed\DashedCore\Classes\Locales;
use Dashed\DashedCore\Classes\SiteContext;
use Dashed\DashedCore\Classes\SiteDomains;
use Dashed\DashedCore\Classes\SiteLocaleDomains;

/**
 * Kiest per verzoek de actieve site (en eventueel een vaste taal) op de host.
 * Staat in de globale middleware, direct na TrustedHosts, vóór sessie en
 * cache. Een host zonder rij in dashed__site_domains laat de context leeg,
 * en dan geldt het oude gedrag (DASHED_SITE_ID of de eerste site).
 *
 * De context wordt ook lui bepaald (SiteContext::ensureResolved()), want de
 * routes worden tijdens de boot geregistreerd, vóór deze middleware draait.
 */
class ResolveSiteFromHost
{
    public function handle(Request $request, Closure $next)
    {
        $context = app(SiteContext::class);
        $context->resolveFrom($request);

        if ($redirect = $this->redirectToLocaleHome($request, $context)) {
            return $redirect;
        }

        return $next($request);
    }

    /**
     * Een taal zonder eigen domein (Engels bij Lovora) woont op het domein van
     * de eerste taal. Een /en/pad op het domein van een andere taal gaat met een
     * 301 daarheen, zodat die taal niet op twee domeinen dubbel bestaat.
     */
    protected function redirectToLocaleHome(Request $request, SiteContext $context)
    {
        if (! $context->locale || ! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return null;
        }

        $segment = explode('/', trim($request->getPathInfo(), '/'))[0];

        if ($segment === '' || $segment === $context->locale || ! in_array($segment, array_column(Locales::getLocales(), 'id'), true)) {
            return null;
        }

        $home = app(SiteLocaleDomains::class)->homeOriginFor($segment);

        if ($home === null || SiteDomains::normalizeHost($home) === $context->host) {
            return null;
        }

        return redirect()->to(rtrim($home, '/') . $request->getRequestUri(), 301);
    }
}
