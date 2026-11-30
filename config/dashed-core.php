<?php

return [
    'show_default_user_resource' => true,
    'default_auth_pages_enabled' => true,

    'sent_emails' => [
        'enabled' => env('DASHED_SENT_EMAILS_ENABLED', true),
        'retention_days' => (int) env('DASHED_SENT_EMAILS_RETENTION_DAYS', 90),
        'track_opens_clicks' => env('DASHED_SENT_EMAILS_TRACK', true),
        // eigen = meten op het eigen domein, postmark = via track.pstmrk.it, uit = niet meten.
        'tracking' => env('DASHED_MAIL_TRACKING', 'eigen'),
        'postmark_webhook_secret' => env('POSTMARK_WEBHOOK_SECRET'),
        // Mails waarvan de body nooit in het logboek komt (alleen metadata):
        // ze bevatten per definitie een wachtwoord, code of inloglink.
        'withhold_body_for' => [
            \Dashed\DashedCore\Mail\NewAdminAccountMail::class,
            \Dashed\DashedCore\Mail\PasswordResetMail::class,
            \Illuminate\Auth\Notifications\ResetPassword::class,
            'Filament\\Auth\\Notifications\\ResetPassword',
            'Filament\\Auth\\MultiFactor\\Email\\Notifications\\VerifyEmailAuthentication',
        ],
        // Mailgegevens met deze naam worden in de body van elke andere mail gemaskeerd.
        'secret_keys' => ['password', 'plaintextPassword', 'pin', 'code', 'otp', 'token', 'secret', 'passwordResetToken'],
        // Querystring-parameters in links waarvan de waarde wordt weggehaald.
        'secret_query_params' => ['token', 'signature', 'passwordResetToken', 'code', 'otp'],
    ],

    'notifications' => [
        // Hoeveel meldingen (het belletje in het CMS) er per persoon blijven
        // staan; dashed:prune haalt de oudste daarboven weg. 0 = geen grens.
        'max_per_user' => (int) env('DASHED_NOTIFICATIONS_MAX_PER_USER', 50),
    ],

    'revisions' => [
        // Hoeveel gesloten versies er per item (pagina, artikel) blijven
        // staan; dashed:prune haalt de oudste daarboven weg. Open concepten
        // en de nieuwste live versie tellen niet mee. 0 = geen grens.
        'max_per_record' => (int) env('DASHED_REVISIONS_MAX_PER_RECORD', 50),
    ],

    'seo' => [
        // Blocktypes waarvan de vragen in de FAQPage van de pagina komen
        // (FaqSchema); dashed-marketing leest dezelfde lijst voor zijn audit.
        'faq_block_types' => ['faq'],
    ],

    'blocks' => [
        'disable_caching' => env('DISABLE_BLOCK_CACHING', false),
        'caching_disabled' => [
            'contact-form',
        ],
        'relations' => [
            \Dashed\DashedPages\Models\Page::class => [ //if this model is updated, clear all blocks defined below
                'id' => 0,//or '*' for all or array of ids
                'blocks' => [ //Blocknames to clear
                    'block-name',
                ],
            ],
        ],
    ],

    'response_cache_enabled' => env('RESPONSE_CACHE_ENABLED', false),

    // Waar de pagina's van de responsecache staan (Classes\Caching\ResponseCacheStore). 'auto': met
    // cache-tags (redis) in de standaardstore; zonder tags (file, database) in een eigen file-store
    // die in één keer leeg gaat bij elke flush, bij cache:clear en elke nacht. 'tags' of 'own' dwingt af.
    'response_cache_store' => env('RESPONSE_CACHE_STORE', 'auto'),
    'response_cache_path' => env('RESPONSE_CACHE_PATH'),

    'edge_purge' => [
        // Minimaal aantal seconden tussen twee Cloudflare zone-purges per site.
        // Binnen een venster gaat de eerste purge meteen door en volgt er hooguit
        // één naloper, zodat de laatste wijziging alsnog landt. Op 0 zetten
        // schakelt de throttle uit; elke wijziging purgt dan weer de hele zone.
        'window_seconds' => (int) env('DASHED_EDGE_PURGE_WINDOW_SECONDS', 300),
    ],

    // Korte campagnelinks (/k/{code}) sturen alleen door naar de eigen site:
    // de hosts van TrustedHosts. Andere hosts, bijvoorbeeld een webshop op
    // een eigen domein, komen hier expliciet bij, komma-gescheiden en exact.
    'short_links' => [
        'allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('DASHED_SHORT_LINK_HOSTS', ''))))),
    ],

    // Welke Host-headers dit systeem mogen aanspreken, naast de host van
    // APP_URL en de site_url per site. Exact, zonder schema, komma-gescheiden;
    // bijvoorbeeld een staging-domein. Zie Middleware\TrustedHosts.
    'trusted_hosts' => [
        'extra' => array_values(array_filter(array_map('trim', explode(',', (string) env('DASHED_TRUSTED_HOSTS', ''))))),
        // null: zoals Laravel zelf, afdwingen buiten local en buiten tests.
        // Op false zetten is de ontsnapping als een uitrol zichzelf buitensluit
        // (verkeerde APP_URL); op true dwingt ook lokaal en in tests af.
        'enforce' => env('DASHED_TRUSTED_HOSTS_ENFORCE'),
    ],

    // Wachtwoordeisen, overal waar een wachtwoord gezet wordt (website en CMS),
    // via Password::defaults(). Inloggen met een bestaand korter wachtwoord
    // blijft werken; de eis geldt bij het kiezen van een nieuw wachtwoord.
    'passwords' => [
        'min_length' => (int) env('DASHED_PASSWORD_MIN_LENGTH', 8),
        // Alleen in productie: controle tegen bekende datalekken (HaveIBeenPwned,
        // k-anonimiteit, het wachtwoord zelf gaat de deur niet uit).
        'uncompromised' => env('DASHED_PASSWORD_UNCOMPROMISED', true),
    ],

    // HTTP-beveiligingsheaders op elk antwoord (website en CMS). Een header op
    // null of een lege string wordt niet gezet. HSTS gaat alleen mee over
    // https en buiten local. Zie Middleware\SecurityHeaders.
    'security_headers' => [
        'enabled' => env('DASHED_SECURITY_HEADERS', true),
        'strict_transport_security' => env('DASHED_HSTS', 'max-age=31536000; includeSubDomains'),
        'x_frame_options' => env('DASHED_X_FRAME_OPTIONS', 'SAMEORIGIN'),
        'x_content_type_options' => env('DASHED_X_CONTENT_TYPE_OPTIONS', 'nosniff'),
        'referrer_policy' => env('DASHED_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'permissions_policy' => env('DASHED_PERMISSIONS_POLICY', 'camera=(), microphone=(), geolocation=(), payment=(self)'),
    ],

    // Proxy's waarvan X-Forwarded-For en X-Forwarded-Proto vertrouwd worden.
    // Komma-gescheiden adressen of reeksen, of * voor elke proxy. Verplicht
    // achter Cloudflare of een load balancer, anders ziet de applicatie het
    // adres van de proxy: dan werkt de IP-lijst van het CMS niet zoals
    // bedoeld, delen alle bezoekers een verzoeklimiet, en is elke link http.
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('DASHED_TRUSTED_PROXIES', ''))))),

    // Uploads door bezoekers zonder paneelrechten (Security\Uploads\UploadPolicy).
    // guard_mode: off | log (alleen loggen welke componenten en types gasten
    // gebruiken) | enforce (niet-aangemelde componenten 403, alleen guest_mimes).
    // svg/html/xml/js/uitvoerbaar is voor gasten altijd geweigerd behalve in "off".
    // dashed:uploads-sweep ruimt livewire-tmp op en zet bestanden met PHP-inhoud
    // in storage/app/upload-quarantine (melding 'Verdachte upload'); mappen
    // relatief aan storage/app.
    'uploads' => [
        'guard_mode' => env('DASHED_UPLOAD_GUARD', 'log'),
        'guest_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'avif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'],
        'guest_blocked_extensions' => \Dashed\DashedCore\Security\Uploads\UploadPolicy::DEFAULT_GUEST_BLOCKED_EXTENSIONS,
        'guest_max_kb' => null,
        // Componenten zonder AcceptsGuestUploads die gasten toch mogen gebruiken (class-names).
        'guest_components' => [],
        // Privé opslag voor bestanden van bezoekers (Security\Uploads\PrivateUploads).
        // Leeg: de DigitalOcean/S3-disk "dashed" of "spaces" als die er is, anders "local".
        'private_disk' => env('DASHED_PRIVATE_UPLOAD_DISK'),
        // Bestaande publieke bestanden (formulieren, product-extra's, chat) bij de
        // migraties verhuizen naar de privé opslag; standaard alleen in productie.
        'privatize_existing_on_migrate' => env('DASHED_PRIVATIZE_UPLOADS_ON_MIGRATE', env('APP_ENV') === 'production'),
        'rate_limit' => [
            'guest_per_minute' => 30,
            'panel_per_minute' => 120,
        ],
        'sweep' => [
            'enabled' => env('DASHED_UPLOAD_SWEEP', true),
            'directories' => ['livewire-tmp', 'public', 'private-uploads'],
            'tmp_max_age_hours' => 24,
            'recent_hours' => 3,
        ],
    ],

    // Ontvangers van beveiligingsmeldingen (login vanaf nieuw IP, mislukte
    // inlogpoging op een beheerdersaccount). Gezet in .env, komma-gescheiden:
    // dan gaan die meldingen uitsluitend hierheen en telt de lijst bij
    // Instellingen, Beveiliging niet meer mee. Zo kan iemand met toegang tot
    // het CMS de meldingen niet omleiden. Leeg: die lijst, en zonder lijst
    // alle superadmins. Zie Classes\SecurityAlerts.
    'security_alert_recipients' => array_values(array_filter(array_map('trim', explode(',', (string) env('SECURITY_ALERT_RECIPIENTS', ''))))),

    'dashed_cms' => [
        'path' => env('DASHED_CMS_PATH', 'dashed'),
        'primary_color' => env('DASHED_CMS_PRIMARY_COLOR', '#00D2CD'),
        // Op false: geen wachtwoord-vergeten in het CMS-panel (routes en link
        // op het loginscherm verdwijnen; er gaan geen resetmails meer uit).
        'password_reset_enabled' => env('DASHED_CMS_PASSWORD_RESET_ENABLED', true),
        // 'dashed' is de Dashed-huisstijl (donkere zijbalk met merkblok, kleur
        // in tegels en tabs, eigen inlogpagina); 'classic' is de kale
        // Filament-stijl.
        'layout' => env('DASHED_CMS_LAYOUT', 'dashed'),
    ],

    'site_theme' => env('SITE_THEME', 'dashed'),
    'site_id' => env('DASHED_SITE_ID'),

    'performance' => [
        'lazy_images_default' => env('DASHED_PERF_LAZY_IMAGES', true),
        'lazy_images_first_eager_count' => (int) env('DASHED_PERF_LAZY_FIRST_EAGER', 3),
        'defer_third_party_scripts' => env('DASHED_PERF_DEFER_SCRIPTS', true),
        'page_cache_enabled' => env('DASHED_PERF_PAGE_CACHE', false),
        'image_pipeline_v2' => env('DASHED_PERF_IMAGE_V2', false),
        'font_self_hosted' => env('DASHED_PERF_FONT_SELF', false),
    ],

    // Een verwijderde pagina krijgt per taal een 301 naar een opvolger of anders een 410
    // (RedirectDeletedModelUrlsJob). after_delete: [Modelklasse => invokable klasse met
    // __invoke(Model $model, string $locale): ?string] voor de opvolger.
    'redirects' => [
        'on_delete' => env('DASHED_REDIRECTS_ON_DELETE', true),
        'after_delete' => [],
    ],

    // Verzoeken die nooit een pagina zijn krijgen via de fallback een kale 404,
    // na één controle op een bestaande redirect (RejectNonPageRequests). Bewust
    // niet erbij: html, pdf en txt. Dat zijn echte oude links die een beheerder
    // in het 404-logboek wil zien en wil kunnen doorverwijzen.
    'non_page_requests' => [
        'enabled' => env('DASHED_NON_PAGE_REQUESTS', true),
        'extensions' => [
            'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'asp', 'aspx', 'jsp', 'cgi',
            'env', 'ini', 'conf', 'cfg', 'yml', 'yaml', 'log', 'git',
            'sql', 'zip', 'tar', 'gz', 'tgz', 'rar', '7z', 'bak', 'old', 'orig', 'swp',
            'json', 'map', 'xml', 'js', 'mjs', 'css',
            'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'eot',
        ],
        'path_prefixes' => [
            'wp-admin', 'wp-content', 'wp-includes', 'wp-json',
            'node_modules', 'cgi-bin', 'phpmyadmin',
        ],
    ],

    // Initialen-avatar voor gebruikers zonder eigen foto (/user-avatar/{initials}).
    // Omgevingen die altijd noindex en een robots.txt met "Disallow: /" krijgen (naast local).
    'noindex_environments' => ['staging', 'acceptance', 'acceptatie'],

    'avatar' => [
        'background' => env('DASHED_AVATAR_BACKGROUND', '#b4e6ce'),
        'text' => env('DASHED_AVATAR_TEXT', '#30545B'),
        'font_family' => '\'DM Serif Display\', \'DM Serif Text\', Georgia, serif',
    ],

    // Taal van de beheeromgeving. Bewust los van APP_LOCALE: dat is de taal
    // van de inhoud, en een project als rechargehamster heeft daar 'en'.
    'admin_locale' => env('DASHED_ADMIN_LOCALE', 'nl'),

    // Talen die een beheerder op zijn profiel kan kiezen. De labels zijn
    // onvertaald: wie de verkeerde taal ziet, moet zijn eigen taal herkennen.
    'admin_locales' => [
        'nl' => 'Nederlands',
        'en' => 'English',
    ],

    // /llms.txt per site (LlmsTxt). Aan of uit per site bij Instellingen, SEO
    // (`llms_txt_enabled`, standaard uit); dit zijn alleen de grenzen.
    'llms_txt' => [
        'max_links_per_section' => (int) env('DASHED_LLMS_TXT_MAX_LINKS', 50),
        'cache_seconds' => (int) env('DASHED_LLMS_TXT_CACHE_SECONDS', 3600),
    ],
];
