<?php

namespace Dashed\DashedCore\Filament\Pages\Settings;

use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Dashed\DashedCore\Classes\Sites;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Dashed\DashedCore\Classes\Locales;
use Filament\Forms\Components\Repeater;
use Filament\Notifications\Notification;
use Dashed\DashedCore\Models\SiteDomain;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Contracts\HasSchemas;
use Dashed\DashedCore\Classes\SiteDomains;
use Dashed\DashedCore\Traits\HasSettingsPermission;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Dashed\DashedCore\Classes\Caching\CacheInvalidator;

/**
 * Welk domein bij welke site (en eventueel welke taal) hoort. Zonder rijen
 * werkt alles zoals voorheen: één domein, talen met een pad-prefix.
 */
class DomainsSettingsPage extends Page implements HasSchemas
{
    use \Dashed\DashedCore\Filament\Concerns\TranslatesPageLabels;
    use InteractsWithSchemas;
    use HasSettingsPermission {
        HasSettingsPermission::canAccess as protected canAccessWithPermission;
    }

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Domeinen';

    protected string $view = 'dashed-core::settings.pages.default-settings';

    public array $data = [];

    /** Een domeinkoppeling wijzigt waar elke site draait: alleen een superadmin. */
    public static function canAccess(): bool
    {
        return static::canAccessWithPermission() && (bool) auth()->user()?->is_superadmin;
    }

    public function mount(): void
    {
        $this->form->fill([
            'domains' => SiteDomain::query()->orderBy('site_id')->orderBy('host')->get()->map(fn (SiteDomain $d) => [
                'host' => $d->host,
                'site_id' => $d->site_id,
                'locale' => $d->locale,
                'is_primary' => $d->is_primary,
            ])->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $sites = collect(Sites::getSites())->mapWithKeys(fn ($site) => [(string) $site['id'] => $site['name']])->all();

        return $schema
            ->schema([
                Repeater::make('domains')
                    ->label(__('Domeinen'))
                    ->helperText(__('Laat leeg als de site op één domein draait. Een domein met een taal toont die taal zonder prefix in het pad (shop.de in plaats van shop.nl/de); een domein zonder taal toont alle talen van de site met prefix. Het primaire domein van een site en taal is het adres in mails, canonical en sitemap. Zet de DNS en het certificaat van het domein zelf klaar; SESSION_DOMAIN moet leeg blijven.'))
                    ->addActionLabel(__('Domein toevoegen'))
                    ->columns(4)
                    ->schema([
                        TextInput::make('host')
                            ->label(__('Domein'))
                            ->placeholder('shop.example')
                            ->required(),
                        Select::make('site_id')
                            ->label(__('Site'))
                            ->options($sites)
                            ->required(),
                        Select::make('locale')
                            ->label(__('Taal'))
                            ->placeholder(__('Alle talen van de site'))
                            ->options(Locales::getLocalesArray()),
                        Toggle::make('is_primary')
                            ->label(__('Primair'))
                            ->inline(false),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Controleert de lijst en geeft de meldingen terug; leeg = goed.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<string>
     */
    public static function problems(array $rows): array
    {
        $problems = [];
        $hosts = [];
        $primaries = [];

        foreach ($rows as $row) {
            $host = SiteDomains::normalizeHost((string) ($row['host'] ?? ''));
            $siteId = (string) ($row['site_id'] ?? '');
            $locale = ($row['locale'] ?? null) ?: null;

            if ($host === '' || ! preg_match('/^[a-z0-9]([a-z0-9.\-]*[a-z0-9])?$/', $host)) {
                $problems[] = __(':host is geen geldig domein.', ['host' => $row['host'] ?? '']);

                continue;
            }

            if (isset($hosts[$host])) {
                $problems[] = __(':host staat er twee keer in.', ['host' => $host]);
            }
            $hosts[$host] = true;

            if (! Sites::exists($siteId)) {
                $problems[] = __(':host hoort bij een site die niet bestaat.', ['host' => $host]);

                continue;
            }

            if ($locale && ! collect(Sites::getLocales($siteId))->pluck('id')->contains($locale)) {
                $problems[] = __(':host: de taal :taal staat niet aan voor deze site.', ['host' => $host, 'taal' => $locale]);
            }

            if (! empty($row['is_primary'])) {
                $key = $siteId . '|' . ($locale ?? '');
                if (isset($primaries[$key])) {
                    $problems[] = __('Site :site heeft twee primaire domeinen voor dezelfde taal.', ['site' => $siteId]);
                }
                $primaries[$key] = true;
            }
        }

        return $problems;
    }

    /**
     * Slaat de lijst op. Los van submit() zodat een test hem zonder formulier kan aanroepen.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<string> problemen; leeg = opgeslagen
     */
    public static function store(array $rows): array
    {
        $problems = static::problems($rows);

        if ($problems !== []) {
            return $problems;
        }

        $keep = [];
        foreach ($rows as $row) {
            $host = SiteDomains::normalizeHost((string) $row['host']);
            $keep[] = $host;

            SiteDomain::query()->updateOrCreate(['host' => $host], [
                'site_id' => (string) $row['site_id'],
                'locale' => $row['locale'] ?: null,
                'is_primary' => (bool) ($row['is_primary'] ?? false),
            ]);
        }

        SiteDomain::query()->whereNotIn('host', $keep)->get()->each->delete();
        SiteDomains::flush();

        foreach (Sites::getSites() as $site) {
            CacheInvalidator::flushSite($site['id']);
        }

        return [];
    }

    public function submit()
    {
        $problems = static::store($this->form->getState()['domains'] ?? []);

        if ($problems !== []) {
            Notification::make()->title(__('De domeinen zijn niet opgeslagen'))->body(implode("\n", $problems))->danger()->send();

            return null;
        }

        Notification::make()->title(__('De domeinen zijn opgeslagen'))->success()->send();

        return redirect(static::getUrl());
    }
}
