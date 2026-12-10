<?php

namespace Dashed\DashedCore\Classes;

use Illuminate\Support\Facades\Mail;
use Dashed\DashedCore\Models\Customsetting;
use Dashed\DashedCore\Mail\NotificationMail;

/**
 * Controleert per site of de ingevulde Google Maps Places key op de nieuwe
 * Places API werkt, en mailt de beheerders één keer als dat niet zo is.
 */
class GooglePlacesKeyCheck
{
    public const SETTING_NOTIFIED = 'google_maps_places_key_notice_sent';

    /**
     * @return array<int, array{site: string, error: ?string}> de sites waarvoor gemaild is
     */
    public static function notifyOutdatedKeys(): array
    {
        $outdated = [];

        foreach (Sites::getSites() as $site) {
            $siteId = $site['id'];
            $key = (string) Customsetting::get('google_maps_places_key', $siteId);
            $placeId = (string) Customsetting::get('google_maps_places_id', $siteId);

            // Zonder key en ID draait de reviews-sync niet: niets te vervangen.
            if ($key === '' || $placeId === '') {
                continue;
            }

            $result = GooglePlaces::fromNewApi($key, $placeId);
            if ($result['ok'] || Customsetting::get(self::SETTING_NOTIFIED, $siteId) === md5($key)) {
                continue;
            }

            $outdated[] = ['site' => (string) ($site['name'] ?? $siteId), 'error' => $result['error']];
            Customsetting::set(self::SETTING_NOTIFIED, md5($key), $siteId);
        }

        if ($outdated === []) {
            return [];
        }

        $siteName = (string) Customsetting::get('site_name');
        $subject = 'Actie nodig: vernieuw de Google Maps Places key van ' . ($siteName ?: 'je website');

        $sites = implode('; ', array_map(fn (array $row) => e($row['site']) . ($row['error'] ? ' (Google meldt: ' . e($row['error']) . ')' : ''), $outdated));
        $settingsUrl = rescue(fn () => \Dashed\DashedCore\Filament\Pages\Settings\GeneralSettingsPage::getUrl(), url('/dashed'), report: false);
        $link = fn (string $url, string $label) => '<a href="' . e($url) . '">' . e($label) . '</a>';

        $content = 'De Google Maps Places key van deze website werkt niet op de nieuwe "Places API (New)" van Google. '
            . 'Google zet de oude Places API uit; zonder nieuwe key worden het cijfer en het aantal Google-reviews op de website niet meer bijgewerkt. '
            . 'Het gaat om: ' . $sites . '.</p>'
            . '<p><strong>Zo maak je een nieuwe key aan:</strong></p>'
            . '<ol>'
            . '<li>Open de ' . $link(GooglePlaces::CONSOLE_LIBRARY_URL, 'Places API (New) in Google Cloud') . ', kies bovenaan het project van deze website (of maak er een aan) en klik op Enable.</li>'
            . '<li>Google vraagt om een betaalaccount bij het project. Zonder ' . $link(GooglePlaces::CONSOLE_BILLING_URL, 'billing') . ' weigert de API elk verzoek. Het ophalen van reviews valt ruim binnen het gratis maandtegoed.</li>'
            . '<li>Ga naar ' . $link(GooglePlaces::CONSOLE_CREDENTIALS_URL, 'Credentials') . ', klik op Create credentials en kies API key.</li>'
            . '<li>Kies bij API restrictions alleen Places API (New). Laat Application restrictions op None staan (of kies "IP addresses" met het IP-adres van de server). Met "Websites" werkt de key niet.</li>'
            . '<li>Kopieer de key en plak hem in het CMS bij ' . $link($settingsUrl, 'Instellingen, Algemeen') . ' in het veld "Google Maps Places key". Sla daarna op.</li>'
            . '<li>Klik in het CMS op "Test reviews syncen" om te controleren of het werkt.</li>'
            . '</ol>'
            . '<p>Meer uitleg van Google: ' . $link(GooglePlaces::DOCS_URL, 'een API key aanmaken') . '.';

        // Geen superadmin of ingesteld adres: dan naar het algemene adres van de site.
        $recipients = SecurityAlerts::recipients() ?: array_filter([(string) Customsetting::get('site_to_email')]);

        foreach ($recipients as $email) {
            rescue(fn () => Mail::to($email)->send(new NotificationMail($content, $subject)), report: false);
        }

        return $outdated;
    }
}
