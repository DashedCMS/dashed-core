<?php

namespace Dashed\DashedCore\Security\Uploads;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;

/**
 * Benoemde regel 'dashed_guest_upload' die ApplyUploadPolicy aan de tijdelijke
 * Livewire-upload hangt voor bezoekers zonder paneelrechten:
 *  - svg/html/xml/js/uitvoerbaar (naam of inhoud) altijd weigeren;
 *  - buiten de typelijst: weigeren in modus enforce, loggen in modus log.
 * De extensie komt zowel uit de naam van de bezoeker als uit de inhoud.
 */
class GuestUploadRule
{
    public const RULE = 'dashed_guest_upload';

    /** Formaten die finfo niet altijd herkent; die mogen op naam door als de inhoud onbekend is. */
    public const UNSNIFFABLE_EXTENSIONS = ['heic', 'heif', 'avif', 'stl', 'obj', 'glb'];

    public static function register(): void
    {
        Validator::extend(static::RULE, function (string $attribute, mixed $value, array $parameters, ValidatorContract $validator): bool {
            $reason = $value instanceof UploadedFile ? static::rejectionReason($value) : __('Ongeldig bestand.');

            if ($reason !== null) {
                $validator->setCustomMessages([$attribute . '.' . static::RULE => $reason]);
            }

            return $reason === null;
        }, __('Dit bestandstype is niet toegestaan.'));
    }

    /**
     * Inhoud die een browser als document met script kan tonen. Niet op "xml"
     * in het algemeen: docx/xlsx heten application/vnd.openxmlformats-....
     */
    protected static function isScriptableMime(string $mimeType): bool
    {
        return str_starts_with($mimeType, 'image/svg')
            || in_array($mimeType, ['text/html', 'application/xhtml+xml', 'text/xml', 'application/xml', 'text/javascript', 'application/javascript', 'application/x-javascript'], true);
    }

    public static function rejectionReason(UploadedFile $file): ?string
    {
        $clientExtension = strtolower((string) pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION));
        $guessedExtension = strtolower((string) $file->guessExtension());
        $mimeType = strtolower((string) $file->getMimeType());

        // 3MF is een zip-container: finfo meldt "zip". Op naam als 3mf behandelen.
        if ($clientExtension === '3mf' && $guessedExtension === 'zip') {
            $guessedExtension = '3mf';
        }

        $context = [
            'client_extension' => mb_substr($clientExtension, 0, 20),
            'guessed_extension' => $guessedExtension,
            'mime' => $mimeType,
        ];
        // Servercode ook herkennen aan de inhoud: finfo geeft text/x-php zonder extensie.
        $serverCode = UploadPolicy::isServerCodeExtension($clientExtension)
            || UploadPolicy::isServerCodeExtension($guessedExtension)
            || str_contains($mimeType, 'php');

        $blocked = UploadPolicy::blockedGuestExtensions();
        if ($serverCode || in_array($clientExtension, $blocked, true) || in_array($guessedExtension, $blocked, true) || static::isScriptableMime($mimeType)) {
            UploadAbuseMonitor::record($serverCode ? UploadAbuseMonitor::REASON_SERVER_CODE : UploadAbuseMonitor::REASON_BLOCKED_TYPE, $context);

            return __('Dit bestandstype is niet toegestaan.');
        }

        // .bin of inhoud die finfo niet herkent: nooit, in elke modus. Alleen
        // heic/heif/avif mogen op naam door, omdat finfo die niet altijd kent.
        // Een als .png vermomd onbekend bestand kwam hier vroeger doorheen.
        $unknownContent = in_array($guessedExtension, ['', 'bin'], true) || $mimeType === 'application/octet-stream';

        // ASCII-STL en OBJ zijn platte tekst: finfo meldt text/plain. Op naam toelaten.
        if (in_array($clientExtension, ['stl', 'obj'], true) && ($mimeType === 'text/plain' || $guessedExtension === 'txt')) {
            $unknownContent = true;
        }
        if ($clientExtension === 'bin' || ($unknownContent && ! in_array($clientExtension, static::UNSNIFFABLE_EXTENSIONS, true))) {
            UploadAbuseMonitor::record(UploadAbuseMonitor::REASON_BLOCKED_TYPE, $context);

            return __('Dit bestandstype is niet toegestaan.');
        }

        $allowed = UploadPolicy::guestMimes();
        $guessedForList = $guessedExtension === 'jpeg' ? 'jpg' : $guessedExtension;
        $inList = $allowed === []
            || in_array($guessedExtension, $allowed, true)
            || in_array($guessedForList, $allowed, true)
            || (in_array($clientExtension, $allowed, true) && $unknownContent);

        if ($inList) {
            return null;
        }

        Log::warning('[dashed-uploads] gastupload buiten de typelijst', [
            'mode' => UploadPolicy::mode(),
            ...$context,
            'ip' => request()->ip(),
        ]);

        UploadAbuseMonitor::record(UploadAbuseMonitor::REASON_OFF_LIST, $context);

        return UploadPolicy::enforcing() ? __('Dit bestandstype is niet toegestaan.') : null;
    }
}
