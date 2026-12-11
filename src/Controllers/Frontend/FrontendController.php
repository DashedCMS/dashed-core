<?php

namespace Dashed\DashedCore\Controllers\Frontend;

use Dashed\DashedCore\Classes\Seo\RobotsDecision;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use Dashed\DashedCore\Classes\Sites;
use Illuminate\Support\Facades\View;
use Dashed\DashedCore\Classes\Locales;
use Dashed\DashedCore\Models\Redirect;
use Dashed\DashedCore\Classes\Redirects\RedirectChain;
use Dashed\DashedCore\Models\NotFoundPage;
use Dashed\DashedCore\Models\Customsetting;

class FrontendController extends Controller
{
    /**
     * De titel van de 404- en 410-pagina, in de taal van het verzoek en aan te
     * passen via Vertalingen (groep not-found). Stond vast op Nederlands, ook
     * op /en/ en /de/.
     */
    public static function notFoundTitle(): string
    {
        $defaults = ['nl' => 'Pagina niet gevonden', 'en' => 'Page not found', 'de' => 'Seite nicht gefunden', 'fr' => 'Page introuvable'];
        $default = $defaults[app()->getLocale()] ?? $defaults['nl'];

        if (! class_exists(\Dashed\DashedTranslations\Models\Translation::class)) {
            return $default;
        }

        return (string) \Dashed\DashedTranslations\Models\Translation::get('not-found-meta-title', 'not-found', $default);
    }

    public static function pageNotFoundView()
    {
        seo()->metaData('metaTitle', static::notFoundTitle());
        RobotsDecision::markNotFound();

        if (View::exists(config('dashed-core.site_theme', 'dashed') . '.not-found.show')) {
            return response()
                ->view(config('dashed-core.site_theme', 'dashed') . '.not-found.show')
                ->setStatusCode(404);
        }

        abort(404);
    }

    public function pageNotFound()
    {
        NotFoundPage::saveOccurrence(
            str(request()->fullUrl())->replace(request()->root(), ''),
            404,
            request()->header('referer'),
            request()->userAgent(),
            request()->ip(),
            Sites::getActive(),
            app()->getLocale(),
            strtolower(request()->getHost())
        );

        return self::pageNotFoundView();
    }

    public function index($slug = null)
    {
        $originalSlug = $slug ?? '';

        // Media route hard skip
        if (str($slug)->contains('__media/')) {
            abort(404);
        }

        // Locale-prefix strippen (bijv. nl/slug, en/slug)
        $slug = $this->stripLocalePrefix($slug);

        // Twitter-handles zet FrontendMiddleware, voor elke route.
        $defaultMetaImage = Customsetting::get('default_meta_data_image');
        if ($defaultMetaImage) {
            // Let op: dit is bewust de "ruwe" waarde (id / referentie),
            // later wordt hij pas naar een echte URL omgezet.
            seo()->metaData('metaImage', $defaultMetaImage);
        }

        // Route models afhandelen
        foreach (cms()->builder('routeModels') as $routeModel) {
            $response = $this->resolveRouteModel($routeModel, $slug);

            // 1) Normale view-response
            if ($response instanceof \Illuminate\View\View) {
                $this->enrichSchemasWithPageMeta();

                if ($redirect = cms()->checkModelPassword()) {
                    return $redirect;
                }

                // Laat Laravel zelf de view -> Response conversion doen
                return $response;
            }

            // 2) "pageNotFound" signaal
            if ($response === 'pageNotFound') {
                if ($redirectResponse = $this->findRedirectResponse($slug, $originalSlug)) {
                    return $redirectResponse;
                }

                return $this->$response();
            }

            // 3) Livewire component response
            if (is_array($response) && isset($response['livewireComponent'])) {
                if ($redirect = cms()->checkModelPassword()) {
                    return $redirect;
                }

                return view('dashed-core::layouts.livewire-master', [
                    'livewireComponent' => $response['livewireComponent'],
                    'parameters' => $response['parameters'] ?? [],
                ]);
            }
        }

        // Geen route match – alsnog redirect proberen
        if ($redirectResponse = $this->findRedirectResponse($slug, $originalSlug)) {
            return $redirectResponse;
        }

        return $this->pageNotFound();
    }

    /**
     * Haalt locale-prefix (nl/, en/, etc.) van de slug af.
     */
    protected function stripLocalePrefix(?string $slug): string
    {
        $slug = $slug ?? '';

        if ($slug === '') {
            return '';
        }

        foreach (Locales::getLocales() as $locale) {
            $localeId = $locale['id'] ?? null;

            if (! $localeId) {
                continue;
            }

            if ($slug === $localeId) {
                return '';
            }

            $prefix = $localeId . '/';

            if (Str::startsWith($slug, $prefix)) {
                return Str::substr($slug, strlen($prefix));
            }
        }

        return $slug;
    }

    /**
     * Resolve een route model uit cms()->builder('routeModels').
     */
    protected function resolveRouteModel(array $routeModel, string $slug)
    {
        if (isset($routeModel['class']) && method_exists($routeModel['class'], 'resolveRoute')) {
            return $routeModel['class']::resolveRoute([
                'slug' => $slug,
            ]);
        }

        return $routeModel['routeHandler']::handle([
            'slug' => $slug,
        ]);
    }

    /**
     * LocalBusiness schema verrijken met paginatitel + meta image (indien aanwezig).
     */
    protected function enrichSchemasWithPageMeta(): void
    {
        // Een meta-afbeelding is vaak nog een media-id; hier wordt hij een URL.
        // De naam en afbeelding van het organisatieschema blijven die van de
        // site, niet van de pagina.
        if ($metaImage = seo()->metaData('metaImage')) {
            $media = mediaHelper()->getSingleMedia($metaImage, 'huge');

            if (is_object($media) && ! empty($media->url)) {
                seo()->metaData('metaImage', $media->url);
            }
        }
    }

    /**
     * Vindt een redirect voor slug / originalSlug en geeft direct een RedirectResponse terug,
     * of null als er niks gevonden wordt.
     */
    protected function findRedirectResponse(string $slug, string $originalSlug)
    {
        // Het gevraagde pad met taalprefix; Redirect::lookup valt zelf terug op het pad zonder prefix. Het eindadres
        // komt in één stap en wijst nooit terug naar dit pad.
        $resolved = Redirect::resolveFor('/' . ltrim($originalSlug !== '' ? $originalSlug : $slug, '/'));

        if (! $resolved) {
            $target = RedirectChain::encodedQueryTarget($originalSlug !== '' ? $originalSlug : $slug, request()->getQueryString());

            return $target ? redirect($target, 301) : null;
        }

        if ($resolved['status'] === RedirectChain::GONE) {
            return $this->pageGone();
        }

        return redirect($resolved['to'], $resolved['status']);
    }

    /**
     * 410: de pagina is bewust weg. Zelfde nette pagina als bij een 404, zodat Google het adres sneller loslaat.
     */
    public function pageGone()
    {
        NotFoundPage::saveOccurrence(
            str(request()->fullUrl())->replace(request()->root(), ''),
            410,
            request()->header('referer'),
            request()->userAgent(),
            request()->ip(),
            Sites::getActive(),
            app()->getLocale(),
            strtolower(request()->getHost())
        );

        seo()->metaData('metaTitle', static::notFoundTitle());
        RobotsDecision::markNotFound();

        if (View::exists(config('dashed-core.site_theme', 'dashed') . '.not-found.show')) {
            return response()
                ->view(config('dashed-core.site_theme', 'dashed') . '.not-found.show')
                ->setStatusCode(410);
        }

        abort(410);
    }
}
