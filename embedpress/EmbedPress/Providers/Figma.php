<?php

namespace EmbedPress\Providers;

use Embera\Provider\Figma as EmberaFigma;
use Embera\Url;

(defined('ABSPATH') && defined('EMBEDPRESS_IS_LOADED')) or die("No direct script access allowed.");

/**
 * Figma embeds through Figma's oEmbed endpoint.
 *
 * Embera's own provider only accepts the old `figma.com/file/<key>` links and
 * drops the query string. Figma now shares `/design/`, `/proto/`, `/board/`
 * (FigJam), `/slides/` and other links, and `?node-id=` points the embed at
 * one frame, so both are kept here.
 *
 * @package     EmbedPress
 * @subpackage  EmbedPress/Providers
 * @author      EmbedPress <help@embedpress.com>
 * @copyright   Copyright (C) 2026 WPDeveloper. All rights reserved.
 * @license     GPLv3 or later
 */
class Figma extends EmberaFigma
{
    /**
     * Figma file links: figma.com/<type>/<key>[/<name>][?query].
     *
     * @var string
     */
    const URL_PATTERN = '~^https?://(?:www\.)?figma\.com/(?:file|design|proto|board|slides|deck|make|site|buzz)/[a-z0-9]+~i';

    /** inline {@inheritdoc} */
    public function validateUrl(Url $url)
    {
        return (bool) preg_match(self::URL_PATTERN, (string) $url);
    }

    /** inline {@inheritdoc} */
    public function normalizeUrl(Url $url)
    {
        $url->convertToHttps();
        // Keep the query string: node-id selects the frame Figma embeds.
        $url->removeLastSlash();

        return $url;
    }
}
