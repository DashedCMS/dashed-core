<?php

namespace Dashed\DashedCore\Middleware;

use Closure;
use Illuminate\Http\Request;
use Dashed\DashedCore\Classes\SiteContext;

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
        app(SiteContext::class)->resolveFrom($request);

        return $next($request);
    }
}
