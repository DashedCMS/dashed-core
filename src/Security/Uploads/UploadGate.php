<?php

namespace Dashed\DashedCore\Security\Uploads;

use Illuminate\Support\Facades\Log;

/**
 * Livewire geeft een gesigneerde upload-URL aan elke bezoeker die
 * `_startUpload` aanroept op een component met WithFileUploads, ongeacht of
 * dat component voor die property een bestandsveld heeft. De URL is niet aan
 * het component gebonden. Deze poort (via Livewire's 'call'-hook, zie
 * UploadSecurity) laat `_startUpload`/`_finishUpload` voor bezoekers zonder
 * paneelrechten alleen toe bij een component dat AcceptsGuestUploads
 * implementeert en de property goedkeurt, of dat in
 * dashed-core.uploads.guest_components staat.
 *
 * In modus "log" wordt alleen gelogd, zodat per project zichtbaar wordt welke
 * componenten nog aangemeld moeten worden voordat "enforce" aan kan.
 */
class UploadGate
{
    public const GUARDED_METHODS = ['_startUpload', '_finishUpload'];

    public static function check(object $component, string $method, array $params): void
    {
        if (! in_array($method, static::GUARDED_METHODS, true) || ! UploadPolicy::active()) {
            return;
        }

        if (UploadPolicy::isPanelUser(auth()->user())) {
            return;
        }

        // Livewire stuurt de propertynaam altijd als string. Een array of object
        // is geknutseld; casten gaf een 500 ("Array to string conversion").
        $raw = $params[0] ?? '';

        if (! is_string($raw)) {
            Log::warning('[dashed-uploads] upload met een ongeldige propertynaam', [
                'component' => $component::class,
                'method' => $method,
                'type' => get_debug_type($raw),
                'ip' => request()->ip(),
                'user_id' => auth()->id(),
            ]);

            UploadAbuseMonitor::record(UploadAbuseMonitor::REASON_MALFORMED, [
                'component' => $component::class,
                'type' => get_debug_type($raw),
            ]);

            abort(403, __('Uploaden is hier niet toegestaan.'));
        }

        $property = $raw;

        if (static::allows($component, $property)) {
            return;
        }

        Log::warning('[dashed-uploads] gastupload naar een component dat niet is aangemeld', [
            'mode' => UploadPolicy::mode(),
            'component' => $component::class,
            'method' => $method,
            'property' => mb_substr($property, 0, 100),
            'ip' => request()->ip(),
            'user_id' => auth()->id(),
            'url' => mb_substr((string) request()->header('referer'), 0, 200),
        ]);

        UploadAbuseMonitor::record(UploadAbuseMonitor::REASON_UNREGISTERED_COMPONENT, array_filter([
            'component' => $component::class,
            'property' => mb_substr($property, 0, 100),
            // Bij een geweigerde upload komt het bestand nooit op de server; naam, grootte en type wel, zodat je
            // in de melding ziet of het een klantfoto was of iets verdachts.
            'bestanden' => $method === '_startUpload' ? static::fileSummary($params[1] ?? null) : null,
        ]));

        if (UploadPolicy::enforcing()) {
            abort(403, __('Uploaden is hier niet toegestaan.'));
        }
    }

    /**
     * "IMG_2041.jpg (3,1 MB, image/jpeg)" per bestand uit Livewire's fileInfo van `_startUpload`, hoogstens vijf.
     * Alles is door de bezoeker aangeleverd: alleen gebruikt als tekst, ingekort en zonder stuurtekens.
     */
    public static function fileSummary(mixed $fileInfo): ?string
    {
        if (! is_array($fileInfo) || $fileInfo === []) {
            return null;
        }

        $clean = fn (mixed $value, int $max): string => mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', is_scalar($value) ? (string) $value : '')), 0, $max);

        $lines = [];
        foreach (array_slice(array_values($fileInfo), 0, 5) as $file) {
            if (! is_array($file)) {
                continue;
            }

            $name = $clean($file['name'] ?? '', 80) ?: '?';
            $size = is_numeric($file['size'] ?? null) ? number_format(((float) $file['size']) / 1048576, 1, ',', '.') . ' MB' : '? MB';
            $type = $clean($file['type'] ?? '', 60) ?: '?';
            $lines[] = $name . ' (' . $size . ', ' . $type . ')';
        }

        if ($lines === []) {
            return null;
        }

        $extra = count($fileInfo) - count($lines);

        return implode('; ', $lines) . ($extra > 0 ? ' +' . $extra : '');
    }

    public static function allows(object $component, string $property): bool
    {
        // Ook zonder de interface: pakketten (forms, ecommerce-core, livechat)
        // hebben alleen de methode, zodat ze niet aan deze core-versie vastzitten.
        if ($component instanceof AcceptsGuestUploads || method_exists($component, 'acceptsGuestUpload')) {
            return (bool) $component->acceptsGuestUpload($property);
        }

        foreach (UploadPolicy::guestComponents() as $class) {
            if ($component instanceof $class) {
                return true;
            }
        }

        return false;
    }
}
