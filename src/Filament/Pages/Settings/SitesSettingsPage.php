<?php

namespace Dashed\DashedCore\Filament\Pages\Settings;

use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Dashed\DashedCore\Classes\Sites;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Notifications\Notification;
use Filament\Forms\Components\TextInput;
use Dashed\DashedCore\Models\SiteRecord;
use Filament\Schemas\Contracts\HasSchemas;
use Dashed\DashedCore\Classes\SiteRegistry;
use Dashed\DashedCore\Traits\HasSettingsPermission;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Dashed\DashedCore\Classes\Caching\CacheInvalidator;

/**
 * Sites aanmaken, hernoemen, talen kiezen en uitzetten. Een site uit code
 * (AppServiceProvider) staat er ook en wordt bij opslaan overgenomen in het
 * CMS. Een site wordt nooit verwijderd, alleen uitgezet: site_id staat in
 * tientallen tabellen.
 */
class SitesSettingsPage extends Page implements HasSchemas
{
    use \Dashed\DashedCore\Filament\Concerns\TranslatesPageLabels;
    use InteractsWithSchemas;
    use HasSettingsPermission {
        HasSettingsPermission::canAccess as protected canAccessWithPermission;
    }

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Sites';

    protected string $view = 'dashed-core::settings.pages.default-settings';

    public array $data = [];

    public static function canAccess(): bool
    {
        return static::canAccessWithPermission() && (bool) auth()->user()?->is_superadmin;
    }

    public function mount(): void
    {
        $active = collect(Sites::getSites())->pluck('id')->map(fn ($id) => (string) $id)->all();
        $rows = collect(SiteRegistry::rows())->keyBy('key');

        $sites = collect(cms()->builder('sites'))->map(fn ($site) => [
            'key' => (string) $site['id'],
            'name' => $rows[(string) $site['id']]['name'] ?? $site['name'],
            'locales' => $rows[(string) $site['id']]['locales'] ?? $site['locales'],
            'active' => $rows[(string) $site['id']]['active'] ?? true,
        ])->keyBy('key');

        foreach ($rows as $key => $row) {
            $sites[$key] = ['key' => $key, 'name' => $row['name'], 'locales' => $row['locales'], 'active' => $row['active']];
        }

        $this->form->fill(['sites' => $sites->values()->all()]);
    }

    public function form(Schema $schema): Schema
    {
        $locales = collect(config('laravellocalization.supportedLocales', []))
            ->mapWithKeys(fn ($l, $id) => [$id => ($l['native'] ?? $l['name'] ?? $id) . ' (' . $id . ')'])
            ->all();

        return $schema
            ->schema([
                Repeater::make('sites')
                    ->label(__('Sites'))
                    ->helperText(__('Een site heeft eigen betaalmethodes, verzendzones, instellingen en domeinen. Het id verandert nooit meer nadat je opslaat. Een site verwijderen kan niet, alleen uitzetten. Een nieuwe site begint leeg.'))
                    ->addActionLabel(__('Site toevoegen'))
                    ->reorderable()
                    ->deletable(false)
                    ->columns(4)
                    ->schema([
                        TextInput::make('key')
                            ->label(__('Id'))
                            ->placeholder('shop-de')
                            ->helperText(__('Kleine letters, cijfers en streepjes.'))
                            ->disabled(fn ($get, $state) => $this->isExisting((string) $state))
                            ->dehydrated()
                            ->required(),
                        TextInput::make('name')
                            ->label(__('Naam'))
                            ->required(),
                        Select::make('locales')
                            ->label(__('Talen'))
                            ->multiple()
                            ->options($locales)
                            ->required(),
                        Toggle::make('active')
                            ->label(__('Actief'))
                            ->inline(false)
                            ->default(true),
                    ]),
            ])
            ->statePath('data');
    }

    protected function isExisting(string $key): bool
    {
        if ($key === '') {
            return false;
        }

        return collect(Sites::getSites())->pluck('id')->map(fn ($id) => (string) $id)->contains($key)
            || SiteRecord::query()->where('key', $key)->exists();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<string>
     */
    public static function problems(array $rows): array
    {
        $problems = [];
        $keys = [];
        $supported = array_keys(config('laravellocalization.supportedLocales', []));
        $anyActive = false;

        foreach ($rows as $row) {
            $key = (string) ($row['key'] ?? '');

            if (! preg_match('/^[a-z0-9][a-z0-9_-]*$/', $key)) {
                $problems[] = __(':site is geen geldig id.', ['site' => $key]);

                continue;
            }

            if (isset($keys[$key])) {
                $problems[] = __(':site staat er twee keer in.', ['site' => $key]);
            }
            $keys[$key] = true;

            if (trim((string) ($row['name'] ?? '')) === '') {
                $problems[] = __('Site :site heeft geen naam.', ['site' => $key]);
            }

            $locales = array_values((array) ($row['locales'] ?? []));
            if ($locales === []) {
                $problems[] = __('Site :site heeft geen talen.', ['site' => $key]);
            }
            foreach ($locales as $locale) {
                if ($supported !== [] && ! in_array($locale, $supported, true)) {
                    $problems[] = __('Site :site: de taal :taal bestaat niet.', ['site' => $key, 'taal' => $locale]);
                }
            }

            $anyActive = $anyActive || ! empty($row['active']);
        }

        if (! $anyActive) {
            $problems[] = __('Minstens één site moet actief blijven.');
        }

        // Een site die al bestaat verdwijnt nooit uit de lijst.
        foreach (collect(Sites::getSites())->pluck('id') as $existing) {
            if (! isset($keys[(string) $existing])) {
                $problems[] = __('Site :site mag niet uit de lijst. Zet hem uit.', ['site' => $existing]);
            }
        }

        return $problems;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<string> problemen; leeg = opgeslagen
     */
    public static function store(array $rows): array
    {
        $problems = static::problems($rows);

        if ($problems !== []) {
            return $problems;
        }

        $sort = 0;
        foreach ($rows as $row) {
            $key = (string) $row['key'];
            $record = SiteRecord::query()->firstOrNew(['key' => $key]);
            $record->fill([
                'name' => trim((string) $row['name']),
                'locales' => array_values((array) $row['locales']),
                'active' => (bool) ($row['active'] ?? false),
                'sort' => $sort++,
            ])->save();
        }

        SiteRegistry::flush();

        foreach (Sites::getSites() as $site) {
            CacheInvalidator::flushSite($site['id']);
        }

        return [];
    }

    public function submit()
    {
        $problems = static::store($this->form->getState()['sites'] ?? []);

        if ($problems !== []) {
            Notification::make()->title(__('De sites zijn niet opgeslagen'))->body(implode("\n", $problems))->danger()->send();

            return null;
        }

        Notification::make()->title(__('De sites zijn opgeslagen'))->success()->send();

        return redirect(static::getUrl());
    }
}
