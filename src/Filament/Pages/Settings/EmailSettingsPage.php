<?php

namespace Dashed\DashedCore\Filament\Pages\Settings;

use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Dashed\DashedCore\Classes\Sites;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\ColorPicker;
use Filament\Schemas\Contracts\HasSchemas;
use Dashed\DashedCore\Models\Customsetting;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Dashed\DashedCore\Traits\HasSettingsPermission;
use Filament\Schemas\Concerns\InteractsWithSchemas;

class EmailSettingsPage extends Page implements HasSchemas
{
    use \Dashed\DashedCore\Filament\Concerns\TranslatesPageLabels;
    use HasSettingsPermission;
    use InteractsWithSchemas;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'E-mail instellingen';

    protected string $view = 'dashed-core::settings.pages.default-settings';

    public array $data = [];

    public function mount(): void
    {
        $defaultPrimary = class_exists(\Dashed\DashedTranslations\Models\Translation::class)
            ? \Dashed\DashedTranslations\Models\Translation::get('primary-color-code', 'emails', '#A0131C')
            : '#A0131C';

        $data = [];

        foreach (Sites::getSites() as $site) {
            $id = $site['id'];
            $data["mail_show_logo_{$id}"] = (bool) Customsetting::get('mail_show_logo', $id, 1);
            $data["mail_logo_{$id}"] = Customsetting::get('mail_logo', $id);
            $data["mail_show_site_name_{$id}"] = (bool) Customsetting::get('mail_show_site_name', $id, 1);
            $data["mail_primary_color_{$id}"] = Customsetting::get('mail_primary_color', $id) ?: $defaultPrimary;
            $data["mail_text_color_{$id}"] = Customsetting::get('mail_text_color', $id, '#ffffff');
            $data["mail_background_color_{$id}"] = Customsetting::get('mail_background_color', $id, '#f3f4f6');
            $data["mail_footer_text_{$id}"] = Customsetting::get('mail_footer_text', $id);
        }

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        $tabs = [];

        foreach (Sites::getSites() as $site) {
            $id = $site['id'];

            $tabs[] = Tab::make($id)
                ->label(ucfirst($site['name']))
                ->schema([
                Toggle::make("mail_show_logo_{$id}")
                    ->label(__('Toon logo in e-mails'))
                    ->helperText(__('Zet uit als er geen afbeelding in de header getoond moet worden.'))
                    ->default(true)
                    ->live(),
                mediaHelper()->field("mail_logo_{$id}", 'Logo', false, false, true)
                    ->helperText(__('Laat leeg om het logo uit de algemene instellingen te gebruiken.'))
                    ->visible(fn (Get $get) => (bool) $get("mail_show_logo_{$id}")),
                Toggle::make("mail_show_site_name_{$id}")
                    ->label(__('Toon sitenaam als er geen logo is'))
                    ->helperText(__('Als er geen logo getoond wordt, wordt de sitenaam getoond in de header.'))
                    ->default(true)
                    ->visible(fn (Get $get) => ! (bool) $get("mail_show_logo_{$id}")),
                ColorPicker::make("mail_primary_color_{$id}")
                    ->label(__('Primaire kleur'))
                    ->helperText(__('Wordt gebruikt voor de bovenbalk en knoppen in e-mails.'))
                    ->required(),
                ColorPicker::make("mail_text_color_{$id}")
                    ->label(__('Tekstkleur op primaire kleur'))
                    ->helperText(__('Kleur van tekst die op de primaire kleur staat (bijv. in de header of op knoppen).'))
                    ->required(),
                ColorPicker::make("mail_background_color_{$id}")
                    ->label(__('Achtergrondkleur'))
                    ->helperText(__('Achtergrondkleur rond de e-mail container.'))
                    ->required(),
                TextInput::make("mail_footer_text_{$id}")
                    ->label(__('Footer tekst'))
                    ->helperText(__('Laat leeg om automatisch "© jaar sitenaam" te gebruiken.')),
                ]);
        }

        return $schema->schema([
            Tabs::make('Sites')->tabs($tabs),

            // De webhook-URL stond nergens in het beheer en was alleen te
            // vinden door in de routes te kijken. Dat leidde tot een verkeerd
            // pad met /api ervoor, en dat matcht de catch-all van de
            // front-end: die kent alleen GET, dus antwoordt Laravel met 405.
            // Dat leest als een serverprobleem terwijl het gewoon een
            // verkeerde URL is.
            Section::make(__('Statistieken van verzonden mail'))
                ->description(__('Postmark kan je laten weten of een mail is aangekomen. Zet daarvoor de webhook hieronder in Postmark, bij Servers, je server, Webhooks.'))
                ->collapsible()
                ->schema([
                    TextEntry::make('postmark_webhook_url')
                        ->label(__('Webhook-URL'))
                        ->state(fn (): string => route('dashed.webhooks.postmark'))
                        ->copyable()
                        ->helperText(__('Let op: zonder /api ervoor. Met /api geeft Postmark een 405.')),
                    TextEntry::make('postmark_webhook_events')
                        ->label(__('Welke gebeurtenissen aanvinken'))
                        ->state(new HtmlString(
                            '<strong>Delivery</strong>, <strong>Bounce</strong> en <strong>Spam Complaint</strong>.<br>'
                            . 'Zonder deze drie blijven Bezorgd en Gebounced leeg en rekenen de percentages van een '
                            . 'campagne over verzonden in plaats van over bezorgd.<br><br>'
                            . '<strong>Open en Click niet aanvinken.</strong> Openen en klikken meet deze website zelf, '
                            . 'via je eigen domein; die werken dus ook zonder Postmark. Zet je ze daar ook aan, dan '
                            . 'levert dat alleen ruis op in het maillogboek.'
                        )),
                ]),
        ])->statePath('data');
    }

    public function submit(): void
    {
        static::store($this->form->getState());

        Notification::make()
            ->title(__('E-mail instellingen opgeslagen'))
            ->success()
            ->send();

        redirect(EmailSettingsPage::getUrl());
    }

    /**
     * Schrijft de e-mailinstellingen per site weg. De sleutels in $data dragen
     * het suffix `_{siteId}`.
     */
    public static function store(array $data): void
    {
        foreach (Sites::getSites() as $site) {
            $id = $site['id'];

            Customsetting::set('mail_show_logo', ! empty($data["mail_show_logo_{$id}"]) ? 1 : 0, $id);
            Customsetting::set('mail_logo', $data["mail_logo_{$id}"] ?? '', $id);
            Customsetting::set('mail_show_site_name', ! empty($data["mail_show_site_name_{$id}"]) ? 1 : 0, $id);
            Customsetting::set('mail_primary_color', $data["mail_primary_color_{$id}"] ?? '', $id);
            Customsetting::set('mail_text_color', $data["mail_text_color_{$id}"] ?? '', $id);
            Customsetting::set('mail_background_color', $data["mail_background_color_{$id}"] ?? '', $id);
            Customsetting::set('mail_footer_text', $data["mail_footer_text_{$id}"] ?? '', $id);
        }
    }
}
