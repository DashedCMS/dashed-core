<?php

namespace Dashed\DashedCore\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Dashed\DashedCore\Classes\Locales;
use Dashed\LaravelLocalization\LanguageNegotiator;

class LocaleSessionRedirect
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $params = explode('/', $request->path());
        $locale = session('locale', false);
        $localization = app('laravellocalization');

        // Een domein dat een taal vastlegt: die taal geldt, ongeacht wat de
        // sessie onthield, en een andere taal met een eigen domein gaat
        // permanent naar dat domein.
        $fixed = method_exists($localization, 'localeFixedByHost') ? $localization->localeFixedByHost() : null;
        if ($fixed) {
            if (\count($params) > 0 && $localization->checkLocaleInSupportedLocales($params[0]) && $params[0] !== $fixed) {
                $origin = $localization->originForLocale($params[0]);
                if ($origin !== null) {
                    return redirect()->to($localization->getLocalizedURL($params[0], $request->fullUrl()), 301);
                }

                // Een taal zonder eigen domein blijft met prefix op dit domein.
                session(['locale' => $params[0]]);
                Locales::setLocale($params[0]);

                return $next($request);
            }

            session(['locale' => $fixed]);
            Locales::setLocale($fixed);

            if (\count($params) > 0 && $params[0] === $fixed) {
                return redirect()->to($localization->getNonLocalizedURL(), 301);
            }

            return $next($request);
        }

        if (\count($params) > 0 && app('laravellocalization')->checkLocaleInSupportedLocales($params[0])) {
            session(['locale' => $params[0]]);
            Locales::setLocale($params[0]);

            if ($params[0] == app('laravellocalization')->getDefaultLocale() && app('laravellocalization')->isHiddenDefault($params[0])) {
                // Permanent: met een verborgen standaardtaal is /nl/... nooit het goede adres.
                return redirect()->to(app('laravellocalization')->getNonLocalizedURL(), 301);
            }

            return $next($request);
        } elseif (\count($params) > 0 && ! app('laravellocalization')->checkLocaleInSupportedLocales($params[0])) {
            session(['locale' => app('laravellocalization')->getDefaultLocale()]);
            Locales::setLocale(app('laravellocalization')->getDefaultLocale());

            return $next($request);
        }

        if (empty($locale) && app('laravellocalization')->hideUrlAndAcceptHeader()) {
            // When default locale is hidden and accept language header is true,
            // then compute browser language when no session has been set.
            // Once the session has been set, there is no need
            // to negotiate language from browser again.
            $negotiator = new LanguageNegotiator(
                app('laravellocalization')->getDefaultLocale(),
                app('laravellocalization')->getSupportedLocales(),
                $request
            );
            $locale = $negotiator->negotiateLanguage();
            session(['locale' => $locale]);
        }

        if ($locale === false) {
            $locale = app('laravellocalization')->getCurrentLocale();
        }

        if (
            $locale &&
            app('laravellocalization')->checkLocaleInSupportedLocales($locale) &&
            ! (app('laravellocalization')->isHiddenDefault($locale))
        ) {
            app('session')->reflash();
            $redirection = app('laravellocalization')->getLocalizedURL($locale);

            return new RedirectResponse($redirection, 302, ['Vary' => 'Accept-Language']);
        }

        return $next($request);
    }
}
