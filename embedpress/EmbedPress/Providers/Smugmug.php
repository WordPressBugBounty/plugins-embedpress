<?php

namespace EmbedPress\Providers;

use Embera\Url;
use EmbedPress\Includes\Classes\Helper;
use Embera\Provider\Smugmug as EmberaSmugmug;

(defined('ABSPATH') && defined('EMBEDPRESS_IS_LOADED')) or die("No direct script access allowed.");

/**
 * Entity responsible to support SmugMug embeds.
 *
 * Overrides the vendored Embera\Provider\Smugmug, whose validateUrl() only
 * accepts URLs with exactly three path segments after the host. That rejects
 * two common, valid forms:
 *
 *   1. Direct CDN image URLs, which always carry a deep
 *      /<i-key>/0/<hash>/<SIZE>/<file>.jpg tail.
 *   2. Photo pages in galleries nested deeper than two folders.
 *
 * Because Embera resolves a provider by wildcard host and does not fall through
 * to the next match when validateUrl() fails, that rejection was terminal — the
 * URL resolved to nothing even though SelfHosted would otherwise have matched
 * the *.com wildcard. Registering this class for *.smugmug.com in providers.php
 * overwrites the vendored mapping so this widened matcher runs instead.
 *
 * @package     EmbedPress
 * @subpackage  EmbedPress/Providers
 * @author      EmbedPress <help@embedpress.com>
 * @copyright   Copyright (C) 2023 WPDeveloper. All rights reserved.
 * @license     GPLv3 or later
 * @since       4.6.6
 *
 * @see https://github.com/WPDevelopers/embedpress/issues/290
 */
class Smugmug extends EmberaSmugmug
{
    /**
     * Matches a direct image file on the SmugMug CDN, e.g.
     * https://photos.smugmug.com/<Gallery>/<Sub>/i-<key>/0/<hash>/XL/<file>-XL.jpg
     *
     * @var string
     */
    private $imageRegexPattern = '~smugmug\.com/.+\.(?:jpe?g|png|gif|webp)$~i';

    /**
     * Verifies the embed URL belongs to SmugMug, accepting an arbitrary gallery
     * depth and an optional direct-image CDN tail.
     *
     * @param Url $url
     * @return boolean
     */
    public function validateUrl(Url $url)
    {
        $urlString = (string) $url;

        // Direct image file on the CDN — rendered locally as an <img>.
        if (preg_match($this->imageRegexPattern, $urlString)) {
            return true;
        }

        // Any smugmug.com page with at least two path segments after the host
        // (gallery + node), at any nesting depth. The vendored provider capped
        // this at exactly three; this accepts two-or-more so deep galleries pass.
        return (bool) preg_match('~smugmug\.com/([^/]+)/(.+)$~i', $urlString);
    }

    /**
     * Fakes an oEmbed response for direct image URLs. The SmugMug oEmbed API
     * does not serve the CDN image form, so it must be rendered locally rather
     * than fetched; gallery/photo pages fall through to the parent's oEmbed
     * endpoint and modifyResponse() untouched.
     *
     * @return array
     */
    public function fakeResponse()
    {
        $url = (string) $this->getUrl();

        if (!preg_match($this->imageRegexPattern, $url)) {
            return [];
        }

        $width  = isset($this->config['maxwidth']) ? $this->config['maxwidth'] : 600;
        $height = isset($this->config['maxheight']) ? $this->config['maxheight'] : 450;

        $html = '<div class="smugmug-html">'
            . '<img src="' . esc_url($url) . '" alt="" width="' . esc_attr($width) . '" height="' . esc_attr($height) . '" />'
            . '</div>';

        return [
            'type'          => 'photo',
            'provider_name' => 'SmugMug',
            'provider_url'  => 'https://www.smugmug.com',
            'url'           => $url,
            'html'          => $html,
        ];
    }

    /**
     * For direct images, return the faked <img> response. For galleries, swap
     * SmugMug's dead album widget for a gallery card. Everything else defers to
     * the parent (vendored) oEmbed photo handling.
     *
     * @param array $response
     * @return array
     */
    public function modifyResponse(array $response = [])
    {
        $faked = $this->fakeResponse();
        if (!empty($faked)) {
            return $faked;
        }

        if ($this->isAlbumWidget($response)) {
            $response['html'] = $this->albumHtml($response);
            return $response;
        }

        return parent::modifyResponse($response);
    }

    /**
     * SmugMug's oEmbed answers a gallery URL with an iframe to
     * api.smugmug.com/services/embed/album/<key>. That endpoint now serves an
     * empty <body>, so passing it through renders a blank box.
     *
     * @param array $response
     * @return boolean
     *
     * @see https://github.com/WPDevelopers/embedpress/issues/345
     */
    private function isAlbumWidget(array $response)
    {
        return isset($response['type'], $response['html'])
            && $response['type'] === 'rich'
            && strpos((string) $response['html'], 'api.smugmug.com/services/embed/album/') !== false;
    }

    /**
     * Renders a gallery as a lazy-loaded photo grid read from SmugMug API v2.
     * Falls back to the gallery card when no API key is set or the API fails;
     * site admins additionally see why, visitors only see the card.
     *
     * @param array $response
     * @return string
     *
     * @see https://github.com/WPDevelopers/embedpress/issues/346
     */
    private function albumHtml(array $response)
    {
        $card     = $this->galleryCardHtml($response);
        $albumKey = self::albumKeyFromHtml((string) $response['html']);

        if ($albumKey === '') {
            return $card;
        }

        if (self::get_api_key() === '') {
            return $card . self::adminNotice(sprintf(
                /* translators: %s: settings page URL. */
                __('EmbedPress: Add a SmugMug API key at <a class="ep-link" href="%s" target="_blank">EmbedPress &gt; Platforms &gt; SmugMug</a> to show this gallery as a photo grid.', 'embedpress'),
                esc_url(admin_url('admin.php?page=embedpress&page_type=smugmug#api_key'))
            ));
        }

        $count = self::get_pagesize();
        $page  = self::fetchAlbumPage($albumKey, 1, $count);

        if (!empty($page['error'])) {
            /* translators: %s: error message returned by the SmugMug API. */
            return $card . self::adminNotice(esc_html(sprintf(__('EmbedPress: SmugMug API error: %s', 'embedpress'), $page['error'])));
        }

        if (empty($page['images'])) {
            return $card;
        }

        $title  = !empty($response['title']) ? (string) $response['title'] : __('SmugMug gallery', 'embedpress');
        $author = !empty($response['author_name']) ? (string) $response['author_name'] : '';
        $total  = max((int) $page['total'], count($page['images']));
        $shown  = count($page['images']);

        $meta = sprintf(
            /* translators: %s: number of photos in the gallery. */
            _n('%s photo', '%s photos', $total, 'embedpress'),
            number_format_i18n($total)
        );
        if ($author !== '') {
            /* translators: 1: SmugMug account name, 2: "N photos". */
            $meta = sprintf(__('by %1$s · %2$s', 'embedpress'), $author, $meta);
        }

        $html  = '<div class="smugmug-html smugmug-album" data-total="' . $total . '">';
        $html .= '<div class="smugmug-album__header">';
        $html .= '<div class="smugmug-album__heading">';
        $html .= '<span class="smugmug-album__title">' . Helper::esc_html_no_shortcodes($title) . '</span>';
        $html .= '<span class="smugmug-album__meta">' . Helper::esc_html_no_shortcodes($meta) . '</span>';
        $html .= '</div>';
        $html .= '<a class="smugmug-album__link" href="' . esc_url((string) $this->getUrl()) . '" target="_blank" rel="noopener noreferrer">'
            . esc_html__('View on SmugMug', 'embedpress') . ' &rarr;</a>';
        $html .= '</div>';
        $html .= '<div class="smugmug-album__grid">' . self::itemsHtml($page['images']) . '</div>';
        $html .= '<div class="smugmug-album__footer">';
        if (!empty($page['next'])) {
            $html .= self::loadMoreButton($albumKey, (int) $page['next'], $count);
        }
        $html .= '<span class="smugmug-album__count">' . esc_html(self::countLabel($shown, $total)) . '</span>';
        $html .= '</div></div>';

        return $html;
    }

    /**
     * "Showing 24 of 2,142 photos". Load more responses carry a fresh label
     * built here, so the wording stays translatable in one place.
     *
     * @param int $shown
     * @param int $total
     * @return string
     */
    private static function countLabel($shown, $total)
    {
        /* translators: 1: photos shown so far, 2: photos in the gallery. */
        return sprintf(__('Showing %1$s of %2$s photos', 'embedpress'), number_format_i18n($shown), number_format_i18n($total));
    }

    /**
     * The album key is the last segment of the dead widget's iframe src:
     * api.smugmug.com/services/embed/album/<AlbumKey>.
     *
     * @param string $html
     * @return string
     */
    public static function albumKeyFromHtml($html)
    {
        if (preg_match('~api\.smugmug\.com/services/embed/album/([A-Za-z0-9]+)~', $html, $m)) {
            return $m[1];
        }
        return '';
    }

    /**
     * @return string
     */
    public static function get_api_key()
    {
        $settings = (array) get_option(EMBEDPRESS_PLG_NAME . ':smugmug', []);
        return !empty($settings['api_key']) ? trim((string) $settings['api_key']) : '';
    }

    /**
     * Photos per page / per "Load more" click, clamped to the API's limits.
     *
     * @return int
     */
    public static function get_pagesize()
    {
        $settings = (array) get_option(EMBEDPRESS_PLG_NAME . ':smugmug', []);
        $size     = !empty($settings['pagesize']) ? (int) $settings['pagesize'] : 24;
        return max(1, min(100, $size));
    }

    /**
     * Reads one page of an album's images from SmugMug API v2, expanding each
     * image's size details so a single request yields the thumbnail and large
     * URLs. Public albums need only the API key ("APIKey" query parameter).
     * Cached per album/page/key: an hour on success, five minutes on error.
     *
     * @param string $albumKey
     * @param int    $start  1-based index of the first image.
     * @param int    $count
     * @return array { images: array[], next: int|null, total: int, error?: string }
     */
    public static function fetchAlbumPage($albumKey, $start, $count)
    {
        $apiKey = self::get_api_key();
        if ($apiKey === '') {
            return ['images' => [], 'next' => null, 'total' => 0, 'error' => __('No SmugMug API key is set.', 'embedpress')];
        }

        $transient = 'ep_smugmug_album_' . md5($albumKey . '|' . $start . '|' . $count . '|' . $apiKey);
        $cached    = get_transient($transient);
        if (is_array($cached)) {
            return $cached;
        }

        $url = 'https://api.smugmug.com/api/v2/album/' . rawurlencode($albumKey) . '!images?' . http_build_query([
            'APIKey'  => $apiKey,
            'start'   => (int) $start,
            'count'   => (int) $count,
            '_expand' => 'ImageSizeDetails',
        ]);

        $response = wp_remote_get($url, [
            'timeout' => 15,
            'headers' => ['Accept' => 'application/json'],
        ]);

        $result = ['images' => [], 'next' => null, 'total' => 0];

        if (is_wp_error($response)) {
            $result['error'] = $response->get_error_message();
            set_transient($transient, $result, 5 * MINUTE_IN_SECONDS);
            return $result;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code !== 200 || !is_array($body) || !isset($body['Response'])) {
            $message = is_array($body) && !empty($body['Message']) ? (string) $body['Message'] : sprintf('HTTP %d', $code);
            $result['error'] = $message;
            set_transient($transient, $result, 5 * MINUTE_IN_SECONDS);
            return $result;
        }

        $expansions = isset($body['Expansions']) && is_array($body['Expansions']) ? $body['Expansions'] : [];
        $images     = isset($body['Response']['AlbumImage']) && is_array($body['Response']['AlbumImage']) ? $body['Response']['AlbumImage'] : [];

        foreach ($images as $image) {
            $item = self::normalizeImage($image, $expansions);
            if ($item) {
                $result['images'][] = $item;
            }
        }

        $pages = isset($body['Response']['Pages']) && is_array($body['Response']['Pages']) ? $body['Response']['Pages'] : [];
        $total = isset($pages['Total']) ? (int) $pages['Total'] : count($images);
        $next  = (int) $start + count($images);

        $result['total'] = $total;
        $result['next']  = (!empty($images) && $next <= $total) ? $next : null;

        set_transient($transient, $result, HOUR_IN_SECONDS);
        return $result;
    }

    /**
     * Picks a grid thumbnail and a large view URL for one AlbumImage, from its
     * ImageSizeDetails expansion when present, else from ThumbnailUrl.
     *
     * @param array $image
     * @param array $expansions
     * @return array|null
     */
    private static function normalizeImage($image, array $expansions)
    {
        if (!is_array($image)) {
            return null;
        }

        $sizes = [];
        if (!empty($image['Uris']['ImageSizeDetails']['Uri'])) {
            $uri = $image['Uris']['ImageSizeDetails']['Uri'];
            if (isset($expansions[$uri]['ImageSizeDetails']) && is_array($expansions[$uri]['ImageSizeDetails'])) {
                $sizes = $expansions[$uri]['ImageSizeDetails'];
            }
        }

        $pick = function (array $names) use ($sizes) {
            foreach ($names as $name) {
                if (!empty($sizes[$name]['Url'])) {
                    return $sizes[$name];
                }
            }
            return null;
        };

        $thumb = $pick(['ImageSizeMedium', 'ImageSizeSmall', 'ImageSizeLarge', 'ImageSizeThumb']);
        $large = $pick(['ImageSizeX2Large', 'ImageSizeXLarge', 'ImageSizeLarge', 'ImageSizeMedium']);

        $thumbUrl = $thumb ? $thumb['Url'] : (!empty($image['ThumbnailUrl']) ? $image['ThumbnailUrl'] : '');
        if ($thumbUrl === '') {
            return null;
        }
        $largeUrl = $large ? $large['Url'] : $thumbUrl;

        $alt = '';
        foreach (['Title', 'Caption', 'FileName'] as $field) {
            if (!empty($image[$field])) {
                $alt = wp_strip_all_tags((string) $image[$field]);
                break;
            }
        }

        return [
            'thumb'  => $thumbUrl,
            'large'  => $largeUrl,
            'alt'    => $alt,
            'title'  => !empty($image['Title']) ? wp_strip_all_tags((string) $image['Title']) : '',
            'width'  => $thumb && !empty($thumb['Width']) ? (int) $thumb['Width'] : 0,
            'height' => $thumb && !empty($thumb['Height']) ? (int) $thumb['Height'] : 0,
        ];
    }

    /**
     * @param array $images Normalized images from fetchAlbumPage().
     * @return string
     */
    public static function itemsHtml(array $images)
    {
        $html = '';
        foreach ($images as $image) {
            $size  = $image['width'] && $image['height']
                ? ' width="' . (int) $image['width'] . '" height="' . (int) $image['height'] . '"'
                : '';
            $title = isset($image['title']) ? $image['title'] : '';
            $html .= '<a class="smugmug-album__item" href="' . esc_url($image['large']) . '" target="_blank" rel="noopener noreferrer" data-title="' . Helper::esc_attr_no_shortcodes($title) . '">'
                . '<img class="smugmug-album__img" src="' . esc_url($image['thumb']) . '" alt="' . Helper::esc_attr_no_shortcodes($image['alt']) . '" loading="lazy" decoding="async"' . $size . ' />'
                . ($title !== '' ? '<span class="smugmug-album__caption">' . Helper::esc_html_no_shortcodes($title) . '</span>' : '')
                . '</a>';
        }
        return $html;
    }

    /**
     * "Load more" button carrying a server-issued signature for the next page,
     * so the public AJAX endpoint only pages albums this site rendered.
     *
     * @param string $albumKey
     * @param int    $start
     * @param int    $count
     * @return string
     */
    public static function loadMoreButton($albumKey, $start, $count)
    {
        return '<button type="button" class="smugmug-album__more"'
            . ' data-album="' . esc_attr($albumKey) . '"'
            . ' data-start="' . (int) $start . '"'
            . ' data-count="' . (int) $count . '"'
            . ' data-sig="' . esc_attr(self::pageSig($albumKey, $start, $count)) . '">'
            . esc_html__('Load more', 'embedpress')
            . '</button>';
    }

    /**
     * HMAC over the paging params. The load-more endpoint is nopriv (visitors
     * page galleries too), so a capability check is not an option; requiring
     * this signature means nobody can spend the site's SmugMug API key or
     * write cache rows for an album/page the site never rendered. Not
     * time-bound, so page-cached markup keeps working.
     *
     * @param string $albumKey
     * @param int    $start
     * @param int    $count
     * @return string
     */
    public static function pageSig($albumKey, $start, $count)
    {
        return hash_hmac('sha256', 'ep-smugmug-page|' . $albumKey . '|' . (int) $start . '|' . (int) $count, wp_salt('nonce'));
    }

    /**
     * @param mixed $sig
     * @param mixed $albumKey
     * @param mixed $start
     * @param mixed $count
     * @return boolean
     */
    public static function verifyPageSig($sig, $albumKey, $start, $count)
    {
        if (!is_string($sig) || !preg_match('/^[a-f0-9]{64}$/', $sig)) {
            return false;
        }
        if (!is_string($albumKey) || !preg_match('/^[A-Za-z0-9]{1,32}$/', $albumKey)) {
            return false;
        }
        $start = (int) $start;
        $count = (int) $count;
        if ($start < 1 || $count < 1 || $count > 100) {
            return false;
        }
        return hash_equals(self::pageSig($albumKey, $start, $count), $sig);
    }

    /**
     * Public AJAX handler for "Load more" (wp_ajax[_nopriv]_embedpress_smugmug_page).
     * Responds with the next page's grid items and the next button, if any.
     *
     * @return void
     */
    public static function ajaxLoadPage()
    {
        $albumKey = isset($_POST['album']) ? sanitize_text_field(wp_unslash($_POST['album'])) : '';
        $start    = isset($_POST['start']) ? absint($_POST['start']) : 0;
        $count    = isset($_POST['count']) ? absint($_POST['count']) : 0;
        $sig      = isset($_POST['sig']) ? sanitize_text_field(wp_unslash($_POST['sig'])) : '';

        if (!self::verifyPageSig($sig, $albumKey, $start, $count)) {
            wp_send_json_error(['message' => __('Invalid request.', 'embedpress')], 403);
        }

        $page = self::fetchAlbumPage($albumKey, $start, $count);
        if (!empty($page['error'])) {
            wp_send_json_error(['message' => __('Could not load more photos.', 'embedpress')], 502);
        }

        wp_send_json_success([
            'items' => self::itemsHtml($page['images']),
            'more'  => !empty($page['next']) ? self::loadMoreButton($albumKey, (int) $page['next'], $count) : '',
            'shown' => $start - 1 + count($page['images']),
            'total' => (int) $page['total'],
            'label' => self::countLabel($start - 1 + count($page['images']), (int) $page['total']),
        ]);
    }

    /**
     * Setup/API notices are for site admins only; visitors just get the card.
     *
     * @param string $message Already-escaped HTML.
     * @return string
     */
    private static function adminNotice($message)
    {
        if (!current_user_can('manage_options')) {
            return '';
        }
        return '<div class="smugmug-album__notice">' . $message . '</div>';
    }

    /**
     * Builds a gallery card that links to the gallery on SmugMug, in place of
     * the dead album widget.
     *
     * @param array $response
     * @return string
     */
    private function galleryCardHtml(array $response)
    {
        $title  = !empty($response['title']) ? (string) $response['title'] : __('SmugMug gallery', 'embedpress');
        $author = !empty($response['author_name']) ? (string) $response['author_name'] : '';

        $icon = '<svg class="smugmug-gallery__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . '<path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';

        $html  = '<div class="smugmug-html smugmug-gallery">';
        $html .= '<a class="smugmug-gallery__card" href="' . esc_url((string) $this->getUrl()) . '" target="_blank" rel="noopener noreferrer">';
        $html .= $icon;
        $html .= '<span class="smugmug-gallery__title">' . Helper::esc_html_no_shortcodes($title) . '</span>';
        if ($author !== '') {
            /* translators: %s: SmugMug account name. */
            $html .= '<span class="smugmug-gallery__meta">' . Helper::esc_html_no_shortcodes(sprintf(__('by %s on SmugMug', 'embedpress'), $author)) . '</span>';
        }
        $html .= '<span class="smugmug-gallery__cta">' . esc_html__('View gallery', 'embedpress') . ' &rarr;</span>';
        $html .= '</a></div>';

        return $html;
    }
}
