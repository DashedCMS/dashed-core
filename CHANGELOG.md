# Changelog

All notable changes to `Dashed core` will be documented in this file.

## v4.140.0 - 2026-12-11

### Added
- Redirects en 404-logs hebben een optionele `host`: een redirect met een domein geldt alleen daar, zonder domein overal. Een slugwijziging maakt de redirect voor het domein van de taal. Migratie `add_host_to_redirects_and_not_found_pages`.

## v4.139.0 - 2026-12-11

### Fixed
- Redirects en de URL-geschiedenis bewaren alleen pad en query (`LocaleUrl::path()`): een slugwijziging op een taal met eigen domein maakte een redirect met een absolute URL die nooit matchte.

### Added
- `LocaleUrl::cacheScope()`: sleutelstuk voor caches met een URL erin, zodat het domein meetelt.

## v4.138.0 - 2026-12-11

### Changed
- Een taal zonder eigen domein (Engels bij Lovora) woont op het domein van de eerste taal. Een `/en/pad` op het domein van een andere taal gaat met een 301 naar dat domein, `getUrl()` geeft daar een absolute URL op het thuisdomein (hreflang, taalwissel), en de sitemap van het thuisdomein krijgt een eigen bestand voor die taal.

## v4.137.0 - 2026-12-11

### Added
- Sites aanmaken, hernoemen, talen kiezen en uitzetten in het CMS (Instellingen, Sites, `dashed__sites`); sites uit code blijven de basis en worden samengevoegd via `SiteRegistry`.
- `Sites::forceActive()` voor een tijdelijke site boven de host (de kassa).
- E-mailhuisstijl en meldingen (Telegram, samenvattingen) per site, en `EmailRenderer`, `SummaryMail` en `TelegramChannel` accepteren een site.

### Changed
- `Sites` en `Locales` lezen de sites via `SiteRegistry`.

## v4.136.1 - 2026-12-11

### Fixed
- Engelse vertalingen en sleutels van het scherm Domeinen en de Beveiligingscheck-rij "Eigen domeinen" in `resources/lang`.

## v4.136.0 - 2026-12-11

### Added
- Een eigen domein per taal of per site, met één beheer (Instellingen, Domeinen, alleen superadmin). De site en taal volgen de host; een taal met een eigen domein toont geen prefix in het pad en `/nl/pad` gaat met een 301 naar het domein van die taal. Zonder rijen verandert er niets. Zie `docs/claude/domeinen.md` in de monorepo.
- Sitemap, `robots.txt`, paginacache, bedrijfsschema, canonical, hreflang en mail-URL's per host; `TrustedHosts` laat de hosts uit `dashed__site_domains` toe.
- `Sites::withOrderOrigin()` voor links naar de betaalprovider en de klant op het domein van de bestelling.
- Beveiligingscheck-rij "Eigen domeinen" met een waarschuwing als `SESSION_DOMAIN` gevuld is.

### Fixed
- `Sites::getActive()` negeerde `DASHED_SITE_ID` (las `dashed_site_id` in plaats van `site_id`).
- De taalwisselaar zonder model geeft het domein van de doeltaal in plaats van een prefix.

Migratie: `dashed__site_domains`.

## v4.135.3 - 2026-12-10

### Fixed
- De mail "vernieuw de Google Maps Places key" bevat nu de stappen met links naar Google Cloud en een link naar Instellingen, Algemeen in het CMS, in plaats van alleen een verwijzing naar de knop "Verkrijg een key".

## v4.135.2 - 2026-12-09

### Fixed
- De homepage kreeg `noindex, follow` en verdween uit de sitemap als hij in de instellingen als account-, login-, zoek-, wachtwoord- of 404-pagina was gekozen (`RobotsDecision::isRegisteredNoindexPage()`). De homepage telt daar niet meer mee.

## v4.135.1 - 2026-12-09

### Fixed
- `RobotsDecision`: een query-string met 900 of meer parameters (bots) gooide een `parse_str()`-warning boven `max_input_vars`; zo'n URL krijgt nu noindex zonder te parsen.

## v4.135.0 - 2026-12-07

### Added
- Gastuploads en privé-opslag: GLB (`model/gltf-binary`) wordt geaccepteerd en als download geserveerd (extensie op naam als finfo `bin` meldt).

## v4.134.5 - 2026-12-07

### Fixed
- S3-disk `dashed` (DO Spaces): `Storage::exists()` doet alleen nog een HEAD en geen `ListObjectsV2`-fallback meer voor ontbrekende bestanden. Die list-aanroep bleef op Spaces hangen, waardoor order-, factuur- en pakbonpagina's 20s+ duurden en php-fpm volliep. Uitzetten kan met `head_only_exists => false` op de disk, andere S3-disks kunnen het aanzetten met `true`.

## v4.134.4 - 2026-12-07

### Fixed
- Privé-opslag van gastuploads (`PrivateUploads`): STL, OBJ en 3MF worden opgeslagen (extensie op naam als finfo `bin`, `txt` of `zip` meldt) en als download geserveerd.

## v4.134.3 - 2026-12-07

### Fixed
- Gastuploads: STL (binair en ASCII), OBJ en 3MF worden niet meer geweigerd als onbekend bestandstype (finfo meldt `bin`, `text/plain` of `zip`). De drie extensies staan nu in de standaard `guest_mimes`; `svg`, `html` en servercode blijven geblokkeerd.

## v4.134.2 - 2026-12-06

### Fixed
- Foutpagina's: een 404 op een url met een slash aan het eind (zoals `/storage/app/x/`) liet `$favicon` ongedefinieerd, waardoor elke themed foutpagina faalde en gemeld werd. De frontendvariabelen worden nu gedeeld vanaf de url zonder slash.

## v4.134.1 - 2026-12-01

### Fixed
- Fouten gaan naar Flare op elke site: dashed-core registreert de Flare-callback (`Flare::handles()`) zelf zodra de exception handler er is, ook zonder die regel in `bootstrap/app.php`. Heeft de site hem al (in `bootstrap/app.php` of een eigen `Handler`), dan blijft het bij die ene, dus geen dubbele meldingen. Werkt met spatie/laravel-flare v1 tot v3 (`Classes\FlareReporting`). Zonder `FLARE_KEY` in `.env` blijft Flare stil.

## v4.134.0 - 2026-12-01

### Added
- `/llms.txt` per site voor AI-systemen, standaard uit (Instellingen, SEO: `llms_txt_enabled`, `llms_txt_intro`). Pakketten melden secties aan via de haak `llmsTxtSections`.

### Fixed
- Sitemap: een taal met meer dan 10.000 URL's gaat verder in `sitemap-{taal}-2.xml`, het eerste deel houdt zijn naam, oude delen worden opgeruimd. x-default wijst naar de standaardtaal zoals in de head, en de talen komen van de actieve site.
- Pagina 2 en verder van een overzicht krijgt een eigen titel (`Titel - Pagina 2`, vertaalbaar) en hreflang met `?page=N`; de 404-titel is vertaald.
- Opslaan op het SEO-scherm gaf een ErrorException.
- UrlGuard weigert IPv6-vormen met een verpakt IPv4-adres; de lege koppelingenpagina toetst op de superadmin-vlag.
- Toegankelijkheid: leesbare huisstijlkleur en zichtbare focus op de losse foutpagina's, en labels, foutmeldingen, skiplink, menuknop en landmarks in de starttemplates.
- Webhooks: een melding die met 503 terugkwam wordt bij de herkansing van de PSP verwerkt in plaats van met een 204 weggezet.
- Tabelvoorkeuren onthouden geen datums in filters meer; oude opgeslagen datums worden bij het terugzetten gewist.

## v4.133.0 - 2026-11-30

### Added
- Formulierpixel: een event-ID met voorvoegsel `sub_` (nieuwsbriefformulier, gezet door dashed-ecommerce-core ≥ v4.240.0) gaat als `Subscribe` in plaats van `Contact`, met hetzelfde event-ID voor de ontdubbeling.

## v4.132.2 - 2026-11-30

### Fixed
- Wachtwoord-reset van het CMS-paneel: de resetmail kreeg geen afzender en viel terug op `mail.from`. Stond `MAIL_FROM_ADDRESS` leeg, dan weigerde Symfony de mail ("An email must have a From or a Sender header") en kwam er geen link aan. De mail gebruikt nu, net als de MFA-codemail, het afzenderadres en de sitenaam uit de algemene instellingen (`CmsResetPasswordNotification`).

## v4.132.1 - 2026-11-30

### Fixed
- `IsVisitable::getUrl()`: het taalvoorvoegsel telt alleen als heel segment. Een slug die met de taalcode begint (`/demnaechst`, `/energie-test`) kreeg geen `/de` of `/en` en gaf een 404 in sitemap en hreflang. Stond in de lokale fix voor v4.129.2, maar die commit is nooit gepusht.

## v4.132.0 - 2026-11-30

### Added
- Sitemaphaak `sitemapUrls`: `cms()->builder('sitemapUrls', [fn (\Spatie\Sitemap\Sitemap $sitemap, array $locales) => $sitemap->add(Url::create(url('/poppetje')))])` voegt losse URL's toe die bij geen routeModel horen. De callback voegt zelf toe, een returnwaarde wordt genegeerd (`Sitemap::addHookedUrls()`). URL's zonder taalprefix komen in de sitemap van de standaardtaal, `/de/...` in `sitemap-de.xml`.
- Bedrijfsprofiel: instelling "Reviews in het bedrijfsschema" (`business_rating_source`: `all` standaard, `own` alleen eigen reviews met provider own of leeg, `none` geen aggregateRating en geen review). Bij `own` en `none` ook geen terugval op de Google Maps-score.
- Bedrijfsprofiel: instelling "Oprichtingsdatum" (`business_founding_date`, jaar of datum) wordt `foundingDate` in het organisatieschema.

### Changed
- Organisatieschema: `addressCountry` als ISO-code ("Nederland" wordt "NL") en een Nederlands telefoonnummer in E.164 ("085 - 732 69 02" wordt "+31857326902"), ook in `contactPoint` (`Seo\SchemaValues`). De opgeslagen instellingen blijven ongewijzigd.

## v4.131.0 - 2026-11-29

- Uploadmelding: bij een geweigerde gastupload naar een niet-aangemeld onderdeel staan nu naam, grootte en type van de bestanden in de melding (`UploadGate::fileSummary()`, uit Livewire's fileInfo van `_startUpload`; ingekort, zonder stuurtekens, hoogstens vijf). Het bestand zelf komt bij zo'n weigering nooit op de server. "Actie" zegt in modus log nu "Alleen gelogd, upload doorgelaten" in plaats van "Alleen geweigerd".

## v4.130.2 - 2026-11-29

### Fixed
- Gastuploads met de extensie `.bin`, of met inhoud die finfo niet herkent (`application/octet-stream`), worden altijd geweigerd, in elke modus. Vroeger kwam een onbekend bestand met een toegestane naam (bv. `fake.png`) door via de terugval voor heic/avif; die terugval geldt nu alleen nog voor heic, heif en avif. Telt mee in de uploadaanval-detectie. Livewire's eigen opslagnaam (`...-.bin`) wordt niet geraakt.

## v4.130.1 - 2026-11-29

### Fixed
- `LockUserAction` (ook `dashed:lock-user`, de "dit was ik niet"-link en de automatische blokkade bij een uploadaanval) liep stuk op een installatie zonder tabel `personal_access_tokens`, nadat het wachtwoord al was gereset. API-sleutels worden nu alleen ingetrokken als die tabel bestaat.
- PHP 8.4-deprecations in `CMSManager::class()` en `CMSManager::isCMSRoute()` (impliciet nullable parameter).

## v4.130.0 - 2026-11-29

### Added
- Uploadaanvallen detecteren (`Security\Uploads\UploadAbuseMonitor`): geweigerde uploads van bezoekers en klanten worden per IP en per account geteld. Servercode (php e.d.) of een geknutselde upload-aanroep geeft meteen een melding van de nieuwe soort "Uploadaanval" en blokkeert het account (`LockUserAction`, uitgelogd); andere weigeringen geven een melding vanaf 3 binnen 60 minuten. Drempel, venster en blokkeren zijn instelbaar onder Instellingen, Beveiliging, "Uploadaanvallen". Beheerders vallen er nooit onder.
- Validatieregel `Rules\NotReservedEmailDomain`: weigert adressen op gereserveerde domeinen (example.com/.net/.org/.edu, *.test, *.invalid, *.localhost, *.local, ...). Staat op de frontend-registratie (`Login::register`). Vertaling: `reserved-email-domain` in groep `validation`.

### Fixed
- Servercode-extensies (php, phtml, phar, cgi, asp, jsp, .htaccess, .user.ini, ...) staan nu altijd op de lijst van geweigerde gastuploads, ook als een project een eigen `guest_blocked_extensions` heeft. Een bestand met php-inhoud wordt ook zonder php-naam geweigerd.
- `UploadGate` weigert `_startUpload`/`_finishUpload` met een niet-string propertynaam (array, object, getal) nu met een 403 in plaats van een 500 ("Array to string conversion") en een Flare-melding.

## v4.129.1 - 2026-11-26

### Fixed
- `PageTitle::withSuffix()` voegt het titel-achtervoegsel niet meer toe als de sitenaam al als los woord in de titel staat (hoofdletterongevoelig). Zo kan een achtervoegsel als " | Dashed" aan zonder dubbele merknaam bij titels als "… | DASHED - Online Agency"; "DashedCMS" telt niet als "Dashed".

## v4.129.0 - 2026-11-25

### Added
- Config `dashed-core.noindex_environments` (standaard `staging`, `acceptance`, `acceptatie`): die omgevingen krijgen net als local `noindex, nofollow` en een robots.txt met `Disallow: /` (`RobotsDecision::isBlockedEnvironment()`). Bewust een lijst met namen: een onbekende `APP_ENV` blijft indexeerbaar.

## v4.128.0 - 2026-11-25

### Added
- Een model kan zijn eigen canonical aanwijzen met `canonicalUrl(?string $locale): ?string`. `CanonicalUrl` neemt die over, `HreflangUrls` geeft dan de alternatieven van die pagina en de sitemap slaat het model over. ec-core gebruikt dit voor varianten van een groep die alleen als groep getoond wordt.
- Sitemap: een model met `showInSitemap(): bool` dat false geeft, valt weg (bijv. een lege categorie). Een site kan zelf modellen uitsluiten met `Sitemap::skipWhen(fn ($model) => ...)`.
- `RobotsDecision::markNotFound()` / `isNotFound()`: de 404- en 410-pagina van de frontend krijgen `noindex, follow` in de head en geen canonical meer (stond op `index, follow` met een canonical naar zichzelf).

### Fixed
- `/nl/...` bij een verborgen standaardtaal stuurt met een 301 door in plaats van een 302 (`LocaleSessionRedirect`).

## v4.127.1 - 2026-11-25

### Fixed
- Een link met een gecodeerd vraagteken in het pad (`/producten/x%3Fgad_source%3D5`, zoals Google Ads of een feed hem soms opbouwt) gaf een 404. Zonder redirect voor dat pad stuurt de frontend nu met een 301 door naar `/producten/x?gad_source=5`, met een eventuele echte querystring erachter. Logica in `RedirectChain::encodedQueryTarget()`; nooit naar een ander domein.

## v4.127.0 - 2026-11-25

### Added
- Menu-items helemaal bovenaan vastpinnen, direct onder Dashboard en Mijn taken (pijltje-omhoog bij hover; "Niet meer helemaal bovenaan" om los te maken). Per gebruiker in de bestaande tabel `dashed__navigation_pins` met `item_key` `top:<pad>`, geen migratie. Staat los van pinnen binnen een kopje; werkt net als dat alleen met de instelling `navigation_sort_by_usage`.

## v4.126.0 - 2026-11-25

### Added
- Elke tabel in het paneel onthoudt filters, sortering, groepering, zichtbare kolommen en aantal per pagina, per gebruiker. De stand staat in de sessie (via `Table::configureUsing()`) en wordt door de persistente paneelmiddleware `RememberTablePreferences` opgeslagen in `dashed__user_table_preferences` (migratie `create_dashed__user_table_preferences_table`), zodat hij na verversen, een nieuwe login of een verlopen sessie terugkomt. Zoektermen worden bewust niet onthouden. Logica in `Classes\TablePreferences`.

## v4.125.0 - 2026-11-25

### Added
- Avatars voor gebruikers: kolom `users.avatar_path` (migratie `add_avatar_path_to_users_table`) met het veld Profielfoto in het gebruikersscherm. Zonder foto een ronde initialen-SVG via de publieke route `dashed.user-avatar` (`/user-avatar/{initials}`, lang cachebaar, kleuren in config `dashed-core.avatar`).
- `User::avatar_url` (altijd een absolute URL), `User::avatar_initials` en `User::toAvatarPayload()` (`{id, name, avatar_url}` voor API's).
- Blade-component `<x-dashed-core::user-avatar :user="$user" size="sm|md|lg" />`. De Filament-topbar toont de avatar in plaats van Gravatar.

## v4.124.0 - 2026-11-25

### Changed
- Toegang tot het CMS komt alleen nog uit gekoppelde rollen. De kolom `users.role` (customer/admin/superadmin) is weg; superadmin is een losse vlag `is_superadmin` die altijd alles mag. Zonder rol en zonder superadmin ben je klant.
- Gebruikersscherm: de rol-keuze is vervangen door de schakelaar Superadmin (alleen een superadmin kan hem wijzigen, nooit bij jezelf uitzetten, nooit de laatste superadmin weghalen), plus de kolom en het filter Toegang. "Admin user aanmaken" heet nu "Beheerder aanmaken" en vraagt superadmin of minstens één rol.
- Ontvangerlijsten, e-mailsuggesties, de welkomstmail, de launch-checklist, Mijn taken, de campagnekalender en de preview van ongepubliceerde inhoud gebruiken nu wie toegang tot het CMS heeft (superadmin of een rol), in plaats van de oude rolwaarden.

### Added
- `User::isSuperadmin()`, `hasPanelAccess()`, `accessLabel()` en de scopes `superadmins()`, `panelUsers()` en `customers()`.
- Migratie `replace_users_role_with_is_superadmin`: superadmin wordt de vlag, een oude `admin` zonder rol wordt klant (gelogd), daarna gaat de kolom weg. Terug te draaien.

### Deprecated
- `$user->role` bestaat nog als afgeleide waarde voor oude klantcode. Schrijven van `'superadmin'` zet de vlag; elke andere waarde wordt genegeerd. Tot de migratie gedraaid heeft vallen superadmin en de scopes terug op de oude kolom.

## v4.123.4 - 2026-11-25

### Fixed
- **Wisselen van taal liep vast op een fout in de andere taal.** Was bijvoorbeeld de Engelse meta titel te lang, dan weigerde de taalwissel, maar bleef de Engelse meta in het Nederlandse formulier staan. Een correctie belandde zo in de Nederlandse metadata en de volgende wissel faalde opnieuw. De wissel gaat nu door en toont de fout bij het veld in de nieuwe taal.

## v4.123.3 - 2026-11-23

### Fixed
- Zoekindex: een vertaalbaar veld dat zonder locale-laag is opgeslagen (bv. builder-inhoud met uuid-keys) leverde die keys als locale op, waardoor het opslaan van het model stukliep op "Data too long for column 'locale'". Alleen echte locale-codes worden nu geïndexeerd.

## v4.123.2 - 2026-11-23

### Changed
- De regel onder de sitenaam in de zijbalk en op de inlogpagina toont nu "Dashed CMS" in plaats van "Dashed CMS · Aurora".

## v4.123.1 - 2026-11-21

### Fixed
- Het speldje in het menu staat niet meer over de tekst van een item: de Aurora-stijl zette de padding met `!important` vast, waardoor de gereserveerde ruimte wegviel. Elk item met een speldje houdt nu rechts ruimte vrij, ook voordat het speldje bij hover verschijnt.

## v4.123.0 - 2026-11-20

### Added
- Tellende cijfers in het hele paneel: stattegels, Aurora-KPI's, elementen met `data-dashed-count` en losse grote cijfers tellen op vanaf nul zodra ze in beeld komen, en schuiven bij een wijziging mee naar de nieuwe waarde met een groene of rode flits. Badges in menu, tabs en bovenbalk springen op als hun aantal verandert (`data-dashed-count="change"` voor een eigen element). Tegels schuiven bij het laden een voor een in. Alleen in de Aurora-stijl, niet met prefers-reduced-motion.

## v4.122.0 - 2026-11-20

### Added
- Menu per beheerder gesorteerd: binnen elk menukopje staan vastgepinde items bovenaan, daarna wat de beheerder de laatste 90 dagen het vaakst opende, en verder de vaste volgorde. Vastpinnen met het speldje naast een menu-item, uitzetten met "Menu sorteren op mijn gebruik" in het profiel. Bezoeken staan per dag in `dashed__navigation_visits` (bewaartermijn `navigation_visits`, standaard 90 dagen), pins in `dashed__navigation_pins`.

## v4.121.0 - 2026-11-20

### Added
- Aurora-huisstijl voor het CMS-paneel (standaard aan, `DASHED_CMS_LAYOUT=classic` voor de kale Filament-stijl): nieuwe tokens voor licht en donker, accent uit de hoofdkleur van de site, vaste toonkleuren (blauw, paars, oranje, rood), en een Aurora-inlogpagina.
- Gedeelde Blade-componenten `<x-dashed-core::aurora.card|stepper|kpi|priority-queue|badge|info-row|timeline>` en hulpklassen met prefix `au-`.
- Prioriteitenregister `cms()->builder('dashboardPriorities', ...)` met de dashboardwidgets "Jouw werkdag" en "Heeft aandacht nodig".

## v4.120.1 - 2026-11-20

### Changed
- "Mijn taken": een taak in de tabel openen gaat nu altijd in een nieuw tabblad, zodat de takenlijst open blijft.

## v4.120.0 - 2026-11-20

### Changed
- "Mijn taken": alle tegels staan nu in één raster naast elkaar, met de groep als klein label in de tegel. Een tegel aanklikken filtert de tabel op die bron (nog eens klikken of "Alles tonen" haalt het filter weg; de keuze staat in de URL als `?bron=`). De tabel toont nu alles: de open records van elke bron plus je eigen herinneringen, oudste eerst, doorzoekbaar, en een rij aanklikken opent het record. Herinneringen hebben een eigen tegel en houden hun knoppen Afgerond, Morgen en Verwijderen.

### Added
- `TaskSource::resource(..., query: fn () => Model::query()->..., title:, description:, recordUrl:, dateColumn:)`: met `query` telt de bron die query en komen de records (max. 250 per bron) in de takentabel. Standaard titel = recordtitel van de resource, link = view- of edit-pagina, anders de lijst. `TaskSource::make(..., items:)` voor vrije bronnen; `TaskSources::items(?string $bron)` geeft de rijen. Bronnen zonder `query` blijven een tegel die naar de lijst linkt.

## v4.119.0 - 2026-11-20

### Added
- "Mijn taken" toont bovenaan een tegel per bron met open werk (nieuwe aanvragen, ongelezen formulieren, retouren, ...), gegroepeerd, met het aantal en een link naar de lijst. Bronnen registreer je in een serviceprovider met `TaskSources::register(TaskSource::resource(SomeResource::class, 'Label', 'Groep'))`: standaard telt het menu-badge-getal van de resource en ziet alleen wie `canViewAny()` heeft de tegel. Eigen telling kan via `count:` of `TaskSource::make()`. Bronnen met 0 of een fout vallen weg. Het badge-getal achter "Mijn taken" telt de open items mee.

## v4.118.1 - 2026-11-20

### Fixed
- De 2FA-codemail kwam niet aan als `MAIL_FROM_ADDRESS` niet was ingesteld: Filament's eigen codemail werd verstuurd vanaf `hello@example.com` en Postmark weigerde die. `VerifyEmailAuthentication` wordt nu in de container naar `MfaEmailCodeNotification` geleid, zodat elke codemail (CMS-login, mobiele API, instellen en uitzetten) het afzenderadres en de sitenaam uit de algemene instellingen gebruikt.

## v4.118.0 - 2026-11-20

### Changed
- E-mail-2FA is nu de standaard terugval-methode voor iedere beheerder, in plaats van een per-gebruiker opt-in. Zolang e-mail als tweede stap globaal aan staat (standaard ja, instelbaar per site), kan iedereen met een e-mailcode de tweestapsverificatie doen, ook zonder authenticator-app. Niemand wordt nog gedwongen eerst in de CMS een app in te stellen, en wie zijn telefoon kwijt is raakt niet buitengesloten. Alleen wanneer e-mail-2FA op alle sites wordt uitgezet, valt het terug op de oude per-gebruiker instelling. Nieuw: `CMSManager::emailMfaEnabled()`.

## v4.117.0 - 2026-11-19

### Added
- Dashed-huisstijl voor het CMS-paneel (`CmsLayout`), standaard aan: donkere zijbalk over de volle hoogte met merkblok, accentkleur op actieve items, tabs, paginering en velden, statistiektegels met elk een eigen toonkleur, en uitgewerkte licht- en donkermodus. Alles via één stijlblok in een render hook, geen Vite-build nodig in het klantproject.
- Eigen inlogpagina (ook voor MFA en wachtwoord vergeten): altijd donker, merk boven de kaart, tegels eronder.
- `DASHED_CMS_LAYOUT=classic` zet de kale Filament-stijl terug.

## v4.116.0 - 2026-11-19

### Added
- Revisies per CMS-item met vergelijken en terugzetten, een goedkeuringsstroom (standaard uit) met het recht `approve_content`, en een tijdlijn met wijzigingen per record uit de activitylog.
- Paginasjablonen, voorvertoning van de onopgeslagen staat (telefoon, tablet, desktop), een contentkalender met bronnen per pakket, en interne-linksuggesties in de editor.
- Ingeplande wijzigingen (met terugdraaien) en bulkbewerken met voorbeeld en ongedaan maken, met velden per model via `ChangeFields`.
- Campagnelinks `/k/{code}` met QR en omzet per link, actiebalken met countdown (standaard uit), en A/B-tests op content-blokken (standaard uit, verdeling in de browser, met cookietoestemming).
- Klanttevredenheid na chat en levering (standaard uit), een rapportbouwer met ingeplande rapportmails, en extra controles in `SystemHealth` en de livegangchecklist.
- AVG-verzoeken: inzage (ZIP-export) en verwijdering per e-mailadres via een provider-registry per pakket.
- Google OAuth-flows per koppeling (`GoogleOAuthFlows`) voor Search Console, en een actie voor het klantprofiel op de gebruikerslijst.

### Fixed
- "Maak redirect aan" in de 404-lijst vult het doel voor uit de url-historie; "Leeg datum" gebruikte een Filament 3-klasse.

## v4.115.0 - 2026-11-19

### Added
- `Classes/Consent/ConsentGate` en `ConsentProvider`: één contract voor cookietoestemming. Met een gebonden provider (dashed-cookies) en de banner aan wachten Google Tag Manager, gtag.js, de Meta-pixel, de extra scripts en de scripts per pagina op toestemming (`type="text/plain" data-dashed-consent`), en zet de head eerst de Google Consent Mode v2-standaard neer. De noscript-pixel en het noscript-iframe van GTM vallen dan weg. Zonder provider of met de banner uit is de uitvoer ongewijzigd.
- `ConsentGate::allows($categorie)` voor server-side events; zonder toestemmingsbeheer altijd true.

### Changed
- De lader van "Trackingscripts uitstellen" slaat een script over dat ook op toestemming wacht; de toestemmingslader geeft het daarna door.
- `cookies_scan_services` en `cookies_last_scan_*` tellen als operationele instellingen en purgen de cache niet.

## v4.114.0 - 2026-11-17

### Added
- Onderhoudspagina (503, `php artisan down`) als losse kaart in de huisstijl van de site: logo, gekleurde band en knop in de hoofdkleur (`mail_primary_color`, tekst in `mail_text_color`), "We zijn zo terug" met een knop om opnieuw te proberen en het contactadres (`site_to_email`). Geen layout, database of Vite-build nodig. Een project overschrijft hem met `<thema>.errors.503`; de master van de site wordt voor een 503 niet meer geprobeerd.

## v4.113.3 - 2026-11-16

### Fixed
- Onderhoudsmodus (`php artisan down`): de 503-pagina toonde Laravels Engelse "Service Unavailable" in plaats van de Nederlandse tekst, en was altijd de kale losse pagina. Een melding gelijk aan de Engelse statustekst telt niet meer als meegegeven tekst, en een 503 probeert nu eerst de themaversies in de master van de site; klapt die render (database halverwege een migratie), dan valt hij terug op de losse pagina.

## v4.113.2 - 2026-11-16

### Fixed
- Redirects: alleen het opgevraagde adres valt nog terug op het pad zonder taalprefix. Een tussenstap in een keten matcht precies, zodat een live EN-pagina (`/en/producten/x`) niet via de NL-redirect `/producten/x` alsnog naar een NL-pagina werd doorgestuurd. Ook de lusbeveiliging bij opslaan volgt het doel zo.
- `CacheDecisionAssetsTest` faalde bij een willekeurige volgorde: de Vite-facade-mock bleef tussen tests hangen.

## v4.113.1 - 2026-11-16

### Fixed
- `PrivateUploads::moveIntoPrivate()` neemt bij het verhuizen van bestaande bestanden ook oude types mee die niet op de uploadlijst staan: `jfif`/`jpe`/`pjpeg` (als `jpg`), `tif`, `bmp` en video (`mp4`, `m4v`, `mov`, `3gp`, `webm`). Die bleven anders publiek staan. Nieuwe uploads (`store()`) houden de strikte lijst; deze types gaan altijd als download.

## v4.113.0 - 2026-11-16

### Added
- Het taakcentrum (het tabje Bezig) toont nu het bouwen van de sitemap, het herbouwen van de zoekindex (met totaal), meta genereren per model en de bewaartermijnen opruimen.
- Alt-teksten in bulk vanaf het content-kwaliteitsdashboard lopen via één taak.
- Vertaalsleutels voor de uploadbeveiliging (melding verdachte upload, upload-sweep) in `resources/lang`.

## v4.112.0 - 2026-11-16

- Instellingen, Geblokkeerde e-mailadressen (`EmailSuppressionsPage`, alleen superadmins): de blokkadelijst van Postmark per stream inzien en adressen heractiveren, los of als selectie. `Classes\Mail\PostmarkSuppressions` gebruikt het server-token van de mailer. Spamklachten kan Postmark niet opheffen en worden overgeslagen. Elke heractivering krijgt een activity-regel en een melding via `AdminActionMonitor`, en vuurt `EmailSuppressionReactivated`.

## v4.111.0 - 2026-11-16

- Redirects: nooit meer een lus of keten. `Redirect::resolveFor()` (via `Classes\Redirects\RedirectChain`) zoekt eerst het pad met taalprefix en pas daarna zonder, volgt een keten in één stap naar het eindadres en geeft niets terug als het pad naar zichzelf terugleidt (ook bij alleen een hoofdletterverschil). Gebruikt in `FrontendController` en `RejectNonPageRequests`. Oorzaak bij Lovora: `/producten/x -> /de/producten/x` matchte ook op `/de/producten/x`.
- Opslaan van een redirect die naar zichzelf of via een keten terug wijst wordt tegengehouden (model en Filament-validatie); een doel dat zelf doorverwijst wordt het eindadres en eerdere redirects naar het vertrekadres gaan mee.
- `handleSlugChange()`: geen redirect meer tussen talen (een oud adres zonder taalprefix naar het adres met prefix) en geen vervaldatum van drie maanden meer op automatische 301's.
- Status 410: redirecttype "Verwijderd (410)", `Redirect::markGone()`. Een verwijderd visitable model krijgt per taal een 301 naar een opvolger of anders een 410 (`RedirectDeletedModelUrlsJob`, config `dashed-core.redirects.on_delete` en `after_delete`); terugzetten haalt de 410 weg.

## v4.110.0 - 2026-11-16

- `PrivateUploads::moveIntoPrivate()`: veilig verhuizen van een bestaand bestand naar de privé opslag (kopiëren, grootte controleren, dan pas het origineel weg). `PrivateUploads::privatizeOnMigrate()` / `dashed-core.uploads.privatize_existing_on_migrate`: verhuis-migraties draaien standaard alleen in productie.

## v4.109.0 - 2026-11-16

- `Security\Uploads\PrivateUploads`: één privé opslag voor bestanden van bezoekers. Op de DigitalOcean/S3-disk (`dashed`, of `spaces` als de media lokaal staan) als privé object, anders `storage/app/private-uploads`; altijd een gegenereerde naam. Ophalen via `/private-uploads/{map}/{uuid}.{ext}` (route `dashed.private-upload`): alleen paneelgebruikers of een tijdelijke gesigneerde link. Instelbaar met `dashed-core.uploads.private_disk`.
- De upload-sweep doorzoekt ook `private-uploads`.

## v4.108.0 - 2026-11-15

- Uploadbeleid voor bezoekers zonder paneelrechten (`Security\Uploads`): de uploadpoort laat `_startUpload`/`_finishUpload` alleen toe bij componenten met `acceptsGuestUpload()` of in `dashed-core.uploads.guest_components`; typelijst `guest_mimes`; svg/html/xml/js/uitvoerbaar voor gasten altijd geweigerd; benoemde limiter `dashed-livewire-upload` per IP en per gebruiker. Modus `dashed-core.uploads.guard_mode` (`DASHED_UPLOAD_GUARD`): standaard `log` (alleen loggen), `enforce` blokkeert, `off` doet niets.
- `SafeUploadedFile` doorzoekt het hele bestand, niet alleen de eerste 64 kB (GIF met PHP-code daarachter kwam erdoor).
- `dashed:uploads-sweep`, zelf ingepland (elk uur recent, 04:10 alles): ruimt `livewire-tmp` op en zet bestanden met PHP-inhoud in `storage/app/upload-quarantine`, met de nieuwe beveiligingsmelding "Verdachte upload" (gaat ook bij uitgezette hoofdschakelaar als er ontvangers in `.env` staan).

## v4.107.1 - 2026-11-15

### Changed
- `body-extend`: de pixel krijgt bij `formSubmitted` het `metaEventId` uit de payload mee als `eventID` bij `Contact`, zodat Meta browser- en server-event ontdubbelt.

## v4.107.0 - 2026-11-14

### Fixed
- **Responsecache op een store zonder tags (file, database).** Daar deed `FragmentCache::flushTag()` niets, dus na een product-, prijs- of paginawijziging bleef de oude pagina tot de TTL staan. De pagina's staan nu in een eigen file-store (`Classes\Caching\ResponseCacheStore`, map `storage/framework/cache/responsecache`) die in één keer leeg gaat bij elke flush van een response-tag (`CacheInvalidator::flushSite()`/`flushAll()`), bij `cache:clear` (dus ook `optimize:clear` en een deploy) en elke nacht om 04:35. Met tags (redis) blijft alles in de standaardstore zoals voorheen.

### Added
- `ResponseCacheStore` (`get`, `put`, `flush`, `usesTags`) voor projecten met een eigen responsecache-middleware. Pagina's staan gecomprimeerd opgeslagen.
- Config `dashed-core.response_cache_store` (`auto`, `tags`, `own`; env `RESPONSE_CACHE_STORE`) en `response_cache_path` (env `RESPONSE_CACHE_PATH`).
- Commando `dashed:clear-response-cache`.

## v4.105.0 - 2026-11-11

### Changed
- **Google-reviews via "Places API (New)".** `SyncGoogleReviews` vraagt cijfer en aantal reviews eerst op bij de nieuwe Places API (`places.googleapis.com`) en valt terug op de oude, zodat een project met een oude key blijft werken tot die is vervangen (`Classes\GooglePlaces`). Welke API antwoordde staat in `google_maps_places_api`, de laatste fout in `google_maps_places_error`.

### Added
- Instellingen → Algemeen: knop **Test reviews syncen** bij de Google Maps Places key (test de ingevulde key en ID zonder op te slaan en meldt wat Google antwoordt) en **Verkrijg een key** opent een venster met de stappen en links naar Google Cloud.
- Migratie die in productie per site controleert of de key op de nieuwe API werkt en anders de beheerders één keer mailt dat de key vernieuwd moet worden (`GooglePlacesKeyCheck`).

## v4.104.0 - 2026-11-06

### Changed
- `ScheduleSpread` geeft taken zonder beloofde kloktijd per site een eigen minuut, zodat 49 sites niet tegelijk starten.
- `SchemaColumns` onthoudt kolomcontroles; elke `Schema::hasColumn` maakte een tijdelijke tabel op schijf.
- Redirectlussen worden bij een slugwijziging alleen voor die slug gecontroleerd.

## v4.103.0 - 2026-11-06

### Changed
- **Tokens en synchronisatiestanden legen de paginacache niet meer.** `bol_access_token` en dergelijke tellen als operationeel, anders leegde elke Bol-sync de cache van elke site.
- **Snelle 404.** `RejectNonPageRequests` geeft op de fallback-route een kale 404 voor verzoeken die geen pagina zijn (.php, .env, .json, wp-admin en dergelijke) na één redirectcontrole, zonder sessie of thema. `GET /livewire/update` krijgt 405. Uitzetten met `DASHED_NON_PAGE_REQUESTS=false`.
- Index op `dashed__not_found_pages` (`link`, `site`, `locale`): de opzoeking scande de hele tabel.
- Plugins worden per klasse ontdubbeld (129 werden er 35).
- Belletje ververst elke 120 seconden. `GlobalBlock` leegt bij opslaan de sitecache in plaats van `cache:clear`.
- Resettokens opruimen is uurlijks en draait binnen `schedule:run`; samenvattingsmails uurlijks en alleen als er iets klaarstaat.

## v4.102.1 - 2026-11-06

### Changed
- `dashed:webhooks:retry` start alleen nog een eigen artisan-proces als er een bezorging aan de beurt is.

## v4.102.0 - 2026-11-05

### Added
- **Foutpagina's in de stijl van de site.** Elke 403, 404, 419, 429, 500 en 503 komt nu uit `Classes\ErrorPages\ErrorPageRenderer`, als `renderable` op Laravels exception handler, in plaats van Laravels kale `errors::`-views. Volgorde: een eigen view in het project (`<thema>.errors.<code>`, dan `<thema>.errors.show`), dan `dashed-core::errors.themed` in de `<x-master>` van het project, en als laatste de losse `dashed-core::errors.standalone` zonder layout of database. Beheerverzoeken en een 503 bij onderhoud krijgen direct de losse pagina. JSON-verzoeken en een echte fout in debug-modus blijven bij Laravel. Teksten per code aan te passen via Vertalingen (groep `errors`).

### Fixed
- **v4.101.1: contentblok-cache legen sloeg stuk op een routemodel zonder `content`-kolom** (AutoXL: `Car`).

## v4.101.0 - 2026-11-02

### Changed
- **Sessies leven hoogstens een week, API-tokens standaard een jaar.** Nieuw: `Classes\SessionSecurity`, bij elke boot net als `UploadSecurity`. `session.lifetime` wordt afgetopt op `SecurityCheck::MAX_SESSION_LIFETIME_MINUTES` (10080); een kortere waarde van een project blijft staan. Lovora stond op 1.200.000 minuten, dus een gestolen sessiecookie bleef ruim twee jaar bruikbaar. `sanctum.expiration` wordt 525600 (een jaar) als het project niets gezet heeft; een eigen waarde blijft. Let op: Sanctum rekent vanaf het aanmaken van een token, dus een token dat ouder is dan een jaar werkt na deze versie niet meer (printers, mobiele app: opnieuw koppelen).

## v4.99.1 - 2026-11-02

### Fixed
- **robots.txt blokkeerde `/livewire/` en daarmee `livewire.min.js`.** Elke pagina laadt dat script; Google kon het niet ophalen bij het renderen. Alleen de update-, upload- en previewroutes staan nog op Disallow.

## v4.99.0 - 2026-10-31

### Fixed
- **Een taal zonder naam kreeg een slug van willekeurige tekens.** `IsVisitable` maakte de slug uit de naam in die taal; bij een lege naam botste de lege slug met andere lege slugs en kreeg hij er een willekeurig teken bij tot hij uniek was. Zo ontstonden adressen als `/en/m`, `/en/blogs/1idw` en `/en/producten/ps` met een pagina zonder inhoud, die Google massaal vond (Lovora, Search Console 30-10-2026). Nieuw: `Classes\Seo\SlugMaker`. Een taal zonder slug en zonder naam krijgt geen slug (dus geen pagina in die taal), en een botsing krijgt `-2`, `-3` in plaats van een willekeurig teken; ook bij "Dupliceren" in het CMS. Bestaande slugs blijven staan: opruimen is per project een migratie.
- **De sitemap bevatte winkelwagen, afrekenen, login en account.** `Sitemap::build()` slaat de pagina's over die via `noindexPageSettings` op noindex staan (`RobotsDecision::isRegisteredNoindexPage()`, nu publiek), en `urlsFor()` slaat een taal zonder slug over (`HreflangUrls::hasSlug()`, nu publiek); `getUrl()` gaf daar het overzicht terug.
- **Een taal zonder slug kreeg een URL-geschiedenis** en dus bij een wijziging een redirect naar het overzicht. `SyncModelUrlHistoryJob` slaat die taal nu over.

## v4.97.1 - 2026-10-29

### Fixed
- **hreflang wees naar een relatief pad en soms naar een andere pagina.** De alternatieven in de head waren `getUrl($locale, false)` van het model: bij een productgroep een relatief pad (Google negeert relatieve hrefs), en op een variantpagina van een product met "alleen hoofdproduct tonen" de URL van de groep, terwijl de canonical de variant zelf is. `Classes\Seo\HreflangUrls::for()` volgt nu dezelfde regel als de canonical: de URL van het model telt alleen als hij de pagina van het verzoek is (anders de eigen URL, `getUrl($locale, true)`; past geen van beide, dan geen alternatieven), altijd als volledige URL, de homepage met slash. Een taal zonder slug krijgt geen alternatief; x-default is de standaardtaal. Vereist voor producten ec-core ≥ v4.177.1 (`Product::getUrl()` zette daarvoor de taal van het verzoek voor elke URL).

## v4.96.1 - 2026-10-27

### Fixed
- **Overzichtspagina's met een productoverzicht stonden op noindex.** `RobotsDecision` keek naar `$request->query`, maar het productoverzicht (Livewire, `#[Url]`) schrijft bij het renderen zijn standaardwaarden (`search`, `sortBy`, `activeFilters`) daarin. Elke categoriepagina kreeg zo `noindex, follow`, ook zonder parameters in de URL (sinds v4.83.0, 19 oktober 2026). Nu telt alleen de query-string die de bezoeker stuurde, en een lege waarde (`?search=`) is geen filter.
- **De homepage had twee keer dezelfde broodkruimel.** `breadcrumbs()` laat een kruimel weg als die dezelfde URL heeft als de vorige (homepage zelf, of een overzichtspagina die de homepage is).

## v4.95.1 - 2026-10-26

### Fixed
- **Winkelreviews in de JSON-LD van het OnlineStore-blok zijn schoon.** De naam van een review was de eerste 57 tekens van de tekst, met regeleinden en dubbele spaties en midden in een woord afgekapt; nu één regel, afgekapt op een woordgrens (`SiteSchemas::cleanText()`/`reviewTitle()`). De auteursnaam is ook schoon, en eigen reviews (`provider` own) krijgen `datePublished`; gesynchroniseerde Google-reviews niet, want daar is `created_at` de syncdatum.

## v4.82.0 - 2026-10-19

### Added
- **Trackingscripts uitstellen** (Instellingen → Algemeen, per site, standaard uit). Met de schakelaar aan laadt de frontend Tag Manager, gtag.js, de Facebook-pixel en de scripts uit "extra scripts" pas na de eerste interactie van de bezoeker (pointer, toets, touch, scroll) of 3 seconden na `load`. De stubs (`dataLayer`, `gtag()`, `fbq()`, en wat een inline snippet zelf definieert) blijven direct beschikbaar, dus events van vóór dat moment staan in de wachtrij en gaan alsnog uit; de Purchase met `eventID` op de bedankpagina blijft zo ontdubbeld met de Conversions API. `Classes\DelayedScripts::rewrite()` zet de extra scripts om naar `type="text/plain" data-dashed-delayed` (JSON-LD en `<noscript>` blijven staan), `loader()` is het stukje script in de head dat ze activeert; `window.dashedLoadDelayedScripts()` doet dat op verzoek. Aanleiding: op lovora.nl kostten de pixels samen ruim 1 seconde blokkering op mobiel (Lighthouse, 19 oktober 2026).

## v4.80.1 - 2026-10-14

### Fixed
- **De beheeromgeving bleef deels onvertaald in de taal waarin de applicatie opstart.** Een pakket dat tijdens het opstarten al een tekst vertaalt (dashed-articles bij het aanmelden van zijn vertaalbare modellen) liet de translator het JSON-taalbestand inlezen toen pas een paar pakketten hun taalmap hadden aangemeld. Laravel leest het daarna niet opnieuw in, dus teksten van pakketten die later opstarten (dashed-forms en alles daarna) bleven Nederlands voor een Engelstalige beheerder op een site met Engels als standaardtaal. Na het opstarten wordt nu weggegooid wat de translator al geladen had, zodat het eerste vertaalverzoek alle taalmappen meeneemt.

## v4.80.0 - 2026-10-06

### Added
- **"Alles uitklappen" is terug in de pagina-builder.** De knop was in v4.77.0 weggehaald omdat hij elk blok rendert. Hij loopt nu via `ContentBuilder::expandAllItems()` op de server, net als het uitklappen van één blok. Standaard blijft alles dicht; wie alles uitklapt, heeft tot inklappen of herladen weer de zware pagina (elk blok gerenderd en bij opslaan gevalideerd).
- **Gemanipuleerde Livewire-updates worden geweigerd.** Nieuwe middleware `RejectTamperedLivewireUpdates` (web-groep) geeft een 400 op updates waarin de client synthetische tuples meestuurt, de payload van de scanners rond CVE-2025-54068. Livewire zelf is gepatcht, maar de rommel belandde in publieke properties en liep stuk in componenten en views. `CorruptComponentPayloadException` en `CannotUpdateLockedPropertyException` worden als 400 afgehandeld en niet meer gerapporteerd.

### Fixed
- **`SyncGoogleReviews` bevatte twee vergeten `dd()`-aanroepen.** De queue-worker stopte daardoor midden in de job, die vervolgens eindigde in `MaxAttemptsExceededException`.
- **Wachtwoord resetten met een onbekend of verlopen token gaf een 500** (`Cannot assign null to property ResetPassword::$user`). De bezoeker gaat nu met een melding naar de wachtwoord-vergeten-pagina (vertaling `reset-password-link-invalid`).
- **Zoekindex: `Duplicate entry` bij gelijktijdige saves van hetzelfde model.** `SearchIndexer::index()` gebruikt een upsert in plaats van verwijderen en invoegen; dit brak onder meer de betaalwebhook af.

## v4.76.0 - 2026-09-30

### Added
- **Zoekpopup van het menu: recent en belangrijk eerst.** Bij een lege zoekbalk staan eerst de laatst geopende pagina's (Recent, bijgehouden in de browser), daarna de rest met de belangrijkste pagina's bovenaan. Pakketten melden hun hoofdpagina's aan met `cms()->builder('navigationSearchPriority', [Klasse::class => gewicht])`; dashed-core doet dat voor Dashboard en Gebruikers. Bij zoeken telt eerst de naam, dan het gewicht, dan hoe vaak je de pagina opent.

## v4.75.0 - 2026-09-30

### Added
- **Sitemap per taal.** `Sitemap::create()` schrijft nu `sitemap-{locale}.xml` per taal van de site en maakt van `sitemap.xml` een sitemap-index die daarnaar verwijst. Robots.txt en bestaande Search Console-aanmeldingen blijven werken; per taal aanmelden geeft indexeringscijfers per taal. URL's zonder taalprefix vallen onder de standaardtaal van `laravellocalization`.
- **Check "Meta-omschrijving afgebroken"** (`MetaTruncatedCheck`): omschrijvingen van precies de limiet die niet als zin eindigen, de restanten van het oude afkappen.
- **`registerContentQualityModel(..., $checks)`**: optioneel alleen bepaalde checks op een model draaien (`ContentQualityRegistry::modelsFor()`).
- **Content-kwaliteit: lengte-issues inline bewerken en met AI herschrijven.** Inline begint vanaf de huidige tekst, met tekenteller en "Opslaan en volgende". "Fix met AI" en bulk-AI herschrijven de bestaande tekst binnen de limiet (`MetaFieldGenerator::rewrite()`); een antwoord boven de limiet wordt niet opgeslagen.

### Changed
- **Meta-teksten worden niet meer afgekapt bij opslaan.** `Metadata::saved` sneed titels op 70 en omschrijvingen op 170 tekens af, midden in een woord en ook bij automatische vertalingen. Daardoor vond de check "Meta-tekst te lang" nooit iets. Te lange teksten blijven nu staan en verschijnen in die check.
- **`MetaTooLongCheck` meldt per veld alle talen die te lang zijn** (was: alleen de eerste taal van het eerste veld), en gebruikt de gedeelde basis `MetaLengthCheck`.

## v4.74.0 - 2026-09-30

### Added
- **Zoeken in het menu.** "/" of Ctrl/Cmd+K opent overal in het paneel een zoekpopup met alle menu-items en instellingenschermen die de gebruiker mag openen; bovenaan de zijbalk staat een zoekveld dat dezelfde popup opent. Woord-voor-woord zoeken, pijltjes en Enter, Cmd/Ctrl+Enter opent in een nieuw tabblad. De lijst komt uit `NavigationSearch::items()` en wordt per pagina aan de serverkant op rechten gefilterd.

### Changed
- **Instellingenkaarten opnieuw opgemaakt.** Hele kaart klikbaar, pictogram in een licht vakje, omschrijving op hooguit twee regels, ondersteuning voor donkere modus. `SettingsPage::visibleSettingPages()` is de gedeelde bron voor het instellingenscherm en de zoekpopup.

## v4.73.0 - 2026-09-29

### Changed
- **`Customsetting::get` kijkt per proces nog maar één keer of de tabel bestaat.** `flushRuntimeCache()` wist die vlag ook.
- **Indexen op `dashed__redirects.from` en `.to`** (migratie `add_indexes_to_dashed__redirects`). Het opzoeken van een redirect bij een onbekende URL was een volledige tabelscan.

## v4.72.0 - 2026-09-23

### Changed
- **Beveiligingsmeldingen staan standaard uit.** `security_alerts_enabled` valt nu terug op uit in plaats van aan. Een installatie die bijwerkt ging anders ongevraagd mailen naar alle superadmins. De soorten staan onderling wel standaard aan, dus de hoofdschakelaar bij Instellingen, Beveiliging omzetten levert meteen alles op. `SecurityAlerts::typeSwitchOn()` leest de stand van een soort los van de hoofdschakelaar, zodat het scherm die stand ook toont als de meldingen uit staan.
- **MFA via e-mail staat standaard aan.** `mfa_email_enabled` valt nu terug op aan. MFA is altijd verplicht, en zonder tweede methode is een beheerder die niet bij zijn authenticator-app kan buitengesloten.
- **Eén mail per verzoek in plaats van één per bewaakte wijziging.** `AdminActionMonitor` verzamelt de meldingen van een verzoek per soort en stuurt er bij `flush()` één mail van, met elke actie erin; het instellingenscherm slaat elk veld apart op en gaf zo acht mails voor één keer opslaan. `flush()` hangt aan `app()->terminating()` en aan `Queue::after()`/`Queue::failing()`. De ontvangers worden vastgelegd op het moment van de actie, zodat wie in datzelfde verzoek de meldingen uitzet de melding daarover niet tegenhoudt. `AdminActionAlertMail` draagt daarvoor een lijst acties plus de context (wie, vanaf welk adres, wanneer) in plaats van één titel met feiten.

## v4.71.1 - 2026-09-21

### Fixed
- **Klikbare statistiekkaarten openden een lijst zonder filter.** `ResourceFilterUrl` zette de filters in de URL als `tableFilters[...]`, maar Filament 4 leest de tabelfilters alleen onder `filters[...]`. Elke kaart die via `ResourceFilterUrl` naar een gefilterde lijst wees (openstaande bestellingen, actieve winkelwagens, cadeaubonnen, uitverkochte producten, social posts, popups, vertaalstatus) opende daardoor de hele lijst.

## v4.71.0 - 2026-09-21

### Added
- **Uitgaande webhooks.** `WebhookSubscription` (eigenaar is een morph), `WebhookDispatcher`, `SendWebhookJob` met een HMAC over tijdstip en body, herkansen via `dashed:webhooks:retry` (elke minuut ingepland: 1 min, 5 min, 30 min, 2 uur, 12 uur) en uitzetten na twintig mislukkingen op rij met een mail naar de beheerders. `UrlGuard` staat alleen https toe en geen intern adres, ook niet na DNS-resolutie, en volgt geen doorverwijzingen. Pakketten melden events aan met `cms()->registerWebhookEvents()`. Bewaartermijn `webhook_deliveries` (30 dagen).
- **`ApiTokenAbilities`** met `isReseller()` voor afnemerssleutels.
- **`RateLimits::extend()`** voor limiters uit pakketten, per IP of per API-sleutel, met een veld op het beveiligingsscherm.

### Changed
- `LockUserAction` trekt ook alle API-sleutels van de gebruiker in.
- Vereist na uitrol: `php artisan migrate` en een draaiende scheduler.

## v4.70.0 - 2026-09-21

### Added
- **E-mailtemplates en globale blokken in de vertaalstatus.** `registreerVertaalbaren()` meldt ze aan bij het scherm Vertaalstatus van dashed-translations 4.6.0, guarded op `class_exists`, dus een project zonder dat pakket boot gewoon.

### Fixed
- **"Vertaal" vertaalt ook de kinderen.** De bulkactie op een lijst en de knop op de bewerkpagina gingen rechtstreeks naar `translateModel()`, dat alleen het model, metadata en customBlocks meestuurt. Opties van een filter of extra en velden van een formulier bleven onvertaald, en de vertaalstatus van zo'n item kwam nooit op compleet. Beide lopen nu via `TranslateAction::startTranslation()`, dat `TranslationStarter` gebruikt als die bestaat.

## v4.69.0 - 2026-09-17

### Security
- **MFA-geheimen altijd versleuteld en verborgen.** De encrypted-casts en de verborgen velden voor `app_authentication_secret` en `app_authentication_recovery_codes` stonden in `$casts` en `$hidden` van het basismodel. `App\Models\User` in 29 van de 39 klantprojecten overschrijft `$casts` met de skeletonwaarden, en in alle 39 overschrijft hij `$hidden`. Daardoor schreef Filament het geheim en de herstelcodes onversleuteld weg, en kwamen ze mee in `toArray()`. De mobiele API leest via het basismodel, dus daar klapte het inloggen op `DecryptException: The payload is invalid` (gezien op demaanvis). De casts zitten nu in `User::getCasts()` en de verborgen velden in `User::getHidden()`, zodat een kindmodel ze niet kwijt kan raken via `$casts`, `casts()` of `$hidden`. Een migratie versleutelt bestaande onversleutelde waarden op hun plek (`MfaSecretEncryption::encryptPlaintext()`), dus niemand hoeft MFA opnieuw in te stellen. Een waarde die al versleuteld is blijft staan, ook als hij met een andere sleutel versleuteld is.

## v4.68.0 - 2026-09-17

### Changed
- **Hooguit vijftig meldingen per persoon.** `notifications` (het belletje in het CMS) had alleen grenzen in dagen, en die zeggen niets over aantallen: op lovora stonden 2,2 miljoen rijen. `MeldingenOpruimer` vervangt de `SleutelOpruimer` op de register-entry `notifications`. Hij past de twee termijnen toe zoals eerst, haalt daarna alle meldingen van gebruikers met rol `customer` weg (die komen het paneel niet in) en laat per ontvanger alleen de nieuwste N staan. N staat in `dashed-core.notifications.max_per_user` (`DASHED_NOTIFICATIONS_MAX_PER_USER`, standaard 50, 0 = geen grens). Het draait mee met `dashed:prune`; een migratie zet eenmalig een ronde voor alleen `notifications` in de wachtrij. `PruneAllRetentionsJob` neemt daarvoor een optionele sleutel aan.

## v4.67.0 - 2026-09-17

### Security
- **Geen geheimen meer in het logboek van verzonden mails.** `SentEmailScrubber`: mails uit `dashed-core.sent_emails.withhold_body_for` (nieuw beheerdersaccount, wachtwoordreset, Filament MFA-code per mail, resetnotificaties) en mailables die `ContainsSecrets` implementeren krijgen geen body in het logboek, alleen de vaste tekst en de metadata. Elke andere mail wordt gescrubd: mailgegevens met een naam uit `secret_keys` (`password`, `pin`, `code`, `token`, ...) worden in de body gemaskeerd en de waarde van `token`, `signature`, `passwordResetToken` in links wordt weggehaald. Bij een notificatie komt de notificatieklasse in `mailable_class`. `dashed:scrub-sent-emails` schoont bestaande rijen op; een migratie zet dat eenmalig in de wachtrij.

## v4.66.0 - 2026-09-16

### Added
- **Prijswijzigingen als eigen meldingssoort.** `SecurityAlerts::TYPE_PRICE_CHANGE` ("Prijswijzigingen") met eigen schakelaar en eigen ontvangers bij Instellingen, Beveiliging, los van de Beheeracties. `AdminActionMonitor::alert()` heeft een parameter `type`; zonder blijft het Beheeracties. Hoort bij dashed-ecommerce-core v4.128.0, dat de geldvelden van een product onder die soort meldt.

### Fixed
- **Geen mail meer voor "Oud: leeg, Nieuw: leeg".** Het instellingenscherm slaat elk veld op, ook de lege; de eerste keer opslaan maakte rijen zonder waarde aan en dat gold als beheeractie. Alleen een echte verandering telt nu, ook bij een nieuwe rij en ook bij `null` tegenover een lege tekst.

## v4.65.0 - 2026-09-16

### Changed
- **`pxlrbt/filament-excel` is weg uit de afhankelijkheden.** Het werd nergens gebruikt en pinde `maatwebsite/excel` op 3.1, en die zit vast op phpspreadsheet 1.30, die PHP 8.5 weigert. `ArrayImport::collection()` heeft nu het `void`-retourtype dat Laravel-Excel 4 eist.

### Fixed
- Pay.nl-exchange wordt herkend op `order_id` plus `action` (webhooks).

## v4.64.0 - 2026-09-15

### Added
- **Per-ontvanger-blokken in de nieuwsbrief.** `EmailBlock::perRecipient()` (standaard `false`) geeft aan dat een blok iets van de ontvanger zelf toont en dus niet één keer per campagne gerenderd mag worden; `EmailBlock::renderForRecipient()` is de per-ontvanger-variant van `render()`, met dezelfde blokdata en context plus `recipientEmail` en `subscriber`, en valt standaard terug op `render()`.

## v4.63.0 - 2026-09-12

### Changed
- **Beveiligingsmeldingen per soort.** Vijf soorten (`SecurityAlerts::types()`: login van een beheerder, mislukte inlogpoging, wachtwoord-reset aangevraagd, beheeracties, IP-lijst gewijzigd), elk apart aan of uit te zetten bij Instellingen, Beveiliging, en elk met eigen ontvangers; leeg is de algemene lijst, zonder die alle superadmins, en `SECURITY_ALERT_RECIPIENTS` in .env gaat boven alles. `SecurityAlerts::send($type, $mail)` is de ene plek die dit toepast; de mail over de IP-lijst loopt daar nu ook doorheen (ging altijd naar alle superadmins). Het uitzetten van een meldingssoort wordt zelf altijd gemeld, ook als de soort "beheeracties" uit staat. De Beveiligingscheck noemt de uitgezette soorten.

## v4.62.0 - 2026-09-11

### Security
Tweede ronde beveiligingsmaatregelen, uit het Beveiligingsplaybook Dashed-projecten (M8, M9, M10, M12, M13 en extra rijen op de Beveiligingscheck). Zie CLAUDE.md, "Beveiligingsplaybook (11 september 2026)".
- **Paneelsessie.** `CmsSessionLimits`: absolute sessieduur (`cms_session_max_minutes`, standaard 720, 0 = uit) naast het idle-uitloggen, en een login via het onthoud-mij-cookie wordt voor paneelaccounts geweigerd (slaat MFA over). Inloglogboek kent `session_expired` en `remember_rejected`.
- **Loginmail met vergrendellink.** Bij een nieuw IP (standaard) of elke login (`security_alert_every_login`) een mail naar de ontvangers en de beheerder zelf, met de naam uit de IP-lijst en een ondertekende "dit was ik niet"-link (zeven dagen) die het account vergrendelt via `LockUserAction`. Zelfde via `dashed:lock-user`.
- **Wachtwoord-reset voor beheerders.** Elk reset-verzoek op een paneelaccount geeft een `CmsPasswordResetRequestedMail` zonder link; met `cms_admin_password_reset_enabled` uit gaat er geen resetlink meer naar beheerders. `dashed:set-password` als ontsnapping.
- **Beheeracties bewaken.** `AdminActionMonitor` (mail plus activity-regel bij wijziging van MFA-, meldings-, sessie- en reset-instellingen door een ingelogde gebruiker; `watchSettings()` voor pakketten) en `ActivityLogForensics` (IP en user-agent op elke activity-regel).
- **Beveiligingscheck.** `SecurityCheck::extend()` voor pakketten, en rijen voor sessieduur, cookie-vlaggen, geheimen als env-terugval in config/, losse PHP in public/, shell-functies in app/ en routes/ (`ProjectScan`), Sanctum-vervaldatum, absolute sessieduur en reset voor beheerders.

## v4.61.1 - 2026-09-11

### Fixed
- **`config:cache` brak op de uploadwachter.** De config wordt met `var_export` weggeschreven en een object daarin kan niet. De wachter staat nu als regelnaam `safe_uploaded_file` in `livewire.temporary_file_upload.rules` (geregistreerd via `Validator::extend` in `UploadSecurity::apply()`), en `SafeUploadedFile` heeft een `__set_state()` zodat een project dat het object zelf in `config/livewire.php` zet ook kan cachen. `UploadSecurity::isGuard()` herkent allebei.

## v4.61.0 - 2026-09-11

### Security
- **Tijdelijke Livewire-uploads prive en bewaakt.** `UploadSecurity::apply()` draait in de boot van dashed-core en zet `livewire.temporary_file_upload.disk` op `local` zodra een project geen disk of een via de webserver bereikbare disk (`public`) had staan; een bewust gekozen prive disk blijft. Elke upload gaat langs de nieuwe regel `Rules\SafeUploadedFile`, die server-side code weigert op naam (`php`, `phtml`, `phar`, `cgi`, `sh`, `.htaccess`, ook als tussenstuk zoals `shell.php.jpg`), op gesnoven mimetype en op inhoud (`<?php`, `<?=`, shebang in de eerste 64 KB). Eigen regels in `config/livewire.php` blijven staan; de wachter komt er alleen bij.
- **Migratie `harden_public_storage_for_uploads`** verwijdert de oude map `storage/app/public/livewire-tmp` (in een klantproject is daar een geupload `.php`-bestand aangetroffen) en zet een `.htaccess` in `storage/app/public` dat scriptuitvoering uitschakelt op Apache. Een bestaand `.htaccess` blijft staan. Op nginx hoort er een `location`-blok naast, zie CLAUDE.md.
- **Beveiligingscheck** krijgt de regel Uploads: rood zodra de tijdelijke disk publiek is of de wachter op de uploadregels ontbreekt.
- `/storage/livewire-tmp/` staat in robots.txt.

## v4.60.0 - 2026-09-11

### Added
- **URL bij inlogpogingen.** `dashed__login_attempts` krijgt een kolom `url` met de pagina waar de poging vandaan kwam, zichtbaar en doorzoekbaar in het overzicht Inlogpogingen. Bij een Livewire-verzoek (inlogformulier, MFA-pagina) is de verzoek-URL altijd de Livewire-route, dus daar komt de pagina uit de Referer (`LoginAttempt::currentUrl()`); een paginalading of formulier-POST geeft zijn eigen URL. Handig op een installatie met meerdere sites, of om te zien dat een beheerdersaccount op de webshop-login werd geprobeerd.

## v4.59.0 - 2026-09-09

### Added
- **Automatisch uitloggen bij inactiviteit.** `EnsureCmsSessionIsActive` (persistente paneelmiddleware) logt een beheerder uit die langer dan `cms_idle_timeout_minutes` (Instellingen, Beveiliging, standaard 120, 0 = uit, op de eerste site) niets deed, legt dat vast als `LoginAttempt::RESULT_IDLE_LOGOUT` en toont op het inlogscherm waarom. Een Livewire-poll (`$refresh`, zoals de meldingenbel) telt niet als activiteit, anders zou een open dashboard nooit verlopen; de controle loopt wel op elke poll. Zie `CmsIdleTimeout`.
- **Beveiligingsmeldingen per mail.** `SecurityAlerts::afterAttempt()` hangt aan `LoginAttempt::record()`: `CmsLoginFromNewIpMail` zodra een beheerder inlogt vanaf een adres waarvandaan dat account nog niet eerder is ingelogd (de allereerste login wordt niet gemeld, daarna elk nieuw adres), en `CmsFailedLoginMail` bij een mislukte poging op een account dat via het paneel moet inloggen, hooguit een per kwartier per account (`Cache::add`). Schakelaar `security_alerts_enabled` (standaard aan) en ontvangers `security_alert_emails` (leeg = alle superadmins) bij Instellingen, Beveiliging. Binnen `rescue()`: een mail die niet weg kan houdt niemand tegen bij het inloggen.
- **Verzoeklimieten.** `RateLimits` meldt vier benoemde limiters aan (`dashed-order-pages` 20, `dashed-cart` 60, `dashed-discount-code` 10, `dashed-frontend-auth` 10, per IP per minuut) met een instelling per limiter bij Instellingen, Beveiliging (0 = uit), per verzoek gelezen. De front-end login/registratie (`Login::ensureNotRateLimited`) gebruikt `dashed-frontend-auth`; ec-core hangt zijn routes aan de andere drie.
- **MFA opnieuw bevestigen bij IP-wissel.** `MfaFreshness::stamp()` bewaart naast het tijdstip ook het adres; met `mfa_reverify_on_ip_change` (Instellingen, Account, standaard uit) stuurt `EnsureMfaIsFresh` een sessie vanaf een ander adres naar het codescherm, ook als de termijn in uren op 0 staat. Een sessie van voor deze versie heeft nog geen adres en telt niet als gewisseld.
- **Wachtwoordeisen centraal.** `Password::defaults()` in `packageBooted()`: minimaal `dashed-core.passwords.min_length` (8) tekens en in productie `uncompromised()` (HaveIBeenPwned). Gebruikt overal waar een wachtwoord gezet wordt (registreren, resetten, account, gebruikersresource); inloggen met een bestaand korter wachtwoord blijft werken.
- **Horizon onder dezelfde IP-lijst als het CMS.** `HorizonAccess::allows()` als `Horizon::auth()` na de boot van alle providers: eerst `CmsIpAllowlist`, dan de `viewHorizon`-gate van het project als die bestaat, anders superadmin of het recht `view_horizon`.
- **Beveiligingsheaders.** `Middleware\SecurityHeaders` als laatste globale middleware zet X-Frame-Options, X-Content-Type-Options, Referrer-Policy en Permissions-Policy, plus Strict-Transport-Security over https buiten local; per header instelbaar of uit te zetten in `dashed-core.security_headers`. Een header die de applicatie zelf zette blijft staan. Geen Content-Security-Policy, want "extra scripts" laat inline scripts toe.
- **Vertrouwde proxy's.** `DASHED_TRUSTED_PROXIES` (komma-gescheiden adressen/reeksen of `*`) wordt door `Classes\TrustedProxies::apply()` op Laravels `TrustProxies::at()` gezet. Zonder die variabele ziet een project achter Cloudflare het adres van de proxy, en dan werken de IP-lijst, de verzoeklimieten, de meldingen en MFA-bij-IP-wissel niet zoals bedoeld.
- **robots.txt als route.** `/robots.txt` komt uit `RobotsTxtBuilder`: elk pakket meldt zijn paden aan via `cms()->builder('robotsDisallow', [...])` (core: CMS-pad, `/horizon`, `/livewire/`, de factuuropslag), lokaal `Disallow: /`, altijd een `Sitemap:`-regel. Een fysiek `public/robots.txt` gaat op de webserver voor de route en hoort dus weg.
- **MFA van een collega resetten.** `ResetMfaAction` op de gebruikersresource (tabel en bewerkpagina), alleen voor superadmins en nooit op jezelf: wist app-geheim, herstelcodes en e-mailmethode, logt het in de activiteitenlog en mailt de gebruiker (`MfaResetMail`). Omdat MFA verplicht is krijgt hij bij zijn volgende paginalading de instelpagina.
- **Beveiligingscheck.** Instellingenkaart `SecurityCheckPage` op `Security\SecurityCheck::run()`: debug-modus, `APP_URL` op https, sessiecookie, vertrouwde proxy's (herkent een X-Forwarded-For zonder configuratie), vertrouwde hosts, IP-lijst, automatisch uitloggen, MFA-herbevestiging, beheerders zonder MFA, meldingen, limieten, headers, wachtwoordeisen en robots.txt.
- `LoginAttempt::record()` geeft de regel terug; `Customsetting::flushRuntimeCache()` voor tests (de statische cache lekte instellingen van de ene test in de andere).

### Changed
- **MFA is altijd verplicht, voor iedereen, op elke omgeving.** De schakelaar `force_mfa` per site en de uitzondering voor `local` zijn weg; allebei maakten dat de verplichting ergens niet gold zonder dat iemand het zag. De app-methode staat altijd aan, alleen e-mail als extra methode is nog instelbaar (`mfa_email_enabled`, over alle sites heen gelezen). Bij het uitrollen krijgt elke beheerder zonder ingestelde methode bij de eerstvolgende paginalading de instelpagina.

### Fixed
- **Productie viel om op `Class "Spatie\LaravelIgnition\FlareMiddleware\AddNotifierName" not found`.** Een door spatie/laravel-ignition gepubliceerd `config/flare.php` wijst de Flare-middleware aan onder de Ignition-namespace, maar Ignition zit in require-dev en ontbreekt na `composer install --no-dev`. dashed-core vertaalt die verwijzingen nu bij het registreren naar de gelijknamige middleware uit spatie/laravel-flare (`FlareMiddlewareCompat`), zodat een verouderd config-bestand niet per project hoeft te worden herschreven. De eigen standaardconfig van dashed-core wijst ook niet langer naar Ignition.

### Added
- Webhook idempotency middleware + BaseJob trait + replay command. See docs/webhook-idempotency.md.
- Integrations dashboard, last-edited column, admin stat widgets with drilldown. See docs/admin-overview.md.

## v4.41.0 - 2026-08-25

### Changed
- **Cloudflare zone-purges geknepen van maximaal twee per 30 seconden naar twee per 5 minuten.** Het venster van `EdgePurgeThrottle` stond op 30 seconden, wat neerkomt op ~240 zone-purges per uur bij een shop die de hele dag door producten, voorraden en instellingen wegschrijft. Omdat er met `purge_everything` wordt gepurged, kost elke ronde de hele zone zijn cache. De standaard is nu 300 seconden (~24 per uur) en per project instelbaar via `dashed-core.edge_purge.window_seconds` (`DASHED_EDGE_PURGE_WINDOW_SECONDS`). De eerste wijziging in een venster gaat nog steeds meteen door; alleen de naloper wacht langer. Projecten met een ouder gepubliceerd config-bestand missen de sleutel en vallen terug op 300 in plaats van op 0 — 0 zou de throttle uitschakelen.

## v4.31.4 - 2026-08-05

### Fixed
- **Een blok verslepen maakte de pagina definitief onbewerkbaar** (`Builder::{closure:...getDefaultChildSchemas():949}(): Argument #1 ($itemData) must be of type array, int given`). `getFilamentBuilderBlock()` normaliseerde de state via `formatStateUsing()`, maar Filament implementeert dat als `afterStateHydrated()` — en dat *wijst toe* aan één enkele closure-property, dus het verving stilletjes `Builder::setUp()`'s eigen `hydrateItems()`-hook. Die hook is precies wat items van UUID-keys voorziet, dus de items hielden de kale `0/1/2`-keys die `removeUUIDKeys()` bij elke save wegschrijft. `Builder::getReorderAction()` past de nieuwe volgorde toe met `[...array_flip($arguments['items']), ...$component->getRawState()]`, en array spread behoudt alleen *string*-keys: bij numerieke keys worden beide arrays achter elkaar geplakt en hernummerd, waardoor de integers uit `array_flip()` als state-entries achterbleven. De volgende render gooide daarop, voorgoed. Reorderen werkte hierdoor sowieso nooit — de volgorde veranderde niet, alleen de state raakte stuk. `formatStateUsing()` is verwijderd zodat `hydrateItems()` weer werkt.
- **Een `content`-kolom die voor een locale geen bloklijst bevat, maakte het record onbewerkbaar.** De normalisatie hiervoor zat in `formatStateUsing()` en kwam nooit aan bod: `hydrateState()` bouwt de child-schema's van de items *voordat* het de hydration-hooks afvuurt. De guard zit nu in `ContentBuilder::getRawState()`, het vroegste gedeelde leespunt. Omdat hydration en de add/clone/delete/reorder-acties allemaal read-modify-write op de raw state doen, herstelt zo'n record zichzelf bij de eerstvolgende save. Blokken met een `type` die deze builder niet kent blijven bewust staan, zodat een blok verborgen kan zijn (bijvoorbeeld een ontbrekende Blade-view op deze site) zonder dat de inhoud ervan wordt weggegooid.

## v4.31.3 - 2026-08-05

### Fixed
- **Ingevoegde afbeelding bleef onzichtbaar in de rich editor.** De payload werd als `arguments: [[$payload]]` aan `EditorCommand` meegegeven, één niveau te diep. `runEditorCommands()` spreidt `arguments` uit over de JS-functieparameters, dus `setMediaEmbed()` kreeg `[{...}]` binnen in plaats van `{...}`. Het spreiden van die array naar een object leverde `{"0": {...}}` op, ProseMirror negeerde die onbekende attribuutnaam en maakte de node aan met **alle defaults** — dus `src: null`, wat als `src=""` rendert: een onzichtbare afbeelding. Het commando gaf ondertussen gewoon `true` terug. De payload wordt nu als `arguments: [$payload]` doorgegeven. De inline-varianten in `VideoEmbedPlugin` en `HtmlIdPlugin` hadden dit probleem niet, omdat daar de binnenste haken de payload zelf zijn.

## v4.31.2 - 2026-08-05

### Fixed
- **Afbeelding toevoegen in de rich editor deed niets.** De `mountUsing()` van de `mediaEmbed`-actie riep `$action->fillForm()` aan, maar dat vervángt alleen de `mountUsing`-callback in plaats van hem uit te voeren — de callback stond op dat moment al te draaien, dus het formulier werd nooit gevuld. Daardoor bestond `mountedActions.0.data` niet en faalde de `$wire.$entangle('mountedActions.0.data.mediaId')` van de MediaPicker met *"Livewire property cannot be found on component"*. De picker toonde de selectie wel, maar die bereikte de server nooit. `mountUsing()` vult nu de meegegeven `Schema` direct met `$schema->fill()`, net als in `HtmlIdPlugin`.

## v4.31.1 - 2026-07-16

### Fixed
- **Detailpagina van een verzonden mail met bijlagen gaf een TypeError** (`Argument #1 ($item) must be of type array, string given`). Filament roept de bijlagen-formatter per bijlage aan, dus de state is dan een enkele bijlage in plaats van de volledige lijst; de formatter ging er ten onrechte van uit dat het altijd een lijst was. De weergave ondersteunt nu zowel een enkele bijlage als een lijst, plus lege waarden, via `ViewSentEmail::formatAttachmentState()` met regressietests.

## v4.31.0 - 2026-07-16

### Added
- **Centraal verzonden-mail-logboek.** Elke door de CMS verzonden mail wordt gelogd in `dashed__sent_emails` (onderwerp, afzender, ontvangers, volledige HTML- en tekst-inhoud, bijlage-metadata, gekoppeld bron-model) via een `MessageSent`-listener, zonder dat mailables aangepast hoeven te worden. Aflever-, bounce-, spam-, open- en click-status komt binnen via een beveiligd Postmark-webhook-endpoint (`POST /dashed/webhooks/postmark`). Zichtbaar onder "Verzonden mails" in het admin-panel met een gesandboxte HTML-preview en status-tijdlijn. Open/click-tracking is per site in te stellen; een dagelijkse `dashed:prune-sent-emails` ruimt logs ouder dan de bewaartermijn (standaard 90 dagen) op. Zie `docs/sent-email-log.md`.

## v4.30.1 - 2026-07-15

### Fixed
- **Content-builder record kan niet meer onopslaanbaar worden op een niet-ingevulde taal.** Wanneer de `content` van een model voor een taal nog nooit was ingevuld, gaf Spatie `""` (of een fallback-structuur) terug. De Filament Builder rende dat als blokken zonder hun verplichte `type`-sleutel, waardoor opslaan op die taal faalde met `"type field is required"` — en omdat de taalwisselaar eerst opslaat, kon je ook niet meer van taal wisselen. `getFilamentBuilderBlock()` normaliseert de builder-state nu naar een lege lijst wanneer die geen goed gevormde lijst van getypeerde blokken is. Raakte o.a. auteurspagina's (`dashed-articles`) waarvan de vertaling alleen `name`/`slug` had gevuld.

## v4.23.1 - 2026-06-24

### Fixed
- **Google Analytics (gtag.js) wordt nu direct ingeladen in plaats van uitgesteld.** Met `defer_third_party_scripts` (standaard aan) werd de `gtag('js')`/`gtag('config', ...)`-aanroep in de `DeferredScriptStore` gestopt en pas in een `window.addEventListener('load', ...)` in de footer uitgevoerd. Daardoor faalde de Google-tagverificatie en gingen vroege pageviews verloren. De GA-snippet wordt nu altijd in de standaard directe vorm uitgevoerd, exact zoals Google voorschrijft.

## v4.7.2 - 2026-05-11

### Fixed
- **Test-mail-action op `EmailTemplateResource` vangt nu uitzonderingen op.** Vóór deze release bubbelde een SMTP/auth/DNS-fout naar de Filament-error-handler en zag de gebruiker geen duidelijke melding. Nu komt de exceptie in een rode `Notification` met `$e->getMessage()` als body (zelfde patroon als de bestaande Telegram-, AbandonedCart-, OrderHandledFlow- en PopupFollowUp-test-actions). De exceptie wordt nog steeds via `report()` doorgegeven aan de error-reporter zodat hij in de logs staat.

## v4.7.1 - 2026-05-11

### Fixed
- `dashed:create-user` zet de role nu op `superadmin` in plaats van `admin`. De command is bedoeld voor de initiële bootstrap-gebruiker, die volledige rechten hoort te hebben.

## v4.7.0 - 2026-05-11

### Added
- **Globale e-mail-captura via sessie.** Nieuwe `Dashed\DashedCore\Classes\EmailCapture`-class met `capture($email, $source)`, `current()`, `source()`, `capturedAt()` en `forget()`. Sla het laatste door de bezoeker ingevulde adres + bron + tijdstip op in de sessie zodat het cross-page beschikbaar is. Schrijft alleen geldige adressen (`FILTER_VALIDATE_EMAIL`) en slaat een no-op-write over bij hetzelfde adres.
- **`capturedEmail()` global helper-functie** en **`$capturedEmail` blade-variabele** (via `View::composer('*')`) — toegankelijk in elke view voor voorvullen of personalisatie. Voorbeeld: `<input type="email" value="{{ $capturedEmail }}">`.

## v4.6.6 - 2026-05-08

### Added
- `body-extend.blade.php` luistert nu naar `livewire:navigated` en vuurt bij iedere Livewire-SPA-navigatie opnieuw `fbq('track', 'PageView')` + een `dataLayer.push({event: 'page_view', page_path})` af. Voorheen werd PageView alleen op een volledige page-reload afgevuurd (via head.blade.php), waardoor wire:navigate-navigaties tussen pagina's nooit een PageView-hit naar Facebook of GA4 stuurden.

## v4.6.5 - 2026-05-08

### Fixed
- `body-extend.blade.php` registreert Livewire-event listeners (`formSubmitted`, `searchInitiated`) nu defensief: als `window.Livewire` al bestaat (Livewire al geïnitialiseerd voordat dit script-tag werd geparsed) bind direct, anders luistert 'm op `livewire:init`. Voorheen ging registratie altijd via `addEventListener('livewire:init', ...)` waardoor de callback nooit liep wanneer `@livewireScripts` vóór de body-extend in de layout stond — `livewire:init` was dan al gevuurd en alle Pixel-/dataLayer-event-bindingen werden gemist.

## v4.6.4 - 2026-05-08

### Fixed
- Stub `resources/component-templates/master.blade.php` includeert nu standaard `<x-dashed-ecommerce-core::frontend.body-extend/>` (was uitgecommentarieerd). Zonder die regel waren de Livewire-listeners voor `productAddedToCart`, `viewProduct`, `checkoutSubmitted` en `orderPaid` niet geregistreerd op niet-checkout-pagina's, waardoor de Facebook Pixel (en TikTok / GA4 datalayer) AddToCart, ViewContent en Purchase events nooit vuurden buiten de checkout-flow. **Bestaande consumer-projecten moeten zelf hun lokale `resources/views/components/master.blade.php` bijwerken.**

## v4.6.3 - 2026-05-08

### Fixed
- Facebook Pixel snippet wordt niet meer in `window.addEventListener('load', ...)` ingepakt door `DeferredScriptStore`. Het base-snippet defineert `fbq` als queueing-functie en moet sync beschikbaar zijn vóór Livewire-event listeners (AddToCart, ViewContent, Purchase, AddPaymentInfo, InitiateCheckout) `typeof fbq` checken — anders gingen die events stil verloren wanneer ze vóór window.load vuurden. Bovendien zag Facebook Pixel Helper / Events Manager geen pixel omdat PageView pas na window.load init'te. Pixel laadt nu altijd inline in `<head>`; `fbevents.js` blijft async geladen via de standaard FB-snippet (`t.async=!0`) dus performance-impact is minimaal.

## v4.6.1 - 2026-05-07

### Fixed
- `body-extend.blade.php` rendert nu maximaal 1 actieve popup als Livewire-component (sorteert op `id` desc en pakt de eerste). Voorheen werden alle actieve popups in een `@foreach` gemount, waardoor er bij meerdere actieve popups in de DB twee popups gelijktijdig konden verschijnen.

## v4.6.0 - 2026-05-07

### Added
- `Dashed\DashedCore\Filament\Actions\NestableSortingAction::make()` — gedeelde drag-and-drop tree-sorter Action voor Filament 4. Werkt op zowel `ListRecords`-pages als `RelationManager`s. Parameters: query-builder + `parentColumn`/`labelColumn`/`orderColumn` + optionele `labelResolver` closure + aanpasbare lege/succes-labels.
- `Dashed\DashedCore\Filament\Concerns\HasNestableSortingAction` — trait voor `ListRecords`-pages die via `getNestableSortingHeaderAction()` automatisch de Sorteren-knop teruggeeft wanneer het Resource's model `IsVisitable` gebruikt en `canHaveParent() === true` retourneert. Multi-site `thisSite()` scope wordt automatisch toegepast wanneer aanwezig op het model.
- Filament-asset `nestable-sorting.js` (geregistreerd via `FilamentAsset::register`) en views `dashed-core::filament.nestable-sorting-modal` + `_nestable-sorting-node`. JS laadt SortableJS via CDN op eerste open.

## v4.5.2 - 2026-05-07

### Added
- `dashed:cleanup-old-not-found-page-occurrences` Artisan-command. Verwijdert (force-delete) records uit `dashed__not_found_page_occurrences` ouder dan de geconfigureerde bewaartermijn (`Customsetting('not_found_page_occurrences_retention_days')`, default 30 dagen). De `NotFoundPage`-records zelf blijven staan; alleen hun bezoek-historie wordt opgeschoond. `total_occurrences` en `last_occurrence` op `NotFoundPage` worden na de opschoning herberekend zodat de teller in het admin-overzicht klopt. Geregistreerd in de scheduler op `daily()`.
- `NotFoundPageSettingsPage` (Filament) onder Instellingen > "404-pagina" met één veld "Bewaartermijn 404-bezoeken (dagen)" (numeriek, 1–3650, default 30). Gebruikt dezelfde patroon als `ExportSettingsPage`. Schrijft per site naar `Customsetting('not_found_page_occurrences_retention_days')`.

## v4.5.1 - 2026-05-07

### Changed
- `NotificationSubscriptions` Filament-pagina is verplaatst naar de Settings-pagina's (via `cms()->registerSettingsPage()`) en niet meer als losse sidebar-knop in de "Overige"-groep. `shouldRegisterNavigation = false` zodat de pagina niet meer in de hoofd-navigatie verschijnt; admins openen 'm via Instellingen > "Mijn samenvattingen".

## v4.5.0 - 2026-05-07

### Changed
- **`dashed-core::emails.layout` "Bezoek :siteName:"-CTA-button is nu opt-in** via een nieuwe `$showVisitSiteCta` prop (default `false`). Voorheen werd de button standaard onder elke mail getoond, wat te dominant was voor mails als order-opvolg / review-request. De header blijft clickable en de domein-link onder de copyright-regel blijft staan, dus de site-link is nog steeds aanwezig in de footer. Mailables die de CTA-button willen tonen kunnen `'showVisitSiteCta' => true` meegeven aan `->view(...)->with([...])`.

### Added
- **Framework voor admin samenvatting-mails (Fase 1).** Eerste stap van een feature waarmee admins zich kunnen abonneren op periodieke samenvattings van data uit de dashed-modules (omzet, popup-stats, follow-up flows, MyParcel labels, marketing posts, etc).
  - Nieuwe migratie `dashed__summary_subscriptions` met unique index op (user_id, contributor_key) en een index op (next_send_at, frequency).
  - Eloquent model `Dashed\DashedCore\Models\SummarySubscription` met `due()`-scope voor de scheduler.
  - Contract `Dashed\DashedCore\Services\Summary\Contracts\SummaryContributorInterface` plus immutable DTOs `SummaryPeriod` en `SummarySection` zodat packages een sectie kunnen bijdragen.
  - Twee nieuwe email-blocks `stats` en `table` (geregistreerd in `cms()->emailBlocks()`), inline-styled en mail-client-veilig, met afwisselende rij-achtergronden.
  - Mailable `Dashed\DashedCore\Mail\SummaryMail` die de unified `dashed-core::emails.layout` gebruikt en secties stabiel sorteert op title.
  - Artisan command `dashed:dispatch-summary-mails` met `nextTickFor()`-helper. Geregistreerd in de scheduler op `everyFifteenMinutes()->withoutOverlapping()`. Dispatch-uur is configureerbaar via `Customsetting::get('summary_dispatch_hour', null, 9)`. Iedere contributor-aanroep en mail-verzending zit in zijn eigen try/catch + `report()` zodat een falende contributor de hele dispatch niet blokkeert.
  - Filament-pagina `Dashed\DashedCore\Filament\Pages\NotificationSubscriptions` op slug `me/summary-subscriptions` met een Select per geregistreerde contributor en een header-action "Stuur testmail nu" die synchronously alle actieve subscriptions van de huidige user mailt zonder `next_send_at` te updaten.
  - Bestaande `NotificationSettingsPage` uitgebreid met sectie "Samenvattings-defaults": per contributor 1 select die schrijft naar `Customsetting::set("summary_default_{key}", $value, $siteId)`.
  - Nieuwe builder-key `summaryContributors` zodat packages in hun eigen ServiceProvider hun contributor-class kunnen registreren via `cms()->builder('summaryContributors', [...])`.
- Fase 2 (de feitelijke contributors per package) volgt in aparte minor-bumps van `dashed-ecommerce-core`, `dashed-popups`, `dashed-forms`, `dashed-marketing` en `dashed-ecommerce-myparcel`.

## v4.4.0 - 2026-05-06

### Added
- **Inloggegevens-mail bij het aanmaken van een admin via het volledige formulier.** `CreateUser` (UserResource) verstuurt nu na save een `NewAdminAccountMail` met het zelf ingevulde plaintext-wachtwoord, mits de rol `admin` of `superadmin` is. Voorheen werd alleen via de "Admin user aanmaken"-quick-action op de lijst een mail verstuurd; bij het volledige create-formulier kreeg de nieuwe admin niets. Mail-fouten faillen niet de create maar tonen een waarschuwingsnotificatie.
- **"Nieuw wachtwoord versturen"-knop op de gebruiker-edit-pagina.** Filament header-action met confirmation-modal die een willekeurig wachtwoord (`bin2hex(random_bytes(8))`, 16 hex-chars) genereert, hash't, opslaat en direct via `NewAdminAccountMail` naar de gebruiker mailt. Werkt voor elke gebruiker, niet alleen admins. Faalt-veilig: als de mail niet weg kan rolt het opgeslagen wachtwoord niet terug, maar wordt een danger-notification getoond zodat de admin het handmatig kan delen.

## v4.3.6 - 2026-05-05

### Changed
- De gedeelde "Status"-kolom uit `HasVisitableTab::visitableTableColumns()` is nu sorteerbaar. De accessor `getStatusAttribute()` is geen echt DB-veld, dus de sortable-callback ordent via `orderByRaw` op een `CASE`-expressie die `public`, `start_date` en `end_date` in dezelfde combinatie evalueert als de accessor zelf. Werkt automatisch door in alle Resources die `visitableTableColumns()` gebruiken (Page, Article, ArticleCategory, Vacancy, VacancyCategory, Product, ProductGroup, ProductCategory).

## v4.3.5 - 2026-05-04

### Changed
- Standaard label van de afmeld-link in `dashed-core::emails.layout` ingekort van "Afmelden voor deze automatische e-mails" naar simpel **"Afmelden"**.

## v4.3.4 - 2026-05-04

### Added
- `dashed-core::emails.layout` accepteert nu optionele `$unsubscribeUrl` + `$unsubscribeLabel` props die als kleine onderlijnde link onderin de footer worden gerenderd (alleen zichtbaar wanneer `$unsubscribeUrl` is gezet). Mailables die in een automatische flow zitten kunnen hiermee een afmeld-link tonen zonder de layout-blade aan te passen.

## v4.3.3 - 2026-05-03

### Added
- **Website-link in alle systeem-mails** via `dashed-core::emails.layout`. De header (logo of site-naam tegen de primaryColor band) is nu een clickable link naar de website, en boven de footer komt een "Bezoek :siteName:" CTA-button + onder de © regel een onderlijnde domein-link. URL wordt in deze volgorde opgelost: `Customsetting::get('site_url')` -> `config('app.url')`. `EmailRenderer::render()` levert `$siteUrl` mee aan de layout. Geldt automatisch voor admin order confirmation, payment-link, password reset, abandoned-cart en alle andere mails die de unified layout gebruiken.

### Changed
- Em-dashes (U+2014) verwijderd uit alle source-bestanden, blade-templates en CHANGELOG-entries van deze package.

## v4.3.2 - 2026-05-03

### Changed
- `order-summary` email block toont nu de gebruikte kortingscode + percentage in het discount-label naast het kortingsbedrag (bv. "Korting (TERUG-ABCD1234 - 10%)" ipv enkel "Korting"). Wordt automatisch zichtbaar in alle emails die dit block gebruiken (admin order confirmation, payment link, cancelled order, etc.).

## v4.3.1 - 2026-05-01

### Changed
- Fullscreen-toggle weer als regulier item in de toolbar (eerste positie) i.p.v. absoluut gepositioneerd. Past nu netjes op één regel doordat undo/redo/strike/underline al uit de lijst zijn gehaald.

## v4.3.0 - 2026-05-01

### Added
- Schermvullende modus voor `cms()->editorField()`: een toggle-icoon rechtsboven in de toolbar opent de editor over het volledige scherm. Esc of nogmaals klikken sluit. Werkt automatisch op élke RichEditor in het Filament-panel via een MutationObserver - geen aanpassing aan losse veld-aanroepen nodig.
- Sticky toolbar in elke RichEditor: de knoppenbalk blijft `position: sticky; top: 0` zodat hij altijd zichtbaar is bij het scrollen door lange content.
- `FilamentRichContentServiceProvider` registreert nu een nieuwe `Css` en `Js` asset (`rich-editor-fullscreen`) die via `php artisan filament:assets` worden gepubliceerd.

### Changed
- `editorField()` toolbar opgeschoond: `undo`, `redo`, `strike` en `underline` verwijderd uit de hoofd-toolbar; `underline` en `strike` ook uit de paragraph floating-toolbar.

## v4.2.0 - 2026-04-27

### Added
- Nieuwe public API `cms()->registerNavigationGroup(string $name, int $sort = 100)` waarmee elke package zelf zijn Filament navigatiegroep registreert. Eerste registratie per naam wint op sort zodat plugins niet over elkaars positie strijden. Sortwaarden gaan in stappen van 10 (10 Content, 20 Artikelen, 30 E-commerce, 40 Producten, 50 Formulieren, 60 Marketing, 70 Gebruikers, 80 Performance, 90 Routes, 100 Overige, 110 Statistics, 120 Export) zodat tussenliggende ruimte vrij is voor nieuwe groepen.
- `CMSManager::getFilamentPanelItems()` leest nu `cms()->builder('navigationGroups')`, sorteert op `sort` en past `->navigationGroups([...])` toe op het Filament-panel. Roept `->navigationGroups()` alleen aan als er groepen geregistreerd zijn, dus geen lege call op een kale installatie.
- `DashedCoreServiceProvider::bootingPackage()` registreert de eigen groepen Content, Gebruikers, Performance, Routes en Overige.

## v4.1.0 - 2026-04-24

### Added
- `EmailTemplate`-model is nu vertaalbaar (`subject`, `from_name`, `blocks`) via `spatie/laravel-translatable`.
- `HasEmailTemplate`-trait-methods (`renderFromTemplate`, `templateSubject`, `templateFrom`) accepteren een optionele `?string $locale` parameter.
- Nieuwe `ResolvesEmailLocale`-trait voor Mailables om locale af te leiden uit order/customer-context.
- Filament-Resource heeft nu locale-tabs (via LaraZeus SpatieTranslatable).
- Nieuwe Filament-actions "Kopieer naar locale" en "Vertaal met DeepL" op de edit-page.
- Locale-completeness-badge op de tabel-lijst + waarschuwing op de edit-page bij ontbrekende vertalingen.

### Changed
- `EmailRenderer::render()` en `renderSubject()` accepteren een `?string $locale`; rendering scoped binnen een locale-savepoint om `__()`/`trans()` in block-renderers correct te laten werken.

### Fixed
- `name` en `mailable_key` blijven zichtbaar bij taalwisseling (`Placeholder` in plaats van disabled `TextInput`).
- "Kopieer naar locale" en "Vertaal met DeepL" modals: `from_locale` defaultet op de huidige actieve locale, `to_locales` op alle andere.
- `EmailTemplate::getFallbackLocale()` valt terug op een locale die daadwerkelijk inhoud heeft (niet blindelings op `config('app.fallback_locale')`), zodat renderen nooit naar een lege locale valt.
- Waarschuwingstekst en badge-tooltip tonen locale-codes in hoofdletters (NL, EN).

### Migration
- `2026_04_24_100000_make_email_templates_translatable.php`: converteert `subject` en `from_name` naar `longText` en wikkelt bestaande data onder `config('app.locale')`.
- `2026_04_24_120000_relocate_email_template_locale_key.php`: repair-migratie die op installs met `app.locale != app.fallback_locale` de door de eerste migratie onder `app.fallback_locale` gezette data terugzet onder `app.locale` - alleen wanneer de `app.locale`-key nog leeg is.

## v4.0.137 - 2026-04-22

### Added

- `CustomStructuredData` model plus `HasStructuredData` trait for morph-many
  JSON-LD snippets per subject. Stored in the new `dashed__custom_structured_data` table.
- Frontend head-partial now renders any `seo()->metaData('customStructuredData')`
  array entries as `<script type="application/ld+json">` blocks.

### Changed

- `HasEditableCMSActions` trait now injects `RequestSeoAuditAction` (from dashed-marketing)
  instead of `RequestSeoImprovementAction`. The class_exists guard still keeps the
  trait usable without dashed-marketing.

### Coordinated with

- Requires dashed-marketing v4.12.0 in the same release cycle. Consumers using
  dashed-marketing must upgrade both packages together; the old `RequestSeoImprovementAction`
  is gone from marketing and this trait must point at the new one.

## 1.0.0 - 202X-XX-XX

- initial release
