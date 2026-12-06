<?php

namespace EmbedPress\Includes\Classes;

(defined('ABSPATH')) or die("No direct script access allowed.");

/**
 * Embed schedule: show an embed only between a start and an end date.
 *
 * One class covers the three ways EmbedPress renders an embed, through the
 * WordPress-level output filters, so no renderer has to know about it:
 *   - shortcodes          → `do_shortcode_tag`
 *   - Gutenberg blocks    → `render_block`
 *   - Elementor widgets   → `elementor/widget/render_content`
 *
 * Page caches are the normal case on EmbedPress sites, so the server only
 * makes the first guess. The wrapper carries the start and end as Unix
 * timestamps, and `assets/js/embed-schedule.js` decides again in the browser
 * with the visitor's clock:
 *   - before the start: the embed sits in a <template> (inert, nothing loads)
 *     and the "before" message shows. At the start the script moves it out.
 *   - inside the window: the embed renders as usual. At the end the script
 *     removes it and shows the "after" message.
 *   - after the end: the server leaves the embed out of the page entirely.
 *
 * This is display scheduling, not access control: before the start the embed
 * markup is in the page source. Content protection is the access control.
 *
 * Extension points (Pro adds the countdown, the replacement embed and
 * repeating windows through these):
 *   - `embedpress/schedule/settings`     (array)  normalized settings.
 *   - `embedpress/schedule/phase`        (string) 'before' | 'active' | 'after'.
 *   - `embedpress/schedule/message_html` (string) markup shown outside the window.
 *
 * @see https://github.com/WPDevelopers/embedpress/issues/381
 */
class Embed_Schedule
{
    const PHASE_BEFORE = 'before';
    const PHASE_ACTIVE = 'active';
    const PHASE_AFTER  = 'after';

    /** Shortcodes that print an embed. */
    const SHORTCODES = [
        'embed',
        'embedpress',
        'embed_oembed_html',
        'embedpress_pdf',
        'embedpress_doc',
        'embedpress_pdf_gallery',
        'embedpress_google_reviews',
    ];

    /**
     * Elementor widgets with the EP Schedule section: get_name() => the infix
     * Extend_Elementor_Controls puts in their setting keys.
     */
    const ELEMENTOR_WIDGETS = [
        'embedpres_elementor' => '_',
        'embedpress_pdf'      => '_pdf_',
        'embedpres_document'  => '_doc_',
    ];

    /** Assets are enqueued once, the first time a scheduled embed prints. */
    private static $assets_enqueued = false;

    public static function register()
    {
        add_filter('do_shortcode_tag', [__CLASS__, 'filter_shortcode'], 20, 3);
        add_filter('render_block', [__CLASS__, 'filter_block'], 20, 2);
        add_filter('elementor/widget/render_content', [__CLASS__, 'filter_elementor'], 20, 2);
    }

    /**
     * Shortcodes. `shortcode_parse_atts()` lowercases keys, so the attributes
     * are `schedule`, `schedule_start`, `schedule_end`,
     * `schedule_before_message` and `schedule_after_message`.
     */
    public static function filter_shortcode($output, $tag, $attr)
    {
        if (!in_array($tag, self::SHORTCODES, true) || !is_array($attr) || !is_string($output)) {
            return $output;
        }

        $settings = self::normalize([
            'enabled'        => $attr['schedule'] ?? '',
            'start'          => $attr['schedule_start'] ?? '',
            'end'            => $attr['schedule_end'] ?? '',
            'before_message' => $attr['schedule_before_message'] ?? '',
            'after_message'  => $attr['schedule_after_message'] ?? '',
            'countdown'      => $attr['schedule_countdown'] ?? '',
            'after_url'      => $attr['schedule_after_url'] ?? '',
        ], $attr, 'shortcode');

        return self::apply($output, $settings, 'shortcode');
    }

    /**
     * Gutenberg. `$block['attrs']` holds only the attributes that differ from
     * their defaults, which is fine: every schedule attribute is off or empty
     * by default.
     */
    public static function filter_block($block_content, $block)
    {
        if (empty($block['blockName']) || strpos($block['blockName'], 'embedpress/') !== 0 || !is_string($block_content)) {
            return $block_content;
        }

        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];

        $settings = self::normalize([
            'enabled'        => $attrs['scheduleEmbed'] ?? false,
            'start'          => $attrs['scheduleStart'] ?? '',
            'end'            => $attrs['scheduleEnd'] ?? '',
            'before_message' => $attrs['scheduleBeforeMessage'] ?? '',
            'after_message'  => $attrs['scheduleAfterMessage'] ?? '',
            'countdown'      => $attrs['scheduleCountdown'] ?? false,
            'after_url'      => $attrs['scheduleAfterUrl'] ?? '',
        ], $attrs, 'gutenberg');

        return self::apply($block_content, $settings, 'gutenberg');
    }

    /**
     * Elementor. Setting keys are `embedpress{infix}schedule*`, see
     * Extend_Elementor_Controls::add_schedule_controls().
     *
     * @param string                 $content
     * @param \Elementor\Widget_Base $widget
     */
    public static function filter_elementor($content, $widget)
    {
        if (!is_object($widget) || !method_exists($widget, 'get_name') || !isset(self::ELEMENTOR_WIDGETS[$widget->get_name()])) {
            return $content;
        }

        if (self::is_elementor_editor()) {
            return $content;
        }

        $s = $widget->get_settings_for_display();
        $s = is_array($s) ? $s : [];

        $key = 'embedpress' . self::ELEMENTOR_WIDGETS[$widget->get_name()] . 'schedule';

        $settings = self::normalize([
            'enabled'        => $s[$key] ?? '',
            'start'          => $s[$key . '_start'] ?? '',
            'end'            => $s[$key . '_end'] ?? '',
            'before_message' => $s[$key . '_before_message'] ?? '',
            'after_message'  => $s[$key . '_after_message'] ?? '',
            'countdown'      => $s[$key . '_countdown'] ?? '',
            'after_url'      => $s[$key . '_after_url'] ?? '',
        ], $s, 'elementor');

        return self::apply($content, $settings, 'elementor');
    }

    /**
     * Turn the raw per-surface values into one settings shape.
     *
     * Dates are read in the site timezone, the same way the editor shows them
     * (Gutenberg's DateTimePicker and Elementor's DATE_TIME control both save
     * a local time without an offset). A value that already carries an offset
     * keeps it.
     *
     * @param array  $raw     enabled, start, end, before_message, after_message.
     * @param array  $source  The surface's full attributes/settings, for the filter.
     * @param string $context 'shortcode' | 'gutenberg' | 'elementor'.
     * @return array|null Null when the embed is not scheduled.
     */
    public static function normalize(array $raw, array $source, $context)
    {
        $enabled = self::to_bool($raw['enabled']);

        $settings = [
            'enabled'        => $enabled,
            'start'          => self::parse_time($raw['start']),
            'end'            => self::parse_time($raw['end']),
            'before_message' => (string) $raw['before_message'],
            'after_message'  => (string) $raw['after_message'],
            // Read here so every surface hands Pro the same shape. Free does
            // not render them; Schedule_Pro does.
            'countdown'      => self::to_bool($raw['countdown'] ?? ''),
            'after_url'      => esc_url_raw(trim((string) ($raw['after_url'] ?? ''))),
        ];

        // An end at or before the start can never be inside the window. Drop
        // the end rather than hide the embed forever on a typo.
        if ($settings['start'] !== null && $settings['end'] !== null && $settings['end'] <= $settings['start']) {
            $settings['end'] = null;
        }

        /**
         * Filter `embedpress/schedule/settings`.
         *
         * @param array  $settings enabled, start (int|null), end (int|null),
         *                         before_message, after_message, countdown,
         *                         after_url.
         * @param array  $source   The surface's raw attributes/settings.
         * @param string $context  'shortcode' | 'gutenberg' | 'elementor'.
         */
        $settings = apply_filters('embedpress/schedule/settings', $settings, $source, $context);

        if (empty($settings['enabled']) || ($settings['start'] === null && $settings['end'] === null)) {
            return null;
        }

        return $settings;
    }

    private static function to_bool($value)
    {
        return $value === true || in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true', 'on'], true);
    }

    /**
     * @param mixed $value A local date/time string, a Unix timestamp, or empty.
     * @return int|null Unix timestamp, or null when empty or not a date.
     */
    public static function parse_time($value)
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value) && strlen($value) >= 9)) {
            return (int) $value;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        // Block and widget values can arrive entity-encoded; decode before parsing.
        $value = html_entity_decode($value, ENT_QUOTES, 'UTF-8');

        try {
            $date = new \DateTimeImmutable($value, wp_timezone());
        } catch (\Exception $e) {
            return null;
        }

        return $date->getTimestamp();
    }

    /**
     * @param array    $settings Normalized settings.
     * @param int|null $now      Unix timestamp; defaults to time().
     * @param string   $context
     * @return string 'before' | 'active' | 'after'
     */
    public static function phase(array $settings, $now = null, $context = '')
    {
        $now = $now === null ? time() : (int) $now;

        if ($settings['start'] !== null && $now < $settings['start']) {
            $phase = self::PHASE_BEFORE;
        } elseif ($settings['end'] !== null && $now >= $settings['end']) {
            $phase = self::PHASE_AFTER;
        } else {
            $phase = self::PHASE_ACTIVE;
        }

        /**
         * Filter `embedpress/schedule/phase`.
         *
         * @param string $phase    'before' | 'active' | 'after'.
         * @param array  $settings Normalized settings.
         * @param int    $now      Unix timestamp the phase was computed for.
         * @param string $context
         */
        $phase = apply_filters('embedpress/schedule/phase', $phase, $settings, $now, $context);

        return in_array($phase, [self::PHASE_BEFORE, self::PHASE_ACTIVE, self::PHASE_AFTER], true) ? $phase : self::PHASE_ACTIVE;
    }

    /**
     * Wrap the embed markup for its schedule.
     *
     * @param string     $html
     * @param array|null $settings From normalize().
     * @param string     $context
     * @return string
     */
    public static function apply($html, $settings, $context)
    {
        if ($settings === null || $html === '' || self::is_editor_request()) {
            return $html;
        }

        $phase = self::phase($settings, null, $context);

        self::enqueue_assets();

        $embed = '';
        if ($phase === self::PHASE_ACTIVE) {
            $embed = '<div class="ep-embed-schedule__embed">' . $html . '</div>';
        } elseif ($phase === self::PHASE_BEFORE) {
            // Inert until the start: nothing inside a <template> loads or runs.
            $embed = '<template class="ep-embed-schedule__embed">' . $html . '</template>';
        }
        // After the end the embed is left out of the page.

        $messages = '';
        foreach ([self::PHASE_BEFORE, self::PHASE_AFTER] as $message_phase) {
            // A cached "after" page never goes back, so it needs no "before" message.
            if ($phase === self::PHASE_AFTER && $message_phase === self::PHASE_BEFORE) {
                continue;
            }
            $messages .= sprintf(
                '<div class="ep-embed-schedule__message ep-embed-schedule__message--%1$s"%2$s>%3$s</div>',
                esc_attr($message_phase),
                $phase === $message_phase ? '' : ' hidden',
                self::message_html($message_phase, $settings, $context, $phase)
            );
        }

        return sprintf(
            '<div class="ep-embed-schedule" data-ep-schedule-phase="%1$s" data-ep-schedule-context="%6$s"%2$s%3$s>%4$s%5$s</div>',
            esc_attr($phase),
            $settings['start'] !== null ? ' data-ep-schedule-start="' . esc_attr($settings['start']) . '"' : '',
            $settings['end'] !== null ? ' data-ep-schedule-end="' . esc_attr($settings['end']) . '"' : '',
            $embed,
            $messages,
            esc_attr($context)
        );
    }

    /**
     * Markup shown outside the window. Users write the message; it goes
     * through wp_kses_post() so links and basic formatting work.
     *
     * @param string $phase         'before' | 'after': the message to build.
     * @param array  $settings
     * @param string $context
     * @param string $current_phase The phase the page is printed in. A message
     *                              for another phase starts hidden, so heavy
     *                              markup in it (an embed) should be deferred
     *                              in a <template class="ep-embed-schedule__deferred">,
     *                              which embed-schedule.js loads when it shows.
     */
    public static function message_html($phase, array $settings, $context = '', $current_phase = '')
    {
        if ($phase === self::PHASE_BEFORE) {
            $message = trim($settings['before_message']);
            if ($message === '') {
                $message = $settings['start'] !== null
                    /* translators: %s: date and time the embed becomes available. */
                    ? sprintf(__('This content will be available on %s.', 'embedpress'), self::format_time($settings['start']))
                    : __('This content is not available yet.', 'embedpress');
            }
        } else {
            $message = trim($settings['after_message']);
            if ($message === '') {
                $message = __('This content is no longer available.', 'embedpress');
            }
        }

        $html = '<p>' . wp_kses_post($message) . '</p>';

        /**
         * Filter `embedpress/schedule/message_html`.
         *
         * @param string $html     Escaped markup.
         * @param string $phase    'before' | 'after'.
         * @param array  $settings Normalized settings.
         * @param string $context
         * @param string $current_phase 'before' | 'active' | 'after'.
         */
        return (string) apply_filters('embedpress/schedule/message_html', $html, $phase, $settings, $context, $current_phase);
    }

    public static function format_time($timestamp)
    {
        return wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $timestamp);
    }

    private static function enqueue_assets()
    {
        if (self::$assets_enqueued) {
            return;
        }
        self::$assets_enqueued = true;

        wp_enqueue_style('embedpress-schedule', EMBEDPRESS_URL_ASSETS . 'css/embed-schedule.css', [], self::asset_version('css/embed-schedule.css'));
        wp_enqueue_script('embedpress-schedule', EMBEDPRESS_URL_ASSETS . 'js/embed-schedule.js', [], self::asset_version('js/embed-schedule.js'), true);
    }

    /** File time, like AssetManager, so a changed file reaches cached browsers. */
    private static function asset_version($relative)
    {
        $file = EMBEDPRESS_PATH_BASE . 'assets/' . $relative;

        return file_exists($file) ? (string) filemtime($file) : EMBEDPRESS_VERSION;
    }

    /**
     * The block editor and the admin show every embed, so editors can see
     * what they schedule. The block editor previews server-rendered blocks
     * through REST (`/wp/v2/block-renderer`, context=edit).
     */
    private static function is_editor_request()
    {
        if (is_admin() && !wp_doing_ajax()) {
            return true;
        }

        // Only for people who can edit: `context=edit` is just a query arg, and
        // any REST route that renders block content would otherwise skip the schedule.
        if (defined('REST_REQUEST') && REST_REQUEST && isset($_GET['context']) && $_GET['context'] === 'edit' && current_user_can('edit_posts')) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return true;
        }

        return self::is_elementor_editor();
    }

    private static function is_elementor_editor()
    {
        if (!class_exists('\Elementor\Plugin') || !isset(\Elementor\Plugin::$instance)) {
            return false;
        }

        $elementor = \Elementor\Plugin::$instance;

        return (isset($elementor->editor) && $elementor->editor->is_edit_mode())
            || (isset($elementor->preview) && $elementor->preview->is_preview_mode());
    }
}
