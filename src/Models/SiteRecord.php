<?php

namespace Dashed\DashedCore\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Een site die in het CMS is aangemaakt of aangepast (dashed__sites). Zie
 * Classes\SiteRegistry voor hoe dit samengaat met de sites uit code.
 */
class SiteRecord extends Model
{
    protected $table = 'dashed__sites';

    protected $guarded = [];

    protected $casts = [
        'locales' => 'array',
        'active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => \Dashed\DashedCore\Classes\SiteRegistry::flush());
        static::deleted(fn () => \Dashed\DashedCore\Classes\SiteRegistry::flush());
    }
}
