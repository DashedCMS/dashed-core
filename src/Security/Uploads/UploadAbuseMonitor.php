<?php

namespace Dashed\DashedCore\Security\Uploads;

use Throwable;
use Illuminate\Support\Facades\Log;
use Dashed\DashedCore\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Dashed\DashedCore\Classes\LockUserAction;
use Dashed\DashedCore\Classes\SecurityAlerts;
use Dashed\DashedCore\Models\Customsetting;
use Dashed\DashedCore\Mail\AdminActionAlertMail;

/**
 * Telt geweigerde uploads van bezoekers zonder paneelrechten per IP-adres en
 * per account, en slaat alarm als dat op een aanval lijkt. Aanleiding: op
 * 29-11-2026 probeerde een vers account op rechargehamster urenlang php,
 * XSS-polyglots en geknutselde upload-aanroepen. Alles werd geweigerd, maar
 * dat stond alleen in de log.
 *
 * - Servercode (php e.d.) of een geknutselde aanroep: meteen een melding, en
 *   het account wordt geblokkeerd (LockUserAction) en uitgelogd.
 * - Andere weigeringen: een melding vanaf de drempel (standaard 3 binnen 60
 *   minuten); blokkeren daarbij alleen als dat is aangezet.
 *
 * Instelbaar onder Instellingen, Beveiliging. Per IP/account hooguit een
 * melding per venster.
 */
class UploadAbuseMonitor
{
    public const REASON_SERVER_CODE = 'server_code';

    public const REASON_MALFORMED = 'malformed_request';

    public const REASON_BLOCKED_TYPE = 'blocked_type';

    public const REASON_OFF_LIST = 'off_list';

    public const REASON_UNREGISTERED_COMPONENT = 'unregistered_component';

    /** Een gewone bezoeker komt hier nooit; één keer is genoeg. */
    public const SEVERE_REASONS = [self::REASON_SERVER_CODE, self::REASON_MALFORMED];

    public const SETTING_ENABLED = 'upload_abuse_enabled';

    public const SETTING_THRESHOLD = 'upload_abuse_threshold';

    public const SETTING_WINDOW_MINUTES = 'upload_abuse_window_minutes';

    public const SETTING_LOCK_ON_SEVERE = 'upload_abuse_lock_on_severe';

    public const SETTING_LOCK_ON_THRESHOLD = 'upload_abuse_lock_on_threshold';

    public const DEFAULT_THRESHOLD = 3;

    public const DEFAULT_WINDOW_MINUTES = 60;

    /**
     * @param  array<string, scalar|null>  $context
     */
    public static function record(string $reason, array $context = []): void
    {
        try {
            static::handle($reason, $context);
        } catch (Throwable $e) {
            // De weigering zelf mag hier nooit op stuklopen.
            report($e);
        }
    }

    /**
     * @param  array<string, scalar|null>  $context
     */
    protected static function handle(string $reason, array $context): void
    {
        if (! static::enabled()) {
            return;
        }

        $user = Auth::user();

        if (UploadPolicy::isPanelUser($user)) {
            return;
        }

        $ip = (string) request()->ip();
        $userId = $user?->getAuthIdentifier();
        $window = static::windowMinutes();

        $count = static::hit('ip:' . $ip, $window);
        if ($userId !== null) {
            $count = max($count, static::hit('user:' . $userId, $window));
        }

        $severe = in_array($reason, self::SEVERE_REASONS, true);

        if (! $severe && $count < static::threshold()) {
            return;
        }

        $locked = false;
        if ($user instanceof User && ($severe ? static::lockOnSevere() : static::lockOnThreshold())) {
            $locked = static::lock($user, $reason);
        }

        Log::warning('[dashed-uploads] uploadaanval gedetecteerd', [
            'reason' => $reason,
            'count' => $count,
            'ip' => $ip,
            'user_id' => $userId,
            'locked' => $locked,
            ...$context,
        ]);

        // Hooguit een melding per IP/account per venster, behalve als er net
        // een account geblokkeerd is: dat wil je altijd weten.
        $alertKey = 'dashed-upload-abuse:alerted:' . sha1($ip . '|' . $userId);
        if (! $locked && ! Cache::add($alertKey, 1, now()->addMinutes($window))) {
            return;
        }

        static::alert($reason, $count, $ip, $user, $locked, $context);
    }

    protected static function hit(string $subject, int $windowMinutes): int
    {
        $key = 'dashed-upload-abuse:' . sha1($subject);
        Cache::add($key, 0, now()->addMinutes($windowMinutes));

        return (int) Cache::increment($key);
    }

    protected static function lock(User $user, string $reason): bool
    {
        // Al geblokkeerd in dit venster: niet bij elke volgende poging opnieuw.
        if (! Cache::add('dashed-upload-abuse:locked:' . $user->getKey(), 1, now()->addMinutes(static::windowMinutes()))) {
            return false;
        }

        // Elke stap los: een ontbrekende tokentabel of sessie mag het uitloggen
        // en de melding niet tegenhouden. LockUserAction zet het wachtwoord als eerste.
        rescue(fn () => app(LockUserAction::class)->handle($user, 'upload-abuse: ' . $reason . ' vanaf ' . request()->ip()), report: true);
        rescue(fn () => Auth::guard()->logout(), report: false);

        return true;
    }

    /**
     * @param  array<string, scalar|null>  $context
     */
    protected static function alert(string $reason, int $count, string $ip, mixed $user, bool $locked, array $context): void
    {
        $facts = [
            __('Wat') => static::reasonLabel($reason),
            __('IP-adres') => $ip,
            __('Account') => $user instanceof User ? '#' . $user->getKey() . ' ' . $user->email . ' (' . __('aangemaakt') . ' ' . optional($user->created_at)->format('d-m-Y H:i') . ')' : __('niet ingelogd'),
            __('Geweigerde uploads') => __(':aantal in de laatste :minuten minuten', ['aantal' => $count, 'minuten' => static::windowMinutes()]),
            __('Actie') => match (true) {
                $locked => __('Account geblokkeerd en uitgelogd (willekeurig wachtwoord, sessies en tokens ingetrokken)'),
                // In modus "log" laat UploadGate een upload naar een niet-aangemeld onderdeel door.
                $reason === self::REASON_UNREGISTERED_COMPONENT && ! UploadPolicy::enforcing() => __('Alleen gelogd, upload doorgelaten (modus log)'),
                default => __('Alleen geweigerd'),
            },
            __('Pagina') => mb_substr((string) request()->header('referer'), 0, 200),
            __('Tijd') => now()->format('d-m-Y H:i:s'),
        ];

        foreach ($context as $key => $value) {
            $facts[(string) $key] = mb_substr((string) $value, 0, 200);
        }

        SecurityAlerts::sendCritical(
            SecurityAlerts::TYPE_UPLOAD_ATTACK,
            fn () => AdminActionAlertMail::single(__('Uploadaanval gedetecteerd vanaf :ip', ['ip' => $ip]), $facts),
        );
    }

    public static function reasonLabel(string $reason): string
    {
        return match ($reason) {
            self::REASON_SERVER_CODE => __('Upload van servercode (php e.d.)'),
            self::REASON_MALFORMED => __('Geknutselde upload-aanroep'),
            self::REASON_BLOCKED_TYPE => __('Upload van een geblokkeerd bestandstype (svg, html, script)'),
            self::REASON_OFF_LIST => __('Upload buiten de toegestane bestandstypes'),
            self::REASON_UNREGISTERED_COMPONENT => __('Upload naar een onderdeel dat geen uploads accepteert'),
            default => $reason,
        };
    }

    public static function enabled(): bool
    {
        return static::bool(self::SETTING_ENABLED, true);
    }

    public static function threshold(): int
    {
        return max(1, (int) (static::setting(self::SETTING_THRESHOLD) ?: self::DEFAULT_THRESHOLD));
    }

    public static function windowMinutes(): int
    {
        return max(1, (int) (static::setting(self::SETTING_WINDOW_MINUTES) ?: self::DEFAULT_WINDOW_MINUTES));
    }

    public static function lockOnSevere(): bool
    {
        return static::bool(self::SETTING_LOCK_ON_SEVERE, true);
    }

    public static function lockOnThreshold(): bool
    {
        return static::bool(self::SETTING_LOCK_ON_THRESHOLD, false);
    }

    protected static function bool(string $name, bool $default): bool
    {
        $value = static::setting($name);

        return $value === null || $value === '' ? $default : filter_var($value, FILTER_VALIDATE_BOOL);
    }

    protected static function setting(string $name): mixed
    {
        return Customsetting::get($name, SecurityAlerts::siteId());
    }
}
