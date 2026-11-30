<?php

namespace Dashed\DashedCore\Classes\Seo;

/**
 * Zet waarden uit de instellingen om naar de vorm die schema.org en Google verwachten, alleen voor het schema:
 * de opgeslagen instelling blijft zoals de beheerder hem invulde. Geen database en geen app nodig.
 */
class SchemaValues
{
    /** Landnamen (nl, en, de) naar ISO 3166-1 alpha-2. */
    public const COUNTRIES = [
        'nederland' => 'NL', 'netherlands' => 'NL', 'the netherlands' => 'NL', 'niederlande' => 'NL', 'holland' => 'NL',
        'belgie' => 'BE', 'belgië' => 'BE', 'belgium' => 'BE', 'belgien' => 'BE',
        'duitsland' => 'DE', 'germany' => 'DE', 'deutschland' => 'DE',
        'frankrijk' => 'FR', 'france' => 'FR', 'frankreich' => 'FR',
        'luxemburg' => 'LU', 'luxembourg' => 'LU',
        'oostenrijk' => 'AT', 'austria' => 'AT', 'österreich' => 'AT', 'osterreich' => 'AT',
        'zwitserland' => 'CH', 'switzerland' => 'CH', 'schweiz' => 'CH',
        'verenigd koninkrijk' => 'GB', 'united kingdom' => 'GB', 'groot-brittannië' => 'GB', 'engeland' => 'GB',
        'spanje' => 'ES', 'spain' => 'ES', 'spanien' => 'ES',
        'italië' => 'IT', 'italie' => 'IT', 'italy' => 'IT', 'italien' => 'IT',
        'denemarken' => 'DK', 'denmark' => 'DK', 'dänemark' => 'DK',
        'zweden' => 'SE', 'sweden' => 'SE', 'schweden' => 'SE',
        'polen' => 'PL', 'poland' => 'PL',
        'verenigde staten' => 'US', 'united states' => 'US', 'usa' => 'US',
    ];

    /**
     * 'Nederland' -> 'NL'. Twee letters blijven (in hoofdletters); een onbekende naam gaat via ec-core's Countries
     * als dat pakket er is, en blijft anders zoals hij was.
     */
    public static function countryCode(?string $country): ?string
    {
        $country = rtrim(trim((string) $country), '.');

        if ($country === '') {
            return null;
        }

        if (preg_match('/^[A-Za-z]{2}$/', $country) === 1) {
            return strtoupper($country);
        }

        if (isset(self::COUNTRIES[mb_strtolower($country)])) {
            return self::COUNTRIES[mb_strtolower($country)];
        }

        if (class_exists(\Dashed\DashedEcommerceCore\Classes\Countries::class)) {
            $code = rescue(fn () => \Dashed\DashedEcommerceCore\Classes\Countries::getCountryIsoCode($country), null, false);

            if (is_string($code) && preg_match('/^[A-Za-z]{2}$/', $code) === 1) {
                return strtoupper($code);
            }
        }

        return $country;
    }

    /**
     * Een Nederlands nummer in E.164: '085 - 732 69 02' -> '+31857326902', '0031 85 ...' en '+31 (0)85 ...' idem.
     * Een nummer dat al met + begint wordt alleen opgeschoond. Een nationaal nummer van een ander land
     * (country niet NL) of iets dat er niet op lijkt blijft zoals het was.
     */
    public static function telephone(?string $phone, ?string $countryCode = 'NL'): ?string
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return null;
        }

        $clean = str_replace('(0)', '', $phone);
        $digits = preg_replace('/\D+/', '', $clean);

        if (str_starts_with(ltrim($clean), '+')) {
            return strlen($digits) >= 8 ? '+' . $digits : $phone;
        }

        if (str_starts_with($digits, '0031')) {
            $national = substr($digits, 4);

            return strlen($national) === 9 ? '+31' . $national : $phone;
        }

        $isDutch = $countryCode === null || $countryCode === '' || strtoupper($countryCode) === 'NL';

        if ($isDutch && preg_match('/^0[1-9]\d{8}$/', $digits) === 1) {
            return '+31' . substr($digits, 1);
        }

        return $phone;
    }
}
