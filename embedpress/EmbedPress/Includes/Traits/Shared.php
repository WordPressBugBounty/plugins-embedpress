<?php

namespace EmbedPress\Includes\Traits;


if (!defined('ABSPATH')) {
    exit;
} // Exit if accessed directly
use \EmbedPress\Includes\Classes\EmbedPress_Plugin_Usage_Tracker;
use \EmbedPress\Includes\Classes\EmbedPress_Notice;

use PriyoMukul\WPNotice\Notices;

use PriyoMukul\WPNotice\Utils\CacheBank;
use PriyoMukul\WPNotice\Utils\NoticeRemover;

trait Shared
{

    private $insights = null;

    /**
     * @var CacheBank
     */
    private static $cache_bank;

    /**
     * Schedule revision for the review / opt-in notices (wp-notice `refresh`).
     * Bump ONLY to deliberately reset their schedule; never tie it to the
     * plugin version (that re-showed them on every release).
     *
     * @var string
     */
    private static $notice_schedule_revision = 'no-recurrence-1';


    /**
     * Optional usage tracker
     *
     * @since v1.0.0
     */
    public function start_plugin_tracking()
    {
        $this->insights = $tracker = EmbedPress_Plugin_Usage_Tracker::get_instance(EMBEDPRESS_FILE, [
            'opt_in'       => true,
            'goodbye_form' => true,
            'item_id'      => '98ba0ac16a4f7b3b940d'
        ]);
        $tracker->set_notice_options(array(
            'notice' => 'Want to help make <strong>EmbedPress</strong> even more awesome? You can get a <strong>10% discount coupon</strong> for Premium extensions if you allow us to track the usage.',
            'extra_notice' => 'We collect non-sensitive diagnostic data and plugin usage information.
            Your site URL, WordPress & PHP version, plugins & themes and email address to send you the
            discount coupon. This data lets us make sure this plugin always stays compatible with the most
            popular plugins and themes. No spam, I promise.',
        ));

        $tracker->init();
    }

    public function admin_notice()
    {

        self::$cache_bank = CacheBank::get_instance();

        $this->clear_stuck_notice_flag();

        try {
            $this->notices();
        } catch (\Exception $e) {
            unset($e);
        }

        // Remove OLD notice from 1.0.0 (if other WPDeveloper plugin has notice)
        NoticeRemover::get_instance('1.0.0');
    }

    /**
     * Delete the site-wide "a notice was just dismissed" flag when it is stuck.
     *
     * Older wp-notice copies pass time() + 10 hours as the transient's lifetime,
     * so after any dismissal the flag stays for decades and hides every later
     * notice for all users. The bundled copy is fixed, but the flag is shared:
     * another plugin with an old copy can save it again, so check on each load.
     * A normal flag (10 hours or less left) and per-user dismissals are kept.
     *
     * @return void
     */
    private function clear_stuck_notice_flag()
    {
        $flag = 'wpnotice_priority_time_expired';

        // Once per site, whatever its lifetime: with a persistent object cache
        // the lifetime can't be read, so the check below can't see a stuck flag.
        if (!get_option('embedpress_notice_flag_cleared')) {
            delete_transient($flag);
            update_option('embedpress_notice_flag_cleared', 1);
            return;
        }

        // wp-notice reads the same transient later in this request.
        if (wp_using_ext_object_cache() || !get_transient($flag)) {
            return;
        }

        $lifetime = defined('WPNOTICE_EXPIRED_TIME') ? (int) WPNOTICE_EXPIRED_TIME : 10 * HOUR_IN_SECONDS;
        if ((int) get_option('_transient_timeout_' . $flag) > time() + $lifetime) {
            delete_transient($flag);
        }
    }

    public function notices()
    {
        $_assets_url = plugins_url('assets/', EMBEDPRESS_PLUGIN_BASENAME);

        $notices = new Notices([
            // 'dev_mode'       => true,
            'id'             => 'embedpress',
            'storage_key'    => 'notices',
            'lifetime'       => 3,
            'stylesheet_url' => $_assets_url . 'css/admin-notices.css',
            'styles'         => $_assets_url . 'css/admin-notices.css',
            'priority'       => 6
        ]);

        /**
         * This is review message and thumbnail.
         */
        $_review_notice = [
            'thumbnail' => $_assets_url . 'images/icon-128x128.png',
            'html' => '<p>' . __('We hope you\'re enjoying EmbedPress! Could you please do us a BIG favor and give it a 5-star rating on WordPress to help us spread the word and boost our motivation?', 'embedpress') . '</p>',
            'links' => [
                'later' => array(
                    'link'       => 'https://wordpress.org/support/plugin/embedpress/reviews/',
                    'target'     => '_blank',
                    'label'      => __('Ok, you deserve it!', 'embedpress'),
                    'icon_class' => 'dashicons dashicons-external',
                ),
                'allready' => array(
                    'label' => __('I already did', 'embedpress'),
                    'icon_class' => 'dashicons dashicons-smiley',
                    'attributes' => [
                        'data-dismiss' => true
                    ],
                ),
                'maybe_later' => array(
                    'label' => __('Maybe Later', 'embedpress'),
                    'icon_class' => 'dashicons dashicons-calendar-alt',
                    'attributes' => [
                        'data-later' => true
                    ],
                ),
                'support' => array(
                    'link' => 'https://wpdeveloper.com/support',
                    'label' => __('I need help', 'embedpress'),
                    'icon_class' => 'dashicons dashicons-sos',
                ),
                'never_show_again' => array(
                    'label' => __('Never show again', 'embedpress'),
                    'icon_class' => 'dashicons dashicons-dismiss',
                    'attributes' => [
                        'data-dismiss' => true
                    ],
                ),
            ],
        ];

        // Holiday 2026 (Figma: Holiday-Campaign-2026, node 1128-8026).
        $holiday_2026_message = '<div class="holiday_2026_notice"><p class="notice-message">Get custom branding, ads, content protection, analytics and more with 250+ embed sources &ndash; <strong>now up to 30% OFF!</strong></p>
        <div class="notice-links">
            <a class="button button-primary" href="https://embedpress.com/holiday2026/admin-notice" target="_blank">Upgrade To Pro Now</a>
            <a class="embedpress-notice-dismiss-button dismiss-btn" data-dismiss="true" href="#" target="_blank">I Want To Pay Full Price</a>
        </div>
        </div>';

        // The main Dashboard screen. $pagenow also matches when WordPress
        // lives in a subdirectory, on a multisite subsite, or when the URL
        // carries a query string, which a REQUEST_URI comparison missed.
        global $pagenow;
        $is_wp_dashboard = is_admin() && !wp_doing_ajax() && $pagenow === 'index.php';

        $notices->add(
            '_holiday_2026_notice',
            [
                'thumbnail' => $_assets_url . 'images/full-logo.svg',
                'html'      => $holiday_2026_message,
            ],
            [
                'start'       => strtotime('20th December 2026'),
                'recurrence'  => false,
                'dismissible' => true,
                'expire'      => strtotime('11:59:59pm 14th January 2027'),
                'display_if'  => !is_plugin_active('embedpress-pro/embedpress-pro.php') && $is_wp_dashboard,
            ]
        );

        // The notice library shows one notice per page: the queued notice with
        // the earliest start date that is not dismissed or expired. It does not
        // check display_if first. The review and opt-in notices usually started
        // long before the sale, so on most installs they took that slot and the
        // sale notice never appeared. While the sale notice can show on this
        // page, leave those two out for this request only. Their schedule and
        // dismissal state are not changed, and they come back on other pages
        // and after the sale.
        $holiday_2026 = $notices->notices['_holiday_2026_notice'];
        $show_holiday_2026 = $holiday_2026->options('display_if')
            && $notices->time() > $holiday_2026->options('start')
            && !$holiday_2026->is_expired()
            && !$holiday_2026->dismiss->is_dismissed();

        if (!$show_holiday_2026) {
            $notices->add(
                'review',
                $_review_notice,
                [
                    'start'       => $notices->strtotime('+15 day'),
                    // No automatic recurrence: "Never show again" / "I already did" /
                    // the close button dismiss permanently (per-user meta), and
                    // "Maybe Later" snoozes once (the library re-shows it for a short
                    // window, then it stays expired).
                    'recurrence'  => false,
                    'dismissible' => true,
                    // Static marker, NOT EMBEDPRESS_VERSION: a version-tied refresh
                    // re-armed this notice on every release. Changing this value
                    // resets the schedule once (migrating stored queues off the old
                    // 30-day recurrence); it never resets a permanent dismissal.
                    'refresh'     => self::$notice_schedule_revision,
                    'display_if'  => !$this->is_embedpress_admin_page(),
                ]
            );

            $notices->add(
                'optin',
                [$this->insights, 'notice'],
                [
                    'start'       => $notices->strtotime('+10 day'),
                    'recurrence'  => false,
                    'dismissible' => true,
                    'refresh'     => self::$notice_schedule_revision,
                    'do_action'   => 'wpdeveloper_notice_clicked_for_embedpress',
                    'display_if'  => !is_array($notices->is_installed('embedpress-pro/embedpress-pro.php')) && !$this->is_embedpress_admin_page()
                ]
            );
        }

        $notices->init();

        self::$cache_bank->create_account($notices);
        self::$cache_bank->calculate_deposits($notices);
    }

    public function is_pro_active()
    {
        return is_plugin_active('embedpress-pro/embedpress-pro.php');
    }

    /**
     * Show Admin notice when one of embedpress old plugin active
     *
     * @since  2.4.0
     */
    public function embedpress_admin_notice()
    {
        $compatibility_message = '<p style="margin-top: 0; margin-bottom: 0px;"><strong style="color:#FF7369;">Action Needed:</strong> Please update <strong>EmbedPress Pro</strong> to the latest version (<strong>v3.6.5</strong>) for enhanced features and compatibility.</p>';


        if (is_plugin_active('embedpress-pro/embedpress-pro.php') && version_compare(EMBEDPRESS_PRO_PLUGIN_VERSION, '3.6.5', '<')) {
            echo '<div class="notice notice-warning">' . $compatibility_message . '</div>';
        }
    }


    /**
     * Whether the current request is one of EmbedPress's own admin screens
     * (?page=embedpress or ?page=embedpress-*). Usable before the current
     * screen is set (e.g. on `init`, where notices are registered).
     *
     * @return bool
     */
    public function is_embedpress_admin_page()
    {
        if (!is_admin() || empty($_GET['page'])) {
            return false;
        }

        $page = sanitize_key(wp_unslash($_GET['page']));

        return $page === 'embedpress' || strpos($page, 'embedpress-') === 0;
    }

    /**
     * Admin notices on EmbedPress screens.
     *
     * Notices that other plugins and themes add are removed on EmbedPress's
     * own screens so they don't sit on top of the EmbedPress app. WordPress
     * core notices (updates, errors, "settings saved") and EmbedPress / Pro
     * notices are kept. EmbedPress's own promotional notices (review / opt-in)
     * stay off these screens through their `display_if` gate in notices().
     * We also fire the `ep_admin_notices` hook used for EmbedPress-specific
     * notices.
     */
    public function remove_admin_notice()
    {
        if ($this->is_embedpress_admin_page()) {
            $this->remove_third_party_notices();
        }

        $current_screen = get_current_screen();
        if ($current_screen && ($current_screen->id == 'toplevel_page_embedpress' || $current_screen->id == 'embedpress_page_embedpress-analytics')) {
            add_action('admin_notices', function () {
                do_action('ep_admin_notices');
            });
        }
    }

    /**
     * Unhook admin notice callbacks that come from other plugins or themes.
     *
     * Each callback is traced to the file it is defined in. Callbacks from
     * wp-content/plugins, mu-plugins or themes are removed, except the ones
     * from EmbedPress and EmbedPress Pro. Core callbacks are left alone.
     */
    private function remove_third_party_notices()
    {
        global $wp_filter;

        $own_dirs = array_map(
            function ($slug) {
                return trailingslashit(wp_normalize_path(WP_PLUGIN_DIR . '/' . $slug));
            },
            ['embedpress', 'embedpress-pro']
        );

        $third_party_dirs = [
            trailingslashit(wp_normalize_path(WP_PLUGIN_DIR)),
            trailingslashit(wp_normalize_path(WPMU_PLUGIN_DIR)),
            trailingslashit(wp_normalize_path(get_theme_root())),
        ];

        $hooks = ['admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices'];

        foreach ($hooks as $hook) {
            if (empty($wp_filter[$hook]) || !($wp_filter[$hook] instanceof \WP_Hook)) {
                continue;
            }

            foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
                foreach ($callbacks as $callback) {
                    $file = $this->get_callback_file($callback['function']);
                    if (!$file) {
                        continue;
                    }

                    foreach ($own_dirs as $dir) {
                        if (strpos($file, $dir) === 0) {
                            continue 2;
                        }
                    }

                    foreach ($third_party_dirs as $dir) {
                        if (strpos($file, $dir) === 0) {
                            remove_action($hook, $callback['function'], $priority);
                            break;
                        }
                    }
                }
            }
        }
    }

    /**
     * The file a hook callback is defined in, or '' when it can't be found.
     *
     * @param callable|mixed $callback
     * @return string
     */
    private function get_callback_file($callback)
    {
        try {
            if (is_string($callback) && strpos($callback, '::') !== false) {
                $callback = explode('::', $callback, 2);
            }

            if (is_array($callback) && count($callback) === 2) {
                $reflection = new \ReflectionMethod($callback[0], $callback[1]);
            } elseif (is_object($callback) && !($callback instanceof \Closure)) {
                $reflection = new \ReflectionMethod($callback, '__invoke');
            } elseif (is_string($callback) || $callback instanceof \Closure) {
                $reflection = new \ReflectionFunction($callback);
            } else {
                return '';
            }
        } catch (\ReflectionException $e) {
            return '';
        }

        $file = $reflection->getFileName();

        return $file ? wp_normalize_path($file) : '';
    }
}
