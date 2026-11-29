<?php

namespace Dashed\DashedCore\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Dashed\DashedTranslations\Models\Translation;

/**
 * Weigert e-mailadressen op domeinen die volgens RFC 2606/6761 nooit van een
 * echte gebruiker zijn (example.com, *.test, *.invalid, ...). Aanleiding: de
 * aanvaller op rechargehamster van 29-11-2026 registreerde met
 * penta...@example.com. Voor registratie en checkout; niet voor
 * paneelformulieren, daar gebruiken tests en demo's zulke adressen bewust.
 */
class NotReservedEmailDomain implements ValidationRule
{
    public const RESERVED_DOMAINS = ['example.com', 'example.net', 'example.org', 'example.edu'];

    public const RESERVED_TLDS = ['test', 'example', 'invalid', 'localhost', 'local', 'localdomain', 'internal'];

    public static function isReserved(string $email): bool
    {
        $at = strrpos($email, '@');
        if ($at === false) {
            return false;
        }

        $domain = rtrim(strtolower(trim(substr($email, $at + 1))), '.');
        if ($domain === '') {
            return false;
        }

        foreach (self::RESERVED_DOMAINS as $reserved) {
            if ($domain === $reserved || str_ends_with($domain, '.' . $reserved)) {
                return true;
            }
        }

        $tld = substr((string) strrchr('.' . $domain, '.'), 1);

        return in_array($tld, self::RESERVED_TLDS, true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && static::isReserved($value)) {
            $fail(Translation::get('reserved-email-domain', 'validation', 'Please use a real email address.'));
        }
    }
}
