<?php

namespace Dashed\DashedCore\Filament\Pages\Settings;

use Filament\Pages\Page;
use Illuminate\Support\Str;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\View;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Dashed\DashedCore\Classes\RateLimits;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Contracts\HasSchemas;
use Dashed\DashedCore\Models\Customsetting;
use Dashed\DashedCore\Classes\CmsIdleTimeout;
use Dashed\DashedCore\Classes\CmsIpAllowlist;
use Dashed\DashedCore\Classes\SecurityAlerts;
use Dashed\DashedCore\Classes\CmsPasswordReset;
use Dashed\DashedCore\Classes\CmsSessionLimits;
use Dashed\DashedCore\Traits\HasSettingsPermission;
use Dashed\DashedCore\Security\Uploads\UploadAbuseMonitor;
use Filament\Schemas\Concerns\InteractsWithSchemas;

class SecuritySettingsPage extends Page implements HasSchemas
{
    use \Dashed\DashedCore\Filament\Concerns\TranslatesPageLabels;
    use InteractsWithSchemas;
    use HasSettingsPermission;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Beveiliging';

    protected string $view = 'dashed-core::settings.pages.default-settings';

    public array $data = [];

    /**
     * Alleen superadmins. Hier staan de IP-lijst, de sessieduur, wie de
     * beveiligingsmeldingen krijgt en of beheerders hun wachtwoord mogen
     * resetten: een beheerder met alleen instellingenrechten zou daarmee
     * de bewaking rond zijn eigen account kunnen uitzetten. Filament toetst
     * canAccess() bij het openen en bij elk Livewire-verzoek, dus ook submit().
     */
    public static function canAccess(): bool
    {
        return (auth()->user()?->isSuperadmin() ?? false);
    }

    public function mount(): void
    {
        $fill = [
            'cms_allowed_ips' => CmsIpAllowlist::entries(),
            'cms_idle_timeout_minutes' => CmsIdleTimeout::minutes(),
            'cms_session_max_minutes' => CmsSessionLimits::maxMinutes(),
            'security_alerts_enabled' => SecurityAlerts::enabled(),
            'security_alert_emails' => SecurityAlerts::configuredEmails(),
            'security_alert_every_login' => SecurityAlerts::everyLogin(),
        ];

        foreach (array_keys(SecurityAlerts::types()) as $type) {
            $fill[SecurityAlerts::typeEnabledSetting($type)] = SecurityAlerts::typeSwitchOn($type);
            $fill[SecurityAlerts::typeEmailsSetting($type)] = SecurityAlerts::typeEmails($type);
        }

        $fill += [
            'cms_admin_password_reset_enabled' => CmsPasswordReset::adminResetEnabled(),
            UploadAbuseMonitor::SETTING_ENABLED => UploadAbuseMonitor::enabled(),
            UploadAbuseMonitor::SETTING_THRESHOLD => UploadAbuseMonitor::threshold(),
            UploadAbuseMonitor::SETTING_WINDOW_MINUTES => UploadAbuseMonitor::windowMinutes(),
            UploadAbuseMonitor::SETTING_LOCK_ON_SEVERE => UploadAbuseMonitor::lockOnSevere(),
            UploadAbuseMonitor::SETTING_LOCK_ON_THRESHOLD => UploadAbuseMonitor::lockOnThreshold(),
        ];

        foreach (array_keys(RateLimits::all()) as $name) {
            $fill[RateLimits::setting($name)] = RateLimits::perMinute($name);
        }

        $this->form->fill($fill);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('Geldt voor alle sites'))
                    ->description(__('Deze beveiligingsinstellingen gelden voor de hele installatie en dus voor alle sites tegelijk.'))
                    ->schema([])
                    ->compact(),
                Section::make(__('Toegang tot het CMS op IP-adres'))
                    ->description(__('Laat je dit leeg, dan is het CMS vanaf elk adres bereikbaar. Staat er één of meer adressen in, dan kan er alleen nog vanaf die adressen ingelogd en gewerkt worden; elk ander adres krijgt een foutmelding, ook op de inlogpagina.'))
                    ->schema([
                        Repeater::make('cms_allowed_ips')
                            ->label(__('Toegestane IP-adressen'))
                            ->addActionLabel(__('Adres toevoegen'))
                            ->helperText(__('Geef per adres aan van wie het is. Een reeks mag als 198.51.100.0/24. Je bezoekt het CMS nu vanaf :ip; opslaan kan alleen als dat adres in de lijst past, anders sluit je jezelf buiten.', ['ip' => $this->ownIp()]))
                            ->table([
                                Repeater\TableColumn::make(__('Naam')),
                                Repeater\TableColumn::make(__('IP-adres of reeks')),
                            ])
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('Naam'))
                                    ->placeholder(__('Kantoor, thuis, VPN...')),
                                TextInput::make('ip')
                                    ->label(__('IP-adres of reeks'))
                                    ->placeholder('203.0.113.5'),
                            ])
                            ->hintAction(
                                Action::make('addOwnIp')
                                    ->label(__('Mijn IP toevoegen'))
                                    ->icon('heroicon-o-plus')
                                    ->action(function (Repeater $component) {
                                        $rows = array_values((array) $component->getState());

                                        foreach ($rows as $row) {
                                            if (trim((string) ($row['ip'] ?? '')) === $this->ownIp()) {
                                                return;
                                            }
                                        }

                                        $rows[] = ['name' => '', 'ip' => $this->ownIp()];
                                        $component->state($this->keyRows($rows));
                                    }),
                            ),
                    ]),

                Section::make(__('Automatisch uitloggen'))
                    ->description(__('Een beheerder die het CMS een tijd niet gebruikt wordt bij zijn volgende actie uitgelogd. Een open dashboard dat alleen zichzelf ververst telt niet als gebruik.'))
                    ->schema([
                        TextInput::make('cms_idle_timeout_minutes')
                            ->label(__('Uitloggen na'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->suffix(__('minuten zonder activiteit'))
                            ->helperText(__('0 zet het uit. Standaard 120.')),
                        TextInput::make('cms_session_max_minutes')
                            ->label(__('Hoe dan ook opnieuw inloggen na'))
                            ->numeric()
                            ->minValue(0)
                            ->suffix(__('minuten na het inloggen'))
                            ->helperText(__('Ook wie actief blijft moet na deze tijd opnieuw inloggen, met MFA. 0 zet het uit. Standaard 720. Een login via het onthoud-mij-cookie wordt voor beheerders altijd geweigerd.')),
                    ]),

                Section::make(__('Beveiligingsmeldingen'))
                    ->description(__('E-mails over wat er met de beheeromgeving gebeurt. Per soort aan of uit te zetten, en per soort naar eigen adressen; leeg is de algemene lijst hieronder. Alles blijft daarnaast gewoon in het inloglogboek en het activiteitenlogboek staan.'))
                    ->schema(array_merge([
                        Toggle::make('security_alerts_enabled')
                            ->label(__('Beveiligingsmeldingen versturen'))
                            ->helperText(__('De hoofdschakelaar: uit betekent geen enkele melding, wat er per soort ook staat. Staat standaard uit, zodat een installatie niet ongevraagd gaat mailen.')),
                        TagsInput::make('security_alert_emails')
                            ->label(__('Algemene ontvangers'))
                            ->placeholder(__('Typ een adres en druk op Enter'))
                            ->disabled(SecurityAlerts::recipientsLockedByEnv())
                            ->dehydrated(! SecurityAlerts::recipientsLockedByEnv())
                            ->helperText(SecurityAlerts::recipientsLockedByEnv()
                                ? __('Vastgezet via SECURITY_ALERT_RECIPIENTS in .env: de meldingen gaan uitsluitend naar :adressen. De lijsten op deze pagina tellen niet mee.', ['adressen' => implode(', ', SecurityAlerts::envRecipients())])
                                : __('Leeg: naar alle superadmins.'))
                            ->nestedRecursiveRules(['email']),
                    ], $this->alertTypeFields())),

                Section::make(__('Uploadaanvallen'))
                    ->description(__('Geweigerde uploads van bezoekers en klanten worden per IP-adres en per account geteld. Servercode (php e.d.) of een geknutselde upload-aanroep geeft meteen een melding; andere weigeringen vanaf de drempel. De melding is de soort "Uploadaanval" hierboven.'))
                    ->schema([
                        Toggle::make(UploadAbuseMonitor::SETTING_ENABLED)
                            ->label(__('Uploadaanvallen detecteren')),
                        TextInput::make(UploadAbuseMonitor::SETTING_THRESHOLD)
                            ->label(__('Melding vanaf'))
                            ->numeric()->integer()->minValue(1)
                            ->suffix(__('geweigerde uploads'))
                            ->helperText(__('Standaard :aantal.', ['aantal' => UploadAbuseMonitor::DEFAULT_THRESHOLD])),
                        TextInput::make(UploadAbuseMonitor::SETTING_WINDOW_MINUTES)
                            ->label(__('Binnen'))
                            ->numeric()->integer()->minValue(1)
                            ->suffix(__('minuten'))
                            ->helperText(__('Standaard :aantal.', ['aantal' => UploadAbuseMonitor::DEFAULT_WINDOW_MINUTES])),
                        Toggle::make(UploadAbuseMonitor::SETTING_LOCK_ON_SEVERE)
                            ->label(__('Account blokkeren bij servercode of een geknutselde aanroep'))
                            ->helperText(__('Willekeurig wachtwoord, sessies en API-sleutels ingetrokken, uitgelogd. Beheerders vallen hier nooit onder. Standaard aan.')),
                        Toggle::make(UploadAbuseMonitor::SETTING_LOCK_ON_THRESHOLD)
                            ->label(__('Account ook blokkeren bij het bereiken van de drempel'))
                            ->helperText(__('Ook een klant die drie keer een verkeerd bestandstype kiest wordt dan geblokkeerd. Standaard uit.')),
                    ]),

                Section::make(__('Wachtwoord-reset voor beheerders'))
                    ->description(__('Wie bij de mailbox van een beheerder kan, kan met een reset per mail het account overnemen. Staat dit uit, dan krijgt een beheerder geen resetlink meer; een collega-superadmin zet dan een nieuw wachtwoord, of dashed:set-password op de server. Elk reset-verzoek op een beheerdersaccount geeft sowieso een beveiligingsmelding.'))
                    ->schema([
                        Toggle::make('cms_admin_password_reset_enabled')
                            ->label(__('Beheerders kunnen hun wachtwoord per mail resetten')),
                    ]),

                Section::make(__('Verzoeklimieten'))
                    ->description(__('Per IP-adres per minuut, op de website. Wie erboven komt krijgt een 429 en moet even wachten. 0 zet een limiet uit. Achter Cloudflare of een load balancer hoort DASHED_TRUSTED_PROXIES gezet te zijn, anders delen alle bezoekers samen een limiet.'))
                    ->columns(['default' => 1, 'lg' => 2])
                    ->schema([
                        TextInput::make(RateLimits::setting('dashed-order-pages'))
                            ->label(__('Bestelpagina\'s en downloads op orderhash'))
                            ->helperText(__('Factuur, pakbon, proforma, restbetaling, retourstatus. Standaard 20.'))
                            ->numeric()->integer()->minValue(0),
                        TextInput::make(RateLimits::setting('dashed-cart'))
                            ->label(__('Winkelwagen'))
                            ->helperText(__('Toevoegen, bijwerken, verwijderen, herstellen. Standaard 60.'))
                            ->numeric()->integer()->minValue(0),
                        TextInput::make(RateLimits::setting('dashed-discount-code'))
                            ->label(__('Kortingscode invoeren'))
                            ->helperText(__('Standaard 10.'))
                            ->numeric()->integer()->minValue(0),
                        TextInput::make(RateLimits::setting('dashed-frontend-auth'))
                            ->label(__('Inloggen en registreren op de website'))
                            ->helperText(__('Per IP en per e-mailadres. Standaard 10.'))
                            ->numeric()->integer()->minValue(0),
                        ...collect(RateLimits::extended())
                            ->map(fn (array $limiter) => TextInput::make($limiter['setting'])
                                ->label($limiter['label'])
                                ->helperText($limiter['help'])
                                ->numeric()->integer()->minValue(0))
                            ->values()
                            ->all(),
                    ]),

                Section::make(__('Alle beveiligingsmaatregelen'))
                    ->description(__('Wat het CMS doet om de beheeromgeving en de webshop te beschermen, en waar elke maatregel ingesteld wordt. Wat er op deze installatie echt aan of uit staat zie je op de Beveiligingscheck.'))
                    ->collapsible()
                    ->schema([
                        View::make('dashed-core::settings.partials.security-measures'),
                    ]),
            ])
            ->statePath('data');
    }

    public function submit()
    {
        abort_unless(static::canAccess(), 403);

        $entries = CmsIpAllowlist::normalize(array_values((array) ($this->form->getState()['cms_allowed_ips'] ?? [])));

        $invalid = CmsIpAllowlist::invalidEntries($entries);

        if ($invalid) {
            Notification::make()
                ->title(__('De lijst bevat een ongeldig adres: :regels', ['regels' => implode(', ', $invalid)]))
                ->danger()
                ->send();

            return;
        }

        // Jezelf buitensluiten is de ene fout die dit scherm niet mag toelaten:
        // wie hem maakt kan daarna niet meer bij dit scherm om hem te herstellen.
        if ($entries && ! \Symfony\Component\HttpFoundation\IpUtils::checkIp((string) $this->ownIp(), array_column($entries, 'ip'))) {
            Notification::make()
                ->title(__('Je eigen adres staat niet in de lijst'))
                ->body(__('Je bezoekt het CMS nu vanaf :ip. Zet dat adres erbij (of een reeks waar het in past), anders sluit je jezelf buiten.', ['ip' => $this->ownIp()]))
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        CmsIpAllowlist::save($entries);

        $state = $this->form->getState();
        $siteId = CmsIpAllowlist::siteId();

        Customsetting::set(CmsIdleTimeout::SETTING, max(0, (int) ($state['cms_idle_timeout_minutes'] ?? CmsIdleTimeout::DEFAULT_MINUTES)), $siteId);
        Customsetting::set(CmsSessionLimits::SETTING_MAX_MINUTES, max(0, (int) ($state['cms_session_max_minutes'] ?? CmsSessionLimits::DEFAULT_MAX_MINUTES)), $siteId);
        Customsetting::set(SecurityAlerts::SETTING_ENABLED, (bool) ($state['security_alerts_enabled'] ?? false), $siteId);
        Customsetting::set(SecurityAlerts::SETTING_EVERY_LOGIN, (bool) ($state['security_alert_every_login'] ?? false), $siteId);
        foreach (array_keys(SecurityAlerts::types()) as $type) {
            Customsetting::set(SecurityAlerts::typeEnabledSetting($type), (bool) ($state[SecurityAlerts::typeEnabledSetting($type)] ?? true), $siteId);
            if (! SecurityAlerts::recipientsLockedByEnv()) {
                Customsetting::set(SecurityAlerts::typeEmailsSetting($type), implode("\n", array_values(array_filter(array_map('trim', (array) ($state[SecurityAlerts::typeEmailsSetting($type)] ?? []))))), $siteId);
            }
        }
        Customsetting::set(CmsPasswordReset::SETTING_ADMIN_RESET_ENABLED, (bool) ($state['cms_admin_password_reset_enabled'] ?? true), $siteId);
        Customsetting::set(UploadAbuseMonitor::SETTING_ENABLED, (bool) ($state[UploadAbuseMonitor::SETTING_ENABLED] ?? true), $siteId);
        Customsetting::set(UploadAbuseMonitor::SETTING_THRESHOLD, max(1, (int) ($state[UploadAbuseMonitor::SETTING_THRESHOLD] ?? UploadAbuseMonitor::DEFAULT_THRESHOLD)), $siteId);
        Customsetting::set(UploadAbuseMonitor::SETTING_WINDOW_MINUTES, max(1, (int) ($state[UploadAbuseMonitor::SETTING_WINDOW_MINUTES] ?? UploadAbuseMonitor::DEFAULT_WINDOW_MINUTES)), $siteId);
        Customsetting::set(UploadAbuseMonitor::SETTING_LOCK_ON_SEVERE, (bool) ($state[UploadAbuseMonitor::SETTING_LOCK_ON_SEVERE] ?? true), $siteId);
        Customsetting::set(UploadAbuseMonitor::SETTING_LOCK_ON_THRESHOLD, (bool) ($state[UploadAbuseMonitor::SETTING_LOCK_ON_THRESHOLD] ?? false), $siteId);
        if (! SecurityAlerts::recipientsLockedByEnv()) {
            Customsetting::set(SecurityAlerts::SETTING_EMAILS, implode("\n", array_values(array_filter(array_map('trim', (array) ($state['security_alert_emails'] ?? []))))), $siteId);
        }

        foreach (array_keys(RateLimits::all()) as $name) {
            Customsetting::set(RateLimits::setting($name), max(0, (int) ($state[RateLimits::setting($name)] ?? RateLimits::default($name))), $siteId);
        }

        Notification::make()
            ->title(__('De beveiligingsinstellingen zijn opgeslagen'))
            ->success()
            ->send();

        return redirect(static::getUrl());
    }

    /**
     * Per soort melding een schakelaar en eigen ontvangers. De loginmail
     * heeft daarnaast de keuze tussen alleen een nieuw IP-adres of elke login.
     *
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    protected function alertTypeFields(): array
    {
        $fields = [];

        foreach (SecurityAlerts::types() as $type => [$label, $description]) {
            $schema = [
                Toggle::make(SecurityAlerts::typeEnabledSetting($type))
                    ->label(__('Versturen'))
                    ->helperText($description),
            ];

            if ($type === SecurityAlerts::TYPE_LOGIN) {
                $schema[] = Toggle::make('security_alert_every_login')
                    ->label(__('Ook bij elke login, niet alleen bij een nieuw IP-adres'));
            }

            $schema[] = TagsInput::make(SecurityAlerts::typeEmailsSetting($type))
                ->label(__('Eigen ontvangers'))
                ->placeholder(__('Typ een adres en druk op Enter'))
                ->disabled(SecurityAlerts::recipientsLockedByEnv())
                ->dehydrated(! SecurityAlerts::recipientsLockedByEnv())
                ->helperText(__('Leeg: de algemene ontvangers.'))
                ->nestedRecursiveRules(['email']);

            $fields[] = Fieldset::make($label)->schema($schema)->columns(1);
        }

        return $fields;
    }

    /**
     * Filament bewaart repeater-rijen onder een sleutel per rij; bij het zelf
     * zetten van de staat geven we die sleutels mee.
     *
     * @param  array<int, array{name?: string, ip?: string}>  $rows
     * @return array<string, array{name: string, ip: string}>
     */
    protected function keyRows(array $rows): array
    {
        $keyed = [];

        foreach ($rows as $row) {
            $keyed[(string) Str::uuid()] = [
                'name' => (string) ($row['name'] ?? ''),
                'ip' => (string) ($row['ip'] ?? ''),
            ];
        }

        return $keyed;
    }

    protected function ownIp(): string
    {
        return (string) request()->ip();
    }
}
