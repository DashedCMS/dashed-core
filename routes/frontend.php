<?php

use Illuminate\Support\Facades\Route;
use Dashed\DashedCore\Middleware\ResponseCache;
use Dashed\DashedCore\Middleware\AuthMiddleware;
use Dashed\DashedCore\Middleware\AdminMiddleware;
use Dashed\DashedCore\Middleware\GuestMiddleware;
use Dashed\DashedTranslations\Models\Translation;
use Dashed\DashedCore\Middleware\FrontendMiddleware;
use Dashed\DashedCore\Controllers\Frontend\AuthController;
use Dashed\LaravelLocalization\Facades\LaravelLocalization;
use Dashed\DashedCore\Controllers\Frontend\AccountController;
use Dashed\DashedCore\Controllers\Frontend\FrontendController;
use Dashed\DashedCore\Controllers\OAuth\GoogleOAuthController;
use Dashed\DashedCore\Controllers\Frontend\CsrfTokenController;
use Dashed\DashedCore\Controllers\Frontend\MailTrackingController;
use Dashed\DashedCore\Middleware\AddLivewireReferrerToFlareMiddleware;
use Dashed\LaravelLocalization\Middleware\LaravelLocalizationViewPath;
use Dashed\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;

// Uncached CSRF token endpoint - always excluded from response cache (dashed/* prefix).
// Returns a fresh session token so JS on cache hits can patch Livewire + the XSRF-TOKEN cookie.
Route::get('/dashed/csrf-token', CsrfTokenController::class)
    ->middleware(['web'])
    ->name('dashed.frontend.csrf-token');

// A/B-tests op blokken: vertoningen en kliks. Buiten de web-groep (geen
// sessie, geen CSRF): de pagina komt uit de responscache. Niet onder /dashed,
// die prefix staat op sommige servers dicht.
Route::post('/ab-test/event', \Dashed\DashedCore\Controllers\Frontend\AbTestEventController::class)
    ->middleware('throttle:60,1')
    ->name('dashed.ab-tests.event');

// Privé uploads van bezoekers (formulieren, product-extra's, livechat): alleen
// voor paneelgebruikers of met een tijdelijke gesigneerde link. Bewust niet
// onder /dashed: die prefix staat op sommige servers dicht voor vreemde IP's.
Route::get('/private-uploads/{path}', \Dashed\DashedCore\Http\Controllers\PrivateUploadController::class)
    ->where('path', '[a-z0-9-]+/[0-9a-f-]{36}\.[a-z0-9]{2,5}')
    ->middleware(['web'])
    ->name(\Dashed\DashedCore\Security\Uploads\PrivateUploads::ROUTE);

// Kliks en opens uit mails: buiten de web-groep, want een pixel of redirect
// heeft geen sessie nodig. De paden bevatten bewust geen woorden als "track" of
// "pixel", die op de filterlijsten van adblockers staan.
Route::get('/m/k/{id}', [MailTrackingController::class, 'click'])
    ->where('id', '[A-Za-z0-9]{32}')
    ->name('dashed.frontend.mail.click');

Route::get('/m/p/{id}.gif', [MailTrackingController::class, 'open'])
    ->where('id', '[A-Za-z0-9]{32}')
    ->name('dashed.frontend.mail.open');

// Initialen-avatar voor gebruikers zonder eigen foto (User::avatar_url).
// Buiten de web-groep en niet onder /dashed, zie InitialsAvatar.
Route::get('/user-avatar/{initials}', \Dashed\DashedCore\Controllers\Frontend\UserAvatarController::class)
    ->where('initials', \Dashed\DashedCore\Classes\Avatars\InitialsAvatar::PATTERN)
    ->name(\Dashed\DashedCore\Classes\Avatars\InitialsAvatar::ROUTE);

// Korte campagnelinks uit de UTM-linkbouwer. Eén letter als prefix zodat de
// link op drukwerk kort blijft; buiten de web-groep, want een doorverwijzing
// heeft geen sessie nodig en mag nooit uit de responscache komen.
Route::get('/' . \Dashed\DashedCore\Classes\ShortLinks\ShortLinks::PREFIX . '/{code}', \Dashed\DashedCore\Controllers\Frontend\ShortLinkController::class)
    ->where('code', \Dashed\DashedCore\Classes\ShortLinks\ShortLinks::CODE_PATTERN)
    ->name('dashed.frontend.short-link');

if (config('dashed-core.default_auth_pages_enabled', true)) {

    Route::group(
        [
            'prefix' => LaravelLocalization::setLocale(),
            'middleware' => array_merge(['web', FrontendMiddleware::class, \Dashed\DashedCore\Middleware\LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class, LaravelLocalizationViewPath::class], cms()->builder('frontendMiddlewares')),
        ],
        function () {
            //Auth routes
            Route::get('/' . Translation::get('logout-slug', 'slug', 'logout'), [AuthController::class, 'logout'])->name('dashed.frontend.auth.logout');
            Route::group([
                'middleware' => [GuestMiddleware::class],
            ], function () {
                //                Route::get('/'.Translation::get('login-slug', 'slug', 'login'), [AuthController::class, 'login'])->name('dashed.frontend.auth.login');
                //                Route::post('/'.Translation::get('login-slug', 'slug', 'login'), [AuthController::class, 'loginPost'])->name('dashed.frontend.auth.login.post');
                //                Route::post('/'.Translation::get('register-slug', 'slug', 'register'), [AuthController::class, 'login'])->name('dashed.frontend.auth.register');
                //                Route::post('/'.Translation::get('register-slug', 'slug', 'register'), [AuthController::class, 'registerPost'])->name('dashed.frontend.auth.register.post');

                //                Route::get('/'.Translation::get('forgot-password-slug', 'slug', 'forgot-password'), [AuthController::class, 'forgotPassword'])->name('dashed.frontend.auth.forgot-password');
                //                Route::post('/'.Translation::get('forgot-password-slug', 'slug', 'forgot-password'), [AuthController::class, 'forgotPasswordPost'])->name('dashed.frontend.auth.forgot-password.post');
                //                Route::get('/'.Translation::get('reset-password-slug', 'slug', 'reset-password').'/{passwordResetToken}', [AuthController::class, 'resetPassword'])->name('dashed.frontend.auth.reset-password');
                //                Route::post('/'.Translation::get('reset-password-slug', 'slug', 'reset-password').'/{passwordResetToken}', [AuthController::class, 'resetPasswordPost'])->name('dashed.frontend.auth.reset-password.post');
            });

            Route::group([
                'middleware' => [AuthMiddleware::class],
            ], function () {
                //Account routes
                Route::prefix('/' . Translation::get('account-slug', 'slug', 'account'))->group(function () {
                    //                    Route::get('/', [AccountController::class, 'account'])->name('dashed.frontend.account');
                    //                    Route::post('/', [AccountController::class, 'accountPost'])->name('dashed.frontend.account.post');
                });
            });
        }
    );
}

Route::get('/oauth/google', [GoogleOAuthController::class, 'redirect'])
    ->middleware(['web', AdminMiddleware::class])
    ->name('google.oauth.redirect');
Route::get('/oauth/google/callback', [GoogleOAuthController::class, 'callback'])
    ->middleware(['web', AdminMiddleware::class])
    ->name('google.oauth.callback');

// Dynamisch, opgebouwd uit wat de pakketten aanmelden; zie RobotsTxtBuilder.
// "Dit was ik niet"-link uit de loginmail (zie LockUserAction). Ondertekend,
// zeven dagen geldig, GET bevestigt, POST vergrendelt.
Route::match(['GET', 'POST'], '/dashed/security/not-me/{user}', \Dashed\DashedCore\Controllers\Frontend\NotMeController::class)
    ->middleware(['web', 'signed', 'throttle:10,1'])
    ->name('dashed.security.not-me');

// Voorvertoning van een bewerkpagina (EditorPreview): ondertekend, alleen
// voor de ingelogde beheerder die hem opende, buiten de responsecache.
Route::get('/cms-preview/{token}', \Dashed\DashedCore\Controllers\Frontend\EditorPreviewController::class)
    ->where('token', '[a-f0-9]{40}')
    ->middleware(['web', 'signed', FrontendMiddleware::class])
    ->name('dashed.editor.preview');
// Tevredenheidsvraag uit een mail: ondertekend, onder /dashed/ zodat de
// responsecache hem overslaat. GET toont, POST slaat op.
Route::match(['GET', 'POST'], '/dashed/feedback/{token}/{score}', \Dashed\DashedCore\Controllers\Frontend\SatisfactionController::class)
    ->where(['token' => '[A-Za-z0-9]{40}', 'score' => '[1-5]'])
    ->middleware(['web', 'signed', 'throttle:20,1'])
    ->name(\Dashed\DashedCore\Satisfaction\Satisfaction::ROUTE_SHOW);

// Een fysiek public/robots.txt gaat op de webserver voor deze route.
Route::get('/robots.txt', \Dashed\DashedCore\Controllers\Frontend\RobotsTxtController::class)
    ->name('dashed.frontend.robots');

// Overzicht van de site voor AI-systemen, per site aan te zetten; zie LlmsTxt.
Route::get('/sitemap.xml', \Dashed\DashedCore\Controllers\Frontend\SitemapController::class)->name('dashed.frontend.sitemap');
Route::get('/{file}.xml', \Dashed\DashedCore\Controllers\Frontend\SitemapController::class)
    ->where('file', 'sitemap-[A-Za-z]{2,3}(-[0-9]+)?')
    ->name('dashed.frontend.sitemap-part');

Route::get('/llms.txt', \Dashed\DashedCore\Controllers\Frontend\LlmsTxtController::class)
    ->name('dashed.frontend.llms-txt');

Route::fallback([FrontendController::class, 'index'])
    // Als eerste, vóór de sessie: zie RejectNonPageRequests.
    ->middleware(array_merge([\Dashed\DashedCore\Middleware\RejectNonPageRequests::class, 'web', ResponseCache::class, FrontendMiddleware::class, AddLivewireReferrerToFlareMiddleware::class, \Dashed\DashedCore\Middleware\LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class, LaravelLocalizationViewPath::class], cms()->builder('frontendMiddlewares')))
    ->name('dashed.frontend.general.index')
    ->where('slug', '.*');
