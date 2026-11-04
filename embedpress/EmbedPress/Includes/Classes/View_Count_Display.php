<?php

namespace EmbedPress\Includes\Classes;

use EmbedPress\Includes\Classes\Analytics\Data_Collector;
use EmbedPress\Includes\Classes\Analytics\REST_API;

defined('ABSPATH') or die("No direct script access allowed.");

/**
 * Public-facing PDF / Document view-count badge.
 *
 * Works uniformly across Gutenberg blocks, the [embedpress] shortcode, and the
 * Elementor PDF / Document widgets — all of which already emit a wrapper with
 * `data-embed-type="PDF"` or `data-embed-type="Document"`. The frontend script
 * discovers those wrappers, fetches the per-embed view count from the REST
 * endpoint registered here, and injects a `.ep-view-count` badge into the DOM.
 *
 * Reads from the existing analytics views table — no schema change.
 */
class View_Count_Display
{
    const REST_NAMESPACE = 'embedpress/v1';

    /** Repeat download clicks from one visitor inside this window count once. */
    const DOWNLOAD_DEDUPE_SECONDS = 60;

    /**
     * Embed-type marker values we treat as PDF/document.
     *
     * Gutenberg blocks emit `PDF` / `Document`; the [embedpress] shortcode
     * uses provider strings like `document_pdf`, `document_doc`,
     * `document_ppt`, etc.; the Elementor PDF widget uses `PDF`.
     */
    public static function get_supported_types()
    {
        return apply_filters('embedpress_view_count_supported_types', [
            'PDF',
            'Document',
            'document',
            'document_pdf',
            'document_doc',
            'document_docx',
            'document_ppt',
            'document_pptx',
            'document_xls',
            'document_xlsx',
        ]);
    }

    public static function register()
    {
        add_action('rest_api_init', [self::class, 'register_rest_route']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
        // Sign every badge-enabled wrapper as it renders, on both surfaces
        // that emit data-ep-views / data-ep-downloads.
        add_filter('render_block', [self::class, 'sign_badge_markup'], 20);
        add_filter('elementor/widget/render_content', [self::class, 'sign_badge_markup'], 20);
    }

    public static function register_rest_route()
    {
        register_rest_route(self::REST_NAMESPACE, '/analytics/view-count', [
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'args'                => [
                'content_id' => [
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
            'callback' => [self::class, 'rest_get_view_count'],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/analytics/view-count/track', [
            'methods'             => 'POST',
            'permission_callback' => '__return_true',
            'args'                => [
                'content_id' => [
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'session_id' => [
                    'required'          => false,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'embed_url' => [
                    'required'          => false,
                    'sanitize_callback' => 'esc_url_raw',
                ],
                'embed_type' => [
                    'required'          => false,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'vc_sig' => [
                    'required' => false,
                ],
            ],
            'callback' => [self::class, 'rest_track_view'],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/analytics/download-count', [
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'args'                => [
                'content_id' => [
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
            'callback' => [self::class, 'rest_get_download_count'],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/analytics/view-count/download', [
            'methods'             => 'POST',
            'permission_callback' => '__return_true',
            'args'                => [
                'content_id' => [
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'session_id' => [
                    'required'          => false,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'embed_url' => [
                    'required'          => false,
                    'sanitize_callback' => 'esc_url_raw',
                ],
                'embed_type' => [
                    'required'          => false,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'vc_sig' => [
                    'required' => false,
                ],
            ],
            'callback' => [self::class, 'rest_track_download'],
        ]);
    }

    public static function rest_get_download_count($request)
    {
        $content_id = (string) $request->get_param('content_id');
        $count      = (new Data_Collector())->get_download_count_by_content_id($content_id);

        return rest_ensure_response([
            'content_id' => $content_id,
            'count'      => (int) $count,
        ]);
    }

    /**
     * Self-record a download click. Mirrors rest_track_view but writes a row
     * tagged as a download (interaction_type=click, source=download in JSON).
     * A download is an intentional action, so downloading again counts again,
     * but repeat clicks from one visitor within DOWNLOAD_DEDUPE_SECONDS are
     * one download (double clicks, the viewer's Save + Download firing twice).
     */
    public static function rest_track_download($request)
    {
        // No global on/off switch: the counter is controlled solely by the
        // per-embed "Show Download Count" toggle (data-ep-downloads="on"), which
        // gates both the badge render and the signature this endpoint checks.
        global $wpdb;
        $content_id = (string) $request->get_param('content_id');
        $session_id = (string) ($request->get_param('session_id') ?: '');
        $embed_url  = (string) ($request->get_param('embed_url') ?: '');
        $embed_type = (string) ($request->get_param('embed_type') ?: '');

        $error = self::check_write_request($content_id, $session_id, $request->get_param('vc_sig'));
        if ($error) {
            return $error;
        }

        $table = $wpdb->prefix . 'embedpress_analytics_views';
        $ip    = self::get_ip();

        $since = gmdate('Y-m-d H:i:s', current_time('timestamp') - self::DOWNLOAD_DEDUPE_SECONDS);
        if (!self::visitor_has_row($content_id, 'click', 'download', $ip, $session_id, $since)) {
            $wpdb->insert($table, [
                'content_id'       => $content_id,
                'session_id'       => $session_id,
                'user_id'          => $session_id,
                'interaction_type' => 'click',
                'user_ip'          => $ip,
                'page_url'         => isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '',
                'interaction_data' => wp_json_encode([
                    'embed_type' => $embed_type,
                    'embed_url'  => $embed_url,
                    'source'     => 'download',
                ]),
                'created_at'       => current_time('mysql'),
            ]);
            $recorded = true;
        } else {
            $recorded = false;
        }

        $count = (new Data_Collector())->get_download_count_by_content_id($content_id);
        return rest_ensure_response([
            'recorded'   => $recorded,
            'content_id' => $content_id,
            'count'      => (int) $count,
        ]);
    }

    public static function rest_get_view_count($request)
    {
        $content_id = (string) $request->get_param('content_id');
        // Badge shows only its own (visitor_view_count) rows so the analytics
        // tracker's scroll-driven view rows can't inflate it.
        $count      = (new Data_Collector())->get_visitor_view_count_by_content_id($content_id);

        return rest_ensure_response([
            'content_id' => $content_id,
            'count'      => (int) $count,
        ]);
    }

    /**
     * Self-record a 'view' row for the visitor-view-count badge.
     *
     * Writes to the existing analytics views table so the count is consistent
     * with what the analytics dashboard sees, but the write path is independent
     * of `embedpress_analytics_tracking_enabled` — the badge feature has its
     * own toggle and is allowed to grow its count even when the dashboard
     * tracker is disabled.
     *
     * One view per visitor (same IP or same session) per embed per day, so a
     * refresh or a looping client can't inflate the badge.
     */
    public static function rest_track_view($request)
    {
        // No global on/off switch: the counter is controlled solely by the
        // per-embed "Show View Count" toggle (data-ep-views="on"), which gates
        // both the badge render and the signature this endpoint checks.
        global $wpdb;
        $content_id = (string) $request->get_param('content_id');
        $session_id = (string) ($request->get_param('session_id') ?: '');
        $embed_url  = (string) ($request->get_param('embed_url') ?: '');
        $embed_type = (string) ($request->get_param('embed_type') ?: '');

        $error = self::check_write_request($content_id, $session_id, $request->get_param('vc_sig'));
        if ($error) {
            return $error;
        }

        $table = $wpdb->prefix . 'embedpress_analytics_views';
        $ip    = self::get_ip();

        $today = gmdate('Y-m-d 00:00:00', current_time('timestamp'));
        if (!self::visitor_has_row($content_id, 'view', 'visitor_view_count', $ip, $session_id, $today)) {
            $wpdb->insert($table, [
                'content_id'       => $content_id,
                'session_id'       => $session_id,
                'user_id'          => $session_id,
                'interaction_type' => 'view',
                'user_ip'          => $ip,
                'page_url'         => isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '',
                'interaction_data' => wp_json_encode([
                    'embed_type' => $embed_type,
                    'embed_url'  => $embed_url,
                    'source'     => 'visitor_view_count',
                ]),
                'created_at'       => current_time('mysql'),
            ]);
            $recorded = true;
        } else {
            $recorded = false;
        }

        $count = (new Data_Collector())->get_visitor_view_count_by_content_id($content_id);
        return rest_ensure_response([
            'recorded'   => $recorded,
            'content_id' => $content_id,
            'count'      => (int) $count,
        ]);
    }

    /**
     * Shared gate for the two public write routes. Runs before any DB write:
     * required args, a signature proving the site rendered this content_id
     * with a badge, then the public-write throttle.
     *
     * @return \WP_Error|null
     */
    private static function check_write_request($content_id, $session_id, $sig)
    {
        if ($content_id === '' || $session_id === '') {
            return new \WP_Error('embedpress_invalid_args', 'content_id and session_id are required', ['status' => 400]);
        }
        if (!self::verify_content_sig($sig, $content_id)) {
            return new \WP_Error('embedpress_invalid_signature', 'Invalid content signature', ['status' => 403]);
        }
        if (REST_API::is_public_write_throttled()) {
            return new \WP_Error('embedpress_rate_limited', 'Too many requests', ['status' => 429]);
        }
        return null;
    }

    /**
     * Has this visitor (same IP or same session) already got a badge row for
     * this content since $since? Used to dedupe views per day and downloads
     * per short window.
     */
    private static function visitor_has_row($content_id, $interaction_type, $source, $ip, $session_id, $since)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'embedpress_analytics_views';
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM $table
             WHERE content_id = %s
               AND interaction_type = %s
               AND created_at >= %s
               AND (user_ip = %s OR session_id = %s)
               AND JSON_UNQUOTE(JSON_EXTRACT(interaction_data, '$.source')) = %s
             LIMIT 1",
            $content_id,
            $interaction_type,
            $since,
            $ip,
            $session_id,
            $source
        ));
    }

    /**
     * HMAC for a badge content id (or, for ids ep-view-count.js derives from
     * the file URL, the `ep-<type>-<hash>` prefix before its instance index).
     */
    public static function content_sig($id)
    {
        return hash_hmac('sha256', 'ep-view-count|' . (string) $id, wp_salt('nonce'));
    }

    /**
     * Does $sig prove the site rendered $content_id with a badge? $sig holds
     * one or two signatures (see sign_badge_markup()); each may sign the id
     * itself, or its derived `ep-<type>-<hash>` prefix followed by a small
     * document-order index.
     */
    public static function verify_content_sig($sig, $content_id)
    {
        if (!is_string($sig) || !preg_match('/^[a-f0-9]{64}( [a-f0-9]{64})?$/', $sig)) {
            return false;
        }
        if (!is_string($content_id) || $content_id === '' || strlen($content_id) > 191) {
            return false;
        }
        $prefix = preg_match('/^(ep-.+)-\d{1,2}$/', $content_id, $m) ? $m[1] : null;
        foreach (explode(' ', $sig) as $one) {
            if (hash_equals(self::content_sig($content_id), $one)
                || ($prefix !== null && hash_equals(self::content_sig($prefix), $one))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Add `data-ep-vc-sig` to every embed wrapper in $html that shows a badge
     * (data-ep-views="on" / data-ep-downloads="on"), signing the content id
     * the frontend will use for it. Only signed wrappers can record views or
     * downloads.
     *
     * A wrapper with a saved id uses it. One without gets its id from
     * whichever script runs first: ep-view-count.js (deriveContentId()) or,
     * when analytics tracking is on, analytics-tracker.js
     * (prepareElementForTracking()). Both candidates are signed so existing
     * counts keep their key.
     *
     * @param string $html Block or Elementor widget output.
     * @return string
     */
    public static function sign_badge_markup($html)
    {
        if (!is_string($html)
            || (strpos($html, 'data-ep-views="on"') === false && strpos($html, 'data-ep-downloads="on"') === false)
            || !class_exists('WP_HTML_Tag_Processor')) {
            return $html;
        }

        // Pass 1: each wrapper's attributes plus the first iframe src that
        // follows it (getEmbedUrl() reads the wrapper's iframe).
        $wrappers = [];
        $scan     = new \WP_HTML_Tag_Processor($html);
        while ($scan->next_tag()) {
            if ($scan->get_attribute('data-embed-type') !== null) {
                $wrappers[] = [
                    'type'   => (string) $scan->get_attribute('data-embed-type'),
                    'badge'  => $scan->get_attribute('data-ep-views') === 'on' || $scan->get_attribute('data-ep-downloads') === 'on',
                    'stored' => (string) $scan->get_attribute('data-embedpress-content'),
                    'saved'  => (string) ($scan->get_attribute('data-source-id') ?: $scan->get_attribute('data-emid')),
                    'any'    => (bool) ($scan->get_attribute('data-embedpress-content') ?: $scan->get_attribute('data-source-id') ?: $scan->get_attribute('data-emid')),
                    'src'    => $scan->get_tag() === 'IFRAME' ? (string) $scan->get_attribute('src') : '',
                    'url'    => (string) ($scan->get_attribute('data-embed-url') ?: $scan->get_attribute('data-url') ?: $scan->get_attribute('data-src') ?: $scan->get_attribute('href')),
                    'eurl'   => (string) $scan->get_attribute('data-embed-url'),
                    'embed'  => '',
                    'object' => '',
                ];
                continue;
            }
            $last = count($wrappers) - 1;
            if ($last < 0) {
                continue;
            }
            $tag = $scan->get_tag();
            if ($tag === 'IFRAME' && $wrappers[$last]['src'] === '') {
                $wrappers[$last]['src'] = (string) $scan->get_attribute('src');
            } elseif ($tag === 'EMBED' && $wrappers[$last]['embed'] === '') {
                $wrappers[$last]['embed'] = (string) $scan->get_attribute('src');
            } elseif ($tag === 'OBJECT' && $wrappers[$last]['object'] === '') {
                $wrappers[$last]['object'] = (string) $scan->get_attribute('data');
            }
        }

        // Pass 2: sign the badge wrappers.
        $out = new \WP_HTML_Tag_Processor($html);
        $i   = 0;
        while ($out->next_tag()) {
            if ($out->get_attribute('data-embed-type') === null) {
                continue;
            }
            $w = isset($wrappers[$i]) ? $wrappers[$i] : null;
            $i++;
            if ($w && $w['badge']) {
                $sigs = [self::content_sig(self::badge_sign_id($w))];
                if (!$w['any']) {
                    $sigs[] = self::content_sig(self::tracker_content_id($w));
                }
                $out->set_attribute('data-ep-vc-sig', implode(' ', $sigs));
            }
        }
        return $out->get_updated_html();
    }

    /**
     * Server-side mirror of deriveContentId() in ep-view-count.js: a saved id
     * when the wrapper has a usable one, otherwise the `ep-<type>-<hash>`
     * prefix of the id derived from the file URL.
     */
    private static function badge_sign_id(array $w)
    {
        if (self::is_usable_id($w['stored'])) {
            return $w['stored'];
        }
        if (self::is_usable_id($w['saved'])) {
            return $w['saved'];
        }

        $url = $w['url'];
        if ($w['src'] !== '') {
            $url   = $w['src'];
            $query = (string) wp_parse_url($w['src'], PHP_URL_QUERY);
            parse_str($query, $params);
            if (isset($params['file']) && is_string($params['file']) && $params['file'] !== '') {
                $url = rawurldecode($params['file']);
            }
        }
        return 'ep-' . $w['type'] . '-' . self::url_hash($url);
    }

    /**
     * Server-side mirror of the fallback id in analytics-tracker.js
     * (prepareElementForTracking()): `ep-<type>-<FNV-1a of the embed URL>`,
     * where the URL is data-embed-url, else the resolved src of the first
     * iframe / embed / object, else the page URL.
     */
    private static function tracker_content_id(array $w)
    {
        $url = $w['eurl'];
        foreach ([$w['src'], $w['embed'], $w['object']] as $candidate) {
            if ($url !== '') {
                break;
            }
            if ($candidate !== '') {
                // The JS reads the .src / .data property, which the browser
                // resolves against the page.
                $url = $candidate;
                if (strpos($url, '//') === 0) {
                    $url = (is_ssl() ? 'https:' : 'http:') . $url;
                } elseif (strpos($url, '/') === 0) {
                    $url = untrailingslashit(home_url()) . $url;
                }
            }
        }
        if ($url === '') {
            $url = home_url(add_query_arg([]));
        }

        $h = 0x811c9dc5;
        foreach (self::utf16_units($url) as $c) {
            $h = (($h ^ $c) * 0x01000193) & 0xFFFFFFFF;
        }
        return 'ep-' . $w['type'] . '-' . base_convert((string) $h, 10, 36);
    }

    private static function is_usable_id($v)
    {
        return $v !== '' && !in_array($v, ['source-undefined', 'undefined', 'source-', 'source-null'], true);
    }

    /**
     * urlHash() from ep-view-count.js: djb2 over UTF-16 code units, base 36.
     */
    private static function url_hash($url)
    {
        $h = 5381;
        foreach (self::utf16_units($url) as $c) {
            $h = (($h << 5) + $h + $c) & 0xFFFFFFFF;
        }
        return base_convert((string) $h, 10, 36);
    }

    /**
     * The UTF-16 code units a JS string's charCodeAt() walks.
     */
    private static function utf16_units($str)
    {
        $str   = (string) $str;
        $units = function_exists('mb_convert_encoding')
            ? unpack('n*', mb_convert_encoding($str, 'UTF-16BE', 'UTF-8'))
            : unpack('C*', $str);
        return $units ? $units : [];
    }

    private static function get_ip()
    {
        return substr(Data_Collector::client_ip(), 0, 45);
    }

    /**
     * Does the current singular post/page contain an embed that opts INTO the
     * counter at the per-embed level (data-ep-views="on" / data-ep-downloads="on")?
     * This lets a single embed show its badge even when the global option is off,
     * which is the whole point of the per-embed toggle. Elementor pages store the
     * markup in post meta, not post_content, so we scan a serialized snapshot of
     * the post when available.
     */
    private static function post_has_optin()
    {
        if (!is_singular()) {
            return false;
        }
        $post = get_post();
        if (!$post) {
            return false;
        }
        $haystack = (string) $post->post_content;
        // Gutenberg saves the rendered data-ep-* attributes into post_content.
        if (strpos($haystack, 'data-ep-views="on"') !== false
            || strpos($haystack, 'data-ep-downloads="on"') !== false) {
            return true;
        }

        // Elementor stores SETTINGS (not rendered HTML) in _elementor_data, so
        // detect the widget toggle keys there — the rendered data-ep-views="on"
        // attribute doesn't exist until render time. Covers PDF + Document
        // widgets (embedpress_pdf_* / embedpress_doc_*).
        $elementor = get_post_meta($post->ID, '_elementor_data', true);
        if (is_string($elementor) && $elementor !== '') {
            foreach ([
                'embedpress_pdf_show_view_count',
                'embedpress_pdf_show_download_count',
                'embedpress_doc_show_view_count',
                'embedpress_doc_show_download_count',
            ] as $key) {
                // Matches "<key>":"yes" with optional JSON backslash-escaping.
                if (preg_match('/' . preg_quote($key, '/') . '\\\\?"\s*:\s*\\\\?"yes/', $elementor)) {
                    return true;
                }
            }
            // Also catch already-rendered attributes if present.
            if (strpos($elementor, 'data-ep-views\\"on') !== false
                || strpos($elementor, 'data-ep-downloads\\"on') !== false) {
                return true;
            }
        }

        return false;
    }

    public static function enqueue_assets()
    {
        if (is_admin()) {
            return;
        }
        // Rendering is driven solely by the per-embed toggle, so ship the asset
        // only when the current page has an embed that opts in
        // (data-ep-views="on" / data-ep-downloads="on"). The global option no
        // longer renders a badge on its own.
        if (!self::post_has_optin()) {
            return;
        }

        wp_enqueue_script(
            'embedpress-view-count',
            plugins_url('assets/js/ep-view-count.js', EMBEDPRESS_FILE),
            [],
            EMBEDPRESS_VERSION,
            true
        );

        $config = [
            'restUrl'           => esc_url_raw(rest_url(self::REST_NAMESPACE . '/analytics/view-count')),
            'trackUrl'          => esc_url_raw(rest_url(self::REST_NAMESPACE . '/analytics/view-count/track')),
            'downloadUrl'       => esc_url_raw(rest_url(self::REST_NAMESPACE . '/analytics/download-count')),
            'downloadTrackUrl'  => esc_url_raw(rest_url(self::REST_NAMESPACE . '/analytics/view-count/download')),
            'types'             => array_values(self::get_supported_types()),
            'labels'            => [
                /* translators: %s: formatted number of views */
                'singular'         => __('%s view', 'embedpress'),
                /* translators: %s: formatted number of views */
                'plural'           => __('%s views', 'embedpress'),
                'downloadButton'   => __('Download', 'embedpress'),
                /* translators: %s: formatted number of downloads */
                'downloadSingular' => __('%s download', 'embedpress'),
                /* translators: %s: formatted number of downloads */
                'downloadPlural'   => __('%s downloads', 'embedpress'),
            ],
        ];

        /**
         * Filters the config localized to ep-view-count.js as
         * `window.embedpressViewCount`.
         *
         * Free always places the badge below the embed. Scripts that adjust
         * badges listen for the `embedpress:view-count:badge` DOM event
         * (detail: {embed, badge}) or read `window.EmbedPressViewCount.badges`;
         * this filter lets them pass extra keys to the frontend.
         *
         * @param array $config Frontend config (restUrl, trackUrl, downloadUrl,
         *                      downloadTrackUrl, types, labels).
         */
        $config = apply_filters('embedpress/view_count/config', $config);

        wp_localize_script('embedpress-view-count', 'embedpressViewCount', $config);
    }
}
