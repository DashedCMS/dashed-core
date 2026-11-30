<?php

namespace Dashed\DashedCore\Filament\Pages\Settings;

use UnitEnum;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Dashed\DashedCore\Classes\Sites;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Dashed\DashedCore\Models\Customsetting;
use Filament\Infolists\Components\TextEntry;
use Dashed\DashedCore\Traits\HasSettingsPermission;

class SEOSettingsPage extends Page
{
    use \Dashed\DashedCore\Filament\Concerns\TranslatesPageLabels;
    use HasSettingsPermission;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Meta data instellingen';

    protected static string | UnitEnum | null $navigationGroup = 'Systeem';

    protected static ?string $title = 'Meta data instellingen';

    protected string $view = 'dashed-core::settings.pages.default-settings';

    public array $data = [];

    public function mount(): void
    {
        $formData = [];
        $sites = Sites::getSites();
        foreach ($sites as $site) {
            $formData["default_meta_data_twitter_site_{$site['id']}"] = Customsetting::get('default_meta_data_twitter_site', $site['id']);
            $formData["default_meta_data_twitter_creator_{$site['id']}"] = Customsetting::get('default_meta_data_twitter_creator', $site['id']);
            $formData["default_meta_data_image_{$site['id']}"] = Customsetting::get('default_meta_data_image', $site['id']);
            $formData["meta_title_suffix_{$site['id']}"] = Customsetting::get('meta_title_suffix', $site['id'], '');
            $formData["default_meta_data_description_{$site['id']}"] = Customsetting::get('default_meta_data_description', $site['id'], '');
            $formData["llms_txt_enabled_{$site['id']}"] = (bool) Customsetting::get('llms_txt_enabled', $site['id'], false);
            $formData["llms_txt_intro_{$site['id']}"] = Customsetting::get('llms_txt_intro', $site['id'], '');
            $formData['seo_check_models'] = Customsetting::get('seo_check_models', null, false);
            //            $formData["force_trailing_slash"] = Customsetting::get('force_trailing_slash', null, false);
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
                TextEntry::make("Meta data voor {$site['name']}")
                    ->state('Dit is de standaard voor meta data.'),
                TextInput::make("meta_title_suffix_{$site['id']}")
                    ->label(__('Titel-achtervoegsel'))
                    ->maxLength(100)
                    ->helperText(__('Komt achter elke paginatitel, bijvoorbeeld " | Lovora". Leeg is geen achtervoegsel.')),
                Textarea::make("default_meta_data_description_{$site['id']}")
                    ->label(__('Standaard meta-omschrijving'))
                    ->rows(3)
                    ->maxLength(300)
                    ->helperText(__('Alleen gebruikt als een pagina geen eigen omschrijving heeft en er ook geen tekst uit de inhoud te halen is.')),
                TextInput::make("default_meta_data_twitter_site_{$site['id']}")
                    ->label(__('Twitter site'))
                    ->maxLength(255)
                    ->helperText(__('Bijv: @dashed.dev')),
                TextInput::make("default_meta_data_twitter_creator_{$site['id']}")
                    ->label(__('Twitter creator'))
                    ->maxLength(255)
                    ->helperText(__('Bijv: @dashed.dev')),
                mediaHelper()->field("default_meta_data_image_{$site['id']}", 'Meta image', false, false, true)
                    ->helperText(__('Dit is de placeholder meta afbeelding die gebruikt wordt als er geen meta afbeelding is opgegeven.')),
                Toggle::make("llms_txt_enabled_{$site['id']}")
                    ->label(__('llms.txt aanzetten'))
                    ->helperText(__('Zet een overzicht van de site voor AI-systemen op :url, met je pagina\'s en hun omschrijving. Alleen publieke pagina\'s die in Google mogen.', ['url' => Sites::url('llms.txt', $site['id'])]))
                    ->live()
                    ->columnSpanFull(),
                Textarea::make("llms_txt_intro_{$site['id']}")
                    ->label(__('Eigen intro voor llms.txt'))
                    ->rows(4)
                    ->maxLength(2000)
                    ->helperText(__('Komt bovenaan het bestand, onder de omschrijving. Leeg is geen intro.'))
                    ->visible(fn ($get) => (bool) $get("llms_txt_enabled_{$site['id']}"))
                    ->dehydratedWhenHidden()
                    ->columnSpanFull(),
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

        //        $tabGroups[] =
        //            Section::make('SEO instellingen voor alle sites')->columnSpanFull()
        //                ->schema([
        //                    Toggle::make('seo_check_models')
        //                        ->label('Check SEO modellen op score')
        //                        ->helperText('Dit kan het opslaan process vertragen, vraag dit na bij je beheerder.'),
        //                    //                    Toggle::make("force_trailing_slash")
        //                    //                        ->label('Forceer trailing slash')
        //                    //                        ->helperText('Forceer een trailing slash op alle URL\'s, dit kan invloed hebben op de SEO score van je website'),
        //                ]);

        return $schema->schema($tabGroups)
            ->statePath('data');
    }

    public function submit()
    {
        $sites = Sites::getSites();

        foreach ($sites as $site) {
            Customsetting::set('default_meta_data_twitter_site', $this->form->getState()["default_meta_data_twitter_site_{$site['id']}"], $site['id']);
            Customsetting::set('default_meta_data_twitter_creator', $this->form->getState()["default_meta_data_twitter_creator_{$site['id']}"], $site['id']);
            Customsetting::set('default_meta_data_image', $this->form->getState()["default_meta_data_image_{$site['id']}"], $site['id']);
            Customsetting::set('meta_title_suffix', $this->form->getState()["meta_title_suffix_{$site['id']}"] ?? '', $site['id']);
            Customsetting::set('default_meta_data_description', $this->form->getState()["default_meta_data_description_{$site['id']}"] ?? '', $site['id']);
            Customsetting::set('llms_txt_enabled', (bool) ($this->form->getState()["llms_txt_enabled_{$site['id']}"] ?? false), $site['id']);
            Customsetting::set('llms_txt_intro', $this->form->getState()["llms_txt_intro_{$site['id']}"] ?? '', $site['id']);
            // Het veld staat uit (zie form()); zonder ?? gooide opslaan een ErrorException.
            Customsetting::set('seo_check_models', $this->form->getState()['seo_check_models'] ?? false, $site['id']);
            //            Customsetting::set('force_trailing_slash', $this->form->getState()["force_trailing_slash"], $site['id']);
        }

        Notification::make()
            ->title(__('De SEO instellingen zijn opgeslagen'))
            ->success()
            ->send();
    }
}
