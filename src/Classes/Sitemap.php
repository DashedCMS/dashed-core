<?php

namespace Dashed\DashedCore\Classes;

use DateTimeInterface;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sitemap\SitemapIndex;
use Dashed\DashedCore\Classes\Seo\HreflangUrls;
use Dashed\DashedCore\Classes\Seo\RobotsDecision;

class Sitemap
{
    /**
     * Google leest hooguit 50.000 URL's of 50 MB per sitemapbestand. Met
     * afbeeldingen en een alternate per taal is een <url> al gauw een paar
     * kilobyte, dus de grens ligt ruim onder de 50.000: zo blijft ook het
     * bestand onder de 50 MB.
     */
    public const MAX_URLS_PER_FILE = 10000;

    /**
     * Writes one sitemap per locale (sitemap-{locale}.xml) plus sitemap.xml as
     * the index pointing at them, so Search Console can report indexing per
     * language. sitemap.xml keeps its name: robots.txt and existing Search
     * Console registrations keep working. A locale with more URLs than
     * MAX_URLS_PER_FILE continues in sitemap-{locale}-2.xml, -3.xml, ...; the
     * first file keeps its old name.
     */
    public static function create()
    {
        // Met domeinen (dashed__site_domains) is er een sitemap per host, en
        // dan kan een statisch bestand in public/ niet meer: de webserver
        // zou het aan elk domein tonen.
        if (SiteDomains::all() !== []) {
            static::createPerHost();

            return;
        }

        // build() switches the app locale per URL, so the unprefixed (default)
        // locale is read from the localization config, not from app()->getLocale().
        $defaultLocale = app('laravellocalization')->getDefaultLocale();
        $siteLocales = array_column(static::siteLocales(), 'id');
        $perLocale = static::splitPerLocale(static::build(), $siteLocales, $defaultLocale);

        $index = SitemapIndex::create();
        $baseUrl = rtrim((string) config('app.url'), '/');

        foreach ($perLocale as $locale => $localeSitemap) {
            $chunks = static::chunk($localeSitemap);

            foreach ($chunks as $number => $chunk) {
                $fileName = static::fileName($locale, $number);
                $chunk->writeToFile(public_path($fileName));
                $index->add("{$baseUrl}/{$fileName}");
            }

            static::removeStaleChunks($locale, count($chunks));
        }

        $index->writeToFile(public_path('sitemap.xml'));
    }


    /**
     * Een sitemap-set per host, in storage/app/sitemaps/{host}/ en uitgeserveerd
     * door SitemapController. Een host met een vaste taal krijgt alleen die
     * taal als <loc> (een sitemap hoort alleen URL's van zijn eigen host te
     * bevatten); de andere talen staan als hreflang-alternate in elke <url>.
     * Hosts zonder rij (het standaarddomein van APP_URL) krijgen de set van
     * de standaardsite.
     */
    public static function createPerHost(): void
    {
        $scopes = [];
        foreach (SiteDomains::all() as $row) {
            $scopes[$row['host']] = $row;
        }

        $appHost = SiteDomains::normalizeHost((string) config('app.url'));
        if ($appHost !== '' && ! isset($scopes[$appHost])) {
            $scopes[$appHost] = ['host' => $appHost, 'site_id' => null, 'locale' => null];
        }

        foreach ($scopes as $scope) {
            static::createForScope($scope);
        }

        foreach (['sitemap.xml', ...array_map('basename', glob(public_path('sitemap-*.xml')) ?: [])] as $file) {
            @unlink(public_path($file));
        }
    }

    protected static function createForScope(array $scope): void
    {
        $context = app(SiteContext::class);
        $before = [$context->attempted, $context->siteId, $context->locale, $context->host];

        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $origin = $scheme . '://' . $scope['host'];

        $context->attempted = true;
        $context->siteId = $scope['site_id'];
        $context->locale = $scope['locale'];
        $context->host = $scope['host'];

        \Illuminate\Support\Facades\URL::forceRootUrl($origin);

        try {
            $siteLocales = array_column(static::siteLocales(), 'id');
            $defaultLocale = app('laravellocalization')->getDefaultLocale();
            $built = static::build();

            if ($scope['locale']) {
                $only = \Spatie\Sitemap\Sitemap::create();
                foreach ($built->getTags() as $tag) {
                    if (! $tag instanceof Url || ! (str_starts_with($tag->url, $origin . '/') || $tag->url === $origin)) {
                        continue;
                    }

                    // Een andere taal zonder eigen domein staat met prefix op
                    // deze host (/nl/...); die hoort in de sitemap van die taal.
                    $first = explode('/', trim((string) parse_url($tag->url, PHP_URL_PATH), '/'))[0];
                    if ($first !== $scope['locale'] && in_array($first, $siteLocales, true)) {
                        // Een taal zonder eigen domein woont op het domein van de eerste taal en staat daar met prefix.
                        $home = app(\Dashed\DashedCore\Classes\SiteLocaleDomains::class)->homeOriginFor($first);
                        if ($home === null || SiteDomains::normalizeHost($home) !== $scope['host']) {
                            continue;
                        }
                    }

                    $only->add($tag);
                }
                $perLocale = static::splitPerLocale($only, $siteLocales, $scope['locale']);
            } else {
                $perLocale = static::splitPerLocale($built, $siteLocales, $defaultLocale);
            }

            $dir = static::hostDirectory($scope['host']);
            @mkdir($dir, 0775, true);
            foreach (glob($dir . '/*.xml') ?: [] as $old) {
                @unlink($old);
            }

            $index = SitemapIndex::create();
            foreach ($perLocale as $locale => $localeSitemap) {
                foreach (static::chunk($localeSitemap) as $number => $chunk) {
                    $fileName = static::fileName($locale, $number);
                    $chunk->writeToFile($dir . '/' . $fileName);
                    $index->add($origin . '/' . $fileName);
                }
            }
            $index->writeToFile($dir . '/sitemap.xml');
        } finally {
            \Illuminate\Support\Facades\URL::forceRootUrl(null);
            [$context->attempted, $context->siteId, $context->locale, $context->host] = $before;
        }
    }

    public static function hostDirectory(string $host): string
    {
        return storage_path('app/sitemaps/' . preg_replace('/[^a-z0-9.\-]/', '_', strtolower($host)));
    }

    /**
     * @return list<\Spatie\Sitemap\Sitemap> at most MAX_URLS_PER_FILE tags each, in order
     */
    public static function chunk(\Spatie\Sitemap\Sitemap $sitemap, ?int $size = null): array
    {
        $size = max(1, $size ?? static::MAX_URLS_PER_FILE);
        $chunks = [];

        foreach (array_chunk($sitemap->getTags(), $size) as $tags) {
            $chunk = \Spatie\Sitemap\Sitemap::create();
            foreach ($tags as $tag) {
                $chunk->add($tag);
            }
            $chunks[] = $chunk;
        }

        return $chunks ?: [$sitemap];
    }

    /** sitemap-nl.xml for the first part, sitemap-nl-2.xml for the second. */
    public static function fileName(string $locale, int $index): string
    {
        return $index === 0 ? "sitemap-{$locale}.xml" : "sitemap-{$locale}-" . ($index + 1) . '.xml';
    }

    /**
     * A catalogue that shrinks leaves its last parts behind; the index no
     * longer lists them, but a crawler that knows the address keeps reading
     * old URLs. Only our own numbered parts of this locale are removed.
     */
    protected static function removeStaleChunks(string $locale, int $count): void
    {
        foreach (glob(public_path("sitemap-{$locale}-*.xml")) ?: [] as $path) {
            if (preg_match('/^sitemap-' . preg_quote($locale, '/') . '-(\d+)\.xml$/', basename($path), $m) && (int) $m[1] > $count) {
                @unlink($path);
            }
        }
    }

    /**
     * One <url> per model per site locale, with lastmod, priority, the images
     * of the model and an xhtml:link alternate per locale (plus x-default),
     * so a search engine sees the translations as one page in several
     * languages instead of as unrelated URLs. A model decides itself what it
     * contributes through sitemapLastModified(), sitemapPriority() and
     * sitemapImages() (defaults in IsVisitable); a class with a static
     * getSitemapUrls() builds its own entries.
     */
    public static function build(): \Spatie\Sitemap\Sitemap
    {
        $sitemap = \Spatie\Sitemap\Sitemap::create();
        $activeLocale = app()->getLocale();
        $locales = static::siteLocales();

        foreach (cms()->builder('routeModels') as $routeModel) {
            $class = $routeModel['class'];

            if (method_exists($class, 'getSitemapUrls')) {
                $sitemap = $class::getSitemapUrls($sitemap);

                continue;
            }

            $query = $class::publicShowable();
            foreach (['metadata', 'customBlocks'] as $relation) {
                if (method_exists($class, $relation)) {
                    $query->with($relation);
                }
            }

            foreach ($query->get() as $model) {
                if ($model->metadata->noindex ?? false) {
                    continue;
                }

                if (! static::belongsInSitemap($model)) {
                    continue;
                }

                // Winkelwagen, afrekenen, login en account staan op noindex (RobotsDecision) en horen er niet in.
                if (RobotsDecision::isRegisteredNoindexPage($model, (string) Sites::getActive())) {
                    continue;
                }

                foreach (static::urlsFor($model, $locales) as $tag) {
                    $sitemap->add($tag);
                }
            }
        }

        static::addHookedUrls($sitemap, $locales);

        Locales::setLocale($activeLocale);

        return $sitemap;
    }

    /**
     * Losse URL's die bij geen routeModel horen (een eigen route als /poppetje), via de haak `sitemapUrls`:
     *
     *     cms()->builder('sitemapUrls', [
     *         function (\Spatie\Sitemap\Sitemap $sitemap, array $locales): void {
     *             $sitemap->add(Url::create(url('/poppetje'))->setPriority(0.8));
     *         },
     *     ]);
     *
     * Contract: callable(\Spatie\Sitemap\Sitemap $sitemap, array $locales): void. De callback voegt zelf Url-tags
     * (of absolute URL-strings) toe met `$sitemap->add()`; een teruggegeven waarde wordt genegeerd. `$locales` is
     * Sitemap::siteLocales() (arrays met id, name, regional). Gebruik absolute URL's: splitPerLocale() zet een URL
     * zonder taalprefix in de sitemap van de standaardtaal en /de/... in sitemap-de.xml.
     *
     * @param  array<int, callable>|null  $hooks  standaard cms()->builder('sitemapUrls')
     */
    public static function addHookedUrls(\Spatie\Sitemap\Sitemap $sitemap, array $locales, ?array $hooks = null): \Spatie\Sitemap\Sitemap
    {
        foreach ($hooks ?? cms()->builder('sitemapUrls') as $hook) {
            if (is_callable($hook)) {
                $hook($sitemap, $locales);
            }
        }

        return $sitemap;
    }

    /**
     * The Url tags of one model: one per locale in which it has a usable URL,
     * each carrying the full set of alternates. A model with a URL in one
     * locale only gets no alternates: a single hreflang says nothing.
     *
     * @return Url[]
     */
    public static function urlsFor($model, ?array $locales = null): array
    {
        $locales ??= static::siteLocales();

        // Read the shared fields in the first locale, before the URL loop
        // switches locales: the metadata image is translatable, and in a
        // locale without its own translation it reads as empty.
        if ($locales !== []) {
            Locales::setLocale($locales[0]['id']);
        }
        $lastModified = method_exists($model, 'sitemapLastModified') ? $model->sitemapLastModified() : $model->updated_at;
        $priority = method_exists($model, 'sitemapPriority') ? $model->sitemapPriority() : null;
        $images = method_exists($model, 'sitemapImages') ? $model->sitemapImages() : [];

        $urls = [];
        foreach ($locales as $locale) {
            // Zonder eigen slug heeft het model in die taal geen pagina; getUrl() gaf dan het overzicht.
            if (! HreflangUrls::hasSlug($model, $locale['id'])) {
                continue;
            }

            Locales::setLocale($locale['id']);
            $url = (string) $model->getUrl($locale['id']);

            if (! static::isUsableUrl($url)) {
                continue;
            }

            // A product without overview page resolves to the root; only the
            // homepage itself belongs at the root in the sitemap.
            if (trim((string) parse_url($url, PHP_URL_PATH), '/') === '' && ! ($model->is_home ?? false)) {
                continue;
            }

            // Absolute here and not via url() in the template: url('/') drops
            // the trailing slash, and the homepage canonical keeps it.
            $urls[$locale['id']] = str_starts_with($url, '/') ? rtrim(url('/'), '/') . $url : $url;
        }

        if ($urls === []) {
            return [];
        }

        // Zelfde regel als HreflangUrls in de head: x-default is de standaardtaal
        // van de site, en alleen als die zelf een URL heeft.
        $defaultLocaleId = $locales[0]['id'] ?? null;

        $tags = [];
        foreach ($urls as $localeId => $url) {
            $tag = Url::create($url);

            if ($lastModified instanceof DateTimeInterface) {
                $tag->setLastModificationDate($lastModified);
            }

            if ($priority !== null) {
                $tag->setPriority((float) $priority);
            }

            foreach ($images as $image) {
                $tag->addImage($image);
            }

            if (count($urls) > 1) {
                foreach ($locales as $locale) {
                    if (isset($urls[$locale['id']])) {
                        $tag->addAlternate($urls[$locale['id']], static::hreflangCode($locale));
                    }
                }
                if ($defaultLocaleId !== null && isset($urls[$defaultLocaleId])) {
                    $tag->addAlternate($urls[$defaultLocaleId], 'x-default');
                }
            }

            $tags[] = $tag;
        }

        return $tags;
    }

    /**
     * Groups the URLs by the locale prefix in their path (/fr/..., /de/...).
     * URLs without a locale prefix belong to the default locale, which is
     * served without prefix.
     *
     * @return array<string, \Spatie\Sitemap\Sitemap>
     */
    public static function splitPerLocale(\Spatie\Sitemap\Sitemap $sitemap, array $locales, string $defaultLocale): array
    {
        $perLocale = [];
        foreach ([$defaultLocale, ...$locales] as $locale) {
            $perLocale[$locale] ??= \Spatie\Sitemap\Sitemap::create();
        }

        foreach ($sitemap->getTags() as $tag) {
            if (! $tag instanceof Url) {
                continue;
            }

            $firstSegment = explode('/', trim((string) parse_url($tag->url, PHP_URL_PATH), '/'))[0];
            $locale = in_array($firstSegment, $locales, true) ? $firstSegment : $defaultLocale;

            $perLocale[$locale]->add($tag);
        }

        return array_filter($perLocale, fn ($localeSitemap) => $localeSitemap->getTags() !== []);
    }

    /** @var array<int, callable> */
    protected static array $skipCallbacks = [];

    /**
     * Een site sluit hier modellen uit die wel publiek zijn maar geen eigen pagina horen te hebben, bijvoorbeeld
     * producten die de site zelf met een 404 verbergt: `Sitemap::skipWhen(fn ($model) => ...)`.
     */
    public static function skipWhen(callable $callback): void
    {
        static::$skipCallbacks[] = $callback;
    }

    /**
     * Niet in de sitemap: een model dat zelf zegt er niet in te horen (`showInSitemap()`, bijv. een lege categorie),
     * dat met zijn canonical naar een andere pagina wijst (`canonicalUrl()`), of dat een site uitsluit.
     */
    public static function belongsInSitemap(object $model): bool
    {
        if (method_exists($model, 'showInSitemap') && ! $model->showInSitemap()) {
            return false;
        }

        if (method_exists($model, 'canonicalUrl') && $model->canonicalUrl(app()->getLocale())) {
            return false;
        }

        foreach (static::$skipCallbacks as $callback) {
            if ($callback($model)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The locales of the active site, in the order of the localization config,
     * as full locale arrays (id, name, regional). The same set the head uses
     * for its hreflang links, limited to what the site actually serves.
     */
    public static function siteLocales(): array
    {
        // De actieve site, niet de eerste: op een installatie met meerdere sites
        // kreeg de tweede site anders de talen van de eerste.
        $sites = collect(cms()->builder('sites'));
        $site = $sites->firstWhere('id', Sites::getActive()) ?? $sites->first();
        $siteLocales = (array) ($site['locales'] ?? []);

        return array_values(array_filter(
            Locales::getLocales(),
            fn (array $locale) => in_array($locale['id'], $siteLocales),
        ));
    }

    /**
     * Same rule as the hreflang links in the head: the regional code with a
     * dash (nl-NL) when the localization config has one, else the bare id.
     */
    public static function hreflangCode(array $locale): string
    {
        return ! empty($locale['regional']) ? str_replace('_', '-', (string) $locale['regional']) : (string) $locale['id'];
    }

    /**
     * Media ids (or pasted URLs) to absolute image URLs, deduplicated and
     * capped: Google reads at most 1000 images per URL, and a product group
     * with every variant photo would be noise rather than signal.
     */
    public static function imageUrls(array $values, int $max = 10): array
    {
        $urls = [];

        foreach (\Illuminate\Support\Arr::flatten($values) as $value) {
            if (! $value || ! function_exists('mediaHelper')) {
                continue;
            }

            $media = mediaHelper()->getSingleMedia($value, 'original');
            $url = is_object($media) ? (string) ($media->url ?? '') : (string) $media;

            if (static::isUsableUrl($url)) {
                $urls[$url] = $url;
            }

            if (count($urls) >= $max) {
                break;
            }
        }

        return array_values($urls);
    }

    /**
     * A URL is usable when it is a path or an absolute URL. Product::getUrl()
     * returns the literal 'link-product-overview-page' when the shop has no
     * overview page yet, and that is not an address.
     */
    protected static function isUsableUrl(string $url): bool
    {
        return $url !== '' && (str_starts_with($url, '/') || str_starts_with($url, 'http://') || str_starts_with($url, 'https://'));
    }
}
