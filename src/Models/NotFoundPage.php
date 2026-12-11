<?php

namespace Dashed\DashedCore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotFoundPage extends Model
{
    use SoftDeletes;

    protected $table = 'dashed__not_found_pages';

    public function occurrences(): HasMany
    {
        return $this->hasMany(NotFoundPageOccurrence::class, 'not_found_page_id');
    }

    public function latestOccurrence(): HasOne
    {
        return $this->hasOne(NotFoundPageOccurrence::class, 'not_found_page_id')->latestOfMany();
    }

    public static function saveOccurrence($link, $statusCode, $referer, $userAgent, $ipAddress, $site, $locale, ?string $host = null): void
    {
        if (request()->has('disableNotFoundLog')) {
            return;
        }

        $hasHost = Schema::hasColumn('dashed__not_found_pages', 'host');
        $host = $hasHost ? $host : null;

        $notFoundPage = self::withTrashed()->where('link', $link)->where('site', $site)->where('locale', $locale)
            ->when($hasHost, fn ($query) => $query->where('host', $host))
            ->first();
        if (! $notFoundPage) {
            $notFoundPage = self::create([
                'link' => $link,
                'site' => $site,
                'locale' => $locale,
            ] + ($hasHost ? ['host' => $host] : []));
        }

        $notFoundPage->occurrences()->create([
            'status_code' => $statusCode,
            'referer' => $referer,
            'user_agent' => $userAgent,
            'ip_address' => $ipAddress,
        ]);
    }

    public function getHasRedirectAttribute(): bool
    {
        return Redirect::where('from', $this->link)->exists();
    }
}
