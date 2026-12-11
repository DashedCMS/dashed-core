<?php

namespace Dashed\DashedCore\Controllers\Frontend;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Dashed\DashedCore\Classes\Sitemap;
use Dashed\DashedCore\Classes\SiteDomains;

/**
 * Geeft de sitemap van de host van dit verzoek (zie Sitemap::createPerHost()).
 * Zonder domeinen staan de bestanden in public/ en komt een verzoek hier nooit
 * (de webserver serveert ze zelf); dan is dit een 404.
 */
class SitemapController extends Controller
{
    public function __invoke(Request $request, string $file = 'sitemap')
    {
        $name = $file . '.xml';
        $path = Sitemap::hostDirectory(SiteDomains::normalizeHost($request->getHost())) . '/' . $name;

        abort_unless(preg_match('/^sitemap(-[a-z]{2,3}(-\d+)?)?\.xml$/i', $name) && is_file($path), 404);

        return response(file_get_contents($path), 200, ['Content-Type' => 'application/xml']);
    }
}
