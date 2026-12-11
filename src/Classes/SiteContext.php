<?php

namespace Dashed\DashedCore\Classes;

use Illuminate\Http\Request;

/**
 * De site, taal en host waarop dit verzoek binnenkwam. Scoped in de
 * container (per verzoek), dus nooit een static: onder Octane en in tests
 * overleeft een static de herstart van de applicatie en geeft dan de site
 * van een vorig verzoek terug.
 *
 * Wordt lui bepaald: de routes worden tijdens de boot geregistreerd, vóór de
 * globale middleware draait, en hebben de site en taal van de host al nodig.
 */
class SiteContext
{
    public bool $attempted = false;

    public function __construct(
        public ?string $siteId = null,
        public ?string $locale = null,
        public ?string $host = null,
    ) {
    }

    public function isResolved(): bool
    {
        return $this->siteId !== null;
    }

    /**
     * Bepaalt de context uit het huidige verzoek, één keer per verzoek.
     */
    public function ensureResolved(): static
    {
        if ($this->attempted) {
            return $this;
        }

        // Zonder geregistreerde sites (te vroeg in de boot) valt er niets te
        // vergelijken; dan later opnieuw proberen.
        if (! count(Sites::getSites())) {
            return $this;
        }

        $request = app()->bound('request') ? app('request') : null;

        return $request instanceof Request ? $this->resolveFrom($request) : $this;
    }

    public function resolveFrom(Request $request): static
    {
        $this->attempted = true;
        $this->siteId = $this->locale = $this->host = null;

        $row = SiteDomains::forHost($request->getHost());

        if ($row && Sites::exists($row['site_id'])) {
            $this->siteId = $row['site_id'];
            $this->locale = $row['locale'];
            $this->host = $row['host'];
        }

        return $this;
    }
}
