<?php

namespace EmbedPress\Providers;

use EmbedPress\Includes\Classes\Helper;
use Embera\Provider\ProviderAdapter;
use Embera\Provider\ProviderInterface;
use Embera\Url;

(defined('ABSPATH') && defined('EMBEDPRESS_IS_LOADED')) or die("No direct script access allowed.");

class GooglePhotos extends ProviderAdapter implements ProviderInterface
{
    protected static $hosts = ["photos.app.goo.gl", "photos.google.com"];
    // Bundled publicalbum@1.3.4 gallery player (assets/js/vendor/embed-ui.min.js).
    // Set in the constructor because the URL depends on a runtime constant.
    private $player_js = '';
    private $min_expiration = 0;
    private $allowed_url_patttern = "/^https:\/\/photos\.app\.goo\.gl\/|^https:\/\/photos\.google\.com(?:\/u\/\d+)?\/share\//";

    static public $name = "google-photos-album";

    /**
     * Album modes rendered by the free plugin. Any other mode (Grid, Masonry,
     * Justify) is rendered by EmbedPress Pro through the
     * `embedpress/google_photos/modes` + `embedpress/google_photos/gallery_html`
     * filters; without a renderer the embed falls back to the default mode.
     */
    const FREE_MODES = ['carousel', 'gallery-player'];

    const DEFAULT_MODE = 'carousel';

    /** @var array Array with allowed params for the current Provider */
    protected $allowedParams = [
        'mode',
        'maxwidth',
        'google_photos_width',
        'google_photos_height',
        'maxheight',
        'imageWidth',
        'imageHeight',
        'playerAutoplay',
        'delay',
        'repeat',
        'mediaitemsAspectRatio',
        'mediaitemsEnlarge',
        'mediaitemsStretch',
        'mediaitemsCover',
        'backgroundColor',
        'expiration',
        'photos_link',
        'showTitle',
    ];


    /** inline {@inheritdoc} */
    protected $httpsSupport = true;

    public function getAllowedParams()
    {
        return $this->allowedParams;
    }

    public function __construct($url, array $config = [])
    {
        parent::__construct($url, $config);
        $this->player_js = esc_url(add_query_arg('ver', EMBEDPRESS_VERSION, EMBEDPRESS_URL_ASSETS . 'js/vendor/embed-ui.min.js'));
        add_filter('embedpress_render_dynamic_content', [$this, 'fakeDynamicResponse'], 10, 2);
    }

    public function validateUrl(Url $url)
    {
        return preg_match('~^https:\/\/(photos\.app\.goo\.gl|photos\.google\.com)\/.*$~i', (string) $url);
    }

    public function get_embeded_content($link, $width = 0, $height = 480, $imageWidth = 1920, $imageHeight = 1080, $expiration = 60, $mode = 'gallery-player', $playerAutoplay = false, $delay = 5, $repeat = true, $aspectRatio = true, $enlarge = true, $stretch = true, $cover = false, $backgroundColor = '#000000', $photos_link = true, $showTitle = true)
    {
        if (is_object($link)) {
            return $this->get_html($link, $expiration);
        }


        $mode = self::resolve_mode($mode);

        $props = $this->create_default_attr();
        $props->link = $link;
        $props->width = $width;
        $props->height = $height;
        $props->imageWidth = $imageWidth;
        $props->imageHeight = $imageHeight;
        $props->mode = $mode;
        $props->slideshowAutoplay = $playerAutoplay;
        $props->slideshowDelay = $delay;
        $props->repeat = $repeat;
        $props->backgroundColor = $backgroundColor;
        $props->photos_link = $photos_link;
        $props->showTitle = $showTitle;


        $html = $this->get_html($props, $expiration);

        return $html;
    }

    private function build_google_photos_html($props, $photos, $title = '')
    {
        $style = sprintf(
            'display: none; width: %s; height: %s; max-width: 100%%;',
            $props->width === 0 ? '100%' : ($props->width . 'px'),
            $props->height === 0 ? '100%' : ($props->height . 'px')
        );

        $items_code = '';

        if (!in_array($props->mode, self::FREE_MODES, true)) {
            /**
             * Filters the markup of a Google Photos album rendered in a mode the
             * free plugin does not implement (EmbedPress Pro: Grid, Masonry,
             * Justify). Only reached for modes registered through
             * `embedpress/google_photos/modes`.
             *
             * @param string    $html   Markup to output. Default ''.
             * @param \stdClass $props  Album properties (link, mode, width, height,
             *                          imageWidth, imageHeight, showTitle, ...).
             * @param string[]  $photos Photo base URLs (no size suffix).
             * @param string    $title  Album title (og:title), may be empty.
             */
            // The album title is remote text that the album owner controls and
            // this markup goes through do_shortcode(): encode brackets (#520).
            return Helper::no_shortcodes((string) apply_filters('embedpress/google_photos/gallery_html', '', $props, $photos, $title));
        }

        foreach ($photos as $photo) {
            $preview_src = sprintf('%s=w%d-h%d', $photo, $props->imageWidth, $props->imageHeight);
            $items_code .= sprintf('<object data="%s"></object>', esc_url($preview_src));
        }

        // Metadata for embedding
        $attributes = [
            'data-link' => $props->link,
            'data-found' => count($photos),
            'data-title' => $title,
            'data-mediaitems-aspect-ratio' => true,
            'data-mediaitems-enlarge' => '',
            'data-mediaitems-stretch' => '',
            'data-mediaitems-cover' => '',
            'data-background-color' => $props->backgroundColor,
            'data-photos-link' => isset($props->photos_link) ? ($props->photos_link ? 'true' : 'false') : 'true',
            'data-show-title' => isset($props->showTitle) ? ($props->showTitle ? 'true' : 'false') : 'true',
        ];

        $attributes = apply_filters('embedpress_google_photos_attributes', $attributes, $props);

        // Add external link icon if photos_link is enabled and mode is gallery-player or carousel
        $external_link_html = '';

        if (
            isset($props->photos_link) &&
            $props->photos_link &&
            in_array($props->mode, ['gallery-player', 'carousel']) && 
            $props->photos_link !== false
        ) {
            $external_link_html = sprintf(
                '<a href="%s" target="_blank" rel="noopener noreferrer"
                    class="ep-google-photos-visit-btn"
                    style="position: absolute; top: 16px; right: 12px; background: rgb(0, 0, 0); color: white; border: none; border-radius: 50px; font-size: 12px; display: flex; align-items: center; justify-content: center; gap: 4px; z-index: 1000; text-decoration: none; width: 40px; height: 40px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.11 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/>
                    </svg>
                </a>',
                esc_url($props->link)
            );
        }

        $attributes_string = '';
        foreach ($attributes as $key => $value) {
            if ($value !== null) {
                // Remote values (album title) must not run shortcodes (#520).
                $attributes_string .= sprintf(' %s="%s"', esc_attr($key), Helper::esc_attr_no_shortcodes($value));
            }
        }


        return sprintf(
            "<div class=\"pa-%s-widget\" style=\"%s\" %s>%s</div>%s\n",
            esc_attr($props->mode),
            esc_attr($style),
            $attributes_string,
            $items_code,
            $external_link_html
        );
    }

    private function get_html($props, $expiration = 60)
    {
        $url_hash = md5($props->link);
        $data_transient_key = sprintf('%s-data-%s', self::$name, $url_hash);
        $option_expiration_key = sprintf('%s-expiration-%s', self::$name, $url_hash);

        // Get cached data from transient
        $data = get_transient($data_transient_key);

        // Get previously stored expiration from options
        $prev_expiration = get_option($option_expiration_key, 0);

        $should_refresh = false;

        // Refresh if no data or expiration changed
        if (empty($data) || $prev_expiration != $expiration) {
            $should_refresh = true;
        }

        if ($should_refresh) {
            $contents = $this->get_remote_contents($props->link);
            if (!$contents) {
                return null;
            }

            $og = $this->parse_ogtags($contents);
            $photos = $this->parse_photos($contents);

            $data = [
                'title' => $og['og:title'] ?? null,
                'photos' => $photos,
            ];

            // Cache data transient with current expiration
            set_transient($data_transient_key, $data, $expiration);

            // Store current expiration persistently in options
            update_option($option_expiration_key, $expiration);
        }
        return $this->build_google_photos_html($props, $data['photos'], $data['title']);
    }


    private function get_remote_contents($url)
    {
        if (preg_match($this->allowed_url_patttern, $url)) {
            $response = wp_remote_get($url);
            if (!is_wp_error($response)) {
                return wp_remote_retrieve_body($response);
            }
        }
        return null;
    }

    private function parse_ogtags($contents)
    {
        preg_match_all('~<\s*meta\s+property="(og:[^"]+)"\s+content="([^"]*)~i', $contents, $m);
        $ogtags = [];
        for ($i = 0; $i < count($m[1]); $i++) {
            $ogtags[$m[1][$i]] = $m[2][$i];
        }
        return $ogtags;
    }

    private function parse_photos($contents)
    {
        preg_match_all('~\"(http[^"]+)\"\,[0-9^,]+\,[0-9^,]+~i', $contents, $m);
        $photos = array_unique($m[1]);

        // Use preg_replace_callback to remove width/height parameters directly in the matched URLs
        return preg_replace_callback('/=[^&]+$/', function ($matches) {
            return ''; // Remove the width/height parameters at the end
        }, $photos);
    }


    /**
     * Resolve the album mode to one that has a renderer.
     *
     * Free renders FREE_MODES. EmbedPress Pro adds its modes through
     * `embedpress/google_photos/modes`; a saved mode with no renderer falls
     * back to DEFAULT_MODE.
     *
     * @param string $mode Requested mode.
     * @return string
     */
    public static function resolve_mode($mode)
    {
        /**
         * Filters the Google Photos album modes that can be rendered.
         *
         * @param string[] $modes Modes with a renderer. Default FREE_MODES.
         */
        $modes = (array) apply_filters('embedpress/google_photos/modes', self::FREE_MODES);

        return in_array($mode, $modes, true) ? $mode : self::DEFAULT_MODE;
    }

    /**
     * Keep the background colour when it is empty or looks like a CSS colour
     * (hex with or without #, rgb()/rgba()/hsl()/hsla(), or a colour name);
     * otherwise use the default black.
     *
     * @param mixed $color
     * @return string
     */
    private static function sanitize_color($color)
    {
        $color = trim((string) $color);
        if ($color === ''
            || preg_match('/^#?(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)
            || preg_match('/^(?:rgba?|hsla?)\(\s*[0-9.,%\s\/deg]+\)$/i', $color)
            || preg_match('/^[a-z]{3,20}$/i', $color)) {
            return $color;
        }
        return '#000000';
    }

    private function create_default_attr()
    {
        $props = new \stdClass();
        $props->mode = 'gallery-player';
        $props->width = 600;
        $props->height = 450;
        $props->imageWidth = 1920;
        $props->imageHeight = 1080;
        $props->slideshowAutoplay = false;
        $props->slideshowDelay = 5;
        $props->repeat = true;
        $props->mediaitemsAspectRatio = true;
        $props->mediaitemsEnlarge = true;
        $props->mediaitemsStretch = true;
        $props->mediaitemsCover = false;
        $props->backgroundColor = '#000000';
        $props->photos_link = true;
        $props->showTitle = true;
        return $props;
    }

    public function fakeDynamicResponse($html, $params)
    {
        // This filter runs for every block on the page. Only act on a URL this
        // provider handles; otherwise return the HTML untouched so we don't
        // overwrite another block's output.
        if (empty($params['url']) || !$this->validateUrl(new Url($params['url']))) {
            return $html;
        }

        // No urldecode(): it turned %22%3E back into "> after esc_url() let it through.
        $src_url = esc_url_raw($params['url']);

        $width = $params['width'] ?? 600;
        $height = $params['height'] ?? 450;

        $expiration = $params['expiration'] ?? 60;
        $mode = self::resolve_mode($params['mode'] ?? self::DEFAULT_MODE);
        $playerAutoplay = isset($params['playerAutoplay']) ? Helper::getBooleanParam($params['playerAutoplay'], false) : false;
        $showTitle = isset($params['showTitle']) ? Helper::getBooleanParam($params['showTitle'], true) : true;
        $delay = $params['delay'] ?? 5;
        $repeat = isset($params['repeat']) ? Helper::getBooleanParam($params['repeat'], true) : true;
        $aspectRatio = isset($params['mediaitemsAspectRatio']) ? Helper::getBooleanParam($params['mediaitemsAspectRatio']) : false;
        $enlarge = isset($params['mediaitemsEnlarge']) ? Helper::getBooleanParam($params['mediaitemsEnlarge']) : false;
        $stretch = isset($params['mediaitemsStretch']) ? Helper::getBooleanParam($params['mediaitemsStretch']) : false;
        $cover = isset($params['mediaitemsCover']) ? Helper::getBooleanParam($params['mediaitemsCover']) : false;
        $backgroundColor = self::sanitize_color($params['backgroundColor'] ?? '#000000');

        $photos_link = isset($params['photos_link']) ? Helper::getBooleanParam($params['photos_link']) : true;
        $html = $this->get_embeded_content(
            $src_url,
            $width,
            $height,
            $width,
            $height,
            $expiration,
            $mode,
            $playerAutoplay,
            $delay,
            $repeat,
            $aspectRatio,
            $enlarge,
            $stretch,
            $cover,
            $backgroundColor,
            $photos_link,
            $showTitle
        );

        // Conditionally load player JS only if mode is 'carousel' or autoplay is enabled
        if ($mode === 'carousel' || $mode === 'gallery-player') {
            $html .= '<script src="' . $this->player_js . '"></script>';
        }
        return $html;
    }

    public function fakeResponse()
    {
        $params = $this->getParams();

        // No urldecode(): it turned %22%3E back into "> after esc_url() let it through.
        $src_url = esc_url_raw($params['url']);

        $width = $params['maxwidth'] ?? $params['width'] ?? 600;
        $height = $params['maxheight'] ?? $params['height'] ?? 450;



        $expiration = $params['expiration'] ?? 60;
        $mode = self::resolve_mode($params['mode'] ?? self::DEFAULT_MODE);
        $playerAutoplay = isset($params['playerAutoplay']) ? Helper::getBooleanParam($params['playerAutoplay']) : false;
        $delay = $params['delay'] ?? 5;
        $repeat = isset($params['repeat']) ? Helper::getBooleanParam($params['repeat']) : false;
        $aspectRatio = isset($params['mediaitemsAspectRatio']) ? Helper::getBooleanParam($params['mediaitemsAspectRatio']) : false;
        $enlarge = isset($params['mediaitemsEnlarge']) ? Helper::getBooleanParam($params['mediaitemsEnlarge']) : false;
        $stretch = isset($params['mediaitemsStretch']) ? Helper::getBooleanParam($params['mediaitemsStretch']) : false;
        $cover = isset($params['mediaitemsCover']) ? Helper::getBooleanParam($params['mediaitemsCover']) : false;
        $backgroundColor = self::sanitize_color($params['backgroundColor'] ?? '#000000');
        $photos_link = isset($params['photos_link']) ? Helper::getBooleanParam($params['photos_link'], true) : true;
        $showTitle = isset($params['showTitle']) ? Helper::getBooleanParam($params['showTitle'], true) : true;

        $html = $this->get_embeded_content(
            $src_url,
            $width,
            $height,
            $width,
            $height,
            $expiration,
            $mode,
            $playerAutoplay,
            $delay,
            $repeat,
            $aspectRatio,
            $enlarge,
            $stretch,
            $cover,
            $backgroundColor,
            $photos_link,
            $showTitle
        );

        // Conditionally load player JS only if mode is 'carousel' or autoplay is enabled
        if ($mode === 'carousel' || $mode === 'gallery-player') {
            $html .= '<script src="' . $this->player_js . '"></script>';
        }

        return [
            'type' => 'rich',
            'provider_name' => 'Google Photos',
            'provider_url' => 'https://photos.app.goo.gl',
            'title' => $params['title'] ?? 'Unknown title',
            'html' => $html,
        ];
    }

    public function modifyResponse(array $response = [])
    {
        return $this->fakeResponse();
    }
}
