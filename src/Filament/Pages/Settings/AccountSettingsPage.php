<?php

namespace Dashed\DashedCore\Filament\Pages\Settings;

use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Dashed\DashedCore\Classes\Sites;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Contracts\HasSchemas;
use Dashed\DashedCore\Classes\MfaFreshness;
use Dashed\DashedCore\Models\Customsetting;
use Dashed\DashedPages\Models\Page as PageModel;
use Dashed\DashedCore\Traits\HasSettingsPermission;
use Filament\Schemas\Concerns\InteractsWithSchemas;

class AccountSettingsPage extends Page implements HasSchemas
{
    use \Dashed\DashedCore\Filament\Concerns\TranslatesPageLabels;
    use InteractsWithSchemas;
    use HasSettingsPermission;
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Account';

    protected string $view = 'dashed-core::settings.pages.default-settings';

    public array $data = [];

    public function mount(): void
    {
        $formData = [
            'mfa_reverify_hours' => MfaFreshness::hours(),
            'mfa_reverify_on_ip_change' => MfaFreshness::bindsIp(),
        ];
        $sites = Sites::getSites();
        foreach ($sites as $site) {
            $formData["account_page_id_{$site['id']}"] = Customsetting::get('account_page_id', $site['id']);
            $formData["login_page_id_{$site['id']}"] = Customsetting::get('login_page_id', $site['id']);
            $formData["forgot_password_page_id_{$site['id']}"] = Customsetting::get('forgot_password_page_id', $site['id']);
            $formData["reset_password_page_id_{$site['id']}"] = Customsetting::get('reset_password_page_id', $site['id']);
            $formData["password_protection_page_id_{$site['id']}"] = Customsetting::get('password_protection_page_id', $site['id']);
            // Standaard aan: e-mail is de terugval als een beheerder niet bij
            // zijn authenticator-app kan.
            $formData["mfa_email_enabled_{$site['id']}"] = filter_var(Customsetting::get('mfa_email_enabled', $site['id'], '1'), FILTER_VALIDATE_BOOL);
        }

        $this->form->fill($formData);
    }

    public function form(Schema $schema): Schema
    {
        $sites = Sites::getSites();
        $tabGroups = [];

        $tabs = [];
        foreach ($sites as $site) {
            $newSchema = [
                Select::make("account_page_id_{$site['id']}")
                    ->label(__('Account pagina'))
                    ->searchable()
                    ->preload()
                    ->options(PageModel::thisSite($site['id'])->pluck('name', 'id')),
                Select::make("login_page_id_{$site['id']}")
                    ->label(__('Login pagina'))
                    ->searchable()
                    ->preload()
                    ->options(PageModel::thisSite($site['id'])->pluck('name', 'id')),
                Select::make("forgot_password_page_id_{$site['id']}")
                    ->label(__('Wachtwoord vergeten pagina'))
                    ->searchable()
                    ->preload()
                    ->options(PageModel::thisSite($site['id'])->pluck('name', 'id')),
                Select::make("reset_password_page_id_{$site['id']}")
                    ->label(__('Reset wachtwoord pagina'))
                    ->searchable()
                    ->preload()
                    ->options(PageModel::thisSite($site['id'])->pluck('name', 'id')),
                Select::make("password_protection_page_id_{$site['id']}")
                    ->label(__('Wachtwoord bescherming pagina'))
                    ->searchable()
                    ->preload()
                    ->options(PageModel::thisSite($site['id'])->pluck('name', 'id')),
                Toggle::make("mfa_email_enabled_{$site['id']}")
                    ->label(__('Multi factor authenticatie ook via e-mail'))
                    ->helperText(__('Multi factor authenticatie is in het CMS altijd verplicht en de app-methode staat altijd aan. Hiermee komt e-mail als extra keuze erbij; staat het op een van de sites aan, dan geldt het voor het hele CMS. Staat standaard aan.')),
            ];

            $tabs[] = Tab::make($site['id'])
                ->label(ucfirst($site['name']))
                ->schema($newSchema)
                ->columns([
                    'default' => 1,
                    'lg' => 2,
                ]);
        }
        $tabGroups[] = Tabs::make('Sites')
            ->tabs($tabs);

        // Eén instelling voor de hele installatie, dus buiten de site-tabs.
        $tabGroups[] = Section::make(__('MFA opnieuw bevestigen'))
            ->description(__('Geldt voor alle sites. Filament controleert de code bij het inloggen. Hiermee vraagt het CMS na een aantal uur opnieuw een code van iedereen met MFA, ook midden in een sessie; een sessie die via "onthoud mij" terugkomt moet altijd eerst een code invoeren.'))
            ->schema([
                TextInput::make('mfa_reverify_hours')
                    ->label(__('Na hoeveel uur opnieuw een code vragen'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->suffix(__('uur'))
                    ->helperText(__('0 betekent alleen bij het inloggen. Standaard 24.')),
                Toggle::make('mfa_reverify_on_ip_change')
                    ->label(__('Ook opnieuw een code vragen als het IP-adres verandert'))
                    ->helperText(__('Bijvoorbeeld van kantoor-wifi naar 4G. Zet dit alleen aan als het CMS het echte adres van de bezoeker ziet (achter Cloudflare of een load balancer hoort daar DASHED_TRUSTED_PROXIES bij), anders doet het niets of vraagt het juist te vaak.')),
            ]);

        return $schema->schema($tabGroups)
            ->statePath('data');
    }

    public function submit()
    {
        Customsetting::set(MfaFreshness::SETTING, max(0, (int) ($this->form->getState()['mfa_reverify_hours'] ?? MfaFreshness::DEFAULT_HOURS)), Sites::getFirstSite()['id']);
        Customsetting::set(MfaFreshness::SETTING_BIND_IP, (bool) ($this->form->getState()['mfa_reverify_on_ip_change'] ?? false), Sites::getFirstSite()['id']);

        $sites = Sites::getSites();

        foreach ($sites as $site) {
            Customsetting::set('account_page_id', $this->form->getState()["account_page_id_{$site['id']}"], $site['id']);
            Customsetting::set('login_page_id', $this->form->getState()["login_page_id_{$site['id']}"], $site['id']);
            Customsetting::set('forgot_password_page_id', $this->form->getState()["forgot_password_page_id_{$site['id']}"], $site['id']);
            Customsetting::set('reset_password_page_id', $this->form->getState()["reset_password_page_id_{$site['id']}"], $site['id']);
            Customsetting::set('password_protection_page_id', $this->form->getState()["password_protection_page_id_{$site['id']}"], $site['id']);
            Customsetting::set('mfa_email_enabled', $this->form->getState()["mfa_email_enabled_{$site['id']}"], $site['id']);
        }

        Notification::make()
            ->title(__('De account instellingen zijn opgeslagen'))
            ->success()
            ->send();

        return redirect(AccountSettingsPage::getUrl());
    }
}
