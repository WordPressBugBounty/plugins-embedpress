<?php

namespace EmbedPress\Core;

(defined('ABSPATH') && defined('EMBEDPRESS_IS_LOADED')) or die("No direct script access allowed.");



use EmbedPress\Includes\Classes\Helper;

/**
 * EmbedPress Localization Manager
 * 
 * Handles all JavaScript localization for EmbedPress blocks, admin, and frontend
 * Provides clean separation of concerns from AssetManager
 */
class LocalizationManager
{
    /**
     * Setup admin localization scripts
     * 
     * @param string $hook Current admin page hook
     */
    public static function setup_admin_localization($hook)
    {
        global $pagenow;

        self::setup_license_localization();
        self::setup_feature_notices_localization();

        // Setup settings page localization if on EmbedPress settings page
        if (strpos($hook, 'embedpress') !== false) {
            self::setup_settings_localization();
            self::setup_preview_localization();
            self::setup_onboarding_localization($hook);
        }

        // Only setup localization on post edit pages
        if (!in_array($pagenow, ['post.php', 'post-new.php'])) {
            return;
        }
    }

    /**
     * Setup editor localization scripts
     */
    public static function setup_editor_localization()
    {
        self::setup_frontend_script_localization();
        self::setup_gutenberg_localization();
        self::setup_new_blocks_localization();
        self::setup_preview_localization();
    }

    /**
     * Setup frontend localization scripts
     */
    public static function setup_frontend_localization()
    {
        self::setup_frontend_script_localization();
        self::setup_gutenberg_localization();
        self::setup_preview_localization();
        self::setup_analytics_localization();
        self::setup_pdf_gallery_localization();
        self::setup_pdf_lightbox_localization();
    }

    /**
     * Setup Elementor widget localization
     */
    public static function setup_elementor_localization()
    {
        self::setup_frontend_script_localization();
        self::setup_analytics_localization();
        self::setup_pdf_gallery_localization();
        self::setup_pdf_lightbox_localization();
    }

    /**
     * Setup preview localization (attached to preview script)
     */
    private static function setup_preview_localization()
    {
        // Try both admin and preview script handles
        $script_handles = ['embedpress-admin', 'embedpress-preview'];

        $url_schemes = apply_filters('embedpress:getAdditionalURLSchemes', self::get_url_schemes());

        // Ensure required constants are defined with fallbacks
        $version = defined('EMBEDPRESS_VERSION') ? EMBEDPRESS_VERSION : '1.0.0';
        $shortcode = defined('EMBEDPRESS_SHORTCODE') ? EMBEDPRESS_SHORTCODE : 'embedpress';
        $assets_url = defined('EMBEDPRESS_URL_ASSETS') ? EMBEDPRESS_URL_ASSETS : '';

        $localization_data = [
            'previewSettings' => [
                'baseUrl'    => get_site_url() . '/',
                'versionUID' => $version,
                'debug'      => defined('WP_DEBUG') && WP_DEBUG,
                'nonce'      => wp_create_nonce('embedpress_do_ajax_request'),
            ],
            'shortcode'  => $shortcode,
            'assetsUrl' => $assets_url,
            'urlSchemes' => $url_schemes,
        ];

        foreach ($script_handles as $script_handle) {
            if (wp_script_is($script_handle, 'enqueued') || wp_script_is($script_handle, 'registered')) {
                wp_localize_script($script_handle, 'embedpressPreviewData', $localization_data);
            }
        }

        wp_localize_script($script_handle, 'embedpressAdminParams', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('embedpress')
        ]);
    }

    /**
     * Setup license script localization
     */
    private static function setup_license_localization()
    {
        $script_handle = 'embedpress-admin';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        $item_id = defined('EMBEDPRESS_SL_ITEM_ID') ? EMBEDPRESS_SL_ITEM_ID : 'embedpress';

        wp_localize_script($script_handle, 'embedpressLicenseData', [
            'nonce' => wp_create_nonce('wpdeveloper_sl_' . $item_id . '_nonce')
        ]);
    }

    /**
     * Setup feature notices script localization
     */
    private static function setup_feature_notices_localization()
    {
        $script_handle = 'embedpress-feature-notices';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        wp_localize_script($script_handle, 'embedpressFeatureNotices', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('embedpress_feature_notice'),
        ]);
    }

    /**
     * Setup Gutenberg blocks localization (embedpressObj variable)
     */
    private static function setup_gutenberg_localization()
    {
        $script_handle = 'embedpress-blocks-editor';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        // Ensure required constants are defined
        if (!defined('EMBEDPRESS_PLG_NAME')) {
            return;
        }

        $elements = (array) get_option(EMBEDPRESS_PLG_NAME . ":elements", []);
        $active_blocks = isset($elements['gutenberg']) ? (array) $elements['gutenberg'] : [];

        $wistia_labels = self::get_wistia_labels();
        $wistia_options = self::get_wistia_options();
        $pars_url = wp_parse_url(get_site_url());
        $documents_cta_options = (array) get_option(EMBEDPRESS_PLG_NAME . ':document');
        $current_user = wp_get_current_user();
        $assets_url = defined('EMBEDPRESS_URL_ASSETS') ? EMBEDPRESS_URL_ASSETS : '';
        $static_url = defined('EMBEDPRESS_URL_STATIC') ? EMBEDPRESS_URL_STATIC : '';

        // Get global powered_by setting
        $g_settings = get_option(EMBEDPRESS_PLG_NAME, []);
        $powered_by_default = isset($g_settings['embedpress_document_powered_by']) && $g_settings['embedpress_document_powered_by'] === 'yes';
        $lazy_load_default = isset($g_settings['g_lazyload']) && $g_settings['g_lazyload'] == 1;

        wp_localize_script($script_handle, 'embedpressGutenbergData', [


            // Keep only the variables that are actually used in JavaScript
            'wistiaLabels'  => json_encode($wistia_labels),
            'wistiaOptions' => $wistia_options,
            'poweredBy' => apply_filters('embedpress_document_block_powered_by', $powered_by_default),
            'isProVersion' => defined('EMBEDPRESS_PRO_PLUGIN_FILE'),
            'twitchHost' => !empty($pars_url['host']) ? $pars_url['host'] : '',
            'twitchSettings' => self::get_twitch_settings(),
            'siteUrl' => site_url(),
            // Permalink-aware REST base. Plain permalinks serve REST under
            // ?rest_route=/ instead of /wp-json/, so always derive from
            // rest_url() rather than concatenating site_url() + '/wp-json/'.
            'restUrl' => esc_url_raw(rest_url('embedpress/v1/')),
            'activeBlocks' => $active_blocks,
            'documentCta' => $documents_cta_options,
            'pdfRenderer' => Helper::get_pdf_renderer(),
            'flipbookRenderer' => Helper::get_flipbook_renderer(),
            'isProPluginActive' => \EmbedPress\Includes\Classes\Helper::is_pro_active(),
            // Google Reviews: when the hosted EmbedPress API (managed proxy) is
            // connected, a place can hold far more than Google's 5-review API
            // cap, so the "Reviews per page" ceiling lifts to 50. (Drives the
            // block + settings count controls; must match the renderer's
            // max_reviews gate in GoogleReviewsRenderer.)
            'googleReviewsApifyConnected' => \EmbedPress\Includes\Classes\GoogleReviewsManaged::is_connected(),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'adminUrl' => admin_url(),
            'sourceNonce' => wp_create_nonce('source_nonce_embedpress'),
            'canUploadMedia' => current_user_can('upload_files'),
            // Google Reviews: the saved-places library is a SINGLE SITE-WIDE
            // store, so both verbs of /google-reviews/places are gated on
            // manage_options (see GoogleReviewsRestController's authz notes).
            // The picker needs to know that BEFORE it offers to add a place —
            // without this flag a non-admin gets a working search, a dead
            // "+ Select", and a 403 with nothing on screen to explain it.
            'canManageGoogleReviewPlaces' => current_user_can('manage_options'),
            'pdfGalleryNonce' => wp_create_nonce('ep_pdf_gallery_nonce'),
            'assetsUrl' => $assets_url,
            'staticUrl' => $static_url,
            // Use underscore naming for consistency with block attributes
            'iframe_width' => Helper::get_options_value('enableEmbedResizeWidth', '600'),
            'iframe_height' => Helper::get_options_value('enableEmbedResizeHeight', '400'),
            'iframeWidth' => Helper::get_options_value('enableEmbedResizeWidth', '600'), // Keep camelCase for backward compatibility
            'iframeHeight' => Helper::get_options_value('enableEmbedResizeHeight', '400'), // Keep camelCase for backward compatibility
            'pdfCustomColor' => Helper::get_options_value('custom_color', '#403A81'),
            'lazyLoad' => $lazy_load_default,
            'brandingLogos' => [
                'youtube' => Helper::get_branding_value('logo_url', 'youtube'),
                'vimeo' => Helper::get_branding_value('logo_url', 'vimeo'),
                'wistia' => Helper::get_branding_value('logo_url', 'wistia'),
                'twitch' => Helper::get_branding_value('logo_url', 'twitch'),
                'dailymotion' => Helper::get_branding_value('logo_url', 'dailymotion'),
                'document' => Helper::get_branding_value('logo_url', 'document'),
            ],
            'viewCount' => [
                'restUrl'         => esc_url_raw(get_rest_url(null, 'embedpress/v1/analytics/view-count')),
                'downloadUrl'     => esc_url_raw(get_rest_url(null, 'embedpress/v1/analytics/download-count')),
                'labels'          => [
                    /* translators: %s: formatted number of views */
                    'singular'         => __('%s view', 'embedpress'),
                    /* translators: %s: formatted number of views */
                    'plural'           => __('%s views', 'embedpress'),
                    /* translators: %s: formatted number of downloads */
                    'downloadSingular' => __('%s download', 'embedpress'),
                    /* translators: %s: formatted number of downloads */
                    'downloadPlural'   => __('%s downloads', 'embedpress'),
                ],
            ],
            'userRoles' => Helper::get_user_roles(),
            'currentUser' => $current_user->data,
            'feedbackSubmitted' => get_option('embedpress_feedback_submited'),
            'ratingHelpDisabled' => Helper::get_options_value('turn_off_rating_help', false),
            'milestoneDisabled' => Helper::get_options_value('turn_off_milestone', false),

            // Legacy support
            'wistia_labels'  => json_encode($wistia_labels),
            'wisita_options' => $wistia_options,
            'embedpress_powered_by' => apply_filters('embedpress_document_block_powered_by', $powered_by_default),
            'embedpress_pro' => defined('EMBEDPRESS_PRO_PLUGIN_FILE'),
            'twitch_host' => !empty($pars_url['host']) ? $pars_url['host'] : '',
            'site_url' => site_url(),
            'rest_url' => get_rest_url(),
            'embedpress_rest_url' => get_rest_url(null, 'embedpress/v1/oembed/embedpress'),
            'active_blocks' => $active_blocks,
            'document_cta' => $documents_cta_options,
            'pdf_renderer' => Helper::get_pdf_renderer(),
            'flipbook_renderer' => Helper::get_flipbook_renderer(),
            'is_pro_plugin_active' => \EmbedPress\Includes\Classes\Helper::is_pro_active(),
            'ajaxurl' => admin_url('admin-ajax.php'),
            'source_nonce' => wp_create_nonce('source_nonce_embedpress'),
            'can_upload_media' => current_user_can('upload_files'),
            'permalink_structure' => get_option('permalink_structure'),
            'EMBEDPRESS_URL_ASSETS' => EMBEDPRESS_URL_ASSETS,
            'iframe_width' => Helper::get_options_value('enableEmbedResizeWidth'),
            'iframe_height' => Helper::get_options_value('enableEmbedResizeHeight'),
            'pdf_custom_color' => Helper::get_options_value('custom_color'),
            'pdf_custom_color' => Helper::get_options_value('custom_color'),
            'youtube_brand_logo_url' => Helper::get_branding_value('logo_url', 'youtube'),
            'vimeo_brand_logo_url' => Helper::get_branding_value('logo_url', 'vimeo'),
            'wistia_brand_logo_url' => Helper::get_branding_value('logo_url', 'wistia'),
            'twitch_brand_logo_url' => Helper::get_branding_value('logo_url', 'twitch'),
            'dailymotion_brand_logo_url' => Helper::get_branding_value('logo_url', 'dailymotion'),
            'user_roles' => Helper::get_user_roles(),
            'current_user' => $current_user->data,
            'is_embedpress_feedback_submited' => get_option('embedpress_feedback_submited'),
            'turn_off_rating_help' => Helper::get_options_value('turn_off_rating_help'),
            'turn_off_milestone' => Helper::get_options_value('turn_off_milestone'),
        ]);
    }

    /**
     * Setup frontend script localization (embedpressFrontendData variable)
     */
    private static function setup_frontend_script_localization()
    {
        // The embedpressFrontendData variable should be attached to multiple frontend scripts
        $script_handles = ['embedpress-front', 'embedpress-yt-queue'];

        $localization_data = [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'isProPluginActive' => \EmbedPress\Includes\Classes\Helper::is_pro_active(),
            'nonce' => wp_create_nonce('ep_nonce'),
            'rest_url' => esc_url_raw(rest_url()),
            'rest_nonce' => wp_create_nonce('wp_rest'),
            'default_avatar' => EMBEDPRESS_URL_ASSETS . 'images/default-avatar.svg',
        ];

        foreach ($script_handles as $script_handle) {
            if (wp_script_is($script_handle, 'enqueued') || wp_script_is($script_handle, 'registered')) {
                wp_localize_script($script_handle, 'embedpressFrontendData', $localization_data);
            }
        }

        self::setup_player_localization();
    }

    /** @var bool Plyr global defaults inline script already attached. */
    private static $player_defaults_added = false;

    /**
     * Setup custom player localization (embedpressPlayerData variable).
     *
     * WordPress.org Guideline 8 forbids loading third-party code/assets from
     * public CDNs, so every player asset ships with the plugin and its URL is
     * handed to JS from here instead of hardcoded:
     * - hlsUrl / dashUrl: hls.js / dash.js, lazy-loaded by initplyr.js only
     *   when an HLS/DASH manifest is played (Adaptive Streaming).
     * - plyr.iconUrl / plyr.blankVideo: Plyr's SVG sprite and blank video,
     *   which Plyr otherwise fetches from cdn.plyr.io. Also set as Plyr's
     *   global defaults so any other `new Plyr()` (editor helpers, Pro)
     *   picks them up too.
     */
    private static function setup_player_localization()
    {
        $version = defined('EMBEDPRESS_VERSION') ? EMBEDPRESS_VERSION : false;
        $asset = function ($path) use ($version) {
            return esc_url_raw(add_query_arg('ver', $version, EMBEDPRESS_URL_ASSETS . $path));
        };

        $plyr_assets = [
            'iconUrl'    => $asset('js/vendor/plyr/plyr.svg'),
            'blankVideo' => $asset('js/vendor/plyr/blank.mp4'),
        ];

        if (!self::$player_defaults_added && (wp_script_is('embedpress-plyr', 'enqueued') || wp_script_is('embedpress-plyr', 'registered'))) {
            self::$player_defaults_added = true;
            wp_add_inline_script(
                'embedpress-plyr',
                'if(window.Plyr&&window.Plyr.defaults){Object.assign(window.Plyr.defaults,' . wp_json_encode($plyr_assets) . ');}'
            );
        }

        $script_handle = 'embedpress-init-plyr';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        wp_localize_script($script_handle, 'embedpressPlayerData', [
            'hlsUrl'  => $asset('js/vendor/hls/hls.min.js'),
            'dashUrl' => $asset('js/vendor/dashjs/dash.all.min.js'),
            'plyr'    => $plyr_assets,
        ]);
    }

    /**
     * Setup settings page localization (attached to admin script)
     */
    private static function setup_settings_localization()
    {
        $script_handle = 'embedpress-admin';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        wp_localize_script($script_handle, 'embedpressSettingsData', [
            'nonce' => wp_create_nonce('embedpress_elements_action'),
            'ajaxNonce' => wp_create_nonce('embedpress_ajax_nonce'),
        ]);
    }

    /**
     * Setup onboarding wizard localization
     *
     * @param string $hook Current admin page hook
     */
    private static function setup_onboarding_localization($hook)
    {
        if (strpos($hook, 'embedpress-onboarding') === false) {
            return;
        }

        $script_handle = 'embedpress-onboarding';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        $settings   = (array) get_option(EMBEDPRESS_PLG_NAME, []);
        $elements   = (array) get_option(EMBEDPRESS_PLG_NAME . ':elements', []);
        $pro_active = apply_filters('embedpress/is_allow_rander', false);

        wp_localize_script($script_handle, 'embedpressOnboardingData', [
            'ajaxUrl'      => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce('embedpress_onboarding_nonce'),
            'settingsUrl'  => admin_url('admin.php?page=embedpress&page_type=settings'),
            'dashboardUrl' => admin_url('admin.php?page=embedpress'),
            'proActive'    => $pro_active,
            'upgradeUrl'   => 'https://wpdeveloper.com/in/upgrade-embedpress',
            'settings'     => $settings,
            'elements'     => $elements,
            'assetsUrl'    => EMBEDPRESS_URL_ASSETS,
        ]);
    }

    /**
     * Setup new blocks localization (for new block system)
     */
    private static function setup_new_blocks_localization()
    {
        // Try multiple possible handles for new blocks
        $possible_handles = [
            'embedpress-blocks-editor', // Current handle from AssetManager
            'embedpress-blocks', // Old handle
            'embedpress_blocks-cgb-block-js', // Legacy handle
            'embedpress-blocks-js', // Alternative handle
        ];

        $script_handle = null;
        foreach ($possible_handles as $handle) {
            if (wp_script_is($handle, 'enqueued') || wp_script_is($handle, 'registered')) {
                $script_handle = $handle;
                break;
            }
        }

        if (!$script_handle) {
            return;
        }

        // Ensure required constants are defined
        if (!defined('EMBEDPRESS_PLG_NAME')) {
            return;
        }

        $elements = (array) get_option(EMBEDPRESS_PLG_NAME . ":elements", []);
        $active_blocks = isset($elements['gutenberg']) ? (array) $elements['gutenberg'] : [];

        wp_localize_script($script_handle, 'embedpressNewBlocksData', [
            'pluginDirPath' => defined('EMBEDPRESS_PATH_BASE') ? EMBEDPRESS_PATH_BASE : '',
            'pluginDirUrl' => defined('EMBEDPRESS_URL_STATIC') ? EMBEDPRESS_URL_STATIC . '../' : '',
            'activeBlocks' => $active_blocks,
            'canUploadMedia' => current_user_can('upload_files'),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('embedpress_nonce'),
            'restUrl' => rest_url('embedpress/v1/'),
            'siteUrl' => site_url(),
        ]);
    }





    /**
     * Setup analytics tracker localization
     */
    private static function setup_analytics_localization()
    {
        $script_handle = 'embedpress-analytics-tracker';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        // Get analytics manager instance to check for embedded content
        $has_embedded_content = false;
        if (class_exists('EmbedPress\Includes\Classes\Analytics\Analytics_Manager')) {
            $analytics_manager = \EmbedPress\Includes\Classes\Analytics\Analytics_Manager::get_instance();
            $has_embedded_content = $analytics_manager->has_embedded_content();
        }

        // Get tracking enabled setting
        $tracking_enabled = get_option('embedpress_analytics_tracking_enabled', true);

        // Get original referrer if available
        $original_referrer = '';
        if (defined('EMBEDPRESS_ORIGINAL_REFERRER') && !empty(EMBEDPRESS_ORIGINAL_REFERRER)) {
            $original_referrer = EMBEDPRESS_ORIGINAL_REFERRER;
        }

        // Get session ID safely — only when tracking is enabled, otherwise we'd
        // set ep_session_id even though no events will ever be recorded.
        $session_id = $tracking_enabled ? self::get_analytics_session_id() : '';

        wp_localize_script($script_handle, 'embedpress_analytics', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('embedpress/v1/analytics/'),
            'nonce' => wp_create_nonce('wp_rest'),
            'session_id' => $session_id,
            'page_url' => get_permalink(),
            'post_id' => get_the_ID(),
            'tracking_enabled' => (bool) $tracking_enabled,
            'original_referrer' => $original_referrer,
            'has_embedded_content' => $has_embedded_content
        ]);
    }

    // Private Google Calendar (`epgc` handle) localization moved to EmbedPress
    // Pro together with the rest of the private-calendar implementation.

    /**
     * Load plugin text domain for translations
     */
    public static function load_text_domain()
    {
        $locale = determine_locale();
        $locale = apply_filters('plugin_locale', $locale, 'embedpress');

        // Load from WordPress languages directory first
        if (file_exists(WP_LANG_DIR . "/embedpress-" . $locale . '.mo')) {
            unload_textdomain('embedpress');
            load_textdomain('embedpress', WP_LANG_DIR . "/embedpress-" . $locale . '.mo');
        }

        // Load from plugin languages directory
        load_plugin_textdomain('embedpress', false, plugin_basename(dirname(EMBEDPRESS_FILE)) . '/languages');
    }

    /**
     * Get Wistia labels for localization
     *
     * @return array
     */
    private static function get_wistia_labels()
    {
        return [
            'watch_from_beginning'       => __('Watch from the beginning', 'embedpress'),
            'skip_to_where_you_left_off' => __('Skip to where you left off', 'embedpress'),
            'you_have_watched_it_before' => __('It looks like you\'ve watched<br />part of this video before!', 'embedpress'),
        ];
    }

    /**
     * Get Wistia options safely
     * 
     * @return mixed|null
     */
    private static function get_wistia_options()
    {
        if (!function_exists('embedpress_wisita_pro_get_options')) {
            return null;
        }

        try {
            // return embedpress_wisita_pro_get_options();
        } catch (\Exception $e) {
            // Silently fail if function throws an error
            return null;
        }
    }

    /**
     * Get branding value safely
     * 
     * @param string $type
     * @param string $provider
     * @return string
     */
    private static function get_branding_value($type, $provider)
    {
        if (!function_exists('get_branding_value')) {
            return '';
        }

        try {
            return self::get_branding_value($type, $provider);
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Get analytics session ID safely
     *
     * @return string
     */
    private static function get_analytics_session_id()
    {
        // Read-only. The analytics tracker (assets/js/analytics-tracker.js)
        // owns this cookie and mints it client-side via getOrCreateSessionId().
        //
        // Setting it here server-side put a Set-Cookie header on every anonymous
        // HTML response, which Cloudflare and every other CDN treat as a signal
        // that the response is personalised — they return cf-cache-status: BYPASS
        // and the site loses its entire edge cache. See #286.
        //
        // Reading a cookie is cache-safe; only setting one is not. So we surface
        // the id when the browser already has one and return '' otherwise, rather
        // than minting a value that nothing consumes.
        if (isset($_COOKIE['ep_session_id'])) {
            $cookie = $_COOKIE['ep_session_id'];
            // Allow only safe characters and a minimum length
            if (is_string($cookie) && preg_match('/^[A-Za-z0-9._:-]{8,}$/', $cookie)) {
                return sanitize_text_field($cookie);
            }
        }

        return '';
    }

    /**
     * Get URL schemes for preview script
     *
     * @return array
     */
    private static function get_url_schemes()
    {
        return [
            // Apple podcasts
            'podcasts.apple.com/*',
            // YouTube
            'youtube.com/watch\\?*',
            'youtube.com/playlist\\?*',
            'youtube.com/channel/*',
            'youtube.com/c/*',
            'youtube.com/user/*',
            'youtube.com/(\w+)[^?\/]*$',
            // Vimeo
            'vimeo.com/*',
            'vimeo.com/groups/*/videos/*',
            // Twitter
            'twitter.com/*/status/*',
            'twitter.com/i/moments/*',
            'twitter.com/*/timelines/*',
            // Facebook
            'facebook.com/*',
            'fb.watch/*',
            // Instagram
            'instagram.com/p/*',
            'instagr.am/p/*',
            // SoundCloud
            'soundcloud.com/*',
            // Twitch
            '*.twitch.tv/*',
            'twitch.tv/*',
            // Wistia
            '*.wistia.com/medias/*',
            'fast.wistia.com/embed/medias/*.jsonp',
            // Google services
            'google.com/*',
            'google.com.*/*',
            'google.co.*/*',
            'maps.google.com/*',
            'docs.google.com/presentation/*',
            'docs.google.com/document/*',
            'docs.google.com/spreadsheets/*',
            'docs.google.com/forms/*',
            'docs.google.com/drawings/*',
        ];
    }

    /**
     * Setup PDF gallery frontend localization
     */
    private static function setup_pdf_gallery_localization()
    {
        $script_handle = 'embedpress-pdf-gallery';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        $plugin_url = defined('EMBEDPRESS_URL_ASSETS') ? str_replace('assets/', '', EMBEDPRESS_URL_ASSETS) : '';

        wp_localize_script($script_handle, 'embedpressObj', [
            'pdfRenderer' => Helper::get_pdf_renderer(),
            'flipbookRenderer' => Helper::get_flipbook_renderer(),
            'pluginUrl' => $plugin_url,
        ]);
    }

    /**
     * Setup PDF lightbox frontend localization
     */
    private static function setup_pdf_lightbox_localization()
    {
        $script_handle = 'embedpress-pdf-lightbox';

        if (!wp_script_is($script_handle, 'enqueued') && !wp_script_is($script_handle, 'registered')) {
            return;
        }

        // Only localize if not already done by gallery
        if (wp_script_is('embedpress-pdf-gallery', 'enqueued')) {
            return;
        }

        $plugin_url = defined('EMBEDPRESS_URL_ASSETS') ? str_replace('assets/', '', EMBEDPRESS_URL_ASSETS) : '';

        wp_localize_script($script_handle, 'embedpressObj', [
            'pdfRenderer' => Helper::get_pdf_renderer(),
            'flipbookRenderer' => Helper::get_flipbook_renderer(),
            'pluginUrl' => $plugin_url,
        ]);
    }

    /**
     * Initialize localization manager hooks
     */
    /**
     * Get Twitch settings for Gutenberg localization
     */
    private static function get_twitch_settings()
    {
        $twitch_settings = get_option(EMBEDPRESS_PLG_NAME . ':twitch', []);

        return [
            'autoplay'   => isset($twitch_settings['embedpress_pro_twitch_autoplay']) ? $twitch_settings['embedpress_pro_twitch_autoplay'] : 'no',
            'mute'       => isset($twitch_settings['embedpress_pro_twitch_mute']) ? $twitch_settings['embedpress_pro_twitch_mute'] : 'yes',
            'theme'      => isset($twitch_settings['embedpress_pro_twitch_theme']) ? $twitch_settings['embedpress_pro_twitch_theme'] : 'dark',
            'fullscreen' => isset($twitch_settings['embedpress_pro_fs']) ? $twitch_settings['embedpress_pro_fs'] : 'yes',
            'chat'       => isset($twitch_settings['embedpress_pro_twitch_chat']) ? $twitch_settings['embedpress_pro_twitch_chat'] : 'no',
            'startTime'  => isset($twitch_settings['start_time']) ? intval($twitch_settings['start_time']) : 0,
        ];
    }

    public static function init()
    {
        // Load directly: init() is called from an `init` priority-5 callback in
        // Core/init.php, so `plugins_loaded` has already fired and registering a
        // hook on it here is a no-op. Since WP 4.6 `init` is the recommended
        // hook for load_plugin_textdomain anyway, and WPML's `gettext` filter
        // is registered well before this point.
        self::load_text_domain();
    }
}
