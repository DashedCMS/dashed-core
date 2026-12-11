<?php

namespace Dashed\DashedCore\Classes;

use Illuminate\Support\Facades\Cache;
use Dashed\DashedCore\Models\SiteRecord;

/**
 * Voegt de sites uit code (cms()->builder('sites')) samen met die uit het CMS
 * (dashed__sites). Een rij met dezelfde sleutel als een site uit code
 * overschrijft naam, talen en actief; een rij zonder tegenhanger in code is een
 * extra site. Zonder tabel of rijen blijft het de lijst uit code.
 *
 * De sites uit code zijn pas bekend na AppServiceProvider::register(), dus dit
 * wordt per lezing samengevoegd (met een korte cache op de rijen) en niet bij
 * het opstarten.
 */
class SiteRegistry
{
    public const CACHE_KEY = 'dashed:sites:rows:v1';

    /** @var array<int, array<string, mixed>>|null */
    protected static ?array $memo = null;

    public static function flush(): void
    {
        static::$memo = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
        }
    }

    /** @return array<int, array{key: string, name: string, locales: array<int, string>, active: bool, sort: int}> */
    public static function rows(): array
    {
        if (static::$memo !== null) {
            return static::$memo;
        }

        try {
            $rows = Cache::remember(self::CACHE_KEY, 600, fn () => SiteRecord::query()->orderBy('sort')->orderBy('id')->get()->map(fn (SiteRecord $r) => [
                'key' => (string) $r->key,
                'name' => (string) $r->name,
                'locales' => array_values((array) $r->locales),
                'active' => (bool) $r->active,
                'sort' => (int) $r->sort,
            ])->all());
        } catch (\Throwable) {
            // De tabel bestaat nog niet (voor de migratie).
            $rows = [];
        }

        return static::$memo = $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fromCode
     * @return array<int, array<string, mixed>>
     */
    public static function merge(array $fromCode): array
    {
        $rows = collect(static::rows())->keyBy('key');

        if ($rows->isEmpty()) {
            return $fromCode;
        }

        $result = [];
        $seen = [];

        foreach ($fromCode as $site) {
            $key = (string) $site['id'];
            $seen[$key] = true;
            $row = $rows->get($key);

            if ($row) {
                if (! $row['active']) {
                    continue;
                }
                $site['name'] = $row['name'];
                if ($row['locales'] !== []) {
                    $site['locales'] = $row['locales'];
                }
            }

            $result[] = $site;
        }

        foreach ($rows as $key => $row) {
            if (isset($seen[$key]) || ! $row['active']) {
                continue;
            }
            $result[] = ['id' => $key, 'name' => $row['name'], 'locales' => $row['locales']];
        }

        // Nooit zonder site: een fout in de lijst mag de website niet leegtrekken.
        return $result === [] ? $fromCode : array_values($result);
    }
}
