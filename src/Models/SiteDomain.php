<?php

namespace Dashed\DashedCore\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Een domein dat bij een site (en optioneel een vaste taal) hoort. Zie
 * Classes\SiteDomains voor het opzoeken per verzoek.
 */
class SiteDomain extends Model
{
    protected $table = 'dashed__site_domains';

    protected $guarded = [];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $domain) {
            $domain->host = \Dashed\DashedCore\Classes\SiteDomains::normalizeHost((string) $domain->host);
            $domain->locale = $domain->locale ?: null;
        });

        static::saved(fn () => \Dashed\DashedCore\Classes\SiteDomains::flush());
        static::deleted(fn () => \Dashed\DashedCore\Classes\SiteDomains::flush());
    }
}
