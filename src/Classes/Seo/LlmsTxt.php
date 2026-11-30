<?php

namespace Dashed\DashedCore\Classes\Seo;

use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use Dashed\DashedCore\Classes\Sites;
use Dashed\DashedCore\Classes\Locales;
use Illuminate\Database\Eloquent\Builder;
use Dashed\DashedCore\Classes\SchemaColumns;
use Dashed\DashedCore\Models\Customsetting;

/**
 * /llms.txt per site: een Markdown-overzicht van de site voor AI-systemen,
 * naar de conventie van llms.txt (een titel, een samenvatting in een
 * citaatregel, secties met links). Geen standaard, wel breed gebruikt.
 *
 * Standaard uit (instelling `llms_txt_enabled` per site); uit is een 404.
 * Core levert de sitenaam, de samenvatting, de eigen intro, de pagina's op
 * het hoogste niveau en de sitemap. Een pakket meldt een eigen sectie aan
 * via de haak `llmsTxtSections`:
 *
 *     cms()->builder(LlmsTxt::BUILDER, [
 *         'productCategories' => function (string $siteId, string $locale, int $limit): ?array {
 *             return ['title' => __('Categorieën', [], $locale), 'links' => [...]];
 *         },
 *     ]);
 *
 * Een link is ['title' => ..., 'url' => absolute URL, 'description' => ...];
 * LlmsTxt::visibleQuery() en LlmsTxt::link() doen het filteren en opbouwen,
 * zodat elk pakket dezelfde regels volgt: alleen gepubliceerd, publiek, op
 * deze site, binnen start- en einddatum, en niet noindex. publicShowable()
 * is hier bewust niet gebruikt: die laat een ingelogde beheerder ook
 * concepten zien.
 *
 * URL's komen van Sites::url() (site_url, anders APP_URL), nooit van de
 * Host-header van het verzoek.
 */
class LlmsTxt
{
    public const BUILDER = 'llmsTxtSections';

    public const ENABLED_SETTING = 'llms_txt_enabled';

    public const INTRO_SETTING = 'llms_txt_intro';

    public static function enabled(?string $siteId = null): bool
    {
        return (bool) Customsetting::get(self::ENABLED_SETTING, $siteId ?? (string) Sites::getActive(), false);
    }

    /**
     * De inhoud voor een site, gecachet per site en taal. De sleutel draagt
     * een vingerafdruk van de instellingen die erin staan, zodat een
     * gewijzigde intro of sitenaam meteen doorkomt; nieuwe of gewijzigde
     * pagina's komen door na de TTL (`dashed-core.llms_txt.cache_seconds`).
     */
    public static function for(?string $siteId = null): string
    {
        $siteId ??= (string) Sites::getActive();
        $locale = static::locale($siteId);
        $ttl = (int) config('dashed-core.llms_txt.cache_seconds', 3600);

        if ($ttl <= 0) {
            return static::build($siteId, $locale);
        }

        return Cache::remember(static::cacheKey($siteId, $locale), $ttl, fn () => static::build($siteId, $locale));
    }

    public static function cacheKey(string $siteId, string $locale): string
    {
        $fingerprint = md5(json_encode([
            Customsetting::get(self::INTRO_SETTING, $siteId),
            Customsetting::get('site_name', $siteId),
            Customsetting::get('site_url', $siteId),
            Customsetting::get('default_meta_data_description', $siteId),
        ]));

        return "seo:llms-txt:{$siteId}:{$locale}:{$fingerprint}:v1";
    }

    public static function build(string $siteId, ?string $locale = null): string
    {
        $locale ??= static::locale($siteId);
        $previousLocale = app()->getLocale();
        Locales::setLocale($locale);

        try {
            return static::render($siteId, $locale);
        } finally {
            Locales::setLocale($previousLocale);
        }
    }

    protected static function render(string $siteId, string $locale): string
    {
        $limit = max(1, (int) config('dashed-core.llms_txt.max_links_per_section', 50));
        $home = static::homepage($siteId);

        $name = static::line((string) (Customsetting::get('site_name', $siteId) ?: config('app.name')));
        $out = ['# ' . $name, ''];

        $summary = static::line((string) Customsetting::get('default_meta_data_description', $siteId));
        if ($summary === '' && $home) {
            $summary = static::description($home, $locale);
        }
        if ($summary !== '') {
            $out[] = '> ' . $summary;
            $out[] = '';
        }

        $intro = trim(str_replace("\r\n", "\n", (string) Customsetting::get(self::INTRO_SETTING, $siteId)));
        if ($intro !== '') {
            $out[] = $intro;
            $out[] = '';
        }

        $sections = [static::pagesSection($siteId, $locale, $limit)];

        foreach ((array) cms()->builder(self::BUILDER) as $hook) {
            if (! is_callable($hook)) {
                continue;
            }

            $sections[] = rescue(fn () => $hook($siteId, $locale, $limit), null, report: true);
        }

        foreach ($sections as $section) {
            $lines = static::sectionLines($section, $limit);
            if ($lines !== []) {
                array_push($out, ...$lines);
            }
        }

        // "Optional" heeft in de conventie een eigen betekenis: wat een
        // systeem met weinig ruimte mag overslaan.
        $optional = ['- [' . __('Sitemap', [], $locale) . '](' . Sites::url('sitemap.xml', $siteId) . ')'];
        foreach (static::otherLanguages($siteId, $locale, $home) as $language) {
            $optional[] = '- [' . static::label($language['title']) . '](' . $language['url'] . ')';
        }
        array_push($out, '## Optional', '', ...$optional);

        return implode("\n", $out) . "\n";
    }

    /**
     * Alleen wat de bezoeker ook ziet: deze site, publiek, binnen start- en
     * einddatum. Voor elk model met IsVisitable.
     *
     * @param  class-string<Model>  $class
     */
    public static function visibleQuery(string $class, string $siteId): Builder
    {
        $now = now()->format('Y-m-d H:i:s');

        return $class::query()
            ->thisSite($siteId)
            ->isPublic()
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $now))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $now))
            ->when(method_exists($class, 'metadata'), fn ($q) => $q->with('metadata'));
    }

    /**
     * Sorteert op de handmatige volgorde als het model die heeft, dan op id.
     */
    public static function ordered(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();

        if (SchemaColumns::has($table, 'order')) {
            $query->orderBy('order');
        }

        return $query->orderBy($query->getModel()->getKeyName());
    }

    /**
     * Eén regel voor een model, of null als het er niet in hoort: noindex
     * (vinkje of via noindexPageSettings), geen slug in deze taal, of geen
     * bruikbare eigen URL.
     *
     * @return array{title: string, url: string, description: string}|null
     */
    public static function link(Model $model, string $siteId, string $locale): ?array
    {
        if ((bool) ($model->metadata->noindex ?? false)) {
            return null;
        }

        if (RobotsDecision::isRegisteredNoindexPage($model, $siteId)) {
            return null;
        }

        $isHome = (bool) ($model->is_home ?? false);

        if (! $isHome && ! HreflangUrls::hasSlug($model, $locale)) {
            return null;
        }

        $url = (string) $model->getUrl($locale);

        if ($url === '' || ! (str_starts_with($url, '/') || preg_match('#^https?://#i', $url))) {
            return null;
        }

        // Zonder overzichtspagina valt een model terug op de root.
        if (! $isHome && trim((string) parse_url($url, PHP_URL_PATH), '/') === '') {
            return null;
        }

        $title = static::title($model, $locale);

        if ($title === '') {
            return null;
        }

        return [
            'title' => $title,
            'url' => Sites::url($url, $siteId),
            'description' => static::description($model, $locale),
        ];
    }

    protected static function pagesSection(string $siteId, string $locale, int $limit): ?array
    {
        $class = \Dashed\DashedPages\Models\Page::class;

        if (! class_exists($class)) {
            return null;
        }

        $query = static::visibleQuery($class, $siteId)->whereNull('parent_id')->orderByDesc('is_home');

        $links = [];
        foreach (static::ordered($query)->limit($limit * 2)->get() as $page) {
            if ($link = static::link($page, $siteId, $locale)) {
                $links[] = $link;
            }

            if (count($links) >= $limit) {
                break;
            }
        }

        return ['title' => __("Pagina's", [], $locale), 'links' => $links];
    }

    /**
     * @return array<int, string>
     */
    protected static function sectionLines(mixed $section, int $limit): array
    {
        if (! is_array($section) || trim((string) ($section['title'] ?? '')) === '') {
            return [];
        }

        $lines = [];
        foreach (array_slice((array) ($section['links'] ?? []), 0, $limit) as $link) {
            $title = static::label((string) ($link['title'] ?? ''));
            $url = trim((string) ($link['url'] ?? ''));

            if ($title === '' || ! preg_match('#^https?://#i', $url)) {
                continue;
            }

            $description = static::line((string) ($link['description'] ?? ''));
            $lines[] = "- [{$title}]({$url})" . ($description !== '' ? ': ' . $description : '');
        }

        if ($lines === []) {
            return [];
        }

        return ['## ' . static::line((string) $section['title']), '', ...$lines, ''];
    }

    /**
     * @return array<int, array{title: string, url: string}>
     */
    protected static function otherLanguages(string $siteId, string $locale, ?Model $home): array
    {
        if (! $home) {
            return [];
        }

        $languages = [];
        foreach (Sites::getLocales($siteId) as $other) {
            if ($other['id'] === $locale) {
                continue;
            }

            $url = (string) $home->getUrl($other['id']);
            $languages[] = ['title' => (string) ($other['name'] ?? $other['id']), 'url' => Sites::url($url, $siteId)];
        }

        return $languages;
    }

    protected static function homepage(string $siteId): ?Model
    {
        $class = \Dashed\DashedPages\Models\Page::class;

        if (! class_exists($class)) {
            return null;
        }

        return static::visibleQuery($class, $siteId)->where('is_home', 1)->first();
    }

    protected static function locale(string $siteId): string
    {
        $locales = Sites::get($siteId)['locales'] ?? [];
        $first = $locales instanceof \Illuminate\Support\Collection ? $locales->first() : (is_array($locales) ? ($locales[0] ?? null) : null);

        return (string) (is_array($first) ? ($first['id'] ?? '') : ($first ?? '')) ?: app()->getLocale();
    }

    protected static function title(Model $model, string $locale): string
    {
        foreach (['name', 'title'] as $attribute) {
            $value = method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($attribute)
                ? $model->getTranslation($attribute, $locale, false)
                : $model->getAttribute($attribute);

            if (is_string($value) && trim($value) !== '') {
                return static::line($value);
            }
        }

        $metaTitle = $model->metadata?->getTranslation('title', $locale, false);

        return is_string($metaTitle) ? static::line($metaTitle) : '';
    }

    protected static function description(Model $model, string $locale): string
    {
        $metadata = $model->metadata ?? null;
        $current = is_object($metadata) && method_exists($metadata, 'getTranslation')
            ? (string) $metadata->getTranslation('description', $locale, false)
            : '';

        return static::line(MetaDescription::for($current, $model, ''));
    }

    /** Eén regel tekst: geen HTML, geen regeleinden, geen dubbele spaties. */
    protected static function line(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** Linktekst zonder blokhaken, die de Markdown-link zouden breken. */
    protected static function label(string $text): string
    {
        return str_replace(['[', ']'], ['(', ')'], static::line($text));
    }
}
