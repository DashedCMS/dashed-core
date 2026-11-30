<?php

namespace Dashed\DashedCore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Dashed\DashedCore\Classes\Accessibility\ColorContrast;

class ColorContrastTest extends TestCase
{
    public function test_ratio_follows_wcag(): void
    {
        $this->assertEqualsWithDelta(21.0, ColorContrast::ratio('#000000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(1.0, ColorContrast::ratio('#abc', '#aabbcc'), 0.001);
        $this->assertEqualsWithDelta(4.83, ColorContrast::ratio('#6b7280', '#ffffff'), 0.01);
    }

    public function test_text_on_keeps_a_readable_preference_and_replaces_an_unreadable_one(): void
    {
        $this->assertSame('#ffffff', ColorContrast::textOn('#1d4ed8', '#ffffff'));
        // Wit op geel leest niet: dan donker.
        $this->assertSame(ColorContrast::DARK, ColorContrast::textOn('#facc15', '#ffffff'));
        $this->assertSame(ColorContrast::DARK, ColorContrast::textOn('#facc15'));
        $this->assertSame(ColorContrast::LIGHT, ColorContrast::textOn('#111827', 'geen-kleur'));
    }

    public function test_as_text_on_falls_back_for_a_light_brand_color(): void
    {
        $this->assertSame('#1d4ed8', ColorContrast::asTextOn('#1d4ed8'));
        $this->assertSame('#374151', ColorContrast::asTextOn('#facc15'));
        $this->assertSame('#374151', ColorContrast::asTextOn('onzin'));
    }
}
