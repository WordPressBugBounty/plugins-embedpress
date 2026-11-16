<?php

namespace EmbedPress\Includes\Classes;

(defined('ABSPATH')) or die("No direct script access allowed.");

/**
 * Keeps content-protection passwords out of WordPress search.
 *
 * A password-protected embed stores its password in post_content: as the
 * `protection_password` shortcode attribute, or as the `contentPassword`
 * block attribute. Core search runs `post_content LIKE '%term%'`, so
 * `/?s=<guess>` and `/wp-json/wp/v2/search?search=<guess>` return the post
 * only when the guess is part of the password. Repeating that one character
 * at a time recovers the whole password.
 *
 * For posts that carry a protection password, this guard stops the
 * post_content clause from deciding search matches: an include term never
 * matches their content, and an exclude term (`-term`) never excludes them
 * because of it. Title and excerpt still match as usual. The protected embed
 * is hidden behind the lock form anyway, so nothing visitors could see is lost.
 *
 * Lives in free because the passwords sit in post_content whether or not Pro
 * is active.
 *
 * @see https://github.com/WPDevelopers/embedpress/issues/307
 */
class Content_Protection_Search_Guard
{
    public static function register()
    {
        add_filter('posts_search', [__CLASS__, 'filter_search_sql'], 20, 2);
    }

    /**
     * Rewrites each post_content clause core's WP_Query::parse_search() emits:
     *   (wp_posts.post_content LIKE '…')      → (… AND NOT <protected>)
     *   (wp_posts.post_content NOT LIKE '…')  → (… OR <protected>)
     *
     * @param string    $search Search SQL for the WHERE clause.
     * @param \WP_Query $query
     * @return string
     */
    public static function filter_search_sql($search, $query)
    {
        if (!is_string($search) || $search === '' || strpos($search, 'post_content') === false) {
            return $search;
        }

        global $wpdb;

        $column    = $wpdb->posts . '.post_content';
        $protected = self::protected_sql($column);

        $pattern = '/\(' . preg_quote($column, '/') . " (NOT LIKE|LIKE) ('(?:[^'\\\\]|\\\\.)*')\)/";

        return preg_replace_callback($pattern, function ($m) use ($column, $protected) {
            if ($m[1] === 'LIKE') {
                return "({$column} LIKE {$m[2]} AND NOT {$protected})";
            }
            return "({$column} NOT LIKE {$m[2]} OR {$protected})";
        }, $search);
    }

    /**
     * SQL that is true when the content holds a protection password.
     * LOCATE() keeps it free of LIKE wildcards and placeholder escaping, and
     * works on every MySQL/MariaDB version WordPress supports.
     *
     * @param string $column
     * @return string
     */
    private static function protected_sql($column)
    {
        return "(LOCATE('protection_password=', {$column}) > 0 OR LOCATE('\"contentPassword\":\"', {$column}) > 0)";
    }
}
