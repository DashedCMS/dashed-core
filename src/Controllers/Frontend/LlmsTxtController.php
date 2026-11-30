<?php

namespace Dashed\DashedCore\Controllers\Frontend;

use Illuminate\Http\Response;
use Dashed\DashedCore\Classes\Seo\LlmsTxt;
use Dashed\DashedCore\Classes\Seo\RobotsDecision;

class LlmsTxtController
{
    public function __invoke(): Response
    {
        // Uit, of een omgeving die nooit in een index hoort: alsof het bestand er niet is.
        if (! LlmsTxt::enabled() || RobotsDecision::isBlockedEnvironment()) {
            return response("Not Found\n", 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return response(LlmsTxt::for(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
