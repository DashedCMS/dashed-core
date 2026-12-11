<?php

namespace Dashed\DashedCore\Classes;

use Illuminate\Support\Facades\Cache;
use Dashed\DashedCore\Models\SiteDomain;

/**
 * Opzoeken welke site en taal bij een host horen. De hele tabel staat als
 * een kleine array in de cache: elk verzoek heeft hem nodig, en het zijn er
 * hooguit tientallen. Een ontbrekende tabel (voor de eerste migratie) is
 * geen fout maar "geen domeinen".
 */
class SiteDomains
{
    public const CACHE_KEY = 'dashed-core:site-domains:v1';

    /**
     * @return array<string, array{host: string, site_id: string, locale: ?string, is_primary: bool}>
     */
    public static function all(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $rows = SiteDomain::query()->get()->mapWithKeys(fn (SiteDomain $d) => [
                $d->host => [
                    'host' => $d->host,
                    'site_id' => (string) $d->site_id,
                    'locale' => $d->locale,
                    'is_primary' => (bool) $d->is_primary,
                ],
            ])->all();
        } catch (\Throwable) {
            // De tabel bestaat nog niet (voor de migratie). Kort onthouden dat
            // er geen domeinen zijn, anders gaat elke aanroep opnieuw de
            // database in; na een minuut kijkt hij weer.
            Cache::put(self::CACHE_KEY, [], now()->addMinute());

            return [];
        }

        Cache::put(self::CACHE_KEY, $rows, now()->addMinutes(10));

        return $rows;
    }

    public static function forHost(?string $host): ?array
    {
        if (! $host) {
            return null;
        }

        return self::all()[self::normalizeHost($host)] ?? null;
    }

    /**
     * Het primaire domein van een site en taal: de rij met die taal en
     * is_primary, anders een rij zonder vaste taal. Null = geen eigen
     * domein ingesteld, dan geldt site_url zoals voorheen.
     */
    public static function primaryFor(string $siteId, ?string $locale = null): ?array
    {
        $rows = collect(self::all())->where('site_id', $siteId);

        if ($locale) {
            $match = $rows->where('locale', $locale)->sortByDesc('is_primary')->first();
            if ($match) {
                return $match;
            }
        }

        return $rows->whereNull('locale')->sortByDesc('is_primary')->first();
    }

    /** @return list<string> */
    public static function hosts(): array
    {
        return array_keys(self::all());
    }

    public static function normalizeHost(string $host): string
    {
        $host = strtolower(trim($host));
        $host = preg_replace('#^https?://#', '', $host);
        $host = explode('/', $host)[0];

        return explode(':', $host)[0];
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
