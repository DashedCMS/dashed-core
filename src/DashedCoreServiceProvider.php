<?php

namespace Dashed\DashedCore;

use Livewire\Livewire;
use Filament\Tables\Table;
use Filament\Support\Assets\Js;
use Dashed\DashedCore\Models\Role;
use Dashed\DashedCore\Models\User;
use Dashed\DashedPages\Models\Page;
use Filament\View\PanelsRenderHook;
use Dashed\DashedCore\Models\Review;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use App\Providers\AppServiceProvider;
use Dashed\DashedForms\Classes\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Dashed\DashedCore\Classes\Locales;
use Dashed\DashedCore\Models\Redirect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelPackageTools\Package;
use Dashed\DashedCore\Retention\Termijn;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Dashed\DashedCore\Mail\EmailRenderer;
use Dashed\DashedCore\Models\GlobalBlock;
use Dashed\DashedCore\Models\NotFoundPage;
use Dashed\DashedCore\Policies\RolePolicy;
use Dashed\DashedCore\Policies\UserPolicy;
use Dashed\DashedCore\Retention\Retention;
use Filament\Support\Facades\FilamentView;
use Dashed\DashedCore\Commands\MigrateToV4;
use Dashed\DashedCore\Models\Customsetting;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Console\Scheduling\Schedule;
use Dashed\DashedCore\Mail\NotificationMail;
use Dashed\DashedCore\Policies\ReviewPolicy;
use Filament\Forms\Components\Builder\Block;
use Dashed\DashedCore\Classes\ScheduleSpread;
use Dashed\DashedCore\Commands\CreateSitemap;
use Dashed\DashedCore\Commands\UpdateCommand;
use Dashed\DashedCore\Mail\PasswordResetMail;
use Dashed\DashedCore\Commands\InstallCommand;
use Dashed\DashedCore\Policies\RedirectPolicy;
use Filament\Schemas\Components\Utilities\Get;
use Guava\FilamentIconPicker\Forms\IconPicker;
use Dashed\DashedCore\Commands\CreateAdminUser;
use Dashed\DashedCore\Mail\NewAdminAccountMail;
use Dashed\DashedCore\Retention\ExportsOpruimer;
use Dashed\DashedCore\Commands\CleanupOldExports;
use Dashed\DashedCore\Commands\SyncGoogleReviews;
use Dashed\DashedCore\Mail\EmailBlocks\HtmlBlock;
use Dashed\DashedCore\Mail\EmailBlocks\TextBlock;
use Dashed\DashedCore\Mail\EmailTemplateRegistry;
use Dashed\DashedCore\Policies\GlobalBlockPolicy;
use Dashed\DashedCore\Commands\CreateDefaultPages;
use Dashed\DashedCore\Mail\EmailBlocks\ImageBlock;
use Dashed\DashedCore\Mail\EmailBlocks\QuoteBlock;
use Dashed\DashedCore\Mail\EmailBlocks\StatsBlock;
use Dashed\DashedCore\Mail\EmailBlocks\TableBlock;
use Dashed\DashedCore\Mail\EmailBlocks\VideoBlock;
use Dashed\DashedCore\Policies\NotFoundPagePolicy;
use Dashed\DashedCore\Retention\MeldingenOpruimer;
use Dashed\DashedCore\Commands\MigrateDatabaseToV4;
use Dashed\DashedCore\Livewire\Frontend\Auth\Login;
use Dashed\DashedCore\Mail\EmailBlocks\ButtonBlock;
use Dashed\DashedCore\Mail\EmailBlocks\SpacerBlock;
use Dashed\DashedCore\Retention\FailedJobsOpruimer;
use Dashed\DashedCore\Commands\AuditSettingsCommand;
use Dashed\DashedCore\Commands\CreateVisitableModel;
use Dashed\DashedCore\Commands\ReplayWebhookCommand;
use Dashed\DashedCore\Mail\EmailBlocks\CalloutBlock;
use Dashed\DashedCore\Mail\EmailBlocks\ColumnsBlock;
use Dashed\DashedCore\Mail\EmailBlocks\DividerBlock;
use Dashed\DashedCore\Mail\EmailBlocks\HeadingBlock;
use Dashed\DashedCore\Retention\ActivityLogOpruimer;
use Dashed\DashedCore\Commands\CmsIpAllowlistCommand;
use Dashed\DashedCore\Filament\Widgets\DashboardGrid;
use Dashed\DashedCore\Mail\EmailBlocks\MediaTextBlock;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Dashed\DashedCore\Commands\CleanupExpiredRedirects;
use Dashed\DashedCore\Commands\GenerateFaviconsCommand;
use Dashed\DashedCore\Livewire\Frontend\Account\Account;
use Dashed\DashedCore\Commands\RebuildSearchIndexCommand;
use Dashed\DashedCore\Filament\Widgets\NotFoundPageStats;
use Dashed\DashedCore\Mail\EmailBlocks\OrderSummaryBlock;
use Dashed\DashedCore\Commands\DispatchSummaryMailsCommand;
use Dashed\DashedCore\Commands\ReplaceEditorStringsInFiles;
use Dashed\DashedCore\Livewire\Admin\EditingPresenceBanner;
use Dashed\DashedCore\Livewire\Frontend\Auth\ResetPassword;
use Dashed\DashedCore\Retention\NotFoundOccurrenceOpruimer;
use Dashed\DashedCore\Livewire\Frontend\Auth\ForgotPassword;
use Dashed\DashedCore\Livewire\Frontend\Notification\Toastr;
use Dashed\DashedCore\Classes\RichEditorPlugins\HtmlIdPlugin;
use Dashed\DashedCore\Commands\InvalidatePasswordResetTokens;
use Dashed\DashedCore\Livewire\Frontend\Search\SearchResults;
use Dashed\DashedCore\Filament\Pages\Settings\SEOSettingsPage;
use Dashed\DashedCore\Livewire\Infolists\SEO\SEOScoreInfoList;
use Dashed\DashedCore\Performance\Images\ImagePriorityTracker;
use Dashed\DashedCore\Performance\Scripts\DeferredScriptStore;
use Dashed\DashedCore\Filament\Pages\NotificationSubscriptions;
use Dashed\DashedCore\Filament\Widgets\IntegrationHealthWidget;
use Dashed\DashedCore\Filament\Widgets\NotFoundPageGlobalStats;
use Dashed\DashedCore\Filament\Pages\Settings\CacheSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\EmailSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\ImageSettingsPage;
use Dashed\DashedCore\Classes\RichEditorPlugins\MediaEmbedPlugin;
use Dashed\DashedCore\Classes\RichEditorPlugins\VideoEmbedPlugin;
use Dashed\DashedCore\Commands\CleanupOldNotFoundPageOccurrences;
use Dashed\DashedCore\Filament\Pages\Settings\ExportSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\ReviewSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\SearchSettingsPage;
use Dashed\DashedCore\Filament\Widgets\Horizon\HorizonQueueStats;
use Dashed\DashedCore\Filament\Pages\Settings\AccountSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\CleanupSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\GeneralSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\SecuritySettingsPage;
use Dashed\DashedCore\Filament\Widgets\Horizon\HorizonOverviewStats;
use Dashed\DashedCore\Filament\Widgets\Horizon\HorizonWaitTimeChart;
use Dashed\DashedCore\Filament\Widgets\Horizon\HorizonFailedJobsTable;
use Dashed\DashedCore\Filament\Widgets\Horizon\HorizonThroughputChart;
use Dashed\DashedCore\Livewire\Frontend\Protection\PasswordProtection;
use Dashed\DashedCore\Filament\Pages\Settings\NotFoundPageSettingsPage;
use Dashed\DashedCore\Filament\Pages\Settings\BusinessProfileSettingsPage;

class DashedCoreServiceProvider extends PackageServiceProvider
{
    public static string $name = 'dashed-core';

    public function registeringPackage()
    {
        // Verouderde config/flare.php-bestanden wijzen Ignition-middleware aan die
        // op productie (require-dev) niet bestaat; vertaal naar laravel-flare voordat
        // de Flare-singleton wordt gebouwd. Zie FlareMiddlewareCompat.
        \Dashed\DashedCore\Classes\FlareMiddlewareCompat::apply();

        // Bind the SettingsRegistry as a singleton in the register() phase so
        // that ANY bootingPackage() in other dashed-* providers (which run
        // alphabetically - dashed-ai before dashed-core) sees the same shared
        // instance when calling cms()->registerSetting().
        $this->app->singleton(\Dashed\DashedCore\Settings\SettingsRegistry::class);
        $this->app->scoped(\Dashed\DashedCore\SeoManager::class);
        $this->app->scoped(\Dashed\DashedCore\Classes\SiteContext::class);

        // Same pattern for the webhook event-id resolver: payment-gateway
        // providers register their extractors in bootingPackage(), so the
        // singleton must already be bound before any package boots.
        $this->app->singleton(\Dashed\DashedCore\Webhooks\WebhookEventIdResolver::class);

        // Same again for the integrations registry: every provider package
        // calls cms()->registerIntegration(...) in bootingPackage().
        $this->app->singleton(\Dashed\DashedCore\Integrations\IntegrationRegistry::class);
        $this->app->singleton(\Dashed\DashedCore\Integrations\IntegrationHealthRunner::class);

        // Content-quality registry: package SPs call cms()->registerContentQualityCheck(...)
        // and cms()->registerContentQualityModel(...) in bootingPackage().
        $this->app->singleton(\Dashed\DashedCore\ContentQuality\ContentQualityRegistry::class);

        // Retention-registry: package SPs melden hun opruimbare tabellen aan via
        // cms()->registerRetention(...) in bootingPackage().
        $this->app->singleton(\Dashed\DashedCore\Retention\RetentionRegistry::class);

        // AVG-verzoeken: elk pakket meldt zijn persoonsgegevens aan via
        // cms()->registerPersonalDataProvider(...).
        $this->app->singleton(\Dashed\DashedCore\PersonalData\PersonalDataRegistry::class);

        $this->app->singleton(\Dashed\DashedCore\Webhooks\Outgoing\WebhookEventRegistry::class);

        // Mails altijd in de inhoudstaal, ook als een Engelse beheerder op de
        // knop drukt. Zie ContentLocaleMailer. Via extend() en niet met een
        // eigen singleton: MailServiceProvider is deferred en zou bij de eerste
        // make('mail.manager') zijn eigen binding over de onze heen zetten. Een
        // extender blijft over een nieuwe binding heen staan. 'mailer' loopt
        // via mail.manager en hoeft daarom niet mee.
        $this->app->extend('mail.manager', fn ($manager, $app) => new \Dashed\DashedCore\Mail\ContentLocaleMailManager($app));
    }

    /**
     * Postmark met de tracking-headers als echte API-velden. In de registerfase:
     * een provider kan de mailer tijdens het booten al aanmaken, en dan is een
     * extend() daarna te laat.
     */
    public function packageRegistered()
    {
        // Errors to Flare on every site, also without Flare::handles() in the site's bootstrap/app.php.
        \Dashed\DashedCore\Classes\FlareReporting::register($this->app);

        // Een taal met een eigen domein heeft geen prefix in het pad. De
        // resolver is lui, dus registreren in de register-fase is veilig.
        if (method_exists(\Dashed\LaravelLocalization\LaravelLocalization::class, 'resolveLocaleDomainsUsing')) {
            \Dashed\LaravelLocalization\LaravelLocalization::resolveLocaleDomainsUsing(new \Dashed\DashedCore\Classes\SiteLocaleDomains());
        }

        // Eigen file-store voor de pagina's van de responsecache als de standaardstore geen tags kent.
        \Dashed\DashedCore\Classes\Caching\ResponseCacheStore::registerStore();

        // Filament's own 2FA code mail sets no sender and falls back to mail.from,
        // which is often unset (hello@example.com) and refused by Postmark. Every
        // code mail (CMS login, mobile API, setup actions) is resolved through the
        // container, so point the base class at ours, which uses the site sender.
        $this->app->bind(
            \Filament\Auth\MultiFactor\Email\Notifications\VerifyEmailAuthentication::class,
            \Dashed\DashedCore\Notifications\MfaEmailCodeNotification::class,
        );

        // Same for the CMS password reset mail: Filament resolves it through the
        // container with app(ResetPassword::class, ['token' => ...]).
        $this->app->bind(
            \Filament\Auth\Notifications\ResetPassword::class,
            \Dashed\DashedCore\Notifications\CmsResetPasswordNotification::class,
        );

        $this->callAfterResolving('mail.manager', function (\Illuminate\Mail\MailManager $manager): void {
            $manager->extend('postmark', function (array $config) {
                $options = isset($config['message_stream_id']) ? ['message_stream' => $config['message_stream_id']] : [];

                return (new \Symfony\Component\Mailer\Bridge\Postmark\Transport\PostmarkTransportFactory(
                    null,
                    new \Dashed\DashedCore\Mail\PostmarkTrackingClient(\Symfony\Component\HttpClient\HttpClient::create()),
                ))->create(new \Symfony\Component\Mailer\Transport\Dsn(
                    'postmark+api',
                    'default',
                    $config['token'] ?? $config['key'] ?? config('services.postmark.token') ?? config('services.postmark.key'),
                    null,
                    null,
                    $options,
                ));
            });
        });
    }

    /**
     * Storage::exists() on S3 falls back to a ListObjectsV2 for missing files, which can
     * hang on DO Spaces. The dashed disk gets a HEAD-only exists() (opt out with
     * `head_only_exists => false` on the disk); other S3 disks can opt in with `true`.
     */
    protected function registerHeadOnlyS3Driver(): void
    {
        $disk = config('filesystems.disks.dashed');

        if (is_array($disk) && ($disk['driver'] ?? null) === 's3' && ! array_key_exists('head_only_exists', $disk)) {
            config(['filesystems.disks.dashed.head_only_exists' => true]);
        }

        \Illuminate\Support\Facades\Storage::extend('s3', function ($app, array $config) {
            $adapter = $app['filesystem']->createS3Driver($config);

            if (! ($config['head_only_exists'] ?? false)) {
                return $adapter;
            }

            return new \Dashed\DashedCore\Filesystem\HeadOnlyS3Adapter($adapter->getDriver(), $adapter->getAdapter(), $adapter->getConfig(), $adapter->getClient());
        });
    }

    public function packageBooted()
    {
        $this->registerHeadOnlyS3Driver();

        // Menu per beheerder sorteren (vastgepind, dan meest gebruikt). In de
        // boot en niet in register(), zodat deze binding na die van Filament
        // komt, ongeacht de volgorde waarin de providers registreren.
        $this->app->scoped(\Filament\Navigation\NavigationManager::class, fn () => new \Dashed\DashedCore\Navigation\UsageSortedNavigationManager());

        // Vreemde Host-headers buiten de deur, vóór alles wat een URL uit het
        // verzoek afleidt. Zie de klasse zelf voor het waarom.
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        if (method_exists($kernel, 'prependMiddleware')) {
            // Eerst de host-naar-site-koppeling vooraan zetten en daarna
            // TrustedHosts: die komt dan er nog voor te staan.
            $kernel->prependMiddleware(\Dashed\DashedCore\Middleware\ResolveSiteFromHost::class);
            $kernel->prependMiddleware(\Dashed\DashedCore\Middleware\TrustedHosts::class);
        }

        // Beveiligingsheaders op elk antwoord, als laatste in de globale
        // middleware zodat de applicatie zelf voorrang houdt.
        if (method_exists($kernel, 'pushMiddleware')) {
            $kernel->pushMiddleware(\Dashed\DashedCore\Middleware\SecurityHeaders::class);
        }

        // Taal van de beheerder op Livewire-verzoeken. SetAdminLocale zet de
        // translator in de persistente paneelmiddleware, maar Livewire's eigen
        // SupportLocales roept bij elke hydratie app()->setLocale() aan met de
        // taal uit memo.locale, en Application::setLocale() zet de translator
        // mee terug op de inhoudstaal. Dat gebeurt vóór de booted-hook waarin
        // Filament tabel, filters en acties opbouwt, dus elke klik op een
        // lijst gaf Nederlandse labels. Daarom laten we memo.locale leeg bij
        // componenten die Filament bedient: SupportLocales::hydrate() slaat
        // een lege taal over, en de translator houdt wat de middleware zette.
        // De memo valt binnen de checksum, die pas na 'dehydrate' berekend
        // wordt. Buiten het paneel (front-end, ook voor een ingelogde
        // webshopklant in dezelfde users-tabel) blijft Livewire's gedrag
        // ongemoeid. Hier en niet in de paneelbouwer, want die kan vaker
        // draaien en zou de listener dan dubbel registreren.
        \Livewire\after('dehydrate', function ($component, $context): void {
            if (\Filament\Facades\Filament::isServing()) {
                $context->addMemo('locale', null);
            }
        });

        // En na elke wissel van de app-taal binnen een paneelverzoek de
        // translator terug op de taal van de beheerder, anders maakt de
        // eerste getUrl() in een tabel de rest van de pagina Nederlands. Zie
        // AdminLocale::reapplyAfterLocaleChange().
        \Dashed\DashedCore\Classes\AdminLocale::resetContentDepth();
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Foundation\Events\LocaleUpdated::class,
            fn () => \Dashed\DashedCore\Classes\AdminLocale::reapplyAfterLocaleChange(),
        );

        // Een pakket dat tijdens het opstarten al een tekst vertaalt, laat de
        // translator het JSON-taalbestand inlezen terwijl de meeste pakketten
        // hun taalmap nog moeten aanmelden; Laravel leest het daarna niet
        // opnieuw in. Alles wat later kwam bleef in die taal onvertaald. Na
        // het opstarten dus weggooien wat er al geladen was: het eerste
        // vertaalverzoek leest dan opnieuw, met alle taalmappen.
        $this->app->booted(function ($app): void {
            if ($app->resolved('translator')) {
                $app['translator']->setLoaded([]);
            }
        });

        // Vertrouwde proxy's (DASHED_TRUSTED_PROXIES) op Laravels TrustProxies.
        \Dashed\DashedCore\Classes\TrustedProxies::apply();

        // De benoemde verzoeklimieten van de front-end (throttle:dashed-...),
        // met de aantallen uit Instellingen, Beveiliging.
        \Dashed\DashedCore\Classes\RateLimits::register();

        // Wachtwoordeisen, overal waar Password::defaults() in de regels staat.
        \Illuminate\Validation\Rules\Password::defaults(function () {
            $rule = \Illuminate\Validation\Rules\Password::min(max(1, (int) config('dashed-core.passwords.min_length', 8)));

            if ($this->app->isProduction() && filter_var(config('dashed-core.passwords.uncompromised', true), FILTER_VALIDATE_BOOL)) {
                $rule->uncompromised();
            }

            return $rule;
        });

        // Horizon: dezelfde IP-lijst als het CMS, en daarbinnen de gate van het
        // project als die er is, anders het recht "Horizon bekijken". Na de
        // boot van alle providers, zodat een HorizonServiceProvider van het
        // project deze laag niet per ongeluk overschrijft.
        if (class_exists(\Laravel\Horizon\Horizon::class)) {
            $this->app->booted(fn () => \Laravel\Horizon\Horizon::auth(
                fn ($request) => \Dashed\DashedCore\Classes\HorizonAccess::allows($request)
            ));
        }

        // Register the webhook-idempotency middleware alias so payment-gateway
        // routes can opt-in via `->middleware('webhook.idempotency:mollie')`
        // etc. The real handler implementation lands in Bundle 2 Task 10.
        $router = $this->app->make(\Illuminate\Routing\Router::class);
        $router->aliasMiddleware(
            'webhook.idempotency',
            \Dashed\DashedCore\Http\Middleware\EnsureWebhookIdempotency::class,
        );

        // Gemanipuleerde Livewire-updates (exploit-scanners) afwijzen voordat ze een
        // component bereiken, en de uitzonderingen die Livewire zelf gooit bij geknoei
        // met snapshot of vergrendelde properties als 400 afhandelen in plaats van als
        // gerapporteerde 500.
        // Via de Kernel en niet via de router: zodra een ander pakket de Kernel-groep
        // aanpast, wordt die opnieuw naar de router gesynct en verdwijnt een router-push.
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
            ->appendMiddlewareToGroup('web', \Dashed\DashedCore\Middleware\RejectTamperedLivewireUpdates::class);

        $exceptionHandler = $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        if (method_exists($exceptionHandler, 'map')) {
            foreach ([
                \Livewire\Mechanisms\HandleComponents\CorruptComponentPayloadException::class,
                \Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class,
            ] as $tamperException) {
                $exceptionHandler->map(
                    $tamperException,
                    fn (\Throwable $e) => new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException($e->getMessage(), $e),
                );
            }
        }

        // Elke foutpagina (404, 403, 419, 429, 500, 503) in de stijl van de site in
        // plaats van Laravels standaardpagina. Als renderable, zodat een project dat
        // in bootstrap/app.php zelf iets registreert vóór ons aan de beurt is
        // (die callbacks hangen via afterResolving aan de handler en zijn dus al
        // toegevoegd zodra wij hem hier uit de container halen). De renderer geeft
        // null terug voor JSON, debug-modus en alles wat Laravel zelf afhandelt.
        if (method_exists($exceptionHandler, 'renderable')) {
            $exceptionHandler->renderable(
                fn (\Throwable $e, $request) => app(\Dashed\DashedCore\Classes\ErrorPages\ErrorPageRenderer::class)->render($e, $request),
            );
        }

        // Content Studio: schrijf gegenereerde AI-beelden terug in de
        // pagina-blokken zodra dashed-files de generatie heeft afgerond.
        \Illuminate\Support\Facades\Event::listen(
            \Dashed\DashedFiles\Events\AiImageOperationCompleted::class,
            \Dashed\DashedCore\Listeners\ApplyContentStudioImage::class,
        );

        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Mail\Events\MessageSent::class,
            \Dashed\DashedCore\Listeners\LogSentEmail::class,
        );

        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Mail\Events\MessageSending::class,
            \Dashed\DashedCore\Listeners\EnablePostmarkTracking::class,
        );

        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Mail\Events\MessageSending::class,
            \Dashed\DashedCore\Listeners\TrackMailLocally::class,
        );


        // Uitloggen uit het CMS in het inloglogboek. Alleen via de uitlogroute
        // van het paneel: de front-end deelt de guard maar hoort hier niet.
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Logout::class,
            function (\Illuminate\Auth\Events\Logout $event): void {
                if (! request()->routeIs('filament.*.auth.logout')) {
                    return;
                }

                $user = $event->user instanceof \Dashed\DashedCore\Models\User ? $event->user : null;

                \Dashed\DashedCore\Models\LoginAttempt::record(\Dashed\DashedCore\Models\LoginAttempt::RESULT_LOGOUT, $user?->email, $user);
            },
        );

        // De labelmemo van LinkHelper is statisch en overleeft de herstart
        // tussen verzoeken niet, maar wel tussen tests en queue-jobs binnen
        // hetzelfde proces; leeg hem daarom aan het eind van elk verzoek en
        // elke wachtrijtaak.
        $this->app->terminating(fn () => \Dashed\DashedCore\Classes\LinkHelper::flushLabelMemo());
        // Ook ervoor: after vuurt niet na een mislukte taak.
        \Illuminate\Support\Facades\Queue::before(fn () => \Dashed\DashedCore\Classes\LinkHelper::flushLabelMemo());
        \Illuminate\Support\Facades\Queue::after(fn () => \Dashed\DashedCore\Classes\LinkHelper::flushLabelMemo());
    }

    public function bootingPackage()
    {
        // Gewicht in de zoekpopup van het menu (NavigationSearch): hoger staat
        // bovenaan. Elk pakket meldt zijn eigen hoofdpagina's aan.
        cms()->builder('navigationSearchPriority', [
            \Dashed\DashedCore\Filament\Pages\Dashboard\Dashboard::class => 100,
            \Dashed\DashedCore\Filament\Resources\UserResource::class => 50,
        ]);

        // Wat er in /robots.txt buiten de zoekmachines blijft. Elk pakket meldt
        // zijn eigen paden aan; zie RobotsTxtBuilder.
        $cmsPath = '/' . trim((string) config('dashed-core.dashed_cms.path', 'dashed'), '/');
        cms()->builder(\Dashed\DashedCore\Classes\RobotsTxtBuilder::BUILDER, [
            $cmsPath,
            $cmsPath . '/',
            '/horizon',
            '/cms-preview/',
            // Niet de hele /livewire/: daar staat ook livewire.min.js, dat Google nodig heeft om een pagina te renderen.
            '/livewire/update',
            '/livewire/upload-file',
            '/livewire/preview-file/',
            '/storage/dashed/invoices/',
            '/storage/dashed/packing-slips/',
            '/storage/livewire-tmp/',
            // Korte campagnelinks: doorverwijzingen, geen pagina's.
            '/' . \Dashed\DashedCore\Classes\ShortLinks\ShortLinks::PREFIX . '/',
        ]);

        // Tijdelijke uploads prive en de wachter op de uploadroute, voor elk
        // project. Zie UploadSecurity.
        \Dashed\DashedCore\Classes\UploadSecurity::apply();

        // Sessie hoogstens een week, API-tokens standaard een jaar. Zie SessionSecurity.
        \Dashed\DashedCore\Classes\SessionSecurity::apply();

        // IP en user-agent op elke activity-regel, en bewaking van de
        // beheeracties die de verdediging van het CMS bepalen. Zie
        // ActivityLogForensics en AdminActionMonitor.
        \Dashed\DashedCore\Classes\ActivityLogForensics::register();
        \Dashed\DashedCore\Classes\AdminActionMonitor::register();

        // Filament-tafels: filters worden meteen toegepast bij het wijzigen,
        // geen losse "Toepassen"-knop meer. Geldt CMS-breed voor alle
        // resources tenzij een resource zelf deferFilters(true) zet.
        // Filters, sortering en groepering in de sessie onthouden (kolommen
        // en per pagina doet Filament standaard al), en via
        // RememberTablePreferences per gebruiker in de database, zodat een
        // tabel er na verversen of een nieuwe login net zo uitziet.
        Table::configureUsing(function (Table $table): void {
            $table->deferFilters(false)
                ->persistFiltersInSession()
                ->persistSortInSession()
                ->persistGroupInSession();
        });

        // Maak het laatst-gecaptured e-mailadres uit de sessie beschikbaar
        // als $capturedEmail in elke view, zodat blades 'm direct kunnen
        // gebruiken (voorvullen, personalisatie). Composer i.p.v. share
        // omdat de sessie pas in de request-cyclus geladen wordt.
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $view->with('capturedEmail', \Dashed\DashedCore\Classes\EmailCapture::current());
        });

        FilamentAsset::register([
            Js::make(
                'nestable-sorting',
                __DIR__.'/../resources/js/nestable-sorting.js'
            ),
            Js::make(
                'dashboard-grid-sorting',
                __DIR__.'/../resources/js/dashboard-grid-sorting.js'
            ),
        ], 'dashed-core');

        // Concurrent-edit presence banner: on every Filament EditRecord
        // page, inject a Livewire component that heartbeats into the
        // cache and shows who else is editing the same record.
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            function (array $scopes = []): string {
                $pageClass = $scopes[0] ?? null;
                if (! is_string($pageClass) || ! is_a($pageClass, EditRecord::class, true)) {
                    return '';
                }

                $page = \Livewire\Livewire::current();
                $record = is_object($page) && method_exists($page, 'getRecord') ? $page->getRecord() : null;
                if (! $record || ! method_exists($record, 'getKey') || ! $record->getKey()) {
                    return '';
                }

                return view('dashed-core::livewire.admin.editing-presence-banner-host', [
                    'resourceKey' => $record::class,
                    'recordKey' => (string) $record->getKey(),
                ])->render();
            },
        );

        // "Wordt gebruikt op N plekken" op de bewerkpagina van een pagina,
        // product, categorie of formulier (zie UsageFinder).
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            function (array $scopes = []): string {
                $pageClass = $scopes[0] ?? null;
                if (! is_string($pageClass) || ! is_a($pageClass, EditRecord::class, true)) {
                    return '';
                }

                $page = \Livewire\Livewire::current();
                $record = is_object($page) && method_exists($page, 'getRecord') ? $page->getRecord() : null;
                if (! $record instanceof \Illuminate\Database\Eloquent\Model || ! $record->getKey() || ! \Dashed\DashedCore\Classes\Usage\UsageFinder::supports($record)) {
                    return '';
                }

                return \Illuminate\Support\Facades\Blade::render('<livewire:dashed.dashed-core.livewire.admin.usage-notice :model-class="$modelClass" :record-key="$recordKey" :key="$key" />', [
                    'modelClass' => $record::class,
                    'recordKey' => (string) $record->getKey(),
                    'key' => 'usage-notice-'.sha1($record::class.':'.$record->getKey()),
                ]);
            },
        );

        // Livegang-checklist op het dashboard, tot de livegang is afgerond.
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            function (array $scopes = []): string {
                $pageClass = $scopes[0] ?? null;
                if (! is_string($pageClass) || ! is_a($pageClass, \Filament\Pages\Dashboard::class, true)
                    || ! \Dashed\DashedCore\Filament\Pages\LaunchChecklistPage::canAccess()
                    || \Dashed\DashedCore\Classes\Launch\LaunchChecklist::launchedAt()) {
                    return '';
                }

                return rescue(fn () => view('dashed-core::filament.launch-banner', [
                    'progress' => \Dashed\DashedCore\Classes\Launch\LaunchChecklist::progress(),
                    'url' => \Dashed\DashedCore\Filament\Pages\LaunchChecklistPage::getUrl(),
                ])->render(), '', report: false);
            },
        );

        // "78% compleet" bovenaan de bewerkpagina van een record waarvoor een
        // pakket regels heeft aangemeld (zie Completeness).
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            function (array $scopes = []): string {
                $pageClass = $scopes[0] ?? null;
                if (! is_string($pageClass) || ! is_a($pageClass, EditRecord::class, true)) {
                    return '';
                }

                $page = \Livewire\Livewire::current();
                $record = is_object($page) && method_exists($page, 'getRecord') ? $page->getRecord() : null;
                if (! $record instanceof \Illuminate\Database\Eloquent\Model || ! $record->getKey() || ! \Dashed\DashedCore\Classes\Completeness\Completeness::supports($record)) {
                    return '';
                }

                return view('dashed-core::filament.completeness-bar', [
                    'result' => \Dashed\DashedCore\Classes\Completeness\Completeness::check($record),
                ])->render();
            },
        );

        // "Herinner mij" in de kop van elke bewerk- en weergavepagina van een
        // record (zie ReminderButton en Reminder).
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
            function (array $scopes = []): string {
                $pageClass = $scopes[0] ?? null;
                if (! is_string($pageClass) || ! (is_a($pageClass, EditRecord::class, true) || is_a($pageClass, \Filament\Resources\Pages\ViewRecord::class, true))) {
                    return '';
                }

                $page = \Livewire\Livewire::current();
                $record = is_object($page) && method_exists($page, 'getRecord') ? $page->getRecord() : null;
                if (! $record instanceof \Illuminate\Database\Eloquent\Model || ! $record->getKey()) {
                    return '';
                }

                $resource = $page::getResource();
                $title = rescue(fn () => (string) $resource::getRecordTitle($record), '', report: false);
                $label = trim($resource::getModelLabel().': '.($title !== '' ? $title : '#'.$record->getKey()));

                return \Illuminate\Support\Facades\Blade::render('<livewire:dashed.dashed-core.livewire.admin.reminder-button :model-class="$modelClass" :record-key="$recordKey" :label="$label" :url="$url" :key="$key" />', [
                    'modelClass' => $record::class,
                    'recordKey' => (string) $record->getKey(),
                    'label' => \Illuminate\Support\Str::limit(ucfirst($label), 240),
                    // Niet request()->url(): bij een Livewire-update is dat /livewire/update.
                    'url' => rescue(fn () => $pageClass::getUrl(['record' => $record]), request()->url(), report: false),
                    'key' => 'reminder-button-'.sha1($record::class.':'.$record->getKey()),
                ]);
            },
        );

        // Verwijderen van iets dat nog gebruikt wordt: de lijst in de
        // bevestiging, en de keuze om de oude URL door te sturen.
        \Dashed\DashedCore\Classes\Usage\UsageDeleteGuard::configure();

        \Dashed\DashedCore\Notifications\NotificationChannels::register('mail', 'E-mail');
        \Dashed\DashedCore\Notifications\NotificationChannels::register('telegram', 'Telegram');

        cms()->registerNavigationGroup('Content', 30);
        cms()->registerNavigationGroup('Communicatie', 35);
        cms()->registerNavigationGroup('Gebruikers', 80);
        // Sitescans, content-kwaliteit, redirects en 404-hits horen bij elkaar en
        // stonden verspreid in Systeem.
        cms()->registerNavigationGroup('SEO & site', 85);
        // Beheer onderaan. Routes en Overige zijn hierin opgegaan;
        // Performance stond geregistreerd zonder dat een scherm die groep gebruikt.
        cms()->registerNavigationGroup('Systeem', 95);
        // Groep uit de stub van make:visitable-model (filament-resource.stub);
        // zonder registratie valt zo'n resource buiten de vaste volgorde.
        cms()->registerNavigationGroup('Custom modules', 100);

        // C4 first-pass: explicit Customsetting registrations. Promotes well-known
        // keys from auto-registered ("needs review") to explicit so the audit command
        // and the Bundle 3 integrations-dashboard can attribute them correctly.
        cms()->registerSetting(
            key: 'site_logo',
            type: 'string',
            default: null,
            package: 'dashed-core',
            label: 'Site logo',
            description: 'Pad naar het globale site-logo bestand (per-site).',
        );
        cms()->registerSetting(
            key: 'defer_third_party_scripts',
            type: 'bool',
            default: true,
            package: 'dashed-core',
            label: 'Third-party scripts uitstellen',
        );
        cms()->registerSetting(
            key: 'google_recaptcha_site_key',
            type: 'string',
            default: null,
            package: 'dashed-core',
            label: 'Google reCAPTCHA site key',
        );

        if (file_exists(__DIR__.'/../routes/api.php')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        $this->app->singleton(EmailTemplateRegistry::class);
        $this->app->singleton(EmailRenderer::class);
        $this->app->singleton(\Dashed\DashedCore\Notifications\Channels\TelegramChannel::class);
        $this->app->singleton(\Dashed\DashedCore\Notifications\AdminNotifier::class);
        $this->app->singleton(\Dashed\DashedCore\Services\DocsRegistry::class);

        $this->app->scoped(ImagePriorityTracker::class, function () {
            return new ImagePriorityTracker(
                firstEagerCount: (int) config('dashed-core.performance.lazy_images_first_eager_count', 3),
            );
        });
        $this->app->scoped(
            DeferredScriptStore::class
        );

        cms()
            ->emailBlock('heading', HeadingBlock::class)
            ->emailBlock('text', TextBlock::class)
            ->emailBlock('button', ButtonBlock::class)
            ->emailBlock('image', ImageBlock::class)
            ->emailBlock('divider', DividerBlock::class)
            ->emailBlock('stats', StatsBlock::class)
            ->emailBlock('table', TableBlock::class)
            ->emailBlock('order-summary', OrderSummaryBlock::class)
            ->emailBlock('spacer', SpacerBlock::class)
            ->emailBlock('columns', ColumnsBlock::class)
            ->emailBlock('media-text', MediaTextBlock::class)
            ->emailBlock('callout', CalloutBlock::class)
            ->emailBlock('video', VideoBlock::class)
            ->emailBlock('quote', QuoteBlock::class)
            ->emailBlock('html', HtmlBlock::class);

        // Builder-key voor packages die een sectie willen bijdragen aan de
        // admin samenvatting-mails. Initieel leeg zodat de key gevonden kan
        // worden door dump-tools en de Filament-pagina niet faalt.
        // Pagina's die nooit in de index horen (zoeken, login, account); ec-core vult
        // winkelwagen en afrekenen aan. Gelezen door RobotsDecision.
        cms()->builder('noindexPageSettings', ['search_page_id', 'login_page_id', 'account_page_id', 'forgot_password_page_id', 'reset_password_page_id', 'password_protection_page_id', 'not_found_page_id']);

        cms()->builder('summaryContributors', []);

        cms()->builder('summaryContributors', [
            \Dashed\DashedCore\Services\Summary\AiBriefingSummaryContributor::class,
        ]);

        // Registreer de bestaande dashed-core dashboard-widgets in de widget-registry.
        // Andere packages voegen hun eigen widgets toe via cms()->builder('dashboardWidgets', [...]).
        cms()->builder('dashboardWidgets', [
            // Aurora: bovenaan in de standaardindeling (negatieve sort), boven de
            // bestaande widgets. Een opgeslagen indeling zet ze onderaan.
            'aurora-workday' => [
                'widget' => \Dashed\DashedCore\Filament\Widgets\Aurora\WorkdayBannerWidget::class,
                'label' => 'Werkdag in één oogopslag',
                'width' => 'full',
                'sort' => -50,
            ],
            'aurora-priorities' => [
                'widget' => \Dashed\DashedCore\Filament\Widgets\Aurora\PriorityQueueWidget::class,
                'label' => 'Heeft aandacht nodig',
                'width' => 1,
                'sort' => -25,
            ],
            'welcome' => [
                'widget' => \Dashed\DashedCore\Filament\Widgets\WelcomeWidget::class,
                'label' => 'Welkom',
                'width' => 'full',
                'sort' => 0,
            ],
            'integration-health' => [
                'widget' => \Dashed\DashedCore\Filament\Widgets\IntegrationHealthWidget::class,
                'label' => 'Koppelingen-status',
                'width' => 2,
                'sort' => 20,
            ],
            'satisfaction-chart' => [
                'widget' => \Dashed\DashedCore\Filament\Widgets\SatisfactionChartWidget::class,
                'label' => 'Klanttevredenheid',
                'width' => 'full',
                'sort' => 60,
            ],
            'satisfaction-low' => [
                'widget' => \Dashed\DashedCore\Filament\Widgets\LowSatisfactionWidget::class,
                'label' => 'Lage tevredenheidsscores',
                'width' => 'full',
                'sort' => 61,
            ],
            'horizon-overview' => [
                'widget' => \Dashed\DashedCore\Filament\Widgets\Horizon\HorizonOverviewStats::class,
                'label' => 'Wachtrij (Horizon)',
                'width' => 2,
                'sort' => 30,
            ],
        ]);

        // Scheduler voor de samenvatting-mails. next_send_at valt op een heel
        // uur, dus vaker kijken levert niets op. Via callAfterResolving, want
        // een webverzoek heeft de planning niet nodig.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(DispatchSummaryMailsCommand::class)
                ->hourly()
                ->when(fn () => DispatchSummaryMailsCommand::hasWork())
                ->withoutOverlapping();
        });

        cms()
            ->registerMailable(NotificationMail::class)
            ->registerMailable(PasswordResetMail::class)
            ->registerMailable(NewAdminAccountMail::class);

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\EmailTemplateResource::class,
            title: 'E-mail templates',
            intro: 'Beheer de e-mails die je website automatisch verstuurt, zoals bestelbevestigingen en account e-mails. Je stelt elke mail samen uit losse blokken zodat je zonder technische kennis de inhoud en opmaak kunt aanpassen.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Een bestaande template openen en de inhoud aanpassen.
- Nieuwe templates aanmaken voor specifieke momenten.
- Per template het onderwerp en de afzender instellen.
- Zien welke templates actief zijn en welke niet.
MARKDOWN,
                ],
                [
                    'heading' => 'Werken met blokken',
                    'body' => <<<MARKDOWN
Elke e-mail bouw je op uit blokken die je in de gewenste volgorde onder elkaar zet:

- **Heading** voor een duidelijke titel bovenaan of tussen stukken tekst.
- **Tekst** voor een alinea met uitleg of een persoonlijke boodschap.
- **Knop** om de ontvanger naar een specifieke pagina te sturen.
- **Afbeelding** voor een banner, productfoto of logo.
- **Divider** om visueel een scheiding aan te brengen tussen secties.
- **Order summary** om automatisch het besteloverzicht van de klant te tonen.

Je kunt blokken slepen om de volgorde te veranderen en ze tussentijds verwijderen of dupliceren.
MARKDOWN,
                ],
            ],
            tips: [
                'Houd teksten kort en vriendelijk, lange mails worden vaak niet helemaal gelezen.',
                'Test een nieuwe template altijd eerst door hem naar jezelf te sturen.',
            ],
        );

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\ExportResource::class,
            title: 'Exports',
            intro: 'Hier vind je alle exports terug die je eerder hebt gegenereerd vanuit het CMS, zoals exports van bestellingen, producten of facturen. Je kunt de bestanden opnieuw downloaden zonder dat je ze helemaal opnieuw hoeft aan te maken.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Eerder gegenereerde exports terugvinden en opnieuw downloaden.
- Zien wanneer een export is aangemaakt en door wie.
- Controleren wat voor type export het betreft, bijvoorbeeld orders of producten.
- Oude exports verwijderen die je niet meer nodig hebt.
MARKDOWN,
                ],
                [
                    'heading' => 'Hoe maak ik een export aan?',
                    'body' => 'Nieuwe exports maak je niet op deze pagina zelf. Je start ze via de export knoppen op de overzichten waar je de gegevens vandaan wilt halen, zoals de pagina met bestellingen, producten of facturen. Nadat de export klaar is komt hij automatisch in dit overzicht terecht.',
                ],
                [
                    'heading' => 'Bewaartermijn',
                    'body' => 'Exports worden niet oneindig bewaard. Na de bewaartermijn die je in de Exports instellingen hebt opgegeven worden de bestanden automatisch opgeruimd. Heb je een export langer nodig? Download hem dan op tijd naar je eigen computer.',
                ],
            ],
            tips: [
                'Download belangrijke exports meteen na het aanmaken zodat je ze lokaal hebt.',
                'Verwijder oude exports die je niet meer gebruikt om het overzicht rustig te houden.',
            ],
        );

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\GlobalBlockResource::class,
            title: 'Globale blokken',
            intro: 'Met globale blokken maak je content die je op meerdere pagina\'s van de website wilt gebruiken. Wijzig je een globaal blok, dan wordt die wijziging automatisch doorgevoerd op elke pagina waar het blok staat.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Nieuwe globale blokken aanmaken voor content die je op meer dan een plek wilt tonen.
- Bestaande blokken openen en hun inhoud aanpassen.
- Zien welke blokken je al hebt en ze een duidelijke naam geven.
- Blokken verwijderen als je ze niet meer nodig hebt.
MARKDOWN,
                ],
                [
                    'heading' => 'Wanneer gebruik je een globaal blok?',
                    'body' => <<<MARKDOWN
Globale blokken zijn ideaal voor content die overal hetzelfde moet zijn en die je op een centrale plek wilt kunnen bijwerken. Denk aan:

- Een footer sectie met openingstijden of contactgegevens.
- Een banner met een actie die op meerdere pagina\'s terug moet komen.
- Een vaste call to action onder meerdere landingspagina\'s.
- Een sectie met kenmerken of USP\'s van je website.
MARKDOWN,
                ],
            ],
            tips: [
                'Geef elk globaal blok een herkenbare naam zodat je het later snel terugvindt.',
                'Controleer voor het wijzigen op welke pagina\'s het blok gebruikt wordt, zodat je weet waar de wijziging zichtbaar wordt.',
            ],
        );

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\NotFoundPageResource::class,
            title: '404 hits',
            intro: 'Dit overzicht toont welke niet bestaande URLs bezoekers op je website proberen te openen. Zo zie je snel welke links kapot zijn of verkeerd gedeeld worden en kun je er direct een redirect van maken.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Zien welke URLs bezoekers tevergeefs opvragen.
- Aflezen hoe vaak een bepaalde URL is geprobeerd.
- Direct een redirect aanmaken vanuit de 404 hit.
- 404 hits verwijderen die je hebt opgelost of die niet meer relevant zijn.
MARKDOWN,
                ],
                [
                    'heading' => 'Een redirect aanmaken',
                    'body' => 'Naast elke 404 hit zit een knop "Maak redirect" waarmee je de niet bestaande URL in een paar klikken omzet naar een werkende bestemming. Je kiest zelf of het een permanente of tijdelijke redirect wordt en op welke pagina de bezoeker moet uitkomen.',
                ],
            ],
            tips: [
                'Kijk wekelijks in dit overzicht om nieuwe kapotte links snel te vangen.',
                'Gebruik 301 voor URLs die definitief verhuisd zijn en 302 voor tijdelijke oplossingen.',
                'Let op URLs die heel vaak voorkomen, die hebben de meeste impact op bezoekers.',
            ],
        );

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\RedirectResource::class,
            title: 'Redirects',
            intro: 'Met redirects stuur je bezoekers van een oude URL door naar een nieuwe URL. Zo verlies je geen bezoekers als een pagina verhuist en blijven links in nieuwsbrieven of zoekresultaten werken.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Een nieuwe redirect aanmaken tussen een oude en een nieuwe URL.
- Kiezen of de redirect permanent (301) of tijdelijk (302) is.
- Een vervaldatum instellen zodat een redirect automatisch stopt.
- Bestaande redirects aanpassen of verwijderen.
MARKDOWN,
                ],
                [
                    'heading' => 'Permanent of tijdelijk?',
                    'body' => <<<MARKDOWN
Het verschil tussen de twee types bepaalt hoe zoekmachines met de verhuizing omgaan:

- **301 Permanent**: gebruik je als een pagina definitief verhuisd is. Zoekmachines geven de waarde van de oude URL door aan de nieuwe.
- **302 Tijdelijk**: gebruik je voor een doorverwijzing die later terug kan komen, bijvoorbeeld tijdens een actieperiode of onderhoud.
MARKDOWN,
                ],
            ],
            tips: [
                'Gebruik 301 als je zeker weet dat de oude URL nooit meer terugkomt.',
                'Zet een einddatum op tijdelijke acties zodat je later geen opruimwerk hebt.',
                'Maak redirects het liefst direct vanuit het 404 hits overzicht, dat scheelt overtypen.',
            ],
        );

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\Reviews\ReviewResource::class,
            title: 'Reviews',
            intro: 'Hier beheer je alle beoordelingen die klanten op de website achterlaten. Bekijk nieuwe reviews, zet ze online wanneer ze akkoord zijn en houd de reputatie van je website netjes op orde.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Nieuwe reviews bekijken die binnengekomen zijn.
- Reviews publiceren zodat bezoekers ze op de website kunnen lezen.
- De tekst van een review bewerken, bijvoorbeeld om een typfout te verbeteren.
- Ongewenste of ongepaste reviews verwijderen.
MARKDOWN,
                ],
                [
                    'heading' => 'Publiceren of niet?',
                    'body' => 'Nieuwe reviews staan eerst klaar ter controle voordat ze op de website zichtbaar worden. Zo voorkom je dat spam of ongepaste inhoud zomaar online komt te staan. Pas wanneer je een review publiceert wordt hij voor bezoekers zichtbaar.',
                ],
            ],
            tips: [
                'Controleer minstens wekelijks op nieuwe reviews zodat ze niet blijven liggen.',
                'Verbeter alleen evidente typfouten, laat de mening van de klant verder staan.',
            ],
        );

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\RoleResource::class,
            title: 'Rollen',
            intro: 'Met rollen bepaal je wat gebruikers van het CMS mogen zien en doen. Elke rol heeft zijn eigen set permissies die je heel gericht kunt instellen, zodat iedereen alleen toegang krijgt tot wat voor hem of haar nodig is.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Een nieuwe rol aanmaken voor bijvoorbeeld een beheerder, redacteur of magazijnmedewerker.
- Per rol precies aangeven welke onderdelen zichtbaar zijn en wat er mag.
- Bestaande rollen aanpassen als de taakverdeling in het team verandert.
- Rollen verwijderen die je niet meer gebruikt.
MARKDOWN,
                ],
                [
                    'heading' => 'Permissies instellen',
                    'body' => 'Permissies zijn gegroepeerd per onderdeel van het CMS, bijvoorbeeld bestellingen, producten of pagina\'s. Per groep kies je welke acties zijn toegestaan, zoals bekijken, aanmaken, bewerken of verwijderen. Met de knoppen "Alles aanzetten" en "Alles uitzetten" kun je razendsnel een hele groep tegelijk in- of uitschakelen.',
                ],
            ],
            tips: [
                'Geef elke rol een duidelijke naam die aansluit bij de functie, bijvoorbeeld "Redacteur".',
                'Begin met "Alles uitzetten" en vink alleen aan wat echt nodig is, dat is veiliger.',
                'Test een nieuwe rol door tijdelijk met een testaccount in te loggen.',
            ],
        );

        cms()->registerResourceDocs(
            resource: \Dashed\DashedCore\Filament\Resources\UserResource::class,
            title: 'Gebruikers',
            intro: 'Hier beheer je alle accounts in het CMS, zowel de collega\'s die met het beheer werken als de klanten van de website. Je maakt nieuwe gebruikers aan, koppelt de juiste rol en beheert hun contact- en adresgegevens.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
- Een nieuwe gebruiker aanmaken en direct een rol toekennen.
- Contactgegevens bekijken en aanpassen.
- Bedrijfs- en bezorggegevens beheren voor klanten die dat nodig hebben.
- Gebruikers verwijderen die geen toegang meer moeten hebben.
MARKDOWN,
                ],
                [
                    'heading' => 'Inloggen als een andere gebruiker',
                    'body' => 'Met de impersonate actie log je tijdelijk in als een andere gebruiker om te zien wat hij of zij ziet. Heel handig om te testen of een rol de juiste rechten heeft of om een klant te helpen die vastloopt. Je keert daarna weer terug naar je eigen account zonder dat je opnieuw hoeft in te loggen.',
                ],
            ],
            tips: [
                'Gebruik impersonate alleen voor testen of ondersteuning, niet om acties namens de klant uit te voeren.',
                'Geef nieuwe collega\'s eerst een beperkte rol en breid uit zodra het nodig blijkt.',
                'Verwijder of deactiveer oude accounts van medewerkers die weg zijn.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\AccountSettingsPage::class,
            title: 'Account instellingen',
            intro: 'Hier koppel je de frontend pagina\'s die met klantaccounts te maken hebben en bepaal je hoe CMS-gebruikers extra moeten inloggen via tweestapsverificatie (MFA).',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => <<<MARKDOWN
Deze pagina bestaat uit twee delen:

1. **Account pagina\'s**: welke pagina op de website hoort bij inloggen, registreren, wachtwoord vergeten en het account-overzicht. De website verwijst klanten automatisch naar deze pagina\'s.
2. **Tweestapsverificatie (MFA)**: een extra beveiligingsstap voor iedereen die in het CMS inlogt. Naast wachtwoord moet er dan ook een code worden ingevuld.

Deze instellingen zijn per site configureerbaar. Beheer je meerdere sites, dan vind je bovenaan tabs om per site de waarden in te stellen.
MARKDOWN,
                ],
                [
                    'heading' => 'Wanneer gebruik je MFA?',
                    'body' => <<<MARKDOWN
Zet MFA aan zodra meerdere mensen toegang hebben tot het CMS, of wanneer je gevoelige gegevens beheert (klantgegevens, bestellingen, betalingen). Het toevoegen van een tweede stap maakt het veel moeilijker voor onbevoegden om binnen te komen, ook als een wachtwoord uitlekt.

Als je MFA forceert moet minstens een van de methodes hieronder aanstaan, anders kan niemand meer inloggen.
MARKDOWN,
                ],
            ],
            fields: [
                'Account pagina' => 'De pagina waar ingelogde klanten hun accountoverzicht zien (bestellingen, gegevens, adressen).',
                'Inlog pagina' => 'De pagina met het inlogformulier voor klanten.',
                'Wachtwoord vergeten pagina' => 'De pagina waar klanten een nieuw wachtwoord kunnen aanvragen als ze die vergeten zijn.',
                'Wachtwoord reset pagina' => 'De pagina waar klanten via de link uit hun e-mail een nieuw wachtwoord instellen.',
                'Wachtwoord beveiliging pagina' => 'De pagina waar bezoekers terechtkomen als een onderdeel van de site achter een wachtwoord staat.',
                'MFA verplichten' => 'Verplicht alle CMS-gebruikers om naast hun wachtwoord ook een tweede stap in te vullen bij het inloggen. Zet minstens een methode hieronder aan voordat je dit aanzet.',
                'MFA via app' => 'Sta toe dat gebruikers MFA via een authenticator app gebruiken (bijvoorbeeld Google Authenticator of Authy). Dit is de meest veilige methode.',
                'MFA via e-mail' => 'Sta toe dat gebruikers een code per e-mail ontvangen als tweede stap. Handig als back-up wanneer iemand geen authenticator app heeft.',
            ],
            tips: [
                'Forceer je MFA, communiceer dit dan vooraf met je team. Iedereen moet eenmalig de tweede stap instellen voor ze weer kunnen inloggen.',
                'MFA via een app is veiliger dan via e-mail. Bied beide aan als gebruikers de keuze willen hebben.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\SecuritySettingsPage::class,
            title: 'Beveiliging',
            intro: 'Hier beperk je vanaf welke IP-adressen het CMS bereikbaar is, stel je in wanneer een beheerder automatisch wordt uitgelogd, wie een mail krijgt bij verdachte inlogactiviteit, en hoeveel verzoeken per minuut de website per bezoeker toelaat.',
            sections: [
                [
                    'heading' => 'Hoe werkt de IP-lijst?',
                    'body' => <<<MARKDOWN
Laat je de lijst leeg, dan verandert er niets en is het CMS vanaf elk adres bereikbaar. Zet je er één of meer adressen in, dan kan er alleen nog vanaf die adressen ingelogd en gewerkt worden. Elk ander adres krijgt een foutmelding, ook op de inlogpagina en ook als iemand al ingelogd was. De website zelf en de koppeling met de mobiele app (API) blijven gewoon bereikbaar; de knop in de app die het CMS opent valt er wél onder, want die logt de webomgeving in.

Een regel is een los adres (IPv4 of IPv6) of een reeks in CIDR-notatie, bijvoorbeeld `198.51.100.0/24` voor een heel kantoornetwerk.
MARKDOWN,
                ],
                [
                    'heading' => 'Jezelf niet buitensluiten',
                    'body' => <<<MARKDOWN
Het scherm toont vanaf welk adres jij het CMS nu bezoekt en weigert een lijst waar dat adres niet in past. Met de knop **Mijn IP toevoegen** zet je het er in één keer bij. Verandert het adres van je kantoor later (veel verbindingen krijgen af en toe een nieuw adres), dan zit je alsnog buiten. In dat geval maakt `php artisan dashed:cms-ip-allowlist --clear` de lijst leeg, of voegt `--add=<adres>` het nieuwe adres toe.
MARKDOWN,
                ],
                [
                    'heading' => 'Achter Cloudflare of een andere proxy',
                    'body' => <<<MARKDOWN
Het getoonde adres is wat de server als bezoeker ziet. Loopt de site via Cloudflare of een andere proxy en is die niet als vertrouwde proxy ingesteld, dan ziet de server het adres van de proxy in plaats van het jouwe. Klopt het getoonde adres niet met je eigen adres (bijvoorbeeld op whatismyip.com), zet de lijst dan nog niet aan en laat eerst de proxy goed instellen; anders sluit je óf iedereen buiten, óf laat je iedereen binnen die via dezelfde proxy komt.
MARKDOWN,
                ],
                [
                    'heading' => 'Automatisch uitloggen',
                    'body' => <<<MARKDOWN
Een beheerder die het CMS een tijd niet gebruikt wordt bij zijn volgende actie uitgelogd en ziet op het inlogscherm waarom. Elke paginalading en elke knop of invoer telt als gebruik; een open dashboard dat alleen zichzelf ververst niet, anders zou een sessie nooit verlopen. Standaard 120 minuten, 0 zet het uit. Dit staat los van de MFA-herbevestiging bij Instellingen, Account, dat is een andere klok.
MARKDOWN,
                ],
                [
                    'heading' => 'Beveiligingsmeldingen',
                    'body' => <<<MARKDOWN
Er gaat een e-mail uit wanneer een beheerder inlogt vanaf een IP-adres waarvandaan dat account nog niet eerder is ingelogd, en wanneer er een mislukte inlogpoging is op een beheerdersaccount (verkeerd wachtwoord of verkeerde MFA-code). Bij mislukte pogingen gaat er hooguit één mail per kwartier per account uit, zodat je inbox niet volloopt bij een aanval; elke poging staat wel bij Gebruikers, Inlogpogingen.

Wat "bekend" is volgt uit dat logboek: de allereerste login van een account wordt niet gemeld (er is niets om mee te vergelijken), daarna wordt elk nieuw adres gemeld. Klantaccounts van de webshop tellen niet mee. Zonder ingevulde adressen gaan de mails naar alle superadmins.
MARKDOWN,
                ],
                [
                    'heading' => 'Verzoeklimieten',
                    'body' => <<<MARKDOWN
Per IP-adres per minuut, op de website. Bestelpagina's en downloads op orderhash (factuur, pakbon, proforma, restbetaling, retourstatus) zijn beperkt tegen het raden van hashes, de kortingscode tegen het raden van codes, de winkelwagen en het inloggen tegen geautomatiseerd verkeer. Wie erboven komt krijgt een 429 en moet even wachten. 0 zet een limiet uit.

Ook hier geldt: achter Cloudflare of een load balancer moet `DASHED_TRUSTED_PROXIES` gezet zijn, anders ziet de server voor alle bezoekers hetzelfde adres en raakt de limiet meteen vol. De Beveiligingscheck laat zien of dat het geval is.
MARKDOWN,
                ],
            ],
            fields: [
                'Toegestane IP-adressen' => 'Eén adres of reeks per regel. Leeg betekent geen beperking.',
                'Uitloggen na' => 'Minuten zonder activiteit waarna een beheerder wordt uitgelogd. 0 is uit, standaard 120.',
                'Beveiligingsmeldingen versturen' => 'Aan of uit. Standaard aan.',
                'Naar deze e-mailadressen' => 'Typ een adres en druk op Enter. Leeg: naar alle superadmins.',
                'Bestelpagina\'s en downloads op orderhash' => 'Verzoeken per minuut per IP. Standaard 20.',
                'Winkelwagen' => 'Verzoeken per minuut per IP. Standaard 60.',
                'Kortingscode invoeren' => 'Pogingen per minuut per IP. Standaard 10.',
                'Inloggen en registreren op de website' => 'Pogingen per minuut per IP en e-mailadres. Standaard 10.',
            ],
            tips: [
                'Kijk na een uitrol op de Beveiligingscheck: die laat zien of de proxy, APP_URL en de debug-modus goed staan.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\SecurityCheckPage::class,
            title: 'Beveiligingscheck',
            intro: 'Eén overzicht van wat er aan beveiliging aan of uit staat op deze installatie, gelezen op het moment dat je de pagina opent.',
            sections: [
                [
                    'heading' => 'Wat staat erop?',
                    'body' => <<<MARKDOWN
De serverinstellingen die vaak misgaan bij een uitrol (debug-modus, `APP_URL` op https, de sessiecookie, vertrouwde proxy's en hosts), en de instellingen uit het CMS zelf (IP-beperking, automatisch uitloggen, MFA-herbevestiging, beveiligingsmeldingen, verzoeklimieten, beveiligingsheaders, wachtwoordeisen, robots.txt). Daarnaast de lijst van beheerders die MFA nog niet hebben ingesteld.

**Probleem** betekent dat iets nu niet doet wat het hoort te doen. **Let op** is een maatregel die uit staat. **Ter info** vraagt geen actie.
MARKDOWN,
                ],
                [
                    'heading' => 'Iets aanpassen',
                    'body' => <<<MARKDOWN
De meeste regels wijzen naar een variabele in `.env` op de server (`APP_DEBUG`, `APP_URL`, `SESSION_SECURE_COOKIE`, `DASHED_TRUSTED_PROXIES`) of naar Instellingen, Beveiliging en Instellingen, Account. Na een wijziging in `.env` hoort `php artisan config:cache` (of `config:clear`) te draaien.
MARKDOWN,
                ],
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\SystemStatusPage::class,
            title: 'Systeemstatus',
            intro: 'Wat er op deze installatie stil kan falen zonder dat iemand het merkt. Superadmins zien een probleem ook als rode of oranje balk bovenin elk scherm.',
            sections: [
                [
                    'heading' => 'Wat wordt er gecontroleerd?',
                    'body' => <<<MARKDOWN
- **Scheduler**: elke minuut zet `schedule:run` een hartslag. Is die er tien minuten niet, dan draait de cron niet, en dan staan offertes, betaalherinneringen, Bol-retouren, webhooks en de nachtronde stil.
- **Wachtrij**: elke vijf minuten gaat er een kleine job de wachtrij in. Wordt die een kwartier niet verwerkt, dan staat de worker stil; moest hij langer dan tien minuten wachten, dan loopt de wachtrij achter.
- **Migraties**: migraties die na een update nog niet gedraaid zijn.
- **Productie**: debug-modus aan, een mailer op `log` of `array`, en betaalproviders in testmodus.
- **APP_URL**: het paneel draait op een ander domein dan `APP_URL` of de site-URL.

Scheduler en wachtrij worden lokaal niet gecontroleerd.
MARKDOWN,
                ],
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\CacheSettingsPage::class,
            title: 'Cache instellingen',
            intro: 'Met deze pagina leeg je in een klik de volledige cache van de website. Dat dwingt het systeem af om alles opnieuw op te bouwen.',
            sections: [
                [
                    'heading' => 'Wat kun je hier doen?',
                    'body' => <<<MARKDOWN
Deze pagina bevat een knop: **Cache legen**. Druk je daarop, dan worden alle gecachte pagina\'s, instellingen en gegevens verwijderd. De eerstvolgende bezoeker bouwt de cache dan opnieuw op.

De website bewaart veel gegevens tijdelijk in de cache zodat pagina\'s sneller laden. Meestal werkt dit automatisch goed, maar soms zie je een wijziging niet meteen terug op de voorkant. In dat geval helpt het om de cache handmatig te legen.
MARKDOWN,
                ],
                [
                    'heading' => 'Wanneer gebruik je dit?',
                    'body' => <<<MARKDOWN
Druk op de knop in deze situaties:

1. Je hebt een wijziging gedaan in de instellingen of teksten en ziet die niet terug op de voorkant.
2. Een pagina laadt verouderde inhoud of toont oude prijzen of voorraden.
3. Je hebt een nieuwe taal, route of pagina toegevoegd en die werkt nog niet zoals verwacht.
4. Na een update van het systeem of na het wijzigen van technische instellingen.

Direct na het legen van de cache kan de eerste bezoeker iets langzamer laden. Dat is normaal: het systeem bouwt dan alles opnieuw op.
MARKDOWN,
                ],
            ],
            tips: [
                'Leeg de cache buiten piekuren als je veel bezoekers hebt. Vlak na het legen voelen de eerste paginaladingen iets trager.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\EmailSettingsPage::class,
            title: 'E-mail instellingen',
            intro: 'Hier bepaal je hoe e-mails die de website verstuurt eruit zien. Denk aan orderbevestigingen, formulier-meldingen en accountmails.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => <<<MARKDOWN
Op deze pagina stel je de huisstijl van uitgaande e-mails in:

1. **Kleuren**: de primaire kleur (topbar en knoppen), de tekstkleur op die kleur en de achtergrondkleur rondom het mailtje.
2. **Footer tekst**: de tekst die onderaan elke mail verschijnt.

Pas dit aan zodat e-mails herkenbaar passen bij de huisstijl van de website. Klanten zien deze mails als visitekaartje van het merk.
MARKDOWN,
                ],
            ],
            fields: [
                'Primaire kleur' => 'De hoofdkleur van de e-mail, gebruikt voor de topbar en voor knoppen zoals "Bekijk je bestelling". Kies een kleur die past bij het logo.',
                'Tekstkleur' => 'De kleur van tekst die op de primaire kleur staat, zoals tekst in knoppen of in de topbar. Zorg dat deze goed leesbaar is op de primaire kleur (meestal wit of zwart).',
                'Achtergrondkleur' => 'De achtergrondkleur rondom de witte e-mail container. Dit is het stukje dat zichtbaar is als de mail in een breed scherm wordt geopend.',
                'Footer tekst' => 'De tekst die onderaan iedere e-mail staat. Standaard is dit "© jaar sitenaam", maar je kunt er ook bedrijfsgegevens of een disclaimer in zetten.',
            ],
            tips: [
                'Test na een wijziging altijd even een echte e-mail (bijvoorbeeld door een testbestelling te plaatsen) om te zien hoe het er bij de klant uitziet.',
                'Houd de footer tekst kort. Te veel tekst onderin maakt mails rommelig.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\ExportSettingsPage::class,
            title: 'Exports instellingen',
            intro: 'Hier bepaal je hoe lang exportbestanden bewaard blijven voordat ze automatisch worden opgeruimd.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => <<<MARKDOWN
Wanneer je in het CMS een export maakt (bijvoorbeeld van orders, klanten of producten) wordt het bestand opgeslagen zodat je het later kunt downloaden. Op deze pagina stel je in hoeveel dagen die bestanden bewaard blijven. Daarna worden ze automatisch verwijderd.

Een korte bewaartermijn houdt de opslag schoon en is gunstig voor privacy. Een langere termijn is handig als je oude exports nog regelmatig terug moet zoeken.
MARKDOWN,
                ],
            ],
            fields: [
                'Bewaartermijn exports' => 'Het aantal dagen dat exportbestanden bewaard blijven. Standaard 365 dagen. Minimaal 1 dag, maximaal 3650 dagen (10 jaar). Daarna worden ze automatisch verwijderd.',
            ],
            tips: [
                'Bewaar exports met persoonsgegevens niet langer dan nodig. Dat past beter bij de AVG.',
                'Heb je een export voor lange termijn nodig? Download die zelf en bewaar hem buiten het CMS.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\GeneralSettingsPage::class,
            title: 'Algemeen instellingen',
            intro: 'De basisgegevens van je website. Hier leg je naam, contactgegevens, bedrijfsinformatie, branding en externe koppelingen vast.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => <<<MARKDOWN
Deze pagina is opgedeeld in drie tabbladen:

1. **Bedrijfsgegevens**: naam van de site, contact e-mailadressen en bedrijfsinformatie zoals KVK, BTW en adres.
2. **Branding**: logo en favicon (het kleine icoontje in de browsertab).
3. **Externe koppeling**: tracking scripts en verificatie tags voor Google, Facebook, Bing en andere diensten.

Al deze instellingen zijn per site configureerbaar. Als je meerdere sites beheert vind je bovenaan tabs waarin je per site de waarden invult.
MARKDOWN,
                ],
                [
                    'heading' => 'Hoe zet je dit op?',
                    'body' => <<<MARKDOWN
Begin altijd met de bedrijfsgegevens en branding. Die zijn meteen zichtbaar voor klanten. Externe koppelingen (zoals Google Analytics of de Facebook Pixel) doe je daarna, op het moment dat de tracking accounts klaar zijn.

Verificatie tags voor Google en Bing heb je eenmalig nodig om aan zoekmachines te bewijzen dat de site van jou is. Daarna kun je ze laten staan.
MARKDOWN,
                ],
            ],
            fields: [
                'Site naam' => 'De naam van de website zoals die op de voorkant verschijnt en in e-mails wordt gebruikt.',
                'Contact e-mail' => 'Het e-mailadres waar belangrijke meldingen naartoe gaan, bijvoorbeeld nieuwe bestellingen of formulier inzendingen. Dit adres is intern, klanten zien het niet.',
                'Afzender e-mail' => 'Het afzender-adres voor e-mails die de website naar klanten stuurt. Dit adres is wel zichtbaar voor klanten. Zorg dat dit domein via SPF en DKIM geauthoriseerd is, anders belanden mails in de spam map.',
                'KVK nummer' => 'Het KVK-nummer van het bedrijf. Wordt gebruikt op facturen en in de footer.',
                'BTW nummer' => 'Het BTW-nummer van het bedrijf. Verplicht op facturen.',
                'Telefoonnummer' => 'Telefoonnummer waarop klanten het bedrijf kunnen bereiken.',
                'Bank / IBAN' => 'IBAN van het bedrijf, gebruikt op facturen.',
                'Straatnaam' => 'Straatnaam van het bedrijfsadres.',
                'Huisnummer' => 'Huisnummer van het bedrijfsadres.',
                'Plaatsnaam' => 'Plaatsnaam van het bedrijfsadres.',
                'Postcode' => 'Postcode van het bedrijfsadres.',
                'Land' => 'Land van het bedrijfsadres.',
                'Logo' => 'Het logo van de website. Wordt getoond in de header en op verschillende plekken in de website.',
                'Favicon' => 'Het kleine icoontje dat in de browsertab verschijnt naast de paginatitel. Bij voorkeur vierkant, minimaal 32x32 pixels.',
                'Google Analytics ID' => 'Het meet-ID van Google Analytics 4, begint meestal met "G-". Hiermee worden bezoekersstatistieken verzameld.',
                'Google Tag Manager ID' => 'Het container-ID van Google Tag Manager, begint met "GTM-". Hiermee laad je via een centrale plek meerdere tracking scripts.',
                'Google Places API sleutel' => 'API-sleutel voor Google Places. Nodig om automatisch reviews vanuit Google Maps op te halen.',
                'Google Places ID' => 'Het unieke Place ID van de bedrijfsvermelding op Google Maps. Samen met de API-sleutel worden hiermee reviews opgehaald.',
                'Facebook Conversions API ID' => 'Het ID van de Facebook Conversions API. Nodig om server-side conversies te sturen.',
                'Facebook Pixel ID' => 'Het ID van de Facebook Pixel die op de site wordt geladen.',
                'Facebook events sturen' => 'Stuur automatisch e-commerce events naar Facebook over bezoekersacties op de website (bijvoorbeeld product bekeken en aankoop). Vereist een ingevulde Facebook Pixel. Alleen van toepassing als je e-commerce functionaliteit op de site gebruikt.',
                'TikTok events sturen' => 'Stuur automatisch e-commerce events naar TikTok. Vereist een ingestelde TikTok Pixel.',
                'Google verificatiecode' => 'Verificatiecode voor Google Search Console. Hiermee bewijs je dat de site van jou is.',
                'Bing verificatiecode' => 'Verificatiecode voor Bing Webmaster Tools.',
                'Alexa verificatiecode' => 'Verificatiecode voor Alexa.',
                'Pinterest verificatiecode' => 'Verificatiecode voor Pinterest.',
                'Yandex verificatiecode' => 'Verificatiecode voor Yandex Webmaster.',
                'Norton verificatiecode' => 'Verificatiecode voor Norton Safe Web.',
                'Extra scripts in head' => 'Extra HTML of script-tags die in de head van iedere pagina worden geplaatst. Gebruik dit alleen voor scripts die echt in de head moeten, bijvoorbeeld bepaalde tracking pixels.',
                'Extra scripts in body' => 'Extra HTML of script-tags die net voor het sluitende body-einde worden geplaatst. Voor de meeste tracking is dit de juiste plek omdat het de pagina niet vertraagt.',
                'Beheerder-balk tonen' => 'Toon een balk bovenaan de site voor ingelogde beheerders met snelle links naar het CMS. Bezoekers zien deze balk niet.',
            ],
            tips: [
                'Een ongeldig from e-mailadres kan ervoor zorgen dat orderbevestigingen in de spam map belanden.',
                'Gebruik bij voorkeur Google Tag Manager in plaats van losse scripts in de extra scripts velden. Dat houdt het overzicht beter.',
                'Vergeet niet om bij meerdere sites de tabs bovenaan langs te lopen. Iedere site heeft eigen instellingen.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\ImageSettingsPage::class,
            title: 'Afbeeldingen instellingen',
            intro: 'Instellingen voor hoe afbeeldingen op de website worden geladen en getoond.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => <<<MARKDOWN
Op deze pagina bepaal je twee dingen over hoe afbeeldingen worden geladen:

1. **Lazy loading**: laadt afbeeldingen pas op het moment dat de bezoeker er bijna bij is. Dat maakt de eerste indruk van een pagina sneller.
2. **Sizes attribuut**: geeft de browser informatie over welk formaat afbeelding nodig is op verschillende schermgroottes.

Beide instellingen kunnen de prestaties van de website beinvloeden. Test na een wijziging altijd even hoe de website voelt.
MARKDOWN,
                ],
            ],
            fields: [
                'Lazy loading forceren' => 'Forceer lazy loading op alle afbeeldingen op de website. Hierdoor laden afbeeldingen pas wanneer de bezoeker er naartoe scrolt. Dit maakt pagina\'s sneller, maar kan in zeldzame gevallen de eerste afbeelding bovenaan iets later tonen.',
                'Sizes attribuut tonen' => 'Voeg een sizes attribuut toe aan image tags zodat de browser de juiste afbeeldingsgrootte kiest. Let op: in sommige situaties kan dit juist de website vertragen. Test na het aanzetten of pagina\'s nog snel laden.',
            ],
            tips: [
                'Lazy loading is in bijna alle gevallen een goede instelling. Laat hem aan tenzij je ergens vreemd gedrag merkt.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\NotificationSettingsPage::class,
            title: 'Meldingen instellingen',
            intro: 'Stuur belangrijke meldingen ook naar Telegram, naast de e-mailmeldingen die het CMS al verstuurt. Denk aan nieuwe bestellingen, formulier inzendingen en lage voorraad.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => <<<MARKDOWN
Op deze pagina koppel je een Telegram bot aan het CMS. Zodra de koppeling werkt ontvang je via Telegram een bericht bij belangrijke gebeurtenissen, bovenop de e-mailmelding.

Telegram is handig omdat het sneller binnenkomt dan e-mail en je het op je telefoon direct ziet. Ideaal voor mensen die niet de hele dag in hun mailbox zitten.
MARKDOWN,
                ],
                [
                    'heading' => 'Hoe zet je dit op?',
                    'body' => <<<MARKDOWN
Een bot maken en koppelen gaat zo:

1. Open Telegram en zoek **@BotFather**. Stuur het commando `/newbot` en volg de stappen. BotFather geeft je een **bot token** terug. Plak die hieronder bij "Bot token".
2. Bepaal naar welke chat de meldingen moeten. Voor jezelf: zoek **@userinfobot** in Telegram en kopieer je persoonlijke chat ID. Voor een groep: voeg de bot toe aan de groep en gebruik een group ID (begint altijd met -100).
3. Vul de chat ID in en sla op. Test daarna met een echte gebeurtenis (bijvoorbeeld een testbestelling) of de melding aankomt.
MARKDOWN,
                ],
                [
                    'heading' => 'Wanneer gebruik je dit?',
                    'body' => 'Telegram meldingen zijn handig als je snel wilt reageren op nieuwe bestellingen, of als meerdere collega\'s tegelijk een melding moeten zien (via een groep). Het vervangt de e-mail niet, het komt er bovenop.',
                ],
            ],
            fields: [
                'Telegram actief' => 'Pauzeer of activeer Telegram meldingen zonder de instellingen weg te gooien. Handig als je tijdelijk geen meldingen wilt (bijvoorbeeld op vakantie).',
                'Bot token' => 'Het token van de Telegram bot, in de vorm "123456:ABC-DEF...". Krijg je via @BotFather wanneer je een bot aanmaakt. Behandel dit als een wachtwoord, deel het niet.',
                'Chat ID' => 'De chat waar meldingen naartoe gestuurd worden. Voor jezelf: een persoonlijk ID dat je via @userinfobot opvraagt. Voor een groep: een ID dat met -100 begint. De bot moet wel lid zijn van die groep.',
            ],
            tips: [
                'Wil je dat meerdere mensen meekijken? Maak een Telegram groep, voeg de bot toe en gebruik het group ID.',
                'Geen meldingen ontvangen? Controleer of de bot lid is van de groep, en of de chat ID precies klopt (inclusief het min-teken bij groepen).',
                'Het bot token is gevoelige informatie. Maak een nieuw token aan via @BotFather als het ergens uitlekt.',
            ],
        );

        cms()->registerSettingsDocs(
            page: BusinessProfileSettingsPage::class,
            title: 'Bedrijfsprofiel',
            intro: 'Elke pagina stuurt een bedrijfsschema (schema.org) mee met naam, logo, adres, contact, profielen en beoordelingen. Dat wordt automatisch gevuld uit de kaart Algemeen, de SEO-kaart, Google Maps en gekoppelde pakketten. Hier zet je alleen wat anders moet.',
            sections: [[
                'heading' => 'Wat kun je hier instellen?',
                'body' => 'Het soort organisatie (bijvoorbeeld Store voor een fysieke winkel), extra profielen zoals Facebook of LinkedIn, een prijsklasse, openingstijden en de coördinaten van je vestiging. Elk veld toont wat er nu automatisch de deur uitgaat; leeg laten betekent die automatische waarde.',
            ]],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\ReviewSettingsPage::class,
            title: 'Reviews instellingen',
            intro: 'Bepaal op welke pagina van de website reviews getoond worden.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => 'Op deze pagina kies je welke pagina op de website dient als overzichtspagina voor reviews. Bezoekers die op een review-link klikken komen op deze pagina terecht. Deze instelling is per site configureerbaar.',
                ],
            ],
            fields: [
                'Reviews pagina' => 'De pagina waarop alle reviews van de website getoond worden. Maak eerst de pagina aan via Pagina\'s en koppel hem hier.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\SearchSettingsPage::class,
            title: 'Zoeken instellingen',
            intro: 'Bepaal op welke pagina zoekresultaten van de website verschijnen.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => 'Wanneer een bezoeker iets intypt in de zoekbalk komen ze op een zoekresultatenpagina terecht. Op deze pagina kies je welke pagina dat is. Deze instelling is per site configureerbaar.',
                ],
            ],
            fields: [
                'Zoek pagina' => 'De pagina waar bezoekers naartoe gaan nadat ze in de zoekbalk iets hebben getypt. Maak eerst de pagina aan via Pagina\'s en koppel hem hier.',
            ],
            tips: [
                'Zorg dat de gekozen pagina ook daadwerkelijk een zoekresultatenblok bevat, anders zien bezoekers niets terug.',
            ],
        );

        cms()->registerSettingsDocs(
            page: \Dashed\DashedCore\Filament\Pages\Settings\SEOSettingsPage::class,
            title: 'SEO instellingen',
            intro: 'Standaard SEO-instellingen die op de hele website gelden, behalve op pagina\'s waar je expliciet eigen waarden invult.',
            sections: [
                [
                    'heading' => 'Wat kun je hier instellen?',
                    'body' => 'Op deze pagina stel je de standaard SEO en social media gegevens in die de website gebruikt als een specifieke pagina geen eigen waarden heeft. Denk aan de Twitter handle van het bedrijf en een fallback afbeelding voor wanneer je een link deelt op social media. Deze instellingen zijn per site configureerbaar.',
                ],
            ],
            fields: [
                'Twitter site handle' => 'De Twitter (X) handle van het bedrijf, inclusief @-teken. Bijvoorbeeld "@dashed.dev". Wordt meegestuurd in de meta tags zodat Twitter weet wie de site beheert.',
                'Twitter auteur handle' => 'De Twitter (X) handle van de auteur of contentmaker. Inclusief @-teken.',
                'Standaard social image' => 'De fallback afbeelding voor social media (Facebook, LinkedIn, Twitter). Wordt gebruikt op pagina\'s die geen eigen social image hebben. Bij voorkeur 1200x630 pixels voor het beste resultaat.',
            ],
            tips: [
                'Een goede fallback social image zorgt dat gedeelde links er altijd verzorgd uitzien, ook op pagina\'s waar nog geen eigen afbeelding is ingesteld.',
                'Heeft een specifieke pagina een eigen meta image of meta beschrijving? Die wint altijd van de waarden op deze pagina.',
            ],
        );

        Model::unguard();

        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperadmin()) {
                return true;
            }

            foreach ($user->roles as $role) {
                $perms = $role->extra_permissions ?? [];
                if (is_array($perms) && in_array($ability, $perms)) {
                    return true;
                }
            }

            return null;
        });

        Gate::policy(GlobalBlock::class, GlobalBlockPolicy::class);
        Gate::policy(\Dashed\DashedCore\Models\PageTemplate::class, \Dashed\DashedCore\Policies\PageTemplatePolicy::class);
        Gate::policy(NotFoundPage::class, NotFoundPagePolicy::class);
        Gate::policy(Redirect::class, RedirectPolicy::class);
        Gate::policy(\Dashed\DashedCore\Models\ShortLink::class, \Dashed\DashedCore\Policies\ShortLinkPolicy::class);
        Gate::policy(\Dashed\DashedCore\Models\AnnouncementBar::class, \Dashed\DashedCore\Policies\AnnouncementBarPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(\Dashed\DashedCore\Models\ScheduledChange::class, \Dashed\DashedCore\Policies\ScheduledChangePolicy::class);
        Gate::policy(\Dashed\DashedCore\Models\BulkEditRun::class, \Dashed\DashedCore\Policies\BulkEditRunPolicy::class);
        Gate::policy(\Dashed\DashedCore\Models\Report::class, \Dashed\DashedCore\Policies\ReportPolicy::class);
        Gate::policy(\Dashed\DashedCore\Models\PersonalDataRequest::class, \Dashed\DashedCore\Policies\PersonalDataRequestPolicy::class);

        cms()->registerRolePermissions('Inhoud', [
            'approve_content' => 'Inhoud goedkeuren en publiceren',
            'view_global_block' => 'Globale blokken bekijken',
            'edit_global_block' => 'Globale blokken bewerken',
            'delete_global_block' => 'Globale blokken verwijderen',
            'view_page_template' => 'Paginasjablonen bekijken',
            'edit_page_template' => 'Paginasjablonen bewerken',
            'delete_page_template' => 'Paginasjablonen verwijderen',
            'view_scheduled_change' => 'Geplande wijzigingen bekijken',
            'edit_scheduled_change' => 'Geplande wijzigingen uitvoeren, terugdraaien en annuleren',
            'delete_scheduled_change' => 'Geplande wijzigingen verwijderen',
            'view_bulk_edit_run' => 'Bulkbewerkingen bekijken',
            'edit_bulk_edit_run' => 'Bulkbewerkingen ongedaan maken',
        ]);

        cms()->registerRolePermissions('SEO', [
            'view_not_found_page' => 'Niet-gevonden pagina\'s bekijken',
            'edit_not_found_page' => 'Niet-gevonden pagina\'s bewerken',
            'delete_not_found_page' => 'Niet-gevonden pagina\'s verwijderen',
            'view_redirect' => 'Redirects bekijken',
            'edit_redirect' => 'Redirects bewerken',
            'delete_redirect' => 'Redirects verwijderen',
            'view_content_quality' => 'Content-kwaliteit bekijken en verbeteren',
        ]);

        cms()->registerRolePermissions('Marketing', [
            'view_short_link' => 'Campagnelinks bekijken',
            'edit_short_link' => 'Campagnelinks bewerken',
            'delete_short_link' => 'Campagnelinks verwijderen',
            'view_announcement_bar' => 'Actiebalken bekijken',
            'edit_announcement_bar' => 'Actiebalken bewerken',
            'delete_announcement_bar' => 'Actiebalken verwijderen',
        ]);

        cms()->registerRolePermissions('Reviews', [
            'view_review' => 'Reviews bekijken',
            'edit_review' => 'Reviews bewerken',
            'delete_review' => 'Reviews verwijderen',
        ]);

        cms()->registerRolePermissions('Gebruikers', [
            'view_user' => 'Gebruikers bekijken',
            'edit_user' => 'Gebruikers bewerken',
            'delete_user' => 'Gebruikers verwijderen',
            'view_role' => 'Rollen bekijken',
            'edit_role' => 'Rollen bewerken',
            'delete_role' => 'Rollen verwijderen',
        ]);

        Gate::policy(\Dashed\DashedCore\Models\AbTest::class, \Dashed\DashedCore\Policies\AbTestPolicy::class);
        cms()->registerRolePermissions('Marketing', [
            'view_ab_test' => 'A/B-tests bekijken',
            'edit_ab_test' => 'A/B-tests bewerken',
            'delete_ab_test' => 'A/B-tests verwijderen',
        ]);
        self::registreerAbTestKoppelingen();
        cms()->registerRolePermissions('Rapportages', [
            'view_report' => 'Rapporten bekijken',
            'edit_report' => 'Rapporten samenstellen en inplannen',
            'delete_report' => 'Rapporten verwijderen',
            'view_satisfaction' => 'Klanttevredenheid bekijken',
        ]);
        cms()->registerRolePermissions('Gebruikers', [
            'view_personal_data_request' => 'AVG-verzoeken bekijken en exports downloaden',
            'edit_personal_data_request' => 'AVG-verzoeken aanmaken en inzage uitvoeren',
            'erase_personal_data' => 'Persoonsgegevens definitief verwijderen (AVG)',
        ]);

        cms()->registerRolePermissions('Overige', [
            'view_trash' => 'Prullenbak bekijken en terugzetten',
            'view_horizon' => 'Horizon bekijken',
            'view_exports' => 'Exports bekijken',
        ]);

        Livewire::component('notification.toastr', Toastr::class);
        Livewire::component('auth.login', Login::class);
        Livewire::component('auth.forgot-password', ForgotPassword::class);
        Livewire::component('auth.reset-password', ResetPassword::class);
        Livewire::component('account.account', Account::class);
        //        Livewire::component('infolists.seo', SEOScoreInfoList::class);
        Livewire::component('search.search-results', SearchResults::class);
        Livewire::component('protection.password-protection', PasswordProtection::class);
        Livewire::component('dashed.dashed-core.livewire.admin.editing-presence-banner', EditingPresenceBanner::class);
        Livewire::component('dashed.dashed-core.livewire.admin.usage-notice', \Dashed\DashedCore\Livewire\Admin\UsageNotice::class);
        Livewire::component('dashed.dashed-core.livewire.admin.background-tasks', \Dashed\DashedCore\Livewire\Admin\BackgroundTasks::class);
        Livewire::component('dashed.dashed-core.livewire.admin.reminder-button', \Dashed\DashedCore\Livewire\Admin\ReminderButton::class);
        Livewire::component('dashed.dashed-core.livewire.admin.record-history', \Dashed\DashedCore\Livewire\Admin\RecordHistory::class);

        // Goedkeuringsstroom: een nieuw item van een redacteur zonder
        // publiceerrecht staat offline tot het concept is goedgekeurd.
        \Illuminate\Support\Facades\Event::listen('eloquent.creating: *', function (string $event, array $payload) {
            if (($model = $payload[0] ?? null) instanceof \Illuminate\Database\Eloquent\Model) {
                \Dashed\DashedCore\Classes\Revisions\ContentApproval::guardCreate($model);
            }
        });
        // Opslagconflict op elke Filament-bewerkpagina, ook in klantprojecten.
        Livewire::componentHook(\Dashed\DashedCore\Livewire\Hooks\SaveConflictGuard::class);

        // Prullenbak: welke modellen erin vallen, en "Ongedaan maken" na elke
        // verwijdering van zo'n model in het paneel.
        \Dashed\DashedCore\Classes\Trash\Trash::registerDefaults();
        $this->app->terminating(function (): void {
            \Dashed\DashedCore\Classes\Trash\TrashUndo::reset();
            \Dashed\DashedCore\Classes\Usage\UsageDeleteGuard::flush();
        });
        \Illuminate\Support\Facades\Event::listen('eloquent.deleted: *', function (string $event, array $payload): void {
            if (($payload[0] ?? null) instanceof \Illuminate\Database\Eloquent\Model) {
                rescue(fn () => \Dashed\DashedCore\Classes\Trash\TrashUndo::deleted($payload[0]), report: false);
            }
        });

        // Widgets
        Livewire::component('not-found-page-stats', NotFoundPageStats::class);
        Livewire::component('not-found-page-global-stats', NotFoundPageGlobalStats::class);

        // Admin overview
        Livewire::component('dashed.dashed-core.filament.widgets.dashboard-grid', DashboardGrid::class);
        Livewire::component('dashed.dashed-core.filament.widgets.integration-health-widget', IntegrationHealthWidget::class);
        Livewire::component('dashed.dashed-core.filament.widgets.aurora.workday-banner-widget', \Dashed\DashedCore\Filament\Widgets\Aurora\WorkdayBannerWidget::class);
        Livewire::component('dashed.dashed-core.filament.widgets.aurora.priority-queue-widget', \Dashed\DashedCore\Filament\Widgets\Aurora\PriorityQueueWidget::class);

        // Horizon widgets
        Livewire::component('dashed.dashed-core.filament.widgets.horizon.horizon-overview-stats', HorizonOverviewStats::class);
        Livewire::component('dashed.dashed-core.filament.widgets.horizon.horizon-queue-stats', HorizonQueueStats::class);
        Livewire::component('dashed.dashed-core.filament.widgets.horizon.horizon-throughput-chart', HorizonThroughputChart::class);
        Livewire::component('dashed.dashed-core.filament.widgets.horizon.horizon-wait-time-chart', HorizonWaitTimeChart::class);
        Livewire::component('dashed.dashed-core.filament.widgets.horizon.horizon-failed-jobs-table', HorizonFailedJobsTable::class);

        // `cache:clear` (ook via optimize:clear en een deploy) leegt alleen de standaardstore; de
        // pagina's in de eigen map van de responsecache moeten mee, anders blijft oude HTML staan.
        \Illuminate\Support\Facades\Event::listen('cache:cleared', function ($store = null): void {
            if ($store !== \Dashed\DashedCore\Classes\Caching\ResponseCacheStore::STORE) {
                rescue(fn () => \Dashed\DashedCore\Classes\Caching\ResponseCacheStore::flush(), null, false);
            }
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(CreateSitemap::class)->dailyAt(ScheduleSpread::at('00:00', 'create-sitemap'));
            // Het bedrijfsprofiel leeft een dag in de cache (zie BusinessProfile::for);
            // deze ronde laat een verlopen start- of einddatum van de
            // overzichtspagina en een vervangen logo op een vast moment doordringen.
            $schedule->call(fn () => \Dashed\DashedCore\Classes\Seo\BusinessProfile::forget())->dailyAt('00:10')->name('dashed:business-profile-refresh');
            // De file-store ruimt verlopen pagina's van de responsecache niet zelf op.
            $schedule->call(function (): void {
                if (! \Dashed\DashedCore\Classes\Caching\ResponseCacheStore::usesTags()) {
                    \Dashed\DashedCore\Classes\Caching\ResponseCacheStore::flush();
                }
            })->dailyAt('04:35')->name('dashed:response-cache-cleanup');
            // Alleen opruimen, zonder eigen proces: een verlopen token wordt bij gebruik al geweigerd.
            $schedule->call(fn () => InvalidatePasswordResetTokens::invalidate())->hourly()->name('dashed:invalidate-password-reset-tokens');
            $schedule->command(\Dashed\DashedCore\Commands\SendScheduledReportsCommand::class)
                ->dailyAt(ScheduleSpread::at('07:00', 'send-scheduled-reports'))
                ->when(fn () => \Dashed\DashedCore\Commands\SendScheduledReportsCommand::hasWork())
                ->withoutOverlapping();
            $schedule->command(\Dashed\DashedCore\Commands\RetryWebhooksCommand::class)
                ->everyMinute()
                ->when(fn () => \Dashed\DashedCore\Commands\RetryWebhooksCommand::hasWork())
                ->withoutOverlapping();
            $schedule->command(CleanupExpiredRedirects::class)->dailyAt(ScheduleSpread::at('00:00', 'cleanup-expired-redirects'));
            // Een actiebalk die begint of eindigt staat in gecachte HTML; leeg dan de cache van die site.
            $schedule->command(\Dashed\DashedCore\Commands\RefreshAnnouncementBarCacheCommand::class)->everyMinute()->withoutOverlapping();
            $schedule->command(\Dashed\DashedCore\Commands\PruneCommand::class)
                ->dailyAt(ScheduleSpread::at('03:00', 'prune'))
                ->withoutOverlapping();
            $schedule->command(SyncGoogleReviews::class)->twiceDaily();
            //            $schedule->command(SeoScan::class)->daily();
            $schedule->command(\Dashed\DashedCore\Commands\CheckIntegrationsHealth::class)
                ->hourlyAt(ScheduleSpread::minute('check-integrations-health'))
                ->withoutOverlapping();
            // Hartslagen voor de systeembalk: zonder deze twee ziet niemand dat
            // schedule:run of de queue-worker stilstaat (zie SystemHealth).
            $schedule->call(fn () => \Dashed\DashedCore\Classes\SystemHealth::beatScheduler())->everyMinute()->name('dashed:scheduler-heartbeat');
            $schedule->call(fn () => \Dashed\DashedCore\Classes\SystemHealth::dispatchQueueBeat())->everyFiveMinutes()->name('dashed:queue-heartbeat');
            // Een taak die niets meer van zich laat horen, staat anders eeuwig als bezig in de topbalk.
            $schedule->call(fn () => \Dashed\DashedCore\Models\BackgroundTask::markStale())->everyFifteenMinutes()->name('dashed:background-tasks-stale');
            $schedule->call(fn () => \Dashed\DashedCore\Classes\Reminders\ReminderSender::sendDue())->everyMinute()->name('dashed:send-reminders');
            // Ingeplande wijzigingen (prijs voor Black Friday, een pagina op een
            // tijdstip live) uitvoeren en terugdraaien. Zie ScheduledChangeRunner.
            $schedule->command(\Dashed\DashedCore\Commands\RunScheduledChangesCommand::class)
                ->everyMinute()
                ->when(fn () => \Dashed\DashedCore\Classes\Changes\ScheduledChangeRunner::hasWork())
                ->withoutOverlapping();
        });

        // Na elke migrate staat de telling van openstaande migraties meteen
        // goed, in plaats van tot tien minuten later.
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Database\Events\MigrationsEnded::class,
            fn () => \Dashed\DashedCore\Classes\SystemHealth::forgetMigrations(),
        );

        if (! $this->app->environment('production')) {
            Mail::alwaysFrom('info@dashed.nl');
            Mail::alwaysTo('info@dashed.nl');
        }

        $builderBlockClasses = [];
        //        if (config('dashed-core.registerDefaultBuilderBlocks', true)) {
        //            $builderBlockClasses[] = 'builderBlocks';
        //        }

        $builderBlockClasses[] = 'defaultPageBuilderBlocks';

        cms()->builder('builderBlockClasses', [
            self::class => $builderBlockClasses,
        ]);

        cms()->builder('createDefaultPages', [
            self::class => 'createDefaultPages',
        ]);

        cms()->builder('publishOnUpdate', [
            'dashed-core-config',
            'dashed-core-assets',
        ]);

        cms()->builder('blockDisabledForCache', [
            'reset-password-block',
            'forgot-password-block',
            'login-block',
            'account-block',
            'password-protection-block',
        ]);

        cms()->builder('plugins', [
            new DashedCorePlugin(),
        ]);

        cms()->builder('richEditorPlugins', [
            VideoEmbedPlugin::make(),
            MediaEmbedPlugin::make(),
            //            HtmlIdPlugin::make(),
        ]);

        cms()->registerContentQualityCheck(
            new \Dashed\DashedCore\ContentQuality\Checks\MissingMetaFieldCheck('title', 'missing_meta_title', 'Meta-titel ontbreekt')
        );
        cms()->registerContentQualityCheck(
            new \Dashed\DashedCore\ContentQuality\Checks\MissingMetaFieldCheck('description', 'missing_meta_description', 'Meta-omschrijving ontbreekt')
        );
        cms()->registerContentQualityCheck(
            new \Dashed\DashedCore\ContentQuality\Checks\MissingMetaFieldCheck('image', 'missing_meta_image', 'Meta-afbeelding ontbreekt')
        );
        cms()->registerContentQualityCheck(new \Dashed\DashedCore\ContentQuality\Checks\AccidentalNoindexCheck());
        cms()->registerContentQualityCheck(new \Dashed\DashedCore\ContentQuality\Checks\MetaTooLongCheck());
        cms()->registerContentQualityCheck(new \Dashed\DashedCore\ContentQuality\Checks\MetaTruncatedCheck());

        self::registreerBewaartermijnen();
        cms()->registerPersonalDataProvider(\Dashed\DashedCore\PersonalData\Providers\CorePersonalDataProvider::class);

        // Ingeplande pagina's en artikelen op de campagnekalender; de andere
        // bronnen melden hun eigen pakket aan (zie CampaignCalendar).
        \Dashed\DashedCore\Classes\Calendar\CampaignCalendar::registerScheduledContent();
        self::registreerVertaalbaren();
    }

    /**
     * E-mailtemplates en globale blokken aanmelden bij het
     * vertaalstatus-overzicht.
     *
     * Statisch en apart van bootingPackage(), naar het voorbeeld van
     * registreerBewaartermijnen(). Guarded op class_exists: dashed-core kent
     * dashed-translations niet als afhankelijkheid, dus een project zonder
     * dat pakket moet gewoon kunnen booten.
     */
    public static function registreerVertaalbaren(): void
    {
        if (! class_exists(\Dashed\DashedTranslations\Classes\Translatables\TranslatableRegistry::class)) {
            return;
        }

        $registry = \Dashed\DashedTranslations\Classes\Translatables\TranslatableRegistry::class;
        $make = fn (string $model) => \Dashed\DashedTranslations\Classes\Translatables\Translatable::make($model)->group(__('Inhoud'));

        $registry::register($make(\Dashed\DashedCore\Models\EmailTemplate::class)
            ->label(__('E-mailtemplates'))
            ->urlVia(\Dashed\DashedCore\Filament\Resources\EmailTemplateResource::class));

        $registry::register($make(\Dashed\DashedCore\Models\GlobalBlock::class)
            ->label(__('Globale blokken'))
            ->urlVia(\Dashed\DashedCore\Filament\Resources\GlobalBlockResource::class));
    }

    /**
     * De logboeken van dashed-core zelf aanmelden bij het bewaartermijnenregister.
     *
     * Statisch en apart van bootingPackage(), zodat een test hem opnieuw kan
     * aanroepen na app(RetentionRegistry::class)->flush(). Deze __()-aanroepen
     * mogen niet in registeringPackage() staan: die fase draait voordat de
     * vertaalservice klaarstaat en zou de hele boot laten klappen.
     */
    /**
     * A/B-tests op blokken: het toewijzingscookie wordt door JavaScript gezet
     * en dus niet versleuteld, en bestellingen en formulieren van andere
     * pakketten tellen als doel. Geen harde afhankelijkheid: alleen als de
     * klassen bestaan.
     */
    public static function registreerAbTestKoppelingen(): void
    {
        if (method_exists(\Illuminate\Cookie\Middleware\EncryptCookies::class, 'except')) {
            \Illuminate\Cookie\Middleware\EncryptCookies::except([\Dashed\DashedCore\Classes\AbTests\AbTests::COOKIE]);
        }

        if (class_exists(\Dashed\DashedForms\Events\FormSubmitted::class)) {
            \Illuminate\Support\Facades\Event::listen(\Dashed\DashedForms\Events\FormSubmitted::class, function ($event): void {
                rescue(function () use ($event) {
                    $input = \Dashed\DashedForms\Models\FormInput::find($event->form_input_id);
                    if ($input) {
                        \Dashed\DashedCore\Classes\AbTests\AbTests::recordGoal(\Dashed\DashedCore\Models\AbTest::GOAL_FORM, $input);
                    }
                }, report: false);
            });
        }

        if (class_exists(\Dashed\DashedEcommerceCore\Events\Orders\OrderCreatedEvent::class)) {
            // Bij het afrekenen is de browser er nog: dan de toewijzing vastleggen.
            \Illuminate\Support\Facades\Event::listen(\Dashed\DashedEcommerceCore\Events\Orders\OrderCreatedEvent::class, function ($event): void {
                rescue(fn () => \Dashed\DashedCore\Classes\AbTests\AbTests::recordGoal(\Dashed\DashedCore\Models\AbTest::GOAL_ORDER, $event->order, converted: false), report: false);
            });
        }

        if (class_exists(\Dashed\DashedEcommerceCore\Events\Orders\OrderMarkedAsPaidEvent::class)) {
            // De betaling komt vaak via een webhook, zonder browser: dan pas tellen.
            \Illuminate\Support\Facades\Event::listen(\Dashed\DashedEcommerceCore\Events\Orders\OrderMarkedAsPaidEvent::class, function ($event): void {
                rescue(fn () => \Dashed\DashedCore\Classes\AbTests\AbTests::markConverted($event->order), report: false);
            });
        }
    }

    public static function registreerBewaartermijnen(): void
    {
        // Revisies van pagina's, artikelen en andere CMS-items. Open concepten
        // en de nieuwste live revisie per record blijven altijd staan.
        cms()->registerRetention(
            Retention::make('revisions')
                ->label(__('Versies van inhoud'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__revisions')
                ->opruimer(new \Dashed\DashedCore\Retention\RevisiesOpruimer())
                ->termijn(
                    Termijn::make('revisions', 365, 'created_at')
                        ->label(__('Versies bewaren (dagen)'))
                        ->uitleg(__('Oudere versies worden verwijderd, behalve open concepten en de nieuwste live versie per item. Daarnaast blijven per item hooguit de nieuwste :aantal versies staan. Standaard: 365 dagen.', ['aantal' => (int) config('dashed-core.revisions.max_per_record', \Dashed\DashedCore\Retention\RevisiesOpruimer::STANDAARD_MAXIMUM)]))
                )
        );

        cms()->registerRetention(
            Retention::make('ab_test_conversions')
                ->label(__('Koppelingen van A/B-tests aan bestellingen en formulieren'))
                ->pakket('dashed-core', __('Algemeen'))
                ->tabel('dashed__ab_test_conversions')
                ->termijn(
                    Termijn::make('ab_test_conversions', 180, 'created_at')
                        ->label(__('A/B-testkoppelingen bewaren (dagen)'))
                        ->uitleg(__('Welke bestelling of inzending bij welke variant hoorde. De tellers van een test blijven staan. Standaard: 180 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('activity_log')
                ->label(__('Activiteitenlogboek'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('activity_log')
                ->opruimer(new ActivityLogOpruimer())
                ->termijn(
                    Termijn::make('activity_log', CleanupSettingsPage::DEFAULT_ACTIVITY_LOG_DAYS, 'created_at')
                        ->label(__('Bewaartermijn activiteitenlogboek (dagen)'))
                        ->uitleg(__('Wie wat wanneer wijzigde. Regels ouder dan dit aantal dagen worden verwijderd, behalve de nieuwste regel per record: die voedt de kolom "laatst bewerkt door". Standaard: 90 dagen.'))
                )
        );

        $maxMeldingen = (int) config('dashed-core.notifications.max_per_user', MeldingenOpruimer::STANDAARD_MAXIMUM);

        cms()->registerRetention(
            Retention::make('notifications')
                ->label(__('Meldingen'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('notifications')
                ->opruimer(new MeldingenOpruimer())
                ->termijn(
                    Termijn::make('notifications_read', CleanupSettingsPage::DEFAULT_NOTIFICATIONS_READ_DAYS, 'read_at')
                        ->label(__('Meldingen bewaren na lezen (dagen)'))
                        ->uitleg(__('Een melding die je hebt gezien verdwijnt dit aantal dagen na het lezen. Standaard: 14 dagen.'))
                        ->filter(fn ($query) => $query->whereNotNull('read_at'))
                )
                ->termijn(
                    Termijn::make('notifications', CleanupSettingsPage::DEFAULT_NOTIFICATIONS_DAYS, 'created_at')
                        ->label(__('Meldingen bewaren (dagen)'))
                        ->uitleg(
                            __('De harde grens, gelezen of niet. Zonder deze grens blijft een melding die niemand opent voor altijd staan. Standaard: 60 dagen.')
                            . ($maxMeldingen > 0 ? ' ' . __('Daarnaast blijven per persoon alleen de nieuwste :aantal meldingen staan.', ['aantal' => $maxMeldingen]) : '')
                        )
                        // Andersom zou de harde grens de leestermijn overbodig maken
                        // en zou een net gelezen melding eerder verdwijnen dan een
                        // die nooit geopend is. Deze regel stond op het oude
                        // formulier en wordt bewaakt door CleanupSettingsTest.
                        ->minstens('notifications_read')
                )
        );

        cms()->registerRetention(
            Retention::make('sent_emails')
                ->label(__('Verzonden e-mails'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__sent_emails')
                ->termijn(
                    Termijn::make('sent_emails', fn () => (int) config('dashed-core.sent_emails.retention_days', 90), 'created_at')
                        ->label(__('Verzonden e-mails bewaren (dagen)'))
                        ->uitleg(__('Het logboek met elke verzonden mail en zijn bezorgstatus. Standaard: 90 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('navigation_visits')
                ->label(__('Menugebruik per beheerder'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__navigation_visits')
                ->termijn(
                    Termijn::make('navigation_visits', \Dashed\DashedCore\Classes\NavigationUsage::WINDOW_DAYS, 'date')
                        ->label(__('Menugebruik bewaren (dagen)'))
                        ->uitleg(__('Hoe vaak elke beheerder een menu-item opent, per dag. Het menu sorteert op de laatste 90 dagen, dus langer bewaren verandert de volgorde niet. Standaard: 90 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('login_attempts')
                ->label(__('Inlogpogingen'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__login_attempts')
                ->termijn(
                    Termijn::make('login_attempts', 180, 'created_at')
                        ->label(__('Inlogpogingen bewaren (dagen)'))
                        ->uitleg(__('Elke gelukte, mislukte en geweigerde inlogpoging op het CMS, met IP-adres. Standaard: 180 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('trash')
                ->label(__('Prullenbak'))
                ->pakket('dashed-core', __('Systeem'))
                // Geen tabel: de opruimer loopt alle modellen in de prullenbak
                // af met purge aan, via het model (zie PrullenbakOpruimer).
                ->opruimer(new \Dashed\DashedCore\Retention\PrullenbakOpruimer())
                ->termijn(
                    Termijn::make('trash', \Dashed\DashedCore\Classes\Trash\Trash::PURGE_DAYS, 'deleted_at')
                        ->label(__('Prullenbak legen na (dagen)'))
                        ->uitleg(__('Verwijderde pagina\'s, artikelen, menu\'s, globale blokken en doorverwijzingen gaan daarna definitief weg. Producten, kortingscodes, formulieren en popups blijven staan. Standaard: 30 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('background_tasks')
                ->label(__('Achtergrondtaken'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__background_tasks')
                ->termijn(
                    Termijn::make('background_tasks', 30, 'updated_at')
                        ->label(__('Achtergrondtaken bewaren (dagen)'))
                        ->uitleg(__('Afgelopen exports, vertalingen en andere taken uit het takenicoon in de topbalk. Standaard: 30 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('reminders')
                ->label(__('Afgeronde herinneringen'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__reminders')
                ->termijn(
                    Termijn::make('reminders', 180, 'completed_at')
                        ->label(__('Afgeronde herinneringen bewaren (dagen)'))
                        ->uitleg(__('Herinneringen en taken die op afgerond staan. Open taken blijven altijd staan. Standaard: 180 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('integration_events')
                ->label(__('Synchronisaties van koppelingen'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__integration_events')
                ->termijn(
                    Termijn::make('integration_events', 30, 'created_at')
                        ->label(__('Synchronisaties van koppelingen bewaren (dagen)'))
                        ->uitleg(__('Gelukte en mislukte synchronisaties per koppeling, voor het scherm Koppelingen. Standaard: 30 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('webhook_deliveries')
                ->label(__('Webhook-bezorgingen'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__webhook_deliveries')
                ->termijn(
                    Termijn::make('webhook_deliveries', 30, 'created_at')
                        ->label(__('Webhook-bezorgingen bewaren (dagen)'))
                        ->uitleg(__('Elke verstuurde of mislukte webhook, met het antwoord van de ontvanger. Standaard: 30 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('not_found_page_occurrences')
                ->label(__('404-registraties'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__not_found_page_occurrences')
                ->opruimer(new NotFoundOccurrenceOpruimer())
                ->termijn(
                    Termijn::make('not_found_page_occurrences', 30, 'created_at')
                        ->label(__('404-registraties bewaren (dagen)'))
                        ->uitleg(__('Elke losse 404-treffer. De 404-pagina zelf blijft staan, maar het totaal en de laatste treffer worden opnieuw geteld over wat er overblijft en zakken dus mee. Standaard: 30 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('exports')
                ->label(__('Exports'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__exports')
                // Niet de generieke TabelOpruimer: die verwijdert rechtstreeks in
                // de database en slaat daarmee Export::deleting over, de listener
                // die het bestand van de opslag haalt. Zonder deze eigen opruimer
                // blijft elk opgeruimd exportbestand permanent op de opslag staan.
                ->opruimer(new ExportsOpruimer())
                ->termijn(
                    Termijn::make('exports', 365, 'created_at')
                        ->label(__('Exports bewaren (dagen)'))
                        ->uitleg(__('Gemaakte exportbestanden. Standaard: 365 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('personal_data_exports')
                ->label(__('AVG-exportbestanden'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__personal_data_requests')
                // Alleen het bestand gaat weg; het verzoek zelf blijft staan
                // als bewijs dat de inzage is gegeven.
                ->opruimer(new \Dashed\DashedCore\Retention\PersonalDataExportsOpruimer())
                ->termijn(
                    Termijn::make('personal_data_exports', 14, 'completed_at')
                        ->label(__('AVG-exportbestanden bewaren (dagen)'))
                        ->uitleg(__('Het ZIP-bestand van een inzageverzoek. Daarna wordt het bestand verwijderd; het verzoek blijft staan. Standaard: 14 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('failed_jobs')
                ->label(__('Mislukte taken'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('failed_jobs')
                ->opruimer(new FailedJobsOpruimer())
                ->termijn(
                    Termijn::make('failed_jobs', 30, 'failed_at')
                        ->label(__('Mislukte taken bewaren (dagen)'))
                        ->uitleg(__('Taken die definitief zijn mislukt. Na deze termijn is de foutmelding weg, dus zet hem niet te kort als je nog wilt kunnen uitzoeken wat er misging. Standaard: 30 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('scheduled_changes')
                ->label(__('Afgeronde geplande wijzigingen'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__scheduled_changes')
                ->termijn(
                    Termijn::make('scheduled_changes', 180, 'updated_at')
                        ->label(__('Afgeronde geplande wijzigingen bewaren (dagen)'))
                        ->uitleg(__('Uitgevoerde, teruggedraaide en geannuleerde wijzigingen. Wat nog gepland staat, nog terug moet of mislukt is, blijft altijd staan. Standaard: 180 dagen.'))
                        ->filter(fn ($query) => $query
                            ->whereIn('status', ['reverted', 'cancelled', 'applied'])
                            ->where(fn ($query) => $query->where('status', '!=', 'applied')->orWhereNull('revert_at')))
                )
        );

        cms()->registerRetention(
            Retention::make('bulk_edit_runs')
                ->label(__('Bulkbewerkingen'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__bulk_edit_runs')
                ->termijn(
                    Termijn::make('bulk_edit_runs', 90, 'created_at')
                        ->label(__('Bulkbewerkingen bewaren (dagen)'))
                        ->uitleg(__('Bulkbewerkingen met de oude waarden per record. Na deze termijn kan een bulkbewerking niet meer ongedaan gemaakt worden. Standaard: 90 dagen.'))
                )
        );

        cms()->registerRetention(
            Retention::make('short_link_clicks')
                ->label(__('Kliks op campagnelinks'))
                ->pakket('dashed-core', __('Systeem'))
                ->tabel('dashed__short_link_clicks')
                ->termijn(
                    Termijn::make('short_link_clicks', 730, 'date')
                        ->label(__('Kliks per dag op campagnelinks bewaren (dagen)'))
                        ->uitleg(__('Het aantal kliks per campagnelink per dag. Het totaal op de link zelf blijft staan. Standaard: 730 dagen.'))
                )
        );
    }

    public static function builderBlocks()
    {
        $defaultBlocks = [
            Block::make('header')
                ->label(__('Header'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('toptitle')
                        ->label(__('Top title')),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    cms()->editorField('subtitle', 'Sub titel'),
                    AppServiceProvider::getButtonRepeater('buttons', 'Buttons'),
                    mediaHelper()->field('image', 'Afbeelding'),
                ]),
            Block::make('header-2')
                ->label(__('Header 2'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    cms()->editorField('subtitle', 'Sub titel'),
                    AppServiceProvider::getButtonRepeater('buttons', 'Buttons'),
                    mediaHelper()->field('image', 'Afbeelding'),
                ]),
            Block::make('header-3')
                ->label(__('Header 3'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    cms()->editorField('subtitle')
                        ->label(__('Sub titel')),
                    AppServiceProvider::getButtonRepeater('buttons', 'Buttons'),
                    mediaHelper()->field('image', 'Afbeelding'),
                    Repeater::make('usps')
                        ->label(__('USPs'))
                        ->schema([
                            TextInput::make('title')
                                ->label(__('Titel'))
                                ->required(),
                            cms()->editorField('subtitle')
                                ->label(__('Subtitel'))
                                ->required(),
                            TextInput::make('icon')
                                ->label(__('Icoon'))
                                ->helperText(__('Lucide icons: https://lucide.dev/icons/, just paste the svg code here'))
                                ->required(),
                        ]),
                ]),
            Block::make('header-4')
                ->label(__('Header 4'))
                ->schema([
                    self::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    cms()->editorField('subtitle')
                        ->label(__('Subtitel')),
                    self::getButtonRepeater('buttons', 'Buttons'),
                    mediaHelper()->field('image', 'Achtergrond afbeelding', isImage: true),
                    mediaHelper()->field('image-2', 'Afbeelding 2', isImage: true),
                    mediaHelper()->field('image-3', 'Afbeelding 3', isImage: true),
                    mediaHelper()->field('image-4', 'Afbeelding 4', isImage: true),
                    Repeater::make('usps')
                        ->label(__('USPs'))
                        ->schema([
                            TextInput::make('title')
                                ->label(__('Titel'))
                                ->required(),
                            linkHelper()->field('url', true, 'URL'),
                            TextInput::make('icon')
                                ->label(__('Icoon'))
                                ->helperText(__('Lucide icons: https://lucide.dev/icons/, just paste the svg code here'))
                                ->required(),
                        ]),
                ]),
            Block::make('spacer')
                ->label(__('Spacer'))
                ->schema([]),
            Block::make('small-spacer')
                ->label(__('Kleine spacer'))
                ->schema([]),
            Block::make('content-with-image')
                ->label(__('Content with image'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    TextInput::make('subtitle')
                        ->label(__('Subtitel')),
                    Toggle::make('image-left')
                        ->label(__('Afbeelding links')),
                    cms()->editorField('content', 'Content'),
                    mediaHelper()->field('image', 'Afbeelding', isImage: true, required: true),
                    AppServiceProvider::getButtonRepeater('buttons', 'Buttons'),
                ]),
            Block::make('content')
                ->label(__('Content'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    Toggle::make('full-width')
                        ->label(__('Volledige breedte')),
                    cms()->editorField('content', 'Content')
                        ->required(),
                ]),
            Block::make('contact-form')
                ->label(__('Contact form'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    cms()->editorField('content', 'Content'),
                    Toggle::make('show_side_info')
                        ->default(true),
                    Forms::formSelecter(),
                    mediaHelper()->field('image', 'Afbeelding', isImage: true, required: true),
                ]),
            Block::make('usps-with-icon')
                ->label(__('USPs met iconen'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    Repeater::make('usps')
                        ->label(__('USPs'))
                        ->schema([
                            TextInput::make('title')
                                ->label(__('Titel'))
                                ->required(),
                            cms()->editorField('subtitle', 'Subtitel')
                                ->required(),
                            IconPicker::make('icon')
                                ->label(__('Icoon'))
                                ->required(),
                        ]),
                ]),
            Block::make('image-blocks-with-info')
                ->label(__('Afbeelding blokken met info'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    Repeater::make('blocks')
                        ->label(__('Blokken'))
                        ->schema([
                            TextInput::make('title')
                                ->label(__('Titel'))
                                ->required(),
                            TextInput::make('subtitle')
                                ->label(__('Subtitel'))
                                ->required(),
                            mediaHelper()->field('image', 'Afbeelding', isImage: true, required: true),
                            AppServiceProvider::getButtonRepeater('buttons', 'Buttons'),
                        ]),
                ]),
            Block::make('logo-cloud')
                ->label(__('Logo cloud'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    Repeater::make('logos')
                        ->label(__('Logos'))
                        ->minItems(0)
                        ->maxItems(100)
                        ->schema([
                            mediaHelper()->field('image', 'Afbeelding', required: true, isImage: true),
                            linkHelper()->field('url', true),
                        ]),
                ]),
            Block::make('team')
                ->label(__('Team'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->required(),
                    cms()->editorField('subtitle', 'Subtitel'),

                    Repeater::make('team')
                        ->label(__('Team'))
                        ->required()
                        ->minItems(1)
                        ->cloneable()
                        ->schema([
                            TextInput::make('name')
                                ->label(__('Naam'))
                                ->required(),
                            TextInput::make('function')
                                ->required()
                                ->label(__('Functie')),
                            mediaHelper()->field('image', 'Afbeelding', required: true, isImage: true),
                            mediaHelper()->field('image-2', 'Afbeelding 2', required: true, isImage: true),
                        ]),
                ]),
            Block::make('faq')
                ->label(__('FAQ'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel')),
                    TextInput::make('subtitle')
                        ->label(__('Subtitel')),
                    TextInput::make('columns')
                        ->numeric()
                        ->label(__('Aantal kolommen')),
                    Repeater::make('faqs')
                        ->label(__('FAQs'))
                        ->schema([
                            TextInput::make('title')
                                ->label(__('Titel'))
                                ->required(),
                            cms()->editorField('content', 'Content')
                                ->required(),
                        ]),
                ]),
            Block::make('maps-embed')
                ->label(__('Maps embed'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                ]),
            Block::make('html')
                ->label(__('HTML'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    Textarea::make('html')
                        ->label(__('HTML'))
                        ->required()
                        ->rows(5),
                ]),
            Block::make('media')
                ->label(__('Afbeelding / video'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    mediaHelper()->field('media', 'Afbeelding / video', isImage: true, required: true),
                    TextInput::make('max_width_number')
                        ->label(__('Max breedte'))
                        ->default(100)
                        ->integer()
                        ->minValue(0)
                        ->maxValue(10000),
                    Select::make('max_width_type')
                        ->label(__('Max breedte'))
                        ->default('%')
                        ->options([
                            'px' => 'px',
                            '%' => '%',
                        ]),
                    Select::make('align')
                        ->label(__('Uitlijning'))
                        ->default('center')
                        ->options([
                            'center' => __('Midden'),
                            'left' => __('Links'),
                            'right' => __('Rechts'),
                        ]),
                ]),
            Block::make('search-results-block')
                ->label(__('Zoekresultaten'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                ]),
            Block::make('reviews-with-content')
                ->label(__('Reviews met content'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    Toggle::make('hide_content')
                        ->label(__('Content verbergen'))
                        ->default(false),
                    TextInput::make('title')
                        ->label(__('Titel'))
                        ->visible(fn (Get $get) => ! $get('hide_content')),
                    TextInput::make('subtitle')
                        ->label(__('Subtitel'))
                        ->visible(fn (Get $get) => ! $get('hide_content')),
                    cms()->editorField('content', 'Content')
                        ->visible(fn (Get $get) => ! $get('hide_content')),
                    AppServiceProvider::getButtonRepeater('buttons', 'Buttons')
                        ->visible(fn (Get $get) => ! $get('hide_content')),
                    TextInput::make('amount_of_reviews')
                        ->label(__('Aantal reviews'))
                        ->numeric()
                        ->default(12),
                    Toggle::make('random_reviews')
                        ->label(__('Random reviews')),
                    Select::make('min_stars')
                        ->label(__('Minimaal aantal sterren'))
                        ->options([
                            0 => __('Alle reviews'),
                            1 => __('1 ster en hoger'),
                            2 => __('2 sterren en hoger'),
                            3 => __('3 sterren en hoger'),
                            4 => __('4 sterren en hoger'),
                            5 => __('5 sterren'),
                        ]),
                ]),
            Block::make('reviews-slider')
                ->label(__('Reviews slider'))
                ->schema([
                    AppServiceProvider::getDefaultBlockFields(),
                    TextInput::make('title')
                        ->label(__('Titel')),
                    AppServiceProvider::getButtonRepeater('buttons', 'Buttons'),
                    TextInput::make('amount_of_reviews')
                        ->label(__('Aantal reviews'))
                        ->numeric()
                        ->default(12),
                    Toggle::make('random_reviews')
                        ->label(__('Random reviews')),
                    Select::make('min_stars')
                        ->label(__('Minimaal aantal sterren'))
                        ->options([
                            0 => __('Alle reviews'),
                            1 => __('1 ster en hoger'),
                            2 => __('2 sterren en hoger'),
                            3 => __('3 sterren en hoger'),
                            4 => __('4 sterren en hoger'),
                            5 => __('5 sterren'),
                        ]),
                ]),
        ];

        cms()
            ->builder('blocks', $defaultBlocks);
    }

    public static function defaultPageBuilderBlocks()
    {
        $defaultBlocks = [
            Block::make('account-block')
                ->label(__('Account'))
                ->schema([]),
            Block::make('login-block')
                ->label(__('Login'))
                ->schema([]),
            Block::make('forgot-password-block')
                ->label(__('Wachtwoord vergeten'))
                ->schema([]),
            Block::make('reset-password-block')
                ->label(__('Reset wachtwoord'))
                ->schema([]),
            Block::make('password-protection-block')
                ->label(__('Wachtwoord beveiliging voor pagina\'s'))
                ->schema([]),
        ];

        cms()
            ->builder('blocks', $defaultBlocks);
    }

    public function configurePackage(Package $package): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        //        $this->loadViewsFrom(__DIR__ . '/../resources/views/frontend', 'dashed-core');

        $this->publishes([
            __DIR__.'/../resources/templates' => resource_path('views/'.config('dashed-core.site_theme', 'dashed')),
            __DIR__.'/../resources/component-templates' => resource_path('views/components'),
        ], 'dashed-templates');

        $this->publishes([
            __DIR__.'/../resources/views/docs' => resource_path('views/vendor/dashed-core/docs'),
        ], 'dashed-docs-views');

        cms()->registerSettingsPage(GeneralSettingsPage::class, 'Algemeen', 'cog', 'Algemene informatie van de website');
        cms()->registerSettingsPage(AccountSettingsPage::class, 'Account', 'user', 'Account instellingen van de website');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\AbTestSettingsPage::class, 'A/B-tests', 'beaker', 'Varianten van blokken tegen elkaar testen');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\DomainsSettingsPage::class, 'Domeinen', 'globe-alt', 'Welk domein bij welke site en taal hoort');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\SitesSettingsPage::class, 'Sites', 'building-storefront', 'Sites aanmaken en welke talen ze hebben');
        cms()->registerSettingsPage(SecuritySettingsPage::class, 'Beveiliging', 'shield-check', 'IP-beperking, automatisch uitloggen, beveiligingsmeldingen en verzoeklimieten');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\SecurityCheckPage::class, 'Beveiligingscheck', 'shield-exclamation', 'Wat er aan beveiliging aan of uit staat op deze installatie');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\SystemStatusPage::class, 'Systeemstatus', 'heart', 'Scheduler, wachtrij, migraties en productie-instellingen');
        cms()->registerSettingsPage(SEOSettingsPage::class, 'SEO', 'identification', 'SEO van de website');
        cms()->registerSettingsPage(BusinessProfileSettingsPage::class, 'Bedrijfsprofiel', 'building-office', 'Hoe je bedrijf in Google en andere zoekmachines staat; leeg is automatisch');
        cms()->registerSettingsPage(ImageSettingsPage::class, 'Afbeelding', 'photo', 'Afbeelding van de website');
        cms()->registerSettingsPage(CacheSettingsPage::class, 'Cache', 'photo', 'Cache van de website');
        cms()->registerSettingsPage(SearchSettingsPage::class, 'Search', 'magnifying-glass', 'Zoek instellingen van de website');
        cms()->registerSettingsPage(ExportSettingsPage::class, 'Exports', 'document-arrow-down', 'Bewaartermijn van exports instellen');
        cms()->registerSettingsPage(NotFoundPageSettingsPage::class, '404-pagina', 'exclamation-triangle', 'Bewaartermijn van 404-bezoeken instellen');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\CleanupSettingsPage::class, 'Opschonen', 'trash', 'Bewaartermijnen van alle aangemelde logboeken en tabellen');
        cms()->registerSettingsPage(EmailSettingsPage::class, 'E-mail', 'envelope', 'Kleuren en styling van verzonden e-mails');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\EmailSuppressionsPage::class, 'Geblokkeerde e-mailadressen', 'no-symbol', 'Adressen die Postmark blokkeert inzien en heractiveren');
        cms()->registerSettingsPage(NotificationSubscriptions::class, 'Mijn samenvattingen', 'envelope-open', 'Beheer welke periodieke samenvatting-mails je wilt ontvangen.');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\NotificationSettingsPage::class, 'Notificaties', 'bell', 'Telegram kanaal voor admin notificaties');
        cms()->registerSettingsPage(ReviewSettingsPage::class, 'Review', 'star', 'Review instellingen van de website');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\ContentApprovalSettingsPage::class, 'Goedkeuring', 'check-badge', 'Goedkeuringsstroom voor pagina\'s en artikelen per site');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\AnnouncementBarSettingsPage::class, 'Actiebalken', 'megaphone', 'Actiebalken met countdown bovenaan de site aan- of uitzetten');
        cms()->registerSettingsPage(\Dashed\DashedCore\Filament\Pages\Settings\SatisfactionSettingsPage::class, 'Klanttevredenheid', 'face-smile', 'Eén vraag na een chatgesprek en na levering, standaard uit');

        $package
            ->name(static::$name)
            ->hasTranslations()
            ->hasConfigFile([
                'filament',
                'filament-spatie-laravel-translatable-plugin',
                'filament-forms-tinyeditor',
                //                'filament-tiptap-editor',
                'filesystems',
                'file-manager',
                'livewire',
                'laravellocalization',
                'flare',
                'dashed-core',
                //                'seo',
                'activitylog',
                'dashed-settings',
                'webhooks',
                'dashed-content-studio',
            ])
            ->hasRoutes([
                'frontend',
            ])
            ->hasViews()
            ->hasAssets()
            ->hasCommands([
                CreateAdminUser::class,
                CmsIpAllowlistCommand::class,
                \Dashed\DashedCore\Commands\LockUserCommand::class,
                \Dashed\DashedCore\Commands\SetPasswordCommand::class,
                \Dashed\DashedCore\Commands\ClearResponseCacheCommand::class,
                \Dashed\DashedCore\Commands\RefreshAnnouncementBarCacheCommand::class,
                InstallCommand::class,
                UpdateCommand::class,
                InvalidatePasswordResetTokens::class,
                CleanupOldExports::class,
                CleanupOldNotFoundPageOccurrences::class,
                CleanupExpiredRedirects::class,
                CreateSitemap::class,
                CreateVisitableModel::class,
                SyncGoogleReviews::class,
                CreateDefaultPages::class,
                ReplaceEditorStringsInFiles::class,
                MigrateToV4::class,
                MigrateDatabaseToV4::class,
                AuditSettingsCommand::class,
                ReplayWebhookCommand::class,
                GenerateFaviconsCommand::class,
                DispatchSummaryMailsCommand::class,
                \Dashed\DashedCore\Commands\CheckIntegrationsHealth::class,
                RebuildSearchIndexCommand::class,
                \Dashed\DashedCore\Commands\PruneSentEmailsCommand::class,
                \Dashed\DashedCore\Commands\ScrubSentEmailsCommand::class,
                \Dashed\DashedCore\Commands\PruneActivityLogCommand::class,
                \Dashed\DashedCore\Commands\PruneNotificationsCommand::class,
                \Dashed\DashedCore\Commands\PruneCommand::class,
                \Dashed\DashedCore\Commands\RetryWebhooksCommand::class,
                \Dashed\DashedCore\Commands\RunScheduledChangesCommand::class,
                \Dashed\DashedCore\Commands\SendScheduledReportsCommand::class,
            ]);

    }

    public static function createDefaultPages(): void
    {
        if (! Page::where('is_home', 1)->count()) {
            $page = new Page();
            foreach (Locales::getActivatedLocalesFromSites() as $locale) {
                $page->setTranslation('name', $locale, 'Home');
                $page->setTranslation('slug', $locale, 'home');
            }
            $page->is_home = 1;
            $page->save();

            $page = new Page();
            foreach (Locales::getActivatedLocalesFromSites() as $locale) {
                $page->setTranslation('name', $locale, 'Contact');
                $page->setTranslation('slug', $locale, 'contact');
            }
            $page->save();
        }

        if (! Customsetting::get('search_page_id')) {
            $page = new Page();
            foreach (Locales::getActivatedLocalesFromSites() as $locale) {
                $page->setTranslation('name', $locale, 'Zoek resultaten');
                $page->setTranslation('slug', $locale, 'zoeken');
                $page->setTranslation('content', $locale, [
                    [
                        'data' => [
                            'in_container' => true,
                            'top_margin' => true,
                            'bottom_margin' => true,
                            'title' => 'Zoekresultaten',
                        ],
                        'type' => 'search-results-block',
                    ],
                ]);
            }
            $page->save();
            Customsetting::set('search_page_id', $page->id);
        }

        if (! Customsetting::get('login_page_id')) {
            $page = new Page();
            foreach (Locales::getActivatedLocalesFromSites() as $locale) {
                $page->setTranslation('name', $locale, 'Login');
                $page->setTranslation('slug', $locale, 'login');
                $page->setTranslation('content', $locale, [
                    [
                        'data' => [
                            'in_container' => true,
                            'top_margin' => true,
                            'bottom_margin' => true,
                        ],
                        'type' => 'login-block',
                    ],
                ]);
            }
            $page->save();

            Customsetting::set('login_page_id', $page->id);
        }

        if (! Customsetting::get('account_page_id')) {
            $page = new Page();
            foreach (Locales::getActivatedLocalesFromSites() as $locale) {
                $page->setTranslation('name', $locale, 'Account');
                $page->setTranslation('slug', $locale, 'account');
                $page->setTranslation('content', $locale, [
                    [
                        'data' => [
                            'in_container' => true,
                            'top_margin' => true,
                            'bottom_margin' => true,
                        ],
                        'type' => 'account-block',
                    ],
                ]);
            }
            $page->save();

            Customsetting::set('account_page_id', $page->id);

            $page->metadata()->create([
                'noindex' => true,
            ]);
        }

        if (! Customsetting::get('forgot_password_page_id')) {
            $page = new Page();
            foreach (Locales::getActivatedLocalesFromSites() as $locale) {
                $page->setTranslation('name', $locale, 'Wachtwoord vergeten');
                $page->setTranslation('slug', $locale, 'wachtwoord-vergeten');
                $page->setTranslation('content', $locale, [
                    [
                        'data' => [
                            'in_container' => true,
                            'top_margin' => true,
                            'bottom_margin' => true,
                        ],
                        'type' => 'forgot-password-block',
                    ],
                ]);
            }
            $page->save();

            Customsetting::set('forgot_password_page_id', $page->id);
        }

        if (! Customsetting::get('reset_password_page_id')) {
            $page = new Page();
            foreach (Locales::getActivatedLocalesFromSites() as $locale) {
                $page->setTranslation('name', $locale, 'Reset wachtwoord');
                $page->setTranslation('slug', $locale, 'reset-wachtwoord');
                $page->setTranslation('content', $locale, [
                    [
                        'data' => [
                            'in_container' => true,
                            'top_margin' => true,
                            'bottom_margin' => true,
                        ],
                        'type' => 'reset-password-block',
                    ],
                ]);
            }
            $page->save();

            Customsetting::set('reset_password_page_id', $page->id);

            $page->metadata()->create([
                'noindex' => true,
            ]);
        }
    }
}
