<?php

namespace EmbedPress;

use Embera\Embera;
use Embera\ProviderCollection\DefaultProviderCollection;
use EmbedPress\Includes\Classes\Helper;
use EmbedPress\Includes\Classes\WPRemoteHttpClient;
use WP_oEmbed;

(defined('ABSPATH') && defined('EMBEDPRESS_IS_LOADED')) or die("No direct script access allowed.");

/**
 * Entity responsible to handle the plugin's shortcode events and behaviors.
 *
 * @package     EmbedPress
 * @author      EmbedPress <help@embedpress.com>
 * @copyright   Copyright (C) 2023 WPDeveloper. All rights reserved.
 * @license     GPLv3 or later
 * @since       1.0.0
 */

class Shortcode
{
    /**
     * The WP_oEmbed class instance.
     *
     * @since   1.0.0
     * @access  private
     * @static
     *
     * @var     WP_oEmbed $oEmbedInstance
     */


    public static $y = 0;

    private static $oEmbedInstance = null;

    /**
     * The Embera class instance.
     *
     * @since   2.7.4
     * @access  private
     * @static
     *
     * @var     Embera $embera_instance
     */
    private static $embera_instance = null;
    /**
     * The DefaultProviderCollection class instance.
     *
     * @since   1.0.0
     * @access  private
     * @static
     *
     * @var     DefaultProviderCollection $collection
     */
    private static $collection = null;

    private static $emberaInstanceSettings = [];
    private static $ombed_attributes;
    public static $attributes_data;

    public static function shortcode_scripts()
    {
        // Assets are now handled by AssetManager
        // This function is kept for backward compatibility but does nothing
        // AssetManager automatically handles shortcode assets when EmbedPress shortcodes are detected
    }

    /**
     * Register the plugin's shortcode into WordPress.
     *
     * @return  void
     * @since   1.0.0
     * @static
     *
     */
    public static function register()
    {
        // Register the new shortcode for embeds.
        add_shortcode(EMBEDPRESS_SHORTCODE, ['\\EmbedPress\\Shortcode', 'do_shortcode']);
        add_shortcode('embed_oembed_html', ['\\EmbedPress\\Shortcode', 'do_shortcode']);
        add_shortcode('embedpress', ['\\EmbedPress\\Shortcode', 'do_shortcode']);
        add_shortcode('embedpress_pdf', ['\\EmbedPress\\Shortcode', 'do_shortcode_pdf']);
        add_shortcode('embedpress_doc', ['\\EmbedPress\\Shortcode', 'do_shortcode_doc']);
        add_shortcode('embedpress_pdf_gallery', ['\\EmbedPress\\Shortcode', 'do_shortcode_pdf_gallery']);
        add_shortcode('embedpress_google_reviews', ['\\EmbedPress\\Shortcode', 'do_shortcode_google_reviews']);
    }

    /**
     * Handler for the [embedpress_google_reviews] shortcode. Maps shortcode
     * attributes to the shared GoogleReviewsRenderer so the block, Elementor
     * widget, and shortcode emit identical markup.
     */
    public static function do_shortcode_google_reviews($attributes = [], $subject = null)
    {
        $atts = shortcode_atts([
            // Free
            'place_id'   => '',
            'place_name' => '',
            'limit'      => 10,
            'min_rating' => 0,
            'layout'     => 'list',
            'show_photo'  => 'true',
            'show_date'   => 'true',
            'show_stars'  => 'true',
            'show_link'   => 'false',
            'show_images' => 'true',
            // Structural (free): columns / max width (px) / card gap (px)
            'columns'    => 3,
            'max_width'  => 0,
            'gap'        => 20,
            // Carousel controls (free). (autoplay already declared below.)
            'show_arrows'    => 'true',
            'show_dots'      => 'true',
            'carousel_loop'  => 'true',
            'autoplay_speed' => 5,
            // Header / summary controls (free)
            'show_summary'        => 'true',
            'show_summary_name'   => 'true',
            'show_summary_rating' => 'true',
            'show_summary_stars'  => 'true',
            'show_summary_count'  => 'true',
            'show_write_review'   => 'true',
            'summary_align'       => 'left',
            // Pro (ignored by free renderer; consumed by Pro's render filters)
            'sort'         => 'newest',
            'keyword'      => '',
            'hide_empty'   => 'false',
            'fetch_all'    => 'false',
            'theme'        => 'light',
            'accent_color' => '',
            'autoplay'     => 'false',
            'schema'       => 'false',
            'places'       => '',   // comma-separated extra Place IDs
            'cache_ttl'    => 0,
            'load_more'    => 'false',
            'per_page'     => 0, // 0 = use the "limit" count as the page size
        ], is_array($attributes) ? $attributes : [], 'embedpress_google_reviews');

        $boolish = function ($v) {
            if (is_bool($v)) return $v;
            $v = is_string($v) ? strtolower(trim($v)) : $v;
            return in_array($v, ['true', '1', 1, 'yes', 'on'], true);
        };

        // `places` is a comma-separated list in shortcode form.
        $places = [];
        if (is_string($atts['places']) && trim($atts['places']) !== '') {
            $places = array_values(array_filter(array_map('trim', explode(',', $atts['places']))));
        }

        \EmbedPress\Includes\Classes\GoogleReviewsRenderer::enqueue_assets();

        return \EmbedPress\Includes\Classes\GoogleReviewsRenderer::render([
            'place_id'   => sanitize_text_field($atts['place_id']),
            'place_name' => sanitize_text_field($atts['place_name']),
            'limit'      => (int) $atts['limit'],
            'min_rating' => (int) $atts['min_rating'],
            'layout'     => sanitize_key($atts['layout']),
            'show_photo'  => $boolish($atts['show_photo']),
            'show_date'   => $boolish($atts['show_date']),
            'show_stars'  => $boolish($atts['show_stars']),
            'show_link'   => $boolish($atts['show_link']),
            'show_images' => $boolish($atts['show_images']),
            'show_arrows'    => $boolish($atts['show_arrows']),
            'show_dots'      => $boolish($atts['show_dots']),
            'carousel_loop'  => $boolish($atts['carousel_loop']),
            'autoplay_speed' => (float) $atts['autoplay_speed'],
            'show_summary'        => $boolish($atts['show_summary']),
            'show_summary_name'   => $boolish($atts['show_summary_name']),
            'show_summary_rating' => $boolish($atts['show_summary_rating']),
            'show_summary_stars'  => $boolish($atts['show_summary_stars']),
            'show_summary_count'  => $boolish($atts['show_summary_count']),
            'show_write_review'   => $boolish($atts['show_write_review']),
            'summary_align'       => sanitize_key($atts['summary_align']),
            'columns'    => (int) $atts['columns'],
            'max_width'  => (int) $atts['max_width'],
            'gap'        => (int) $atts['gap'],
            // Pro
            'sort'         => sanitize_key($atts['sort']),
            'keyword'      => sanitize_text_field($atts['keyword']),
            'hide_empty'   => $boolish($atts['hide_empty']),
            'fetch_all'    => $boolish($atts['fetch_all']),
            'theme'        => sanitize_key($atts['theme']),
            'accent_color' => sanitize_hex_color($atts['accent_color']) ?: '',
            'autoplay'     => $boolish($atts['autoplay']),
            'schema'       => $boolish($atts['schema']),
            'places'       => array_map('sanitize_text_field', $places),
            'cache_ttl'    => (int) $atts['cache_ttl'],
            'load_more'    => $boolish($atts['load_more']),
            'per_page'     => (int) $atts['per_page'],
        ]);
    }

    /**
     * Method that converts the plugin shortcoded-string into its complex content.
     *
     * @param array $attributes Array of attributes
     * @param string $subject The given string
     *
     * @return  string
     * @since   1.0.0
     * @static
     *
     */



    /**
     * Content protection gate for the shortcodes.
     *
     * Filter `embedpress/content_protection/gate` — lets an extension replace
     * the embed with other markup (e.g. a lock form or an access message).
     *
     * @param string|null $gate       Default null: render the embed.
     * @param string      $client_id  Per-embed id.
     * @param array       $attributes Shortcode attributes (protection_content,
     *                                protection_type, protection_password,
     *                                user_roles, protection_message, lock*).
     * @param string      $embed_html The embed markup that would be printed.
     * @param string      $context    'shortcode' | 'shortcode_pdf'.
     * @return string|null A string is output instead of the embed; null renders it.
     *
     * Free registers no callback, so protection attributes are ignored and the
     * embed always renders.
     */
    private static function content_protection_gate($client_id, $attributes, $embed_html, $context)
    {
        // An outdated Pro cannot answer this filter: fail closed for embeds
        // that have protection configured instead of showing them publicly.
        if (Helper::pro_is_outdated() && is_array($attributes) && ($attributes['protection_content'] ?? '') === 'true') {
            $type = $attributes['protection_type'] ?? 'user-role';
            $configured = $type !== 'password' || (string) ($attributes['protection_password'] ?? '') !== '';
            if ($configured) {
                return Helper::protection_paused_notice();
            }
        }

        return apply_filters('embedpress/content_protection/gate', null, $client_id, $attributes, $embed_html, $context);
    }


    public static function do_shortcode($attributes = [], $subject = null)
    {
        $plgSettings = Core::getSettings();


        $default = [];
        if ($plgSettings->enableGlobalEmbedResize) {
            $default = [
                'width'  => esc_attr($plgSettings->enableEmbedResizeWidth),
                'height' => esc_attr($plgSettings->enableEmbedResizeHeight),
                'powered_by' => !empty($plgSettings->embedpress_document_powered_by) ? esc_attr($plgSettings->embedpress_document_powered_by) : esc_attr('no'),
            ];
        }

        if (is_array($attributes)) {
            $attributes = array_map('esc_attr', $attributes);
        }

        $attributes = wp_parse_args($attributes, $default);

        // ACF dynamic field support: [embedpress]embedpress_my_field[/embedpress]
        if (!empty($subject)) {
            $raw = trim(preg_replace(
                '/(\[' . EMBEDPRESS_SHORTCODE . '(?:\]|.+?\])|\[\/' . EMBEDPRESS_SHORTCODE . '\])/i',
                "",
                $subject
            ));
            if (!empty($raw) && strpos($raw, 'embedpress_') === 0) {
                $field_name = substr($raw, strlen('embedpress_'));
                $resolved = self::resolveAcfFieldUrl($field_name);
                if (!empty($resolved)) {
                    $subject = $resolved;
                }
            }
        }

        $embed = self::parseContent($subject, true, $attributes);


        $client_id = is_object($embed) ? md5($embed->embed)  : '';

        $protection_gate = self::content_protection_gate($client_id, $attributes, is_object($embed) ? $embed->embed : '', 'shortcode');
        if (is_string($protection_gate)) {
            return $protection_gate;
        }


        if (is_object($embed)) {
            $array = get_object_vars($embed);
            if (!empty($array[$embed->url]['provider_name']) && $array[$embed->url]['provider_name'] === 'Instagram Feed') {
                // shortcode_parse_atts() lowercases keys, so `instaLayout` arrives as `instalayout`.
                $attr_ci = array_change_key_case((array) $attributes, CASE_LOWER);
                $layout = \EmbedPress\Providers\InstagramFeed::resolve_layout(isset($attr_ci['instalayout']) ? $attr_ci['instalayout'] : '');

                // Extra wrapper attributes (none in free; Pro adds its carousel
                // data attributes). The id is unique per rendered feed.
                $extra_attrs = \EmbedPress\Providers\InstagramFeed::wrapper_attributes(
                    $layout,
                    $attr_ci,
                    'shortcode',
                    'epsc-' . substr(md5($embed->embed . microtime(true)), 0, 10)
                );
                if ($extra_attrs !== '' && $extra_attrs[0] !== ' ') {
                    $extra_attrs = ' ' . $extra_attrs;
                }

                $embed->embed = '<div class="ep-embed-content-wraper ' . esc_attr($layout) . '"' . $extra_attrs . '>' . $embed->embed . '</div>';
            };
        }

        return is_object($embed) ? $embed->embed : $embed;
    }

    /**
     * Replace a given content with its embeded HTML code.
     *
     * @param string      The raw content that will be replaced.
     * @param bool $stripNewLine
     * @param array $customAttributes
     * @return  string|object
     * @since   1.0.0
     * @static
     */
    public static function parseContent($subject, $stripNewLine = false, $customAttributes = [])
    {
        // Dynamic-source shortcodes carry no body — the URL lives in a custom
        // field, e.g. [embedpress dynamic_source="metabox" dynamic_field="pdf"].
        // Resolve it up front so it becomes the $subject and flows through the
        // normal render path below (the in-body resolution at the bottom only
        // runs when $subject is already non-empty). Pro-gated for parity with
        // the block + Elementor widget paths.
        if (
            empty($subject)
            && !empty($customAttributes['dynamic_source'])
            && !empty($customAttributes['dynamic_field'])
            && \EmbedPress\Includes\Classes\Helper::is_pro_features_enabled()
        ) {
            $resolved = \EmbedPress\Includes\Classes\DynamicFieldResolver::resolve_field(
                $customAttributes['dynamic_source'],
                $customAttributes['dynamic_field']
            );
            if ($resolved !== '') {
                $subject = $resolved;
            }
        }

        if (!empty($subject)) {
            if (empty($customAttributes)) {
                $customAttributes = self::parseContentAttributesFromString($subject);
            }
            self::set_default_size($customAttributes);
            $url = preg_replace(
                '/(\[' . EMBEDPRESS_SHORTCODE . '(?:\]|.+?\])|\[\/' . EMBEDPRESS_SHORTCODE . '\])/i',
                "",
                $subject
            );

            if (strpos($url, 'youtube.com/embed') !== false) {
                preg_match("/embed\/([a-zA-Z0-9_-]+)/", $url, $matches);

                if (isset($matches[1])) {
                    $videoId = $matches[1];
                    $url = 'https://www.youtube.com/watch?v=' . $videoId;
                }
            }


            $uniqid = 'ose-uid-' . md5($url);
            $subject = esc_url($subject);


            // Converts any special HTML entities back to characters.
            $url = htmlspecialchars_decode($url);
            $url = esc_url($url);

            // Dynamic-source resolution: blocks and shortcodes may declare a
            // custom-field source (ACF/MetaBox/Pods/Toolset/JetEngine/meta) via
            // attributes, so the URL is looked up per-post at render time. The
            // resolved URL replaces the (often-empty) saved one.
            // Shortcode form: [embedpress dynamic_source="metabox" dynamic_field="pdf_file"]
            // Pro-gated — see Helper::is_pro_features_enabled() for parity with
            // the block + Elementor widget paths.
            if (
                !empty($customAttributes['dynamic_source'])
                && !empty($customAttributes['dynamic_field'])
                && \EmbedPress\Includes\Classes\Helper::is_pro_features_enabled()
            ) {
                $resolved = \EmbedPress\Includes\Classes\DynamicFieldResolver::resolve_field(
                    $customAttributes['dynamic_source'],
                    $customAttributes['dynamic_field']
                );
                if ($resolved !== '') {
                    $url = esc_url($resolved);
                }
            }

            $url = apply_filters('embedpress/resolve_url', $url, $customAttributes);

            $content_uid = md5($url);

            self::$ombed_attributes = self::parseContentAttributes($customAttributes, $content_uid);

            self::set_embera_settings(self::$ombed_attributes);

            // Identify what service provider the shortcode's link belongs to
            $is_embra_provider = apply_filters('embedpress:isEmbra', false, $url, self::get_embera_settings());

            if ($is_embra_provider || (strpos($url, 'meetup.com') !== false) || (strpos($url, 'sway.office.com') !== false) || (strpos($url, 'wistia.com') !== false) || self::is_problematic_provider($url) ) {
                $serviceProvider = '';
            } else {
                $serviceProvider = self::get_oembed()->get_provider($url);
            }

            // FIX FOR MEETUP as MEETUP API is OFF, use OUR custom embed
            if ('https://api.meetup.com/oembed' === $serviceProvider) {
                $serviceProvider = '';
            }

            // Prevent self-referencing loop: if the provider URL points to our own
            // REST endpoint, skip WP oembed and let Embera handle it directly
            if (!empty($serviceProvider) && strpos($serviceProvider, 'embedpress/v1/oembed/') !== false) {
                $serviceProvider = '';
            }


            $urlData = self::get_url_data($url, self::$ombed_attributes, $serviceProvider);

            // Sanitize the data
            $urlData = self::sanitizeUrlData($urlData, $url);



            // Stores the original content
            if (is_object($urlData)) {
                $urlData->originalContent = $url;
            }

            $embedResults = apply_filters('embedpress:onBeforeEmbed', $urlData, $subject);

            if (empty($embedResults)) {
                return $subject;
            }

            // Transform all shortcode attributes into html form. I.e.: {foo: "joe"} -> foo="joe"
            $attributesHtml = ['class="ose-{provider_alias} ' . $uniqid . ' ose-embedpress-responsive"'];
            //$attributesHtml = [];
            //foreach ( self::$ombed_attributes as $attrName => $attrValue ) {
            //    $attributesHtml[] = $attrName . '="' . $attrValue . '"';
            //}

            // Check if $url is a google shortened url and tries to extract from it which Google service it refers to.
            self::check_for_google_url($url);
            $provider_name = self::get_provider_name($urlData, $url);

            // Get excluded height sources
            $excludedHeightSources = self::get_excluded_height_sources();
            $shouldExcludeHeight = in_array($provider_name, $excludedHeightSources);

            if (isset($customAttributes['height'])) {
                $height = esc_attr($customAttributes['height']);
                $height .= self::getUnit($height);
            }

            if (isset($customAttributes['width'])) {
                $width = esc_attr($customAttributes['width']);
                $width .= self::getUnit($width);
                // Only apply height to wrapper if provider is not excluded
                if ($shouldExcludeHeight) {
                    $attributesHtml[] = "style=\"width:{$width}; max-width:100%; display:inline-block;\"";
                } else {
                    $attributesHtml[] = "style=\"width:{$width}; height:{$height}; max-height:{$height}; max-width:100%; display:inline-block;\"";
                }
            }
            $provider_name = sanitize_text_field($provider_name);

            // $html = '{html}';
            // if (strpos($url, 'youtube') !== false) {
            //     $html = '<div class="youtube-video">{html}</div>';
            // }

            // Add data-embed-type attribute based on provider
            $embedType = Helper::get_provider_name($url);
            $embedTypeAttr = $embedType ? ' data-embed-type="' . esc_attr($embedType) . '"' : '';

            $embedTemplate = '<div ' . implode(' ', $attributesHtml) . $embedTypeAttr . '>{html}</div>';

            $parsedContent = self::get_content_from_template($url, $embedTemplate, $serviceProvider);
            // Embera's ResponsiveEmbeds::addClasses() runs a global
            // `class="(.+?)"` replace. When an oEmbed payload carries a
            // wrapper element with a class AND an iframe with an empty
            // class="" (Sketchfab, Flourish, …), the non-greedy capture
            // jumps the gap and swallows the iframe's ` src="` opening
            // quote, leaving `src= <classtokens>"<URL>"`. Restore a proper
            // quoted src before any later transform can truncate the URL.
            $parsedContent = self::repair_responsive_class_corruption($parsedContent, $url);
            // Replace all single quotes to double quotes. I.e: foo='joe' -> foo="joe"
            $parsedContent = str_replace("'", '"', $parsedContent);
            $parsedContent = str_replace("{provider_alias}", esc_html($provider_name), $parsedContent);

            // YT playlist layouts fill their container, so strip the
            // hard-coded width/height/inline-block from the outer wrapper
            // and tag it for CSS targeting. Detect the layout from the
            // wrapper we just emitted ourselves.
            $playlist_layout_class = '';
            $playlist_layouts_known = ['queue', 'theatre', 'library', 'spotlight', 'cinema', 'magazine'];
            foreach ($playlist_layouts_known as $pl) {
                if (strpos($parsedContent, 'ep-player-wrap layout-' . $pl) !== false) {
                    $playlist_layout_class = 'has-layout-' . $pl;
                    break;
                }
            }
            if (!empty($playlist_layout_class)) {
                $parsedContent = preg_replace(
                    '~<div class="ose-youtube ([^"]+)"\s+style="[^"]*"~',
                    '<div class="ose-youtube $1 ' . $playlist_layout_class . '"',
                    $parsedContent,
                    1
                );
            }
            $parsedContent = str_replace('sandbox="allow-scripts"', 'sandbox="allow-modals allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox"', $parsedContent);
            $parsedContent = str_replace('<iframe ', '<iframe allowFullScreen="true" ', $parsedContent);

            self::purify_html_content($parsedContent);
            self::modify_content_for_fb_and_canada($provider_name, $parsedContent);
            unset($embedTemplate, $serviceProvider);

            // This assure that the iframe has the same dimensions the user wants to
            if (isset(self::$emberaInstanceSettings['maxwidth']) || isset(self::$emberaInstanceSettings['maxheight'])) {
                // Get excluded sources for height attribute
                $excludedHeightSources = self::get_excluded_height_sources();
                $shouldExcludeHeight = in_array($provider_name, $excludedHeightSources);

                if (isset(self::$emberaInstanceSettings['maxwidth']) && isset(self::$emberaInstanceSettings['maxheight'])) {
                    $customWidth = (int) self::$emberaInstanceSettings['maxwidth'];
                    $customHeight = (int) self::$emberaInstanceSettings['maxheight'];
                } else {
                    if (preg_match('~width="(\d+)"|width\s+:\s+(\d+)~i', $parsedContent, $matches)) {
                        $iframeWidth = (int) $matches[1];
                    }

                    if (preg_match('~height="(\d+)"|height\s+:\s+(\d+)~i', $parsedContent, $matches)) {
                        $iframeHeight = (int) $matches[1];
                    }

                    if (isset($iframeWidth) && isset($iframeHeight) && $iframeWidth > 0 && $iframeHeight > 0) {
                        $iframeRatio = ceil($iframeWidth / $iframeHeight);

                        if (isset(self::$emberaInstanceSettings['maxwidth'])) {
                            $customWidth = (int) self::$emberaInstanceSettings['maxwidth'];
                            $customHeight = ceil($customWidth / $iframeRatio);
                        } else {
                            $customHeight = (int) self::$emberaInstanceSettings['maxheight'];
                            $customWidth = $iframeRatio * $customHeight;
                        }
                    }
                }

                if (isset($customWidth) && isset($customHeight)) {
                    // Always apply width changes
                    if (preg_match('~width="(\d+)"~i', $parsedContent)) {
                        $parsedContent = preg_replace(
                            '~width="(\d+)"~i',
                            'width="' . esc_attr($customWidth) . '"',
                            $parsedContent
                        );
                    } elseif (preg_match('~width="(\{[^}"]*\})"~i', $parsedContent)) {
                        // this block was needed for twitch that has width="{width}" in iframe
                        $parsedContent = preg_replace(
                            '~width="(\{[^}"]*\})"~i',
                            'width="' . esc_attr($customWidth) . '"',
                            $parsedContent
                        );
                    }

                    // Only apply height changes if provider is not excluded
                    if (!$shouldExcludeHeight) {
                        if (preg_match('~height="(\d+)"~i', $parsedContent)) {
                            $parsedContent = preg_replace(
                                '~height="(\d+)"~i',
                                'height="' . esc_attr($customHeight) . '"',
                                $parsedContent
                            );
                        } elseif (preg_match('~height="(\{[^}"]*\})"~i', $parsedContent)) {
                            $parsedContent = preg_replace(
                                '~height="(\{[^}"]*\})"~i',
                                'height="' . esc_attr($customHeight) . '"',
                                $parsedContent
                            );
                        }
                    }

                    if (preg_match('~width\s+:\s+(\d+)~i', $parsedContent)) {
                        $parsedContent = preg_replace(
                            '~width\s+:\s+(\d+)~i',
                            'width: ' . esc_attr($customWidth),
                            $parsedContent
                        );
                    }

                    // Only apply height CSS changes if provider is not excluded
                    if (!$shouldExcludeHeight) {
                        if (preg_match('~height\s+:\s+(\d+)~i', $parsedContent)) {
                            $parsedContent = preg_replace(
                                '~height\s+:\s+(\d+)~i',
                                'height: ' . esc_attr($customHeight),
                                $parsedContent
                            );
                        }
                    }

                    if ('gfycat' === $provider_name && preg_match('~height\s*:\s*auto\s*;~i', $parsedContent) && !$shouldExcludeHeight) {
                        $parsedContent = preg_replace(
                            '~height\s*:\s*auto\s*~i',
                            'height: ' . esc_attr($customHeight) . 'px',
                            $parsedContent
                        );
                        $parsedContent = preg_replace(
                            '~style="position:relative;padding-bottom(.+?)"~i',
                            '',
                            $parsedContent
                        );
                        $styles = "<style>
                        .ose-gfycat.ose-embedpress-responsive{
                            position: relative;
                        }
                        </style>";
                        $parsedContent = $styles . $parsedContent;
                    }
                }
            }





            if ('the-new-york-times' === $provider_name && isset($customAttributes['height']) && isset($customAttributes['width'])) {
                $height = $customAttributes['height'];
                $width = $customAttributes['width'];
                $styles = <<<KAMAL
<style>
.ose-the-new-york-times iframe{
	min-height: auto;
	height: {height}px;
	width: {width}px;
	max-width:100%
	max-height: 100%;
}
</style>
KAMAL;
                $styles = str_replace(['{height}', '{width}'], [esc_attr($height), esc_attr($width)], $styles);
                $parsedContent = $styles . $parsedContent;
            }

            if ($stripNewLine) {
                $parsedContent = preg_replace('/\n/', '', $parsedContent);
            }


            $parsedContent = apply_filters('pp_embed_parsed_content', $parsedContent, $urlData,  self::get_oembed_attributes());

            if (!empty($parsedContent)) {
                // Get provider name using Helper method
                $provider_name = Helper::get_provider_name($url);

                $embed = (object) array_merge((array) $urlData, [
                    'attributes' => (object) self::get_oembed_attributes(),
                    'embed'      => $parsedContent,
                    'url'        => $url,
                    'provider_name' => $provider_name,
                ]);

                $embed = self::modify_spotify_content($embed);
                $embed = apply_filters('embedpress:onAfterEmbed', $embed);

                $embed->embed = self::merge_iframe_allow($embed->embed);

                return $embed;
            }
        }

        return $subject;
    }

    /**
     * Add the player permissions EmbedPress needs to each iframe `allow` list
     * that already asks for autoplay, keeping the provider's own entries.
     *
     * The old string replace swapped `autoplay;` for a list without a trailing
     * `;`, so the provider's next entry was glued onto `picture-in-picture`
     * (`picture-in-picture clipboard-write`). Browsers read that as an origin
     * list and denied picture-in-picture (and web-share for Vimeo/TikTok).
     *
     * @param string $html Embed markup.
     * @return string
     */
    protected static function merge_iframe_allow($html)
    {
        if (!is_string($html) || stripos($html, '<iframe') === false) {
            return $html;
        }

        $required = ['encrypted-media', 'accelerometer', 'autoplay', 'clipboard-write', 'gyroscope', 'picture-in-picture'];

        return preg_replace_callback('/<iframe\b[^>]*>/i', function ($tag) use ($required) {
            $tag = $tag[0];
            if (!preg_match('/\sallow\s*=\s*("|\')(.*?)\1/is', $tag, $attr)) {
                return $tag;
            }

            $entries = array_values(array_filter(array_map('trim', explode(';', html_entity_decode($attr[2], ENT_QUOTES))), 'strlen'));
            $names = [];
            foreach ($entries as $entry) {
                $parts = preg_split('/\s+/', $entry);
                $names[] = strtolower($parts[0]);
            }

            // Same trigger as before: only lists that already ask for autoplay.
            if (!in_array('autoplay', $names, true)) {
                return $tag;
            }

            foreach ($required as $feature) {
                if (!in_array($feature, $names, true)) {
                    $entries[] = $feature;
                    $names[] = $feature;
                }
            }

            return str_replace($attr[0], ' allow="' . esc_attr(implode('; ', $entries)) . '"', $tag);
        }, $html);
    }

    protected static function get_oembed()
    {
        if (!self::$oEmbedInstance) {
            global $wp_version;
            if (version_compare($wp_version, '5.3.0', '>=')) {
                require_once ABSPATH . 'wp-includes/class-wp-oembed.php';
            } else {
                require_once ABSPATH . 'wp-includes/class-oembed.php';
            }
            self::$oEmbedInstance = _wp_oembed_get_object();
        }
        return self::$oEmbedInstance;
    }

    protected static function set_default_size(&$customAttributes)
    {

        $plgSettings = Core::getSettings();

        // Width/height reach inline styles on every provider; keep only a
        // plain length so an author can't append extra CSS declarations.
        foreach (['width', 'height'] as $dimension) {
            if (isset($customAttributes[$dimension])) {
                $customAttributes[$dimension] = Helper::sanitize_css_length($customAttributes[$dimension]);
            }
        }

        if (empty($customAttributes['width'])) {
            $customAttributes['width'] = !empty($plgSettings->enableEmbedResizeWidth) ? esc_attr($plgSettings->enableEmbedResizeWidth) : 600;
        }
        if (empty($customAttributes['height'])) {
            $customAttributes['height'] = !empty($plgSettings->enableEmbedResizeHeight) ? esc_attr($plgSettings->enableEmbedResizeHeight) : 550;
        }
    }

    protected static function get_url_data($url, $attributes = [], $serviceProvider = '')
    {
        if (!empty($serviceProvider)) {
            $urlData = self::get_oembed()->fetch($serviceProvider, $url, $attributes);
        } else {
            if (self::is_problematic_provider($url)) {
                // Force fake response for problematic providers
                $urlData = self::get_fake_response_for_url($url);
            } else {
                $urlData = self::get_embera_instance()->getUrlData($url);
            }
        }

        return $urlData;
    }

    // self::$attributes_data = self::$ombed_attributes;

    public static function getAttributesData()
    {
        self::$attributes_data = self::get_oembed_attributes();
        // return self::get_oembed_attributes();
        return self::$attributes_data;
    }


    /**
     * @return null|Embera
     */
    public static function get_embera_instance()
    {
        if (!self::$embera_instance) {
            $additionalServiceProviders = Core::getAdditionalServiceProviders();
            if (!empty($additionalServiceProviders)) {
                foreach ($additionalServiceProviders as $serviceProviderClassName => $serviceProviderUrls) {
                    self::addServiceProvider($serviceProviderClassName, $serviceProviderUrls);
                }
                unset($serviceProviderUrls, $serviceProviderClassName);
            }
            self::$embera_instance = new Embera(self::get_embera_settings(), self::get_collection(), new WPRemoteHttpClient(self::get_embera_settings()));
        } else {
            // Re-instantiate Embera with new settings since setConfig does not exist
            self::$embera_instance = new Embera(self::get_embera_settings(), self::get_collection(), new WPRemoteHttpClient(self::get_embera_settings()));
        }
        return self::$embera_instance;
    }

    /**
     * Method that adds support to a given new service provider (SP).
     *
     * @param string $className The new SP class name.
     * @param string $reference The new SP reference name.*
     * @return  DefaultProviderCollection|bool
     * @since   1.0.0
     * @static
     *
     */
    public static function addServiceProvider($className, $reference)
    {
        if (empty($className) || empty($reference)) {
            return false;
        }

        if (is_null(self::$collection)) {
            self::$collection = new DefaultProviderCollection();
        }
        if (is_string($reference)) {
            self::$collection->addProvider($reference, $className);
            return self::$collection;
        } elseif (is_array($reference)) {
            foreach ($reference as $serviceProviderUrl) {
                self::addServiceProvider($className, $serviceProviderUrl);
            }
            return self::$collection;
        } else {
            return false;
        }
    }

    /**
     * Method that retrieves all custom parameters from a shortcoded string.
     *
     * @param string $subject The given shortcoded string.
     *
     * @return  array
     * @since   1.0.0
     * @static
     *
     */
    public static function parseContentAttributesFromString($subject)
    {
        $customAttributes = [];
        if (preg_match('/\[embed\s*(.*?)\]/i', stripslashes($subject), $m)) {
            if (preg_match_all('/(\!?\w+-?\w*)(?:="(.+?)")?/i', stripslashes($m[1]), $matches)) {
                $attributes = $matches[1];
                $attrValues = $matches[2];

                foreach ($attributes as $attrIndex => $attrName) {
                    $customAttributes[$attrName] = $attrValues[$attrIndex];
                }
            }
        }
        return $customAttributes;
    }

    /**
     * Method that parses and adds the "data-" prefix to the given custom shortcode attributes.
     *
     * @param array $customAttributes The array containing the embed attributes.
     * @param string $content_uid An optional string specifying a unique ID for the embed
     *
     * @return  array
     * @since   1.0.0
     * @access  private
     * @static
     *
     */

    private static function parseContentAttributes(array $customAttributes, $content_uid = null)
    {

        $attributes = [
            'class' => ["embedpress-wrapper ose-embedpress-responsive"],
        ];

        $embedShouldBeResponsive = true;
        $embedShouldHaveCustomDimensions = false;
        if (!empty($customAttributes)) {
            if (isset($customAttributes['class'])) {
                if (!empty($customAttributes['class'])) {
                    $customAttributes['class'] = explode(' ', $customAttributes['class']);

                    $attributes['class'] = array_merge($attributes['class'], $customAttributes['class']);
                }

                unset($customAttributes['class']);
            }

            if (isset($customAttributes['width'])) {
                if (!empty($customAttributes['width'])) {
                    $attributes['width'] = (int) $customAttributes['width'];
                    $embedShouldHaveCustomDimensions = true;
                }
            }

            if (isset($customAttributes['height'])) {
                if (!empty($customAttributes['height'])) {
                    $attributes['height'] = (int) $customAttributes['height'];
                    $embedShouldHaveCustomDimensions = true;
                }
            }

            if (!empty($customAttributes)) {
                $attrNameDefaultPrefix = "data-";
                foreach ($customAttributes as $attrName => $attrValue) {
                    if (is_numeric($attrName)) {
                        $attrName = $attrValue;
                        $attrValue = "";
                    }

                    $attrName = str_replace($attrNameDefaultPrefix, "", $attrName);

                    if (is_bool($attrValue)) {
                        $attrValue = $attrValue ? "true" : "false";
                    } else if (is_numeric($attrValue)) {
                        // Preserve numeric values as strings
                        $attrValue = (string) $attrValue;
                    } else if (!is_string($attrValue) || !strlen($attrValue)) {
                        if ($attrName[0] === "!") {
                            $attrValue = "false";
                            $attrName = substr($attrName, 1);
                        } else {
                            $attrValue = "true";
                        }
                    }


                    $attributes[$attrNameDefaultPrefix . $attrName] = $attrValue;
                }
            }

            // Check if there's any "responsive" parameter
            $responsiveAttributes = ["responsive", "data-responsive"];
            foreach ($responsiveAttributes as $responsiveAttr) {
                if (isset($attributes[$responsiveAttr])) {
                    if (!strlen($attributes[$responsiveAttr])) { // If the parameter is passed but have no value, it will be true by default
                        $embedShouldBeResponsive = true;
                    } else {
                        $embedShouldBeResponsive = !self::valueIsFalse($attributes[$responsiveAttr]);
                    }

                    break;
                }
            }
            unset($responsiveAttr, $responsiveAttributes);
        }

        $attributes['class'][] = 'ose-{provider_alias}';

        if (!empty($content_uid)) {
            $attributes['class'][] = 'ose-uid-' . $content_uid;
        }

        if ($embedShouldBeResponsive && !$embedShouldHaveCustomDimensions) {
            $attributes['class'][] = 'responsive';
        } else {
            $attributes['data-responsive'] = "false";
        }

        $attributes['class'] = implode(' ', array_unique(array_filter($attributes['class'])));
        if (isset($attributes['width'])) {
            $height = esc_attr($attributes['height']);
            $width = esc_attr($attributes['width']);

            $attributes['style'] = "width:{$width}px;height:{$height}px;";
        }



        return $attributes;
    }

    protected static function set_embera_settings(&$attributes)
    {
        // Start each embed clean: these are per-embed settings, and keeping the
        // previous embed's values (e.g. a block's cEmbedType or width) changed
        // how later embeds in the same request rendered (#521).
        self::$emberaInstanceSettings = [];


        if (isset($attributes['width']) || isset($attributes['height'])) {
            if (isset($attributes['width'])) {
                self::$emberaInstanceSettings['maxwidth'] = esc_attr($attributes['width']);
                self::$emberaInstanceSettings['width'] = esc_attr($attributes['width']);
                unset($attributes['width']);
            }

            if (isset($attributes['height'])) {
                self::$emberaInstanceSettings['maxheight'] = esc_attr($attributes['height']);
                self::$emberaInstanceSettings['height'] = esc_attr($attributes['height']);
                unset($attributes['height']);
            }
        }

        // Add Meetup-specific attributes to Embera settings
        $meetup_attributes = ['orderby', 'order', 'per_page', 'enable_pagination', 'timezone', 'date_format', 'time_format'];
        foreach ($meetup_attributes as $attr) {
            if (isset($attributes[$attr])) {
                self::$emberaInstanceSettings[$attr] = $attributes[$attr];
            }
        }

        foreach ($attributes as $key => $value) {
            if (strpos($key, 'data-') === 0) {
                $key = str_replace('data-', '', $key);
                self::$emberaInstanceSettings[$key] = $value;
            }
        }
    }

    protected static function get_embera_settings()
    {
        return self::$emberaInstanceSettings;
    }

    public static function get_block_controls_data()
    {
        var_dump(self::$emberaInstanceSettings);
    }

    /**
     * Method that checks if a given value is/can be identified as (bool)false.
     *
     * @param mixed $subject The value to be checked.
     *
     * @return  boolean
     * @since   1.0.0
     * @static
     *
     */

    public static function valueIsFalse($subject)
    {
        $subject = strtolower(trim((string) $subject));
        switch ($subject) {
            case "0":
            case "false":
            case "off":
            case "no":
            case "n":
            case "nil":
            case "null":
                return true;
            default:
                return false;
        }
    }

    /**
     * Return the value from a header which is in an array resulted from a get_headers() call.
     * If the header cannot be found, this method will return null instead.
     *
     * @param string $headerPattern Regex pattern the header and its value must match.
     * @param array $headersList A list of headers resulted from a get_headers() call.
     *
     * @return  mixed
     * @since   1.1.0
     * @access  private
     * @static
     *
     */
    private static function extractContentFromHeaderAsArray($headerPattern, $headersList)
    {
        $headerValue = null;

        foreach ($headersList as $header) {
            if (preg_match($headerPattern, $header, $matches)) {
                $headerValue = $matches[1];
                break;
            }
        }

        return $headerValue;
    }

    /**
     * Sanitize the object returned by the embed source. Sometimes we need to convert
     * attributes from "dash" separated to "underline" separated to be able to access
     * those attributes from the object, without having to convert it to an array.
     *
     * @param object $data
     *
     * @return object
     * @since   1.6.1
     * @access  private
     * @static
     *
     */
    private static function sanitizeUrlData($data, $url = '')
    {
        if (is_object($data)) {
            $attributes = get_object_vars($data);

            foreach ($attributes as $key => $value) {
                if (substr_count($key, '-') && $key !== $url) {
                    unset($data->$key);

                    $key = str_replace('-', '_', $key);
                    $data->$key = $value;
                }
            }
        } elseif (is_array($data)) {
            foreach ($data as $key => $value) {
                if (substr_count($key, '-') && $key !== $url) {
                    unset($data[$key]);

                    $key = str_replace('-', '_', $key);
                    $data[$key] = $value;
                }
            }
        }

        return $data;
    }

    public static function get_collection()
    {
        return self::$collection;
    }

    /**
     * Repairs an iframe whose `src` was corrupted by Embera's responsive
     * class injection (see ResponsiveEmbeds::addClasses()).
     *
     * The corruption signature is a `src=` that is NOT immediately followed
     * by a quote — instead the responsive-item class tokens leak in:
     *   src= embera-embed-responsive-item embera-embed-responsive-item-rich"<URL>"
     * The real URL is still intact between the stray quote and the next
     * quote, so we drop the leaked tokens and restore a proper quoted src.
     *
     * @param string $html The (possibly corrupted) embed markup.
     * @param string $url  The original embed URL (kept for signature stability).
     * @return string
     */
    protected static function repair_responsive_class_corruption($html, $url)
    {
        // Fast bail: only act on the exact corruption signature so we never
        // touch healthy embeds. The injected tokens always land right after
        // an unquoted `src=`, i.e.  src= embera-embed-responsive-item …
        if (strpos($html, 'src= embera-embed-responsive-item') === false) {
            return $html;
        }

        // The damage is mechanically reversible from the string itself:
        // addClasses() consumed the iframe's `src="` opening quote, so the
        // markup now reads
        //   src= embera-embed-responsive-item embera-embed-responsive-item-<type>"<URL>"
        // The real URL is still intact between the stray quote and the next
        // quote — we just drop the leaked class tokens and restore a proper
        // quoted `src`. The iframe keeps its own (empty) class="" attribute,
        // and the responsive-item class already lives on the wrapper <div>,
        // so nothing else needs re-adding.
        return preg_replace(
            '~src=\s+embera-embed-responsive-item\s+embera-embed-responsive-item-[a-z0-9_-]+\s*"([^"]+)"~i',
            'src="$1"',
            $html,
            1
        );
    }

    protected static function purify_html_content(&$html)
    {
        if (!class_exists('\simple_html_dom')) {
            include_once EMBEDPRESS_PATH_CORE . 'simple_html_dom.php';
        }

        $dom = str_get_html($html);
        $ifDom = $dom->find('iframe', 0);
        if (!empty($ifDom) && is_object($ifDom)) {
            $ifDom->removeAttribute('sandbox');
        }

        ob_start();
        echo $dom;
        return ob_get_clean();
    }

    protected static function get_content_from_template($url, $template, $serviceProvider)
    {

        $html = apply_filters('embed_apple_podcast', '', $url, $template, $serviceProvider);

        if (!empty($html)) {
            return $html;
        }

        // YouTube playlist + watch?…&list=… need the Embera path so the
        // Youtube provider's getPlaylistGallery() can render the queue UI.
        // WP oembed would return a videoseries/single-video iframe and
        // short-circuit us. esc_url() encodes & → &#038;, so accept either form.
        $is_yt_playlist_url =
            preg_match('~^https?://(?:www\.)?youtube\.com/playlist\?(?:[^#]*(?:&|&\#038;))?list=[\w-]+~i', $url) ||
            preg_match('~^https?://(?:www\.)?youtube\.com/watch\?(?:[^#]*(?:&|&\#038;))?list=[\w-]+~i', $url);
        if ($is_yt_playlist_url) {
            $serviceProvider = '';
        }

        if (empty($serviceProvider)) {
            $html = '';
        } else {
            $html = self::get_oembed()->get_html($url, self::get_oembed_attributes());
        }

        if (!$html) {
            if (self::is_problematic_provider($url)) {
                // Force fake response for problematic providers
                $urlData = self::get_fake_response_for_url($url);
                if (!empty($urlData[$url]) && !isset($urlData[$url]['error'])) {
                    $html = $urlData[$url]['html'];
                }
            } else {
                $html = self::get_embera_instance()->autoEmbed($url);
            }

        }

        return str_replace('{html}', $html, $template);
    }

    /**
     * Get list of providers that have known API issues and should use fake responses
     *
     * @return array
     */
    protected static function get_problematic_providers()
    {
        return apply_filters('embedpress_problematic_providers', [
            'commaful.com',
            'flourish.studio',
            'dailymotion.com',
            'dai.ly',
        ]);
    }

    /**
     * Check if a URL belongs to a problematic provider
     *
     * @param string $url
     * @return bool
     */
    public static function is_problematic_provider($url)
    {
        $problematic_providers = self::get_problematic_providers();

        foreach ($problematic_providers as $provider) {
            if (strpos($url, $provider) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get fake response for problematic providers
     *
     * @param string $url
     * @return array
     */
    protected static function get_fake_response_for_url($url)
    {
        // Initialize Embera instance to ensure collection is available
        $embera = self::get_embera_instance();
        $collection = self::get_collection();

        if ($collection) {
            $providers = $collection->findProviders($url);

            if (!empty($providers[$url])) {
                $providerClass = get_class($providers[$url]);
                // Create new instance with the URL
                $provider = new $providerClass($url);
                return [$url => $provider->getFakeResponse()];
            }
        }

        return [$url => ['error' => 'No provider found for URL']];
    }

    protected static function get_oembed_attributes()
    {

        return self::$ombed_attributes;
    }
    protected static function set_oembed_attributes($atts)
    {
        self::$ombed_attributes = $atts;
    }

    protected static function check_for_google_url(&$url)
    {
        if (preg_match('/http[s]?:\/\/goo\.gl\/(?:([a-z]+)\/)?[a-z0-9]+\/?$/i', $url, $matches)) {
            // Fetch all headers from the short-url so we can know how to handle its original content depending on the service.
            $headers = get_headers($url);

            $supportedServicesHeadersPatterns = [
                'maps' => '/^Location:\s+(http[s]?:\/\/.+)$/i',
            ];

            $service = isset($matches[1]) ? strtolower($matches[1]) : null;
            // No specific service was found in the url.
            if (empty($service)) {
                // Let's try to guess which service the original url belongs to.
                foreach ($headers as $header) {
                    // Check if the short-url reffers to a Google Maps url.
                    if (preg_match($supportedServicesHeadersPatterns['maps'], $header, $matches)) {
                        // Replace the shortened url with its original url.
                        $url = $matches[1];
                        break;
                    }
                }
                unset($header);
            } else {
                // Check if the Google service is supported atm.
                if (isset($supportedServicesHeadersPatterns[$service])) {
                    // Tries to extract the url based on its headers.
                    $originalUrl = self::extractContentFromHeaderAsArray(
                        $supportedServicesHeadersPatterns[$service],
                        $headers
                    );
                    // Replace the shortened url with its original url if the specific header was found.
                    if (!empty($originalUrl)) {
                        $url = $originalUrl;
                    }
                    unset($originalUrl);
                }
            }
            unset($service, $supportedServicesHeadersPatterns, $headers, $matches);
        }
    }

    protected static function get_provider_name($urlData, $url)
    {
        $provider_name = '';
        if (isset($urlData->provider_name)) {
            $provider_name = str_replace([' ', ','], '-', strtolower($urlData->provider_name));
        } elseif (is_array($urlData) && !empty($urlData)) {
            $data = array_shift($urlData);
            if (isset($data['provider_name'])) {
                $provider_name = str_replace([' ', ','], '-', strtolower($data['provider_name']));
            }
        }
        return $provider_name;
    }

    /**
     * Get list of sources that should be excluded from height attribute application
     *
     * @return array Array of provider names that should not have height applied
     * @since 1.0.0
     * @static
     */
    protected static function get_excluded_height_sources()
    {
        // Default excluded sources - you can add more here
        $defaultExcluded = [
            'meetup' // Meetup events should not have fixed height
        ];

        // Allow filtering of excluded sources
        $excludedSources = apply_filters('embedpress_excluded_height_sources', $defaultExcluded);

        // Ensure it's always an array
        if (!is_array($excludedSources)) {
            $excludedSources = [];
        }

        return $excludedSources;
    }

    protected static function modify_content_for_fb_and_canada($provider_name, &$html)
    {
        if (!empty($provider_name)) {
            // NFB seems to always return their embed code with all HTML entities into their applicable characters string.
            $PROVIDER_NAME_IN_CAP = strtoupper($provider_name);
            if ($PROVIDER_NAME_IN_CAP  === "NATIONAL FILM BOARD OF CANADA") {
                $html = html_entity_decode($html);
            } elseif ($PROVIDER_NAME_IN_CAP === "FACEBOOK") {
                $plgSettings = Core::getSettings();

                // Check if the user wants to force a certain language into Facebook embeds.
                $locale = isset($plgSettings->fbLanguage) && !empty($plgSettings->fbLanguage) ? $plgSettings->fbLanguage : false;
                if (!!$locale) {
                    // Replace the automatically detected language by Facebook's API with the language chosen by the user.
                    $html = preg_replace(
                        '/\/[a-z]{2}\_[a-z]{2}\/sdk\.js/i',
                        "/{$locale}/sdk.js",
                        $html
                    );
                }

                // Make sure `adapt_container_width` parameter is set to false. Setting to true, as it is by default, might cause Facebook to render embeds inside editors (in admin) with only 180px wide.
                if (is_admin()) {
                    $html = preg_replace(
                        '~data\-adapt\-container\-width=\"(?:true|1)\"~i',
                        'data-adapt-container-width="0"',
                        $html
                    );
                }

                unset($locale, $plgSettings);
            }
        }
    }

    public static function modify_spotify_content($embed)
    {
        $should_modify = apply_filters('embedpress_should_modify_spotify', true);
        $isSpotify = (isset($embed->provider_name) && strtoupper($embed->provider_name) === 'SPOTIFY') || (isset($embed->url) && isset($embed->{$embed->url}) && isset($embed->{$embed->url}['provider_name']) && strtoupper($embed->{$embed->url}['provider_name']) === 'SPOTIFY');
        if (
            $should_modify && $isSpotify && isset($embed->embed)
            && preg_match('/src=\"(.+?)\"/', $embed->embed, $match)
        ) {
            $options = (array) get_option(EMBEDPRESS_PLG_NAME . ':spotify');
            // Parse the url to retrieve all its info like variables etc.
            $url_full = $match[1];
            $modified_url = str_replace('playlist-v2', 'playlist', $url_full);
            if (isset($options['theme'])) {
                if (strpos($modified_url, '?') !== false) {
                    $modified_url .= '&theme=' . sanitize_text_field($options['theme']);
                } else {
                    $modified_url .= '?theme=' . sanitize_text_field($options['theme']);
                }
            }

            // Replaces the old url with the new one.
            $embed->embed = str_replace($url_full, $modified_url, $embed->embed);
        }
        return $embed;
    }

    public static function getParamData($attributes)
    {

        // WordPress lowercases shortcode attribute names, so `lazyLoad="true"`
        // arrives as `lazyload`. Accept that, the snake_case `lazy_load` used by
        // the other attributes, and the camelCase key for direct callers.
        $lazy_load = 'false';
        foreach (['lazy_load', 'lazyload', 'lazyLoad'] as $lazy_key) {
            if (isset($attributes[$lazy_key])) {
                $lazy_load = esc_attr($attributes[$lazy_key]);
                break;
            }
        }

        $urlParamData = array(
            'themeMode' => isset($attributes['theme_mode']) ? esc_attr($attributes['theme_mode']) : 'default',
            'toolbar' => 'true',
            'lazyLoad' => $lazy_load,
            'position' => isset($attributes['toolbar_position']) ? esc_attr($attributes['toolbar_position']) : 'top',
            'presentation' => isset($attributes['presentation']) ? esc_attr($attributes['presentation']) : 'true',
            'download' => 'true',
            'copy_text' => 'true',
            'add_text' => isset($attributes['add_text']) ? esc_attr($attributes['add_text']) : 'true',
            'draw' => 'true',
            'doc_rotation' => isset($attributes['doc_rotation']) ? esc_attr($attributes['doc_rotation']) : 'true',
            'add_image' => isset($attributes['add_image']) ? esc_attr($attributes['add_image']) : 'true',
            'doc_details' => isset($attributes['doc_details']) ? esc_attr($attributes['doc_details']) : 'true',
            'selection_tool' => '0',
            'scrolling' => '-1',
            'spreads' => isset($attributes['spreads']) ? esc_attr($attributes['spreads']) : '-1',
            'zoom_in' =>  isset($attributes['zoom_in'])  ? $attributes['zoom_in'] : 'true',
            'zoom_out' => isset($attributes['zoom_out'])  ? $attributes['zoom_out'] : 'true',
            'fit_view' => isset($attributes['fit_view'])  ? $attributes['fit_view'] : 'true',
            'bookmark' => isset($attributes['bookmark'])  ? $attributes['bookmark'] : 'true',
            'sound' => isset($attributes['sound'])  ? $attributes['sound'] : 'true',
            'flipbook_toolbar_position' => !empty($attributes['toolbar_position'])  ? $attributes['toolbar_position'] : 'bottom',
            'flipbook_rtl' => 'false',
            'flipbook_highlight_links' => isset($attributes['flipbook_highlight_links']) && ($attributes['flipbook_highlight_links'] === 'true' || $attributes['flipbook_highlight_links'] === true) ? 'true' : 'false',
            'flipbook_highlight_color' => isset($attributes['flipbook_highlight_color']) ? esc_attr($attributes['flipbook_highlight_color']) : '',
            'pageNumber' => isset($attributes['page_number']) ? absint($attributes['page_number']) : 1,
            'watermark_text' => '',
            'watermark_font_size' => '48',
            'watermark_color' => '#000000',
            'watermark_opacity' => '15',
            'watermark_style' => 'center',
        );

        // Pro-controlled keys above hold their defaults; see Helper::pdf_viewer_params().
        $urlParamData = \EmbedPress\Includes\Classes\Helper::pdf_viewer_params($urlParamData, $attributes, 'shortcode');
        $urlParamData['ext'] = \EmbedPress\Includes\Classes\Helper::pdf_viewer_extensions($urlParamData);

        if ($urlParamData['themeMode'] == 'custom') {
            $urlParamData['customColor'] = isset($attributes['custom_color']) ? esc_attr($attributes['custom_color']) : '#333333';
        }

        $queryString = http_build_query($urlParamData);

        // Ensure UTF-8 encoding with fallback for when mbstring is not available
        if (function_exists('mb_convert_encoding')) {
            $queryString = \mb_convert_encoding($queryString, 'UTF-8');
        } 
        // If neither mbstring nor iconv is available, use the string as-is
        // since http_build_query() already produces valid output

        if (isset($attributes['viewer_style']) && $attributes['viewer_style'] == 'flip-book') {
            return "&key=" . base64_encode($queryString);
        }

        return "#key=" . base64_encode($queryString);
    }

    public static function getUnit($value)
    {
        if (preg_match('/[a-zA-Z%]+$/', $value, $matches)) {
            return '';
        }
        return 'px';
    }

    /**
     * Resolve a URL from an ACF field.
     *
     * Handles ACF "File URL" return format (string) and
     * "File Array" return format (array with 'url' key).
     *
     * @param string      $field_name The ACF field name.
     * @param int|null    $post_id    Optional post ID. Defaults to current post.
     * @return string The resolved URL, or empty string.
     */
    private static function resolveAcfFieldUrl($field_name, $post_id = null)
    {
        if (!function_exists('get_field')) {
            return '';
        }

        $field_name = sanitize_key($field_name);
        if (empty($field_name)) {
            return '';
        }

        $post_id = $post_id ?: get_the_ID();
        $field_value = get_field($field_name, $post_id);

        if (empty($field_value)) {
            return '';
        }

        // ACF "File URL" return format
        if (is_string($field_value)) {
            return trim($field_value);
        }

        // ACF "File Array" return format
        if (is_array($field_value) && !empty($field_value['url'])) {
            return trim($field_value['url']);
        }

        return '';
    }

    public static function do_shortcode_pdf($attributes = [], $subject = null)
    {
        $plgSettings = Core::getSettings();

        $default = [
            'width'  => esc_attr($plgSettings->enableEmbedResizeWidth),
            'height' => esc_attr($plgSettings->enableEmbedResizeHeight),
            'powered_by' => !empty($plgSettings->embedpress_document_powered_by) ? esc_attr($plgSettings->embedpress_document_powered_by) : esc_attr('no'),
            'display_mode' => 'inline',
            'trigger_text' => '', // Empty = translated "View PDF" label (#376).
        ];

        if (!empty($plgSettings->pdf_custom_color_settings)) {
            $default['theme_mode'] = 'custom';
        }
        if (isset($default['theme_mode']) && $default['theme_mode'] == 'custom') {
            $default['custom_color'] = esc_attr($plgSettings->custom_color);
        }

        $attributes = wp_parse_args($attributes, $default);

        // Width/height are printed into inline styles; anything but a plain
        // length falls back to the site default.
        $attributes['width']  = Helper::sanitize_css_length($attributes['width'], $default['width']);
        $attributes['height'] = Helper::sanitize_css_length($attributes['height'], $default['height']);

        $url = preg_replace(
            '/(\[' . EMBEDPRESS_SHORTCODE . '(?:\]|.+?\])|\[\/' . EMBEDPRESS_SHORTCODE . '\])/i',
            "",
            $subject
        );

        $url = trim($url);

        // ACF dynamic field support: [embedpress_pdf]embedpress_my_field[/embedpress_pdf]
        if (!empty($url) && strpos($url, 'embedpress_') === 0) {
            $field_name = substr($url, strlen('embedpress_'));
            $url = self::resolveAcfFieldUrl($field_name);
        }

        $url = esc_url($url);

        // Stable per-embed ID for the lock form, unlock request and unlock cookie.
        // The password is left out so the public ID can't be used to brute-force it.
        $client_id_attributes = $attributes;
        unset($client_id_attributes['protection_password']);
        $client_id = md5($url . serialize($client_id_attributes));

        // Rendered once: Pro's password form encrypts this markup for the unlock request.
        $pdf_html = self::render_pdf_shortcode($url, $attributes);

        $protection_gate = self::content_protection_gate($client_id, $attributes, $pdf_html, 'shortcode_pdf');
        if (is_string($protection_gate)) {
            return $protection_gate;
        }

        return $pdf_html;
    }

    /**
     * Build the [embedpress_pdf] viewer markup (inline, lightbox or trigger).
     *
     * @param string $url        Escaped PDF URL.
     * @param array  $attributes Parsed shortcode attributes.
     * @return string
     */
    protected static function render_pdf_shortcode($url, $attributes)
    {
        ob_start();

        $id = 'embedpress-pdf-shortcode';

        $widthUnit = self::getUnit($attributes['width']);
        $heightUnit = self::getUnit($attributes['height']);

        $dimension = "width: {$attributes['width']}{$widthUnit}; height: {$attributes['height']}{$heightUnit};";


        // Lightbox mode: render thumbnail + lightbox instead of inline viewer
        $display_mode = isset($attributes['display_mode']) ? $attributes['display_mode'] : 'inline';
        // URL the EmbedPress viewer can open: same-site PDFs in any letter case,
        // with ?query / #fragment, other scheme or www, or offloaded copies (#523).
        $viewer_file = Helper::get_viewer_pdf_url($url);
        if (in_array($display_mode, ['button', 'link', 'text']) && '' !== $viewer_file) {
            $viewer_style = isset($attributes['viewer_style']) ? $attributes['viewer_style'] : 'modern';
            $param_string = self::getParamData($attributes);
            $viewer_params = '';
            if (preg_match('/key=(.+)$/', $param_string, $matches)) {
                $viewer_params = $matches[1];
            }
            $trigger_text = Helper::get_pdf_trigger_text($attributes['trigger_text'] ?? '');
            \EmbedPress\Core\AssetManager::enqueue_pdf_lightbox_assets();
            ?>
            <div class="embedpress-document-embed ep-doc-<?php echo esc_attr(md5($id)); ?>">
                <div class="ep-pdf-thumbnail-wrap"
                     data-pdf-url="<?php echo esc_url($viewer_file); ?>"
                     data-viewer-style="<?php echo esc_attr($viewer_style); ?>"
                     data-viewer-params="<?php echo esc_attr($viewer_params); ?>">
                    <span class="ep-pdf-trigger ep-pdf-trigger--<?php echo esc_attr($display_mode); ?>"><?php echo esc_html($trigger_text); ?></span>
                </div>
            </div>
            <?php
            return ob_get_clean();
        }
        if ($display_mode === 'lightbox' && '' !== $viewer_file) {
            $viewer_style = isset($attributes['viewer_style']) ? $attributes['viewer_style'] : 'modern';
            $param_string = self::getParamData($attributes);
            $viewer_params = '';
            if (preg_match('/key=(.+)$/', $param_string, $matches)) {
                $viewer_params = $matches[1];
            }
            $max_width = $attributes['width'] . self::getUnit($attributes['width']);
            if (empty(self::getUnit($attributes['width']))) {
                $max_width .= 'px';
            }
            $pdf_title = Helper::get_file_title($url);
            // Server-resolved poster: avoids making every visitor download the
            // whole PDF just to render a preview canvas (FB #84167).
            $pdf_poster = Helper::get_pdf_poster_url($url);
            \EmbedPress\Core\AssetManager::enqueue_pdf_lightbox_assets();
            ?>
            <div class="embedpress-document-embed ep-doc-<?php echo esc_attr(md5($id)); ?>" style="max-width: <?php echo esc_attr($max_width); ?>;">
                <div class="ep-pdf-thumbnail-card">
                    <div class="ep-pdf-thumbnail-wrap"
                         data-pdf-url="<?php echo esc_url($viewer_file); ?>"
                         data-viewer-style="<?php echo esc_attr($viewer_style); ?>"
                         data-viewer-params="<?php echo esc_attr($viewer_params); ?>">
                        <div class="ep-pdf-thumbnail-inner">
                            <?php if (!empty($pdf_poster)): ?>
                                <img class="ep-pdf-thumbnail-custom" src="<?php echo esc_url($pdf_poster); ?>" alt="<?php echo esc_attr($pdf_title); ?>" loading="lazy" />
                            <?php else: ?>
                                <canvas class="ep-pdf-thumbnail-canvas" data-pdf-url="<?php echo esc_url($viewer_file); ?>" data-loading="true"></canvas>
                            <?php endif; ?>
                            <div class="ep-pdf-thumbnail-overlay">
                                <div class="ep-pdf-thumbnail-icon-circle">
                                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M8 5v14l11-7z"/></svg>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                <?php
                if (!empty($attributes['powered_by']) && $attributes['powered_by'] === 'yes') {
                    printf('<p class="embedpress-el-powered">%s</p>', __('Powered By EmbedPress', 'embedpress'));
                }
                ?>
            </div>
            <?php
            return ob_get_clean();
        }

?>
        <div class="embedpress-document-embed ose-document <?php echo 'ep-doc-' . md5($id); ?>" style="<?php echo esc_attr($dimension); ?>; max-width:100%; display: block">
            <?php if ($url != '') {
                if ('' !== $viewer_file) {
                    $renderer = Helper::get_pdf_renderer();

                    $src = $renderer . ((strpos($renderer, '?') === false) ? '?' : '&') . 'file=' . urlencode($viewer_file) . self::getParamData($attributes);


                    if (isset($attributes['viewer_style']) && $attributes['viewer_style'] === 'flip-book') {
                        $src = urlencode(Helper::get_viewer_pdf_url($url, Helper::get_flipbook_renderer())) . self::getParamData($attributes); // Assuming generate_pdf_params is meant to be getParamData
                        $renderer = Helper::get_flipbook_renderer();
                        $src_url = $renderer . ((strpos($renderer, '?') === false) ? '?' : '&') . 'file=' . $src;
                        echo '<iframe title="' . esc_attr(Helper::get_file_title($url)) . '" class="embedpress-embed-document-pdf ' . esc_attr($id) . '" style="' . esc_attr($dimension) . '; max-width:100%; display: inline-block" src="' . esc_url($src_url) . '" frameborder="0" oncontextmenu="return false;"></iframe>';
                    } else {
                    ?>
                        <iframe title="<?php echo esc_attr(Helper::get_file_title($url)); ?>" allowfullscreen="true" mozallowfullscreen="true" webkitallowfullscreen="true" style="<?php echo esc_attr($dimension); ?>; max-width:100%; display: inline-block" data-emsrc="<?php echo esc_url($url); ?>" data-emid="<?php echo esc_attr($id); ?>" class="embedpress-embed-document-pdf <?php echo esc_attr($id); ?>" src="<?php echo esc_url($src); ?>" frameborder="0">
                        </iframe>
                    <?php
                    }
                } else {
                    ?>
                    <div>
                        <iframe title="<?php echo esc_attr(Helper::get_file_title($url)); ?>" allowfullscreen="true" mozallowfullscreen="true" webkitallowfullscreen="true" style="<?php echo esc_attr($dimension); ?>; max-width:100%;" src="<?php echo esc_url($url); ?>" data-emsrc="<?php echo esc_url($url); ?>" data-emid="<?php echo esc_attr($id); ?>" class="embedpress-embed-document-pdf <?php echo esc_attr($id); ?>"></iframe>
                    </div>
            <?php

                }

                if (!empty($attributes['powered_by']) && $attributes['powered_by'] === 'yes') {
                    printf('<p class="embedpress-el-powered">%s</p>', __('Powered By EmbedPress', 'embedpress'));
                }
            }
            ?>
        </div>

<?php


        return ob_get_clean();
    }


    public static function do_shortcode_doc($attributes = [], $subject = null)
    {
        $plgSettings = Core::getSettings();
        $url = preg_replace(
            '/(\[' . EMBEDPRESS_SHORTCODE . '(?:\]|.+?\])|\[\/' . EMBEDPRESS_SHORTCODE . '\])/i',
            "",
            $subject
        );

        $url = trim($url);

        // ACF dynamic field support: [embedpress_doc]embedpress_my_field[/embedpress_doc]
        if (!empty($url) && strpos($url, 'embedpress_') === 0) {
            $field_name = substr($url, strlen('embedpress_'));
            $resolved = self::resolveAcfFieldUrl($field_name);
            if (!empty($resolved)) {
                $url = $resolved;
            }
        }

        $url = esc_url($url);


        $default = [
            'url' => $url,
            'width' => !empty($plgSettings->enableEmbedResizeWidth) ? esc_attr($plgSettings->enableEmbedResizeWidth) : '100%',
            'height' => !empty($plgSettings->enableEmbedResizeHeight) ? esc_attr($plgSettings->enableEmbedResizeHeight) : '500px',
            'viewer' => !empty($plgSettings->embedpress_document_viewer) ? esc_attr($plgSettings->embedpress_document_viewer) : 'custom',
            'powered_by' => (isset($plgSettings->embedpress_document_powered_by) && $plgSettings->embedpress_document_powered_by === 'yes') ? 'yes' : 'no',
        ];


        $atts = shortcode_atts($default, $attributes);

        // Width/height are printed into inline styles; anything but a plain
        // length falls back to the site default.
        $atts['width']  = Helper::sanitize_css_length($atts['width'], $default['width']);
        $atts['height'] = Helper::sanitize_css_length($atts['height'], $default['height']);

        $url = esc_url($atts['url']);
        if (empty($url)) return '';

        $dimension = "width: {$atts['width']}" . self::getUnit($atts['width']) . "; height: {$atts['height']}" . self::getUnit($atts['height']);

        $embed_content = '';

        // PDF Handling
        if (self::is_pdf($url)) {
            $embed_content .= '<div class="embedpress-document-embed ose-document embedpress-doc-wrap ep-doc-' . md5($url) . '" style="' . esc_attr($dimension) . '; max-width: 100%; display: block">';
            $embed_content .= '<iframe src="' . esc_url($url) . '" style="' . esc_attr($dimension) . '; max-width: 100%;" frameborder="0" allowfullscreen></iframe>';
            if ($atts['powered_by'] === 'yes') {
                $embed_content .= '<p class="embedpress-el-powered" style="text-align: center">Powered By EmbedPress</p>';
            }
            $embed_content .= '</div>';
            return $embed_content;
        }

        // Office or Google Viewer Handling
        if (self::is_file_url($url)) {
            $viewer_url = 'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($url) . '&embedded=true';
        } else {
            $viewer_url = 'https://drive.google.com/viewerng/viewer?url=' . urlencode($url) . '&embedded=true&chrome=false';
        }

        if ($atts['viewer'] === 'google') {
            $viewer_url = '//docs.google.com/gview?embedded=true&url=' . urlencode($url);
        } elseif ($atts['viewer'] === 'custom') {
            $hostname = parse_url($url, PHP_URL_HOST);
            $domain = implode('.', array_slice(explode('.', $hostname), -2));
            if ($domain === 'google.com') {
                $viewer_url = $url . '?embedded=true';
                if (strpos($viewer_url, '/presentation/')) {
                    $viewer_url = Helper::get_google_presentation_url($url);
                }
            }
        }

        // Determine embed type from URL
        $embed_type = Helper::get_provider_name($url) ?: 'document';

        $embed_content .= '<div class="embedpress-document-embed ose-document embedpress-doc-wrap ep-doc-' . md5($url) . '" style="' . esc_attr($dimension) . '; max-width: 100%; display: block" data-embed-type="' . esc_attr($embed_type) . '">';

        $embed_content .= '<iframe src="' . esc_url($viewer_url) . '" style="' . esc_attr($dimension) . '; max-width: 100%;" frameborder="0" allowfullscreen ></iframe>';

        if ($atts['powered_by'] === 'yes') {
            $embed_content .= '<p class="embedpress-el-powered" style="text-align: center">Powered By EmbedPress</p>';
        }

        $embed_content .= '</div>';

        return $embed_content;
    }

    protected static function is_file_url($url)
    {
        $pattern = '/\.([0-9a-z]+)(?=[?#])|(\.)(?:[\w]+)$/i';
        return preg_match($pattern, $url) === 1;
    }

    protected static function is_pdf($url)
    {
        return Helper::is_pdf_url($url);
    }

    /**
     * PDF Gallery shortcode handler
     *
     * Usage: [embedpress_pdf_gallery urls="url1.pdf,url2.pdf" thumbnails="thumb1.jpg,,thumb3.jpg"
     *         layout="grid" columns="3" gap="20" viewer_style="modern" ...]
     */
    public static function do_shortcode_pdf_gallery($attributes = [], $subject = null)
    {
        $defaults = [
            'urls'              => '',
            'thumbnails'        => '',
            'layout'            => 'grid',
            'columns'           => '3',
            'columns_tablet'    => '2',
            'columns_mobile'    => '1',
            'gap'               => '20',
            'aspect_ratio'      => '4:3',
            'border_radius'     => '8',
            'viewer_style'      => 'modern',
            'theme_mode'        => 'default',
            'custom_color'      => '#403A81',
            'toolbar'           => 'true',
            'toolbar_position'  => 'top',
            'flipbook_toolbar_position' => 'bottom',
            'presentation'      => 'true',
            'download'          => 'true',
            'copy_text'         => 'true',
            'draw'              => 'true',
            'add_text'          => 'true',
            'add_image'         => 'true',
            'doc_rotation'      => 'true',
            'doc_details'       => 'true',
            'zoom_in'           => 'true',
            'zoom_out'          => 'true',
            'fit_view'          => 'true',
            'bookmark'          => 'true',
            'flipbook_rtl'      => 'false',
            'flipbook_highlight_links' => 'false',
            'flipbook_highlight_color' => '',
            'watermark_text'    => '',
            'watermark_font_size' => '48',
            'watermark_color'   => '#000000',
            'watermark_opacity' => '15',
            'watermark_style'   => 'center',
            'carousel_autoplay' => 'false',
            'carousel_speed'    => '3000',
            'carousel_loop'     => 'true',
            'carousel_arrows'   => 'true',
            'carousel_dots'     => 'false',
            'slides_per_view'   => '3',
        ];

        $attributes = shortcode_atts($defaults, $attributes, 'embedpress_pdf_gallery');

        $urls = array_filter(array_map('trim', explode(',', $attributes['urls'])));
        if (empty($urls)) {
            return '';
        }

        $thumbnails = array_map('trim', explode(',', $attributes['thumbnails']));

        // Build items array
        $items = [];
        foreach ($urls as $index => $url) {
            $items[] = [
                'url' => esc_url($url),
                'fileName' => basename(parse_url($url, PHP_URL_PATH)),
                'customThumbnailUrl' => !empty($thumbnails[$index]) ? esc_url($thumbnails[$index]) : '',
            ];
        }

        // Build viewer params
        $viewer_params = self::getGalleryParamData($attributes);

        $layout = esc_attr($attributes['layout']);

        // Unknown layouts (e.g. ones another plugin registered but is no
        // longer active) render as the default grid.
        $layout = \EmbedPress\Includes\Classes\Helper::pdf_gallery_layout($layout);

        $columns = intval($attributes['columns']);
        $columns_tablet = intval($attributes['columns_tablet']);
        $columns_mobile = intval($attributes['columns_mobile']);
        $gap = intval($attributes['gap']);
        $border_radius = intval($attributes['border_radius']);
        $aspect_ratio = esc_attr($attributes['aspect_ratio']);
        $viewer_style = esc_attr($attributes['viewer_style']);
        $gallery_id = 'ep-gallery-' . substr(md5($attributes['urls']), 0, 8);

        $layout_markup = \EmbedPress\Includes\Classes\Helper::pdf_gallery_layout_markup($layout, $attributes, 'shortcode_gallery');

        $style = sprintf(
            '--ep-gallery-columns:%d;--ep-gallery-columns-tablet:%d;--ep-gallery-columns-mobile:%d;--ep-gallery-gap:%dpx;--ep-gallery-radius:%dpx;',
            $columns, $columns_tablet, $columns_mobile, $gap, $border_radius
        );

        ob_start();
        ?>
        <div class="ep-pdf-gallery"
             data-layout="<?php echo $layout; ?>"
             data-columns="<?php echo $columns; ?>"
             data-columns-tablet="<?php echo $columns_tablet; ?>"
             data-columns-mobile="<?php echo $columns_mobile; ?>"
             data-gap="<?php echo $gap; ?>"
             data-border-radius="<?php echo $border_radius; ?>"
             data-viewer-style="<?php echo $viewer_style; ?>"
             data-viewer-params="<?php echo esc_attr($viewer_params); ?>"
             data-gallery-id="<?php echo esc_attr($gallery_id); ?>"
             <?php echo $layout_markup['attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the filter callback ?>
             style="<?php echo esc_attr($style); ?>">

            <?php echo $layout_markup['open']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                <?php foreach ($items as $index => $item): ?>
                <div class="ep-pdf-gallery__item"
                     data-pdf-url="<?php echo $item['url']; ?>"
                     data-pdf-index="<?php echo $index; ?>"
                     data-pdf-name="<?php echo esc_attr($item['fileName']); ?>">
                    <div class="ep-pdf-gallery__thumbnail-wrap" data-ratio="<?php echo $aspect_ratio; ?>">
                        <?php
                            $sc_thumb = !empty($item['customThumbnailUrl']) ? $item['customThumbnailUrl'] : (!empty($item['autoThumbnailUrl']) ? $item['autoThumbnailUrl'] : '');
                        ?>
                        <?php if ($sc_thumb): ?>
                            <img src="<?php echo esc_url($sc_thumb); ?>" alt="<?php echo esc_attr($item['fileName']); ?>" />
                        <?php else: ?>
                            <canvas class="ep-pdf-gallery__canvas" data-pdf-src="<?php echo esc_url($item['url']); ?>" data-loading="true"></canvas>
                        <?php endif; ?>
                        <div class="ep-pdf-gallery__overlay">
                            <svg class="ep-pdf-gallery__view-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path d="M15 3l2.3 2.3-2.89 2.87 1.42 1.42L18.7 6.7 21 9V3h-6zM3 9l2.3-2.3 2.87 2.89 1.42-1.42L6.7 5.3 9 3H3v6zm6 12l-2.3-2.3 2.89-2.87-1.42-1.42L5.3 17.3 3 15v6h6zm12-6l-2.3 2.3-2.87-2.89-1.42 1.42 2.89 2.87L15 21h6v-6z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="ep-pdf-gallery__book-title"><?php echo esc_html($item['fileName']); ?></div>
                </div>
                <?php endforeach; ?>

            <?php echo $layout_markup['close']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Generate base64-encoded viewer params for PDF gallery shortcode
     */
    private static function getGalleryParamData($attributes)
    {
        $theme_mode = esc_attr($attributes['theme_mode']);

        $params = [
            'themeMode' => $theme_mode,
            'toolbar' => 'true',
            'position' => esc_attr($attributes['toolbar_position']),
            'flipbook_toolbar_position' => esc_attr($attributes['flipbook_toolbar_position']),
            'presentation' => esc_attr($attributes['presentation']),
            'download' => 'true',
            'copy_text' => 'true',
            'add_text' => esc_attr($attributes['add_text']),
            'draw' => 'true',
            'doc_rotation' => esc_attr($attributes['doc_rotation']),
            'doc_details' => esc_attr($attributes['doc_details']),
            'add_image' => esc_attr($attributes['add_image']),
            'zoom_in' => esc_attr($attributes['zoom_in']),
            'zoom_out' => esc_attr($attributes['zoom_out']),
            'fit_view' => esc_attr($attributes['fit_view']),
            'bookmark' => esc_attr($attributes['bookmark']),
            'flipbook_rtl' => 'false',
            'flipbook_highlight_links' => isset($attributes['flipbook_highlight_links']) && ($attributes['flipbook_highlight_links'] === 'true' || $attributes['flipbook_highlight_links'] === true) ? 'true' : 'false',
            'flipbook_highlight_color' => isset($attributes['flipbook_highlight_color']) ? esc_attr($attributes['flipbook_highlight_color']) : '',
            'watermark_text' => '',
            'watermark_font_size' => '48',
            'watermark_color' => '#000000',
            'watermark_opacity' => '15',
            'watermark_style' => 'center',
        ];

        // Pro-controlled keys above hold their defaults; see Helper::pdf_viewer_params().
        $params = \EmbedPress\Includes\Classes\Helper::pdf_viewer_params($params, $attributes, 'shortcode_gallery');
        $params['ext'] = \EmbedPress\Includes\Classes\Helper::pdf_viewer_extensions($params);

        if ($theme_mode === 'custom') {
            $params['customColor'] = esc_attr($attributes['custom_color']);
        }

        $query_string = http_build_query($params);
        if (function_exists('mb_convert_encoding')) {
            $query_string = mb_convert_encoding($query_string, 'UTF-8');
        }

        return base64_encode($query_string);
    }
}
