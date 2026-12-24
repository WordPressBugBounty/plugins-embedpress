<?php

namespace EmbedPress\Providers;

use Embera\Provider\ProviderAdapter;
use Embera\Provider\ProviderInterface;
use Embera\Url;

(defined('ABSPATH') && defined('EMBEDPRESS_IS_LOADED')) or die("No direct script access allowed.");

/**
 * Vidstead (https://vidstead.com), an oEmbed 1.0 video host.
 *
 * Without a provider, Vidstead URLs went through WordPress oEmbed discovery,
 * which treats the result as untrusted: the iframe was sandboxed, lost its
 * `allow="autoplay; fullscreen; picture-in-picture"` and got the 600x550
 * default size. Fetching from Vidstead's endpoint here keeps the player's
 * own markup (#379). Brand custom domains are only found through discovery,
 * so they are not covered.
 *
 * @package     EmbedPress
 * @subpackage  EmbedPress/Providers
 * @license     GPLv3 or later
 */
class Vidstead extends ProviderAdapter implements ProviderInterface
{
    /** inline {@inheritdoc} */
    protected $endpoint = 'https://vidstead.com/oembed?format=json';

    /** inline {@inheritdoc} */
    protected static $hosts = ['vidstead.com', 'www.vidstead.com'];

    /** inline {@inheritdoc} */
    protected $allowedParams = ['maxwidth', 'maxheight'];

    /** inline {@inheritdoc} */
    protected $httpsSupport = true;

    /**
     * Skip Embera's responsive wrapper (it only runs for providers without
     * their own support). It strips the player's width/height, which left the
     * iframe at 300x150 in shortcodes and square in blocks.
     */
    protected $responsiveSupport = true;

    /**
     * Player links (/e/{id}, /v/{id}) and brand pages (/{brand}/{video}).
     */
    const URL_PATTERN = '~^https?://(?:www\.)?vidstead\.com/(?:[ev]/[a-z0-9]+|[a-z0-9][a-z0-9-]*/[a-z0-9][a-z0-9-]*)/?(?:[?#].*)?$~i';

    /** inline {@inheritdoc} */
    public function validateUrl(Url $url)
    {
        return (bool) preg_match(self::URL_PATTERN, (string) $url);
    }

    /**
     * Give the bare `allowfullscreen` attribute a value. The embed markup is
     * re-parsed later with simple_html_dom, which drops the quotes of the
     * attribute after a valueless one (`title="…"` became `title =…`).
     */
    public function modifyResponse(array $response = [])
    {
        if (!empty($response['html'])) {
            $response['html'] = preg_replace('~\sallowfullscreen(?=[\s>/])~i', ' allowfullscreen=""', $response['html']);
        }

        return $response;
    }

    /** inline {@inheritdoc} */
    public function normalizeUrl(Url $url)
    {
        $url->convertToHttps();
        $url->removeLastSlash();

        return $url;
    }
}
