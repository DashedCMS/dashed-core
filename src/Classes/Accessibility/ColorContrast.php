<?php

namespace Dashed\DashedCore\Classes\Accessibility;

/**
 * Contrast volgens WCAG 2.2 (1.4.3, 1.4.11) voor de huisstijlkleur die een
 * beheerder zelf kiest. Losse pagina's van het pakket (foutpagina's,
 * tevredenheidsvraag) zetten tekst op of in die kleur; is hij te licht of te
 * donker, dan valt de tekst terug op een kleur die wel leesbaar is.
 */
class ColorContrast
{
    public const MIN_TEXT = 4.5;

    public const DARK = '#111827';

    public const LIGHT = '#ffffff';

    /**
     * Contrastverhouding tussen twee hexkleuren (1 tot 21). Een kleur die
     * niet te lezen is telt als zwart.
     */
    public static function ratio(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Tekstkleur op achtergrond $background: $preferred als die genoeg
     * contrast heeft, anders wit of bijna-zwart, welke het beste leest.
     */
    public static function textOn(string $background, ?string $preferred = null): string
    {
        if ($preferred !== null && self::isHex($preferred) && self::ratio($preferred, $background) >= self::MIN_TEXT) {
            return $preferred;
        }

        return self::ratio(self::LIGHT, $background) >= self::ratio(self::DARK, $background)
            ? self::LIGHT
            : self::DARK;
    }

    /**
     * $color als tekstkleur op $background als dat leesbaar is, anders
     * $fallback. Voor de huisstijlkleur als tekst op een witte pagina.
     */
    public static function asTextOn(string $color, string $background = self::LIGHT, string $fallback = '#374151'): string
    {
        return self::isHex($color) && self::ratio($color, $background) >= self::MIN_TEXT ? $color : $fallback;
    }

    public static function isHex(string $color): bool
    {
        return (bool) preg_match('/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color);
    }

    protected static function luminance(string $color): float
    {
        if (! self::isHex($color)) {
            return 0.0;
        }

        $hex = ltrim($color, '#');
        if (strlen($hex) <= 4) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $channels = array_map(function (string $part): float {
            $c = hexdec($part) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, [substr($hex, 0, 2), substr($hex, 2, 2), substr($hex, 4, 2)]);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
