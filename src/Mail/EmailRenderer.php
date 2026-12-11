<?php

namespace Dashed\DashedCore\Mail;

use Illuminate\Support\Facades\App;
use Dashed\DashedCore\Classes\AdminLocale;
use Dashed\DashedCore\Models\Customsetting;
use Dashed\DashedCore\Models\EmailTemplate;
use Dashed\DashedCore\Mail\Exceptions\EmptyEmailTemplateException;

class EmailRenderer
{
    /**
     * @param  string|null  $siteId  De site waarvan de huisstijl gebruikt wordt. Zonder
     *                               waarde: de site van de bestelling in $context (`order`)
     *                               of `siteId` in $context, anders de actieve site.
     */
    public function render(EmailTemplate $template, array $context = [], ?string $locale = null, ?string $siteId = null): string
    {
        $locale ??= app()->getLocale();
        $siteId ??= $this->siteIdFromContext($context);

        return $this->withLocale($locale, function () use ($template, $context, $locale, $siteId) {
            $blocks = $template->getTranslation('blocks', $locale, useFallbackLocale: true) ?? [];
            $subject = $template->getTranslation('subject', $locale, useFallbackLocale: true);

            if (empty($blocks) && blank($subject)) {
                throw new EmptyEmailTemplateException(
                    "EmailTemplate is empty for locale {$locale} and no fallback available",
                    ['key' => $template->mailable_key, 'locale' => $locale]
                );
            }

            $translationPrimaryColor = class_exists(\Dashed\DashedTranslations\Models\Translation::class)
                ? \Dashed\DashedTranslations\Models\Translation::get('primary-color-code', 'emails', '#A0131C')
                : '#A0131C';

            $branding = MailBranding::for($siteId);
            $primaryColor = Customsetting::get('mail_primary_color', $siteId) ?: $translationPrimaryColor;
            $textColor = $branding['textColor'];
            $backgroundColor = $branding['backgroundColor'];
            $footerText = $branding['footerText'];
            $siteName = Customsetting::get('site_name', $siteId);

            $context = array_merge([
                'primaryColor' => $primaryColor,
                'textColor' => $textColor,
                'siteName' => $siteName,
            ], $context);

            $blockRegistry = cms()->emailBlocks();
            $renderedBlocks = [];

            foreach ($blocks as $block) {
                $type = $block['type'] ?? null;
                $data = $block['data'] ?? [];

                if (! $type || ! isset($blockRegistry[$type])) {
                    continue;
                }

                $class = $blockRegistry[$type];
                $renderedBlocks[] = $class::render($data, $context);
            }

            $showSiteName = $branding['showSiteName'];
            $siteLogo = $branding['siteLogo'];
            $siteUrl = Customsetting::get('site_url', $siteId) ?: config('app.url');

            return view('dashed-core::emails.layout', [
                'blocks' => $renderedBlocks,
                'siteName' => $siteName,
                'siteLogo' => $siteLogo,
                'siteUrl' => $siteUrl,
                'showSiteName' => $showSiteName,
                'primaryColor' => $primaryColor,
                'textColor' => $textColor,
                'backgroundColor' => $backgroundColor,
                'footerText' => $footerText,
            ])->render();
        });
    }

    private function siteIdFromContext(array $context): ?string
    {
        if (! empty($context['siteId']) && is_scalar($context['siteId'])) {
            return (string) $context['siteId'];
        }

        $order = $context['order'] ?? null;
        if (is_object($order) && ! empty($order->site_id)) {
            return (string) $order->site_id;
        }

        return null;
    }

    public function renderSubject(EmailTemplate $template, array $context = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $subject = $template->getTranslation('subject', $locale, useFallbackLocale: true);

        return preg_replace_callback(
            '/:(\w+):/',
            fn ($m) => array_key_exists($m[1], $context) ? (string) $context[$m[1]] : $m[0],
            (string) $subject
        );
    }

    /**
     * Temporarily switch the application locale for the duration of the callback,
     * then restore the previous locale. Mirrors Laravel's Localizable::withLocale
     * semantics but routed through the App facade so translation reads (__()/trans())
     * inside block renderers pick up the requested locale.
     */
    private function withLocale(string $locale, \Closure $callback): mixed
    {
        // Binnen asContent(): ook het voorbeeld en de testmail op het
        // sjabloonscherm renderen buiten Mailer::send(), en die tonen wat de
        // klant krijgt, niet de taal van de beheerder. Zonder asContent zet
        // het paneel de translator na App::setLocale() meteen terug op de
        // beheerderstaal. Zie AdminLocale::reapplyAfterLocaleChange().
        return AdminLocale::asContent(function () use ($locale, $callback) {
            $previous = App::getLocale();

            try {
                App::setLocale($locale);

                return $callback();
            } finally {
                App::setLocale($previous);
            }
        });
    }
}
