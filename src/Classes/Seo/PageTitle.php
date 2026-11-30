<?php

namespace Dashed\DashedCore\Classes\Seo;

class PageTitle
{
    /** Standaardtekst per taal voor het paginanummer; aan te passen via Vertalingen (groep seo). */
    public const PAGE_NUMBER_DEFAULTS = [
        'nl' => ':title: - Pagina :page:',
        'en' => ':title: - Page :page:',
        'de' => ':title: - Seite :page:',
        'fr' => ':title: - Page :page:',
        'es' => ':title: - Página :page:',
        'it' => ':title: - Pagina :page:',
    ];

    /**
     * Pagina 2 en verder van een overzicht zijn zelfstandige pagina's (de
     * canonical verwijst naar zichzelf), dus ze horen een eigen titel te
     * hebben. Met dezelfde titel als pagina 1 meldt de Sitescan ze als
     * dubbele titel. Pagina 1 en een titel zonder tekst blijven ongemoeid.
     */
    public static function withPageNumber(string $title, mixed $page = null): string
    {
        $page ??= request()->query('page');
        $title = trim($title);

        if ($title === '' || ! is_numeric($page) || (int) $page < 2) {
            return $title;
        }

        $locale = app()->getLocale();
        $default = self::PAGE_NUMBER_DEFAULTS[$locale] ?? self::PAGE_NUMBER_DEFAULTS['en'];
        $variables = ['title' => $title, 'page' => (string) (int) $page];

        $template = class_exists(\Dashed\DashedTranslations\Models\Translation::class)
            ? (string) \Dashed\DashedTranslations\Models\Translation::get('title-page-number', 'seo', $default, 'text', $variables)
            : $default;
        // Translation::get() geeft zonder vertalingentabel de standaardtekst kaal terug.
        $template = strtr($template, [':title:' => $variables['title'], ':page:' => $variables['page']]);

        // Een vertaling waar :title: uit is weggehaald, mag de titel niet kwijtraken.
        return str_contains($template, $title) ? $template : $title . ' - ' . $variables['page'];
    }

    /**
     * Achtervoegsel alleen op <title>, nooit dubbel, en niet op een titel die
     * zelf al de sitenaam is (de homepage heet vaak zo).
     */
    public static function withSuffix(string $title, string $suffix, string $siteName): string
    {
        $title = trim($title);
        $suffix = rtrim($suffix);

        if ($title === '' || $suffix === '') {
            return $title;
        }

        // Een achtervoegsel als "| Lovora" zonder voorloopspatie plakt anders
        // aan de titel: "Over ons| Lovora".
        if (! preg_match('/^\s/u', $suffix)) {
            $suffix = ' ' . $suffix;
        }

        if (str_ends_with($title, $suffix) || static::namesSite($title, $siteName)) {
            return $title;
        }

        return $title . $suffix;
    }

    /**
     * Titels die het merk al noemen ("| DASHED - Online Agency") krijgen het
     * niet nog eens. Alleen als los woord: "DashedCMS" telt niet als "Dashed".
     */
    private static function namesSite(string $title, string $siteName): bool
    {
        $siteName = trim($siteName);

        if ($siteName === '') {
            return false;
        }

        return (bool) preg_match('/(?<![\p{L}\p{N}])' . preg_quote($siteName, '/') . '(?![\p{L}\p{N}])/iu', $title);
    }
}
