<?php

/**
 * Youtube.php
 *
 * @package Embera
 * @author Michael Pratt <yo@michael-pratt.com>
 * @link   http://www.michael-pratt.com/
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace EmbedPress\Providers;

use Embera\Provider\ProviderAdapter;
use Embera\Provider\ProviderInterface;
use Embera\Url;

use EmbedPress\Includes\Classes\Helper;

use EmbedPress\Providers\TemplateLayouts\YoutubeLayout;

/**
 * youtube.com Provider
 * @link https://youtube.com
 * @link https://youtube-eng.googleblog.com/2009/10/oembed-support_9.html
 */


class Youtube extends ProviderAdapter implements ProviderInterface {
	/** inline {@inheritdoc} */
	protected $shouldSendRequest = false;
    public static $curltimeout = 30;
    /** inline {@inheritdoc} */
    protected $endpoint = 'https://www.youtube.com/oembed?format=json&scheme=https';
    protected static $channel_endpoint = 'https://www.googleapis.com/youtube/v3/';

    /** Transient value that marks an @handle whose lookup failed recently. */
    const HANDLE_NOT_FOUND = 'none';
    /** @var array Array with allowed params for the current Provider */
    protected $allowedParams = [ 'maxwidth', 'maxheight', 'pagesize', 'thumbnail', 'gallery', 'hideprivate', 'columns', 'ispagination', 'gapbetweenvideos', 'ytChannelLayout', 'ytPlaylistLayout', 'ytPlaylistMode' ];

    /** Layouts free renders for playlist URLs (`ytPlaylistLayout`). The first one is the default. */
    const FREE_PLAYLIST_LAYOUTS = ['queue', 'theatre'];

    /** Layouts free renders for channel URLs (`ytChannelLayout`). The first one is the default. */
    const FREE_CHANNEL_LAYOUTS = ['gallery', 'list'];

    /**
     * Playlist layouts that have a renderer.
     *
     * Free renders FREE_PLAYLIST_LAYOUTS. An extension (EmbedPress Pro) adds
     * its layouts through `embedpress/youtube/playlist_layouts` and renders
     * them on the `embedpress/youtube_{layout}_layout` action; a saved layout
     * with no renderer falls back to the first free layout.
     *
     * @return string[]
     */
    public static function playlist_layouts() {
        /**
         * Filters the YouTube playlist layouts that can be rendered.
         *
         * @param string[] $layouts Layout slugs. Default FREE_PLAYLIST_LAYOUTS.
         */
        return (array) apply_filters('embedpress/youtube/playlist_layouts', self::FREE_PLAYLIST_LAYOUTS);
    }

    /**
     * Channel layouts that have a renderer.
     *
     * Free renders FREE_CHANNEL_LAYOUTS. An extension adds its layouts through
     * `embedpress/youtube/channel_layouts` and prints their items on the
     * `embedpress/youtube_{layout}_layout` action; a saved layout with no
     * renderer falls back to the first free layout.
     *
     * @return string[]
     */
    public static function channel_layouts() {
        /**
         * Filters the YouTube channel layouts that can be rendered.
         *
         * @param string[] $layouts Layout slugs. Default FREE_CHANNEL_LAYOUTS.
         */
        return (array) apply_filters('embedpress/youtube/channel_layouts', self::FREE_CHANNEL_LAYOUTS);
    }

    /**
     * Resolve a requested layout to one that has a renderer.
     *
     * @param string $layout      Requested layout slug.
     * @param bool   $is_playlist True for playlist URLs, false for channels.
     * @return string
     */
    public static function resolve_layout($layout, $is_playlist) {
        $layouts = $is_playlist ? self::playlist_layouts() : self::channel_layouts();
        $default = $is_playlist ? self::FREE_PLAYLIST_LAYOUTS[0] : self::FREE_CHANNEL_LAYOUTS[0];
        return in_array($layout, $layouts, true) ? $layout : $default;
    }

    /** inline {@inheritdoc} */
    protected static $hosts = [
        'm.youtube.com', 'youtube.com', 'youtu.be',
    ];

    /** inline {@inheritdoc} */
    protected $httpsSupport = true;

    public function getAllowedParams(){
        return $this->allowedParams;
    }

    /** inline {@inheritdoc} */
    public function validateUrl(Url $url) {
        $u = $this->normalize_yt_url((string) $url);
        // Channel / handle / user landing URLs go through this provider so
        // getStaticResponse() can render a gallery for them.
        if (preg_match('~\/channel\/|\/c\/|\/user\/|\/@\w+~i', $u)) {
            return true;
        }
        // /playlist?list=PL… and /watch?…&list=PL|RD|UU… all render as a queue (fbs-72610).
        if (preg_match('~^https?://(?:www\.)?youtube\.com/(?:playlist|watch)\?(?:[^#]*&)?list=([\w-]+)~i', $u)) {
            return true;
        }
        // Video URLs — `watch?v=`, `embed/`, `shorts/`, `live/`, and the
        // short `youtu.be/<id>` form. Embera builds the iframe locally
        // via getStaticResponse(), so we don't depend on YouTube's
        // oEmbed endpoint (fbs-81925: YT 401s our server IP).
        if (preg_match('~(?:youtu\.be\/[A-Za-z0-9_\-]+|youtube\.com\/(?:watch\?|embed\/|shorts\/|live\/|playlist\?))~i', $u)) {
            return true;
        }
        // Bare /<word> paths (preserved original behaviour — covers the
        // legacy short-link shapes that some providers still emit).
        return (bool) preg_match('~(?:https?:\/\/)?(?:www\.)?(?:youtube.com\/)(\w+)[^?\/]*$~i', $u);
    }

    /**
     * Pull the 11-char video ID out of any supported YouTube video URL
     * shape. Returns '' if no ID is present (e.g. pure playlist URL).
     */
    protected function extractVideoId($url) {
        // Shortcode::parseContent runs the URL through esc_url() which
        // converts `&` to `&#038;` — undo that here so the regexes see
        // a normal query string.
        $url = html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5);
        $patterns = [
            '~[?&]v=([A-Za-z0-9_\-]{6,})~',
            '~youtu\.be\/([A-Za-z0-9_\-]{6,})~',
            '~youtube\.com\/embed\/([A-Za-z0-9_\-]{6,})~',
            '~youtube\.com\/shorts\/([A-Za-z0-9_\-]{6,})~',
            '~youtube\.com\/live\/([A-Za-z0-9_\-]{6,})~',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $url, $m)) {
                return $m[1];
            }
        }
        return '';
    }

    /**
     * Pull the playlist ID out of any supported playlist URL shape —
     * both `watch?v=X&list=PL...` (video in playlist) and
     * `playlist?list=PL...` (standalone playlist). Returns '' if
     * none. We filter out the `RD*` auto-radio shapes that YouTube
     * itself can't render in /embed/.
     */
    protected function extractPlaylistId($url) {
        $url = html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5);
        if (preg_match('~[?&]list=([A-Za-z0-9_\-]+)~', $url, $m)) {
            $id = $m[1];
            // YouTube's auto-generated radio mixes (`RD*`) only play on
            // youtube.com proper and 404 in iframe embeds. Skip them so
            // we fall back to a single-video embed instead.
            if (strpos($id, 'RD') === 0) {
                return '';
            }
            return $id;
        }
        return '';
    }

    public function validateTYLiveUrl($url) {
        return (bool) (preg_match('~(?:https?:\/\/)?(?:www\.)?(?:youtube.com\/(?:channel|c|user)\/\w+\/live|@\w+\/live)~i', (string) $url));
    }

    /** inline {@inheritdoc} */
    public function normalizeUrl(Url $url) {
        return $url;
    }
    

    public function isChannel($url = null) {
        if (empty($url)) {
            $url = $this->url;
        }
        $channel = $this->getChannel($url);
        return !empty($channel['id']);
    }

    public function isPlaylist($url = null) {
        if (empty($url)) {
            $url = $this->url;
        }
        return !empty($this->getPlaylistID($url));
    }

    /**
     * Extract a playlist ID from any YouTube URL that exposes one:
     *  - /playlist?list=PL…           (landing page)
     *  - /watch?v=…&list=PL…          (video inside a playlist)
     *  - /watch?v=…&list=RD…          (auto-generated Mix / Radio)
     *  - /watch?v=…&list=UU…          (channel uploads via list= param)
     *
     * Single-video watch URLs (no list=) return '' so the normal oembed path
     * still handles them.
     */
    /**
     * Normalize a YouTube URL for query-string regex matching: WP often
     * runs URLs through esc_url() which encodes & → &#038;, so we decode
     * back to a single canonical form before pattern-matching.
     */
    protected function normalize_yt_url($url) {
        return str_replace(['&#038;', '&amp;'], '&', (string) $url);
    }

    public function getPlaylistID($url = null) {
        if (empty($url)) {
            $url = $this->url;
        }
        $url = $this->normalize_yt_url($url);
        if (preg_match('~^https?://(?:www\.)?youtube\.com/playlist\?(?:[^#]*&)?list=([\w-]+)~i', $url, $m)) {
            return $m[1];
        }
        if (preg_match('~^https?://(?:www\.)?youtube\.com/watch\?(?:[^#]*&)?list=([\w-]+)~i', $url, $m)) {
            return $m[1];
        }
        return '';
    }

    /**
     * Optional starting video ID from a watch?v=…&list=… URL. The queue
     * opens at this video instead of item #1.
     */
    public function getStartVideoID($url = null) {
        if (empty($url)) {
            $url = $this->url;
        }
        $url = $this->normalize_yt_url($url);
        if (preg_match('~^https?://(?:www\.)?youtube\.com/watch\?(?:[^#]*&)?v=([\w-]{6,15})~i', $url, $m)) {
            return $m[1];
        }
        return '';
    }

    public function getChannel($url = null) {
        // Stays empty when an @handle cannot be resolved, so isChannel() is
        // false and no channels?id= request is made for a made-up ID.
        $channelId = '';

        if (empty($url)) {
            $url = $this->url;
        }
        preg_match('~\/(channel|c|user)\/(.+)~i', (string) $url, $matches);
        if(empty($matches[1])){
            preg_match('~(?:https?:\/\/)?(?:www\.)?(?:youtube.com\/)(\w+)[^?\/]*$~i', (string) $url, $matches);
            if(!empty($matches[1])){
                return [
                    "type" => 'user',
                    "id"   => $matches[1],
                ];
            }
        }
        
        

        if(empty($matches[1])){
            preg_match('~\/(@)(\w+)~i', (string) $url, $matches);
            if(!empty($matches[1])){
                $handle = $this->get_youtube_handler((string) $url);
                if(!empty($handle)){
                    $resolved = $this->get_channel_id_by_handler($handle);
                    if(!empty($resolved)){
                        $channelId = $resolved;
                    }
                }
                return [
                    "type" => 'user',
                    "id"   => $channelId,
                ];
            }
        }
        return [
            "type" => isset($matches[1]) ? $matches[1] : '',
            "id"   => isset($matches[2]) ? $matches[2] : '',
        ];
    }

    /** inline {@inheritdoc} */
    public function getEndpoint() {
        if ($this->isChannel()) {
            $apiEndpoint = 'https://www.googleapis.com/youtube/v3/channels';
            return $apiEndpoint;
        }
        return (string) $this->endpoint;
    }

    protected function get_api_key() {
        $settings = (array) get_option(EMBEDPRESS_PLG_NAME . ':youtube', []);
        return !empty($settings['api_key']) ? $settings['api_key'] : '';
    }

    protected function get_pagesize() {
        $settings = (array) get_option(EMBEDPRESS_PLG_NAME . ':youtube', []);
        return !empty($settings['pagesize']) ? $settings['pagesize'] : '';
    }

    /** inline {@inheritdoc} */
    public function getParams() {
        $params = parent::getParams();

        // WP lowercases shortcode attribute names. Re-map lowercase keys
        // to camelCase ones so `[embedpress ytplaylistlayout="theatre"]`
        // flows through the same code path as block/Elementor attrs.
        $aliases = [
            'ytplaylistlayout' => 'ytPlaylistLayout',
            'ytplaylistmode'   => 'ytPlaylistMode',
            'ytchannellayout'  => 'ytChannelLayout',
        ];
        foreach ($aliases as $lower => $canon) {
            if (isset($this->config[$lower]) && !isset($params[$canon])) {
                $params[$canon] = $this->config[$lower];
            }
        }

        if ($this->isChannel() && $this->get_api_key()) {
            $channel        = $this->getChannel();
            $params['part'] = 'contentDetails,snippet';
            $params['key']  = $this->get_api_key();
            if ($channel['type'] == 'c') {
                $params['forUsername'] = $channel['id'];
            } else {
                $params['id'] = $channel['id'];
            }
            unset($params['url']);
        }
        return $params;
    }

    /**
     * Builds a valid Oembed query string based on the given parameters,
     * Since this method uses the http_build_query function, there is no
     * need to pass urlencoded parameters, http_build_query already does
     * this for us.
     *
     * @param string $endpoint The Url to the Oembed endpoint
     * @param array  $params Parameters for the query string
     * @return string
     */

    protected function constructUrl($endpoint, array $params = array())
    {
        $endpoint = self::$channel_endpoint . $endpoint;

        return $endpoint . ((strpos($endpoint, '?') === false) ? '?' : '&') . http_build_query(array_filter($params));
    }

	public function getStaticResponse() {
        $results = [
            "title"         => "",
            "type"          => "video",
            'provider_name' => $this->getProviderName(),
            "provider_url"  => "https://www.youtube.com/",
            'html'          => '',
        ];

        $params          = $this->getParams();

        if (preg_match("/^https?:\/\/(?:www\.)?youtube\.com\/channel\/([\w-]+)\/live$/", $this->url, $matches) || $this->validateTYLiveUrl($this->url)) {

            $channelId = '';

            if(!empty($matches[1])){
                $channelId = $matches[1];
            }

            if(empty($channelId)){
                $handle = $this->get_youtube_handler($this->url);
                if(!empty($handle)){
                    $resolved = $this->get_channel_id_by_handler($handle);
                    if(!empty($resolved)){
                        $channelId = $resolved;
                    }
                }
            }

            if(empty($channelId)){
                return $results;
            }

            $api_key = $this->get_api_key();

            // When API key is available, check for active live stream
            if (!empty($api_key)) {
                $live_video_id = $this->get_live_video_id($channelId, $api_key);

                if (!empty($live_video_id)) {
                    // Channel is live - embed the live video directly
                    $embedUrl = 'https://www.youtube.com/embed/' . $live_video_id . '?feature=oembed';
                } else {
                    // Channel is not live - prefer the next scheduled stream, so a
                    // /live embed keeps pointing forward between broadcasts (and
                    // switches itself over once that stream starts).
                    $upcoming_video_id = $this->get_upcoming_video_id($channelId, $api_key);

                    if (!empty($upcoming_video_id)) {
                        $embedUrl = 'https://www.youtube.com/embed/' . $upcoming_video_id . '?feature=oembed';
                    } else {
                        // Nothing scheduled either - show the last completed stream or latest video
                        $last_video_id = $this->get_last_stream_or_video($channelId, $api_key);
                        if (!empty($last_video_id)) {
                            $embedUrl = 'https://www.youtube.com/embed/' . $last_video_id . '?feature=oembed';
                        } else {
                            // No video found at all
                            $embedUrl = 'https://www.youtube.com/embed/live_stream?channel=' . $channelId . '&feature=oembed';
                        }
                    }
                }
            } else {
                // No API key - use live_stream endpoint as fallback
                $embedUrl = 'https://www.youtube.com/embed/live_stream?channel='.$channelId.'&feature=oembed';
            }

            $attr = [];
            $attr[] = 'width="'.esc_attr($params['maxwidth']).'"';
            $attr[] = 'height="'.esc_attr($params['maxheight']).'"';
            $attr[] = 'src="' . esc_url($embedUrl) . '"';
            $attr[] = 'frameborder="0"';
            $attr[] = 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"';
            $attr[] = 'allowfullscreen';
            $attr[] = 'referrerpolicy="origin"';

            $results['html'] = '<iframe ' . implode(' ', $attr) . '></iframe>';
        }
        else if($this->isPlaylist()){
            // User can opt-out of the playlist UI via ytPlaylistMode=single.
            // For watch?v=…&list=… URLs, this renders just the v= video as a
            // normal single-video oembed. For /playlist?list=… URLs (no v=),
            // 'single' means "render the playlist's first item as a single
            // video" — getStartVideoID() falls back to the playlist's lead
            // item via the YouTube API.
            $mode = isset($params['ytPlaylistMode']) ? $params['ytPlaylistMode'] : 'playlist';
            if ($mode === 'single') {
                $single_vid = $this->getStartVideoID();
                if (empty($single_vid)) {
                    // /playlist?list=… URL — fetch first item from playlistItems.
                    $first = $this->get_playlist_first_video($this->getPlaylistID());
                    if (!empty($first)) {
                        $single_vid = $first;
                    }
                }
                if (!empty($single_vid)) {
                    $embedUrl = 'https://www.youtube.com/embed/' . rawurlencode($single_vid) . '?feature=oembed';
                    $w = esc_attr($params['maxwidth']);
                    $h = esc_attr($params['maxheight']);
                    $results['html'] = '<iframe width="'.$w.'" height="'.$h.'" src="'.esc_url($embedUrl).'" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                    return $results;
                }
                // No video resolvable — fall through to playlist UI as a sane fallback.
            }
            $playlist = $this->getPlaylistGallery();
            $results  = array_merge($results, $playlist);
            $results  = $this->with_player_fallback($results, $this->getPlaylistID(), $params);
        }
        else if($this->isChannel()){
            $channel = $this->getChannelGallery();
            $results = array_merge($results, $channel);

            // A channel's uploads playlist is its ID with UC swapped for UU.
            $channel_info = $this->getChannel();
            $channel_id   = isset($channel_info['id']) ? (string) $channel_info['id'] : '';
            if (preg_match('/^UC([\w-]{22})$/', $channel_id, $m)) {
                $results = $this->with_player_fallback($results, 'UU' . $m[1], $params);
            }
        }
        else {
            // Regular video or playlist URL — build the embed iframe
            // deterministically. This is the fallback path that lets
            // YT embeds keep working when YouTube's oEmbed endpoint
            // refuses our server IP (fbs-81925).
            //
            // Three shapes handled:
            //   - watch?v=X&list=PL...  -> /embed/X?list=PL...      (video in playlist)
            //   - playlist?list=PL...   -> /embed/videoseries?list= (playlist only)
            //   - watch?v=X (or shorts/youtu.be) -> /embed/X        (single video)
            $videoId    = $this->extractVideoId($this->url);
            $playlistId = $this->extractPlaylistId($this->url);

            $embedPath = '';
            if (!empty($videoId)) {
                $embedPath = $videoId;
            } elseif (!empty($playlistId)) {
                $embedPath = 'videoseries';
            }

            if (!empty($embedPath)) {
                $results['html'] = $this->build_embed_iframe($embedPath, $playlistId, $params);
                $results['title'] = '';
            }
        }

        return $results;
    }

    /**
     * The standard YouTube player iframe for /embed/<path>, optionally with a
     * list= playlist. Needs no API key.
     */
    protected function build_embed_iframe($embedPath, $playlistId, $params) {
        $query = ['feature' => 'oembed'];
        if (!empty($playlistId)) {
            $query['list'] = $playlistId;
        }
        $embedUrl = 'https://www.youtube.com/embed/' . $embedPath . '?' . http_build_query($query);
        $maxw = isset($params['maxwidth']) ? $params['maxwidth'] : 600;
        $maxh = isset($params['maxheight']) ? $params['maxheight'] : 340;
        $attr = [];
        $attr[] = 'width="' . esc_attr($maxw) . '"';
        $attr[] = 'height="' . esc_attr($maxh) . '"';
        $attr[] = 'src="' . esc_url($embedUrl) . '"';
        $attr[] = 'frameborder="0"';
        $attr[] = 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"';
        $attr[] = 'allowfullscreen';
        $attr[] = 'referrerpolicy="origin"';
        return '<iframe ' . implode(' ', $attr) . '></iframe>';
    }

    /**
     * When the API gallery could not be built (no key, quota used up, bad
     * key), show the standard playlist player instead of nothing, which left
     * visitors looking at the bare URL. An admin-only error notice, if any,
     * stays above the player.
     */
    protected function with_player_fallback($results, $playlistId, $params) {
        if (empty($playlistId)) {
            return $results;
        }

        $html = isset($results['html']) ? (string) $results['html'] : '';
        $has_player = stripos($html, '<iframe') !== false || strpos($html, 'data-vid') !== false;
        if ($has_player) {
            return $results;
        }

        $results['html'] = $html . $this->build_embed_iframe('videoseries', $playlistId, $params);
        unset($results['error']);
        return $results;
    }

    public function getChannelPlaylist(){
        $result = [
            "playlistID" => '',
            "title" => '',
        ];
        $channel_url   = $this->constructUrl('channels', $this->getParams());
        $transient_key = 'ep_embed_youtube_channel_playlist_id_' . md5($channel_url);
        $jsonResult    = get_transient($transient_key);

        if(!empty($jsonResult)){
            return $jsonResult;
        }

        if (empty($this->get_api_key())) {
            $result['error'] = true;
            $result['html'] = $this->get_api_key_error_message();
            return $result;
        }

        $apiResult = wp_remote_get($channel_url, array('timeout' => self::$curltimeout));
        if (is_wp_error($apiResult)) {
            $result['error'] = true;
            $result['html'] = $this->clean_api_error_html($apiResult->get_error_message(), true);
            set_transient($transient_key, $result, 10);
            return $result;
        }
        $jsonResult = json_decode($apiResult['body']);


        if (isset($jsonResult->error)) {
            $result['error'] = true;
            if (isset($jsonResult->error->message)) {
                $result['html'] = $this->clean_api_error_html($jsonResult->error->message, true);
            }
            else{
                $result['html'] = $this->clean_api_error_html(__('Sorry, there may be an issue with your YouTube API key.', 'embedpress'));
            }
            set_transient($transient_key, $result, MINUTE_IN_SECONDS);
            return $result;
        }
        elseif(!empty($jsonResult->items[0]->contentDetails->relatedPlaylists->uploads)){
            $result['playlistID'] = $jsonResult->items[0]->contentDetails->relatedPlaylists->uploads;
            $result['title'] = isset($jsonResult->items[0]->snippet->title) ? $jsonResult->items[0]->snippet->title : '';
            set_transient($transient_key, $result, DAY_IN_SECONDS);
        }

        return $result;
    }

    public function get_youtube_handler($url){
        preg_match('/^https?:\/\/(?:www\.)?youtube\.com\/@([^\/?]+)/i', $url, $matches);

        $handle_name = '';
        if(!empty($matches[1])){
            $handle_name = $matches[1];
        }

        return $handle_name;
    }

    public function get_channel_id_by_handler($handle)
    {
        // One render asks for the same handle many times (isChannel(),
        // getParams(), the playlist and channel-info lookups), across several
        // provider instances, so remember the answer for the whole request.
        static $resolved = [];
        if (isset($resolved[$handle])) {
            return $resolved[$handle];
        }

        $transient_key = 'channel_id_' . md5($handle);
        $channel_id = get_transient($transient_key);

        if (false !== $channel_id && preg_match('/^UC[\w-]+$/', $channel_id)) {
            return $resolved[$handle] = $channel_id;
        }

        // A recent lookup failed (renamed or deleted channel, typo, API or
        // network error). Don't hit the API and youtube.com again until the
        // negative cache expires.
        if (self::HANDLE_NOT_FOUND === $channel_id) {
            return $resolved[$handle] = '';
        }

        $resolved[$handle] = $this->lookup_channel_id_by_handler($handle, $transient_key);
        if ('' === $resolved[$handle]) {
            set_transient($transient_key, self::HANDLE_NOT_FOUND, HOUR_IN_SECONDS);
        }

        return $resolved[$handle];
    }

    /**
     * Resolve an @handle to a channel ID through the Data API, then by reading
     * the channel page. Caches a hit for a week and returns '' on a miss.
     */
    protected function lookup_channel_id_by_handler($handle, $transient_key)
    {

        // Prefer the YouTube Data API when a key is configured. Scraping
        // youtube.com from EU server IPs gets bounced to consent.youtube.com
        // and the response contains neither the canonical channel link nor
        // externalId, so the regex fallback below silently returns ''.
        $api_key = $this->get_api_key();
        if (!empty($api_key)) {
            $api_url = self::$channel_endpoint . 'channels?' . http_build_query([
                'part'      => 'id',
                'forHandle' => '@' . $handle,
                'key'       => $api_key,
            ]);
            $api_response = wp_remote_get($api_url, ['timeout' => self::$curltimeout]);
            if (!is_wp_error($api_response)) {
                $api_body = json_decode(wp_remote_retrieve_body($api_response));
                if (!empty($api_body->items[0]->id) && preg_match('/^UC[\w-]+$/', $api_body->items[0]->id)) {
                    $channel_id = $api_body->items[0]->id;
                    set_transient($transient_key, $channel_id, 7 * DAY_IN_SECONDS);
                    return $channel_id;
                }
            }
        }

        $channel_handle = "https://www.youtube.com/@{$handle}";

        // Bypass YouTube's EU consent redirect by sending the CONSENT cookie
        // and a real browser UA. Without this the response is a consent page
        // when the request originates from an EU IP.
        $response = wp_remote_get($channel_handle, [
            'timeout'    => self::$curltimeout,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'headers'    => [
                'Accept-Language' => 'en-US,en;q=0.9',
                'Cookie'          => 'CONSENT=YES+cb.20210328-17-p0.en+FX+000',
            ],
        ]);

        if (is_wp_error($response)) {
            return '';
        }

        $body = wp_remote_retrieve_body($response);

        if (empty($body)) {
            return '';
        }

        // Try canonical link first (most reliable)
        $pattern = '/<link rel="canonical" href="https:\/\/www\.youtube\.com\/channel\/([^"]{1,50})">/';
        if (preg_match($pattern, $body, $matches)) {
            $channel_id = $matches[1];
            set_transient($transient_key, $channel_id, 7 * DAY_IN_SECONDS);
            return $channel_id;
        }

        // Fallback: try externalId from page data
        if (preg_match('/"externalId"\s*:\s*"(UC[a-zA-Z0-9_-]+)"/', $body, $matches)) {
            $channel_id = $matches[1];
            set_transient($transient_key, $channel_id, 7 * DAY_IN_SECONDS);
            return $channel_id;
        }

        return '';
    }

    /**
     * Check if a channel has an active live stream and return the video ID.
     */
    public function get_live_video_id($channel_id, $api_key) {
        $transient_key = 'ep_yt_live_' . md5($channel_id);
        $cached = get_transient($transient_key);

        if (false !== $cached) {
            return $cached;
        }

        $api_url = self::$channel_endpoint . 'search?' . http_build_query([
            'part'       => 'id',
            'channelId'  => $channel_id,
            'eventType'  => 'live',
            'type'       => 'video',
            'key'        => $api_key,
        ]);

        $response = wp_remote_get($api_url, ['timeout' => self::$curltimeout]);

        if (is_wp_error($response)) {
            return '';
        }

        $data = json_decode(wp_remote_retrieve_body($response));

        if (!empty($data->items[0]->id->videoId)) {
            $video_id = $data->items[0]->id->videoId;
            set_transient($transient_key, $video_id, 2 * MINUTE_IN_SECONDS);
            return $video_id;
        }

        // Cache empty result briefly to avoid repeated API calls
        set_transient($transient_key, '', MINUTE_IN_SECONDS);
        return '';
    }

    /**
     * Get the channel's next scheduled (upcoming) live stream.
     *
     * youtube.com/channel/<id>/live points at the upcoming broadcast while a
     * channel is between streams, so a /live embed has to do the same instead
     * of dropping straight to the last completed one.
     *
     * search() can only order upcoming events by publish date, which is not
     * the same as start time, so the candidates get sorted by their real
     * scheduledStartTime and the soonest future one wins.
     */
    public function get_upcoming_video_id($channel_id, $api_key) {
        $transient_key = 'ep_yt_upcoming_' . md5($channel_id);
        $cached = get_transient($transient_key);

        if (false !== $cached) {
            return $cached;
        }

        $api_url = self::$channel_endpoint . 'search?' . http_build_query([
            'part'       => 'id',
            'channelId'  => $channel_id,
            'eventType'  => 'upcoming',
            'type'       => 'video',
            'order'      => 'date',
            'maxResults' => 10,
            'key'        => $api_key,
        ]);

        $response = wp_remote_get($api_url, ['timeout' => self::$curltimeout]);

        if (is_wp_error($response)) {
            return '';
        }

        $data = json_decode(wp_remote_retrieve_body($response));

        $video_ids = [];
        if (!empty($data->items) && is_array($data->items)) {
            foreach ($data->items as $item) {
                if (!empty($item->id->videoId)) {
                    $video_ids[] = $item->id->videoId;
                }
            }
        }

        if (empty($video_ids)) {
            set_transient($transient_key, '', MINUTE_IN_SECONDS);
            return '';
        }

        $video_id = $this->get_soonest_scheduled_video($video_ids, $api_key);

        if (false === $video_id) {
            // Scheduling details unavailable (request failed / no usable
            // response) — nothing was actually judged, so fall back to the
            // newest upcoming item rather than losing the stream altogether.
            $video_id = $video_ids[0];
        } elseif ('' === $video_id) {
            // Every candidate WAS judged and rejected: their scheduled start is
            // already in the past, i.e. events YouTube still lists as upcoming
            // that never went live. Falling back to $video_ids[0] here would
            // re-select exactly what the filter just threw out (search orders by
            // publish date, so the stale event is usually first) and pin the
            // embed to a broadcast that will never start. Report "nothing
            // upcoming" so the caller drops to the last completed stream.
            set_transient($transient_key, '', MINUTE_IN_SECONDS);
            return '';
        }

        set_transient($transient_key, $video_id, 2 * MINUTE_IN_SECONDS);
        return $video_id;
    }

    /**
     * Given a set of upcoming video IDs, return the one starting soonest.
     *
     * Only streams still scheduled in the future are considered. YouTube keeps
     * an event in eventType=upcoming even when its scheduled start has already
     * passed and it never went live, and such a stale entry would otherwise
     * always hold the earliest timestamp and pin the embed to a broadcast that
     * is never going to start.
     *
     * The two empty outcomes are NOT interchangeable, so they return distinct
     * values — collapsing them is what let a rejected event get re-selected:
     *
     *   false → the lookup could not be performed (request failed, unusable
     *           response). Nothing was judged; the caller may fall back.
     *   ''    → candidates were judged and ALL rejected as past-dated. The
     *           caller must NOT fall back to one of them.
     *
     * @return string|false Video ID, '' if all rejected, false if unavailable.
     */
    protected function get_soonest_scheduled_video($video_ids, $api_key) {
        $api_url = self::$channel_endpoint . 'videos?' . http_build_query([
            'part' => 'liveStreamingDetails',
            'id'   => implode(',', $video_ids),
            'key'  => $api_key,
        ]);

        $response = wp_remote_get($api_url, ['timeout' => self::$curltimeout]);

        if (is_wp_error($response)) {
            // Lookup unavailable — no candidate was judged.
            return false;
        }

        $data = json_decode(wp_remote_retrieve_body($response));

        if (empty($data->items) || !is_array($data->items)) {
            // Same: nothing came back to judge.
            return false;
        }

        $soonest    = '';
        $soonest_ts = 0;
        $now        = time();

        foreach ($data->items as $item) {
            if (empty($item->id) || empty($item->liveStreamingDetails->scheduledStartTime)) {
                continue;
            }

            $timestamp = strtotime($item->liveStreamingDetails->scheduledStartTime);

            if (!$timestamp || $timestamp < $now) {
                continue;
            }

            if (empty($soonest) || $timestamp < $soonest_ts) {
                $soonest    = $item->id;
                $soonest_ts = $timestamp;
            }
        }

        return $soonest;
    }

    /**
     * Get the last completed live stream or latest video from a channel.
     * Tries completed streams first, falls back to latest upload.
     */
    public function get_last_stream_or_video($channel_id, $api_key) {
        $transient_key = 'ep_yt_last_stream_' . md5($channel_id);
        $cached = get_transient($transient_key);

        if (false !== $cached) {
            return $cached;
        }

        // First try: get the last completed live stream
        $api_url = self::$channel_endpoint . 'search?' . http_build_query([
            'part'       => 'id',
            'channelId'  => $channel_id,
            'eventType'  => 'completed',
            'type'       => 'video',
            'order'      => 'date',
            'maxResults' => 1,
            'key'        => $api_key,
        ]);

        $response = wp_remote_get($api_url, ['timeout' => self::$curltimeout]);

        if (!is_wp_error($response)) {
            $data = json_decode(wp_remote_retrieve_body($response));
            if (!empty($data->items[0]->id->videoId)) {
                $video_id = $data->items[0]->id->videoId;
                set_transient($transient_key, $video_id, 5 * MINUTE_IN_SECONDS);
                return $video_id;
            }
        }

        // Fallback: get the latest video from the channel's uploads playlist
        $channel_url = self::$channel_endpoint . 'channels?' . http_build_query([
            'part' => 'contentDetails',
            'id'   => $channel_id,
            'key'  => $api_key,
        ]);

        $ch_response = wp_remote_get($channel_url, ['timeout' => self::$curltimeout]);

        if (!is_wp_error($ch_response)) {
            $ch_data = json_decode(wp_remote_retrieve_body($ch_response));
            $uploads_playlist = $ch_data->items[0]->contentDetails->relatedPlaylists->uploads ?? '';

            if (!empty($uploads_playlist)) {
                $playlist_url = self::$channel_endpoint . 'playlistItems?' . http_build_query([
                    'part'       => 'snippet',
                    'playlistId' => $uploads_playlist,
                    'maxResults' => 1,
                    'key'        => $api_key,
                ]);

                $pl_response = wp_remote_get($playlist_url, ['timeout' => self::$curltimeout]);

                if (!is_wp_error($pl_response)) {
                    $pl_data = json_decode(wp_remote_retrieve_body($pl_response));
                    if (!empty($pl_data->items[0]->snippet->resourceId->videoId)) {
                        $video_id = $pl_data->items[0]->snippet->resourceId->videoId;
                        set_transient($transient_key, $video_id, 5 * MINUTE_IN_SECONDS);
                        return $video_id;
                    }
                }
            }
        }

        set_transient($transient_key, '', 2 * MINUTE_IN_SECONDS);
        return '';
    }

    /**
     * @param bool $with_channel_info Look up the channel (one Data API call
     *                                when not cached). Playlist renders and
     *                                the gallery page AJAX pass false.
     */
    public function layout_data($with_channel_info = true){
        $data = [];
        $data['get_pagesize'] = $this->get_pagesize(); 
        $data['get_api_key'] = $this->get_api_key(); 
        $data['get_api_key_error_message'] = $this->get_api_key_error_message(); 
        $data['get_channel_info'] = $with_channel_info ? $this->get_channel_info() : []; 
        $data['get_api_key'] = $this->get_api_key(); 
        $data['curltimeout'] = self::$curltimeout; 
        $data['self::class'] = self::class; 

        return $data;

    }
    

    /** inline {@inheritdoc} */
    public function getChannelGallery() {
        $response = [];
        $channel  = $this->getChannelPlaylist();
        if(!empty($channel['error'])){
            return $channel;
        }
        if (!empty($channel["playlistID"])) {
            return $this->buildGallery($channel["playlistID"], $channel['title']);
        }
        elseif ($this->isChannel() && empty($this->get_api_key()) && current_user_can('manage_options')) {
            return [
                "html"          => "<div class='ep-player-wrap'>" . __('Please enter your YouTube API key to embed YouTube Channel.', 'embedpress') . "</div>",
            ];
        }

        return $response;
    }

    /**
     * Look up the first video ID inside a playlist (for 'single' mode when
     * the URL has no v=). Cached 1d alongside the playlist info call.
     */
    public function get_playlist_first_video($playlist_id) {
        $api_key = $this->get_api_key();
        if (empty($api_key) || empty($playlist_id)) {
            return '';
        }
        $transient_key = 'ep_yt_playlist_first_' . md5($playlist_id);
        $cached        = get_transient($transient_key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        $url = self::$channel_endpoint . 'playlistItems?' . http_build_query([
            'part'       => 'snippet,contentDetails',
            'playlistId' => $playlist_id,
            'maxResults' => 1,
            'key'        => $api_key,
        ]);
        $response = wp_remote_get($url, ['timeout' => self::$curltimeout]);
        if (is_wp_error($response)) {
            return '';
        }
        $body = json_decode(wp_remote_retrieve_body($response));
        $vid = isset($body->items[0]) ? Helper::get_id($body->items[0]) : '';
        if (!empty($vid)) {
            set_transient($transient_key, $vid, DAY_IN_SECONDS);
        }
        return (string) $vid;
    }

    /**
     * Fetch playlist metadata (title, channel, item count, thumbnail) from
     * youtube/v3/playlists. Cached 1d. Returns [] on failure.
     */
    public function get_playlist_info($playlist_id) {
        $api_key = $this->get_api_key();
        if (empty($api_key) || empty($playlist_id)) {
            return [];
        }

        $transient_key = 'ep_yt_playlist_info_' . md5($playlist_id);
        $cached        = get_transient($transient_key);
        if (is_array($cached)) {
            return $cached;
        }

        $url = self::$channel_endpoint . 'playlists?' . http_build_query([
            'part' => 'snippet,contentDetails',
            'id'   => $playlist_id,
            'key'  => $api_key,
        ]);

        $response = wp_remote_get($url, ['timeout' => self::$curltimeout]);
        if (is_wp_error($response)) {
            return [];
        }
        $body = json_decode(wp_remote_retrieve_body($response));
        if (empty($body->items[0])) {
            set_transient($transient_key, [], MINUTE_IN_SECONDS);
            return [];
        }

        $item = $body->items[0];
        $info = [
            'id'             => $playlist_id,
            'title'          => isset($item->snippet->title) ? $item->snippet->title : '',
            'channel_title'  => isset($item->snippet->channelTitle) ? $item->snippet->channelTitle : '',
            'channel_id'     => isset($item->snippet->channelId) ? $item->snippet->channelId : '',
            'description'    => isset($item->snippet->description) ? $item->snippet->description : '',
            'item_count'     => isset($item->contentDetails->itemCount) ? (int) $item->contentDetails->itemCount : 0,
            'thumbnail'      => isset($item->snippet->thumbnails->medium->url)
                ? $item->snippet->thumbnails->medium->url
                : (isset($item->snippet->thumbnails->default->url) ? $item->snippet->thumbnails->default->url : ''),
            'playlist_url'   => 'https://www.youtube.com/playlist?list=' . rawurlencode($playlist_id),
        ];

        set_transient($transient_key, $info, DAY_IN_SECONDS);
        return $info;
    }

    /**
     * Render a playlist URL (youtube.com/playlist?list=PL…) as a queue/gallery,
     * reusing the same layout engine as channels.
     */
    public function getPlaylistGallery() {
        $playlist_id = $this->getPlaylistID();
        if (empty($playlist_id)) {
            return [];
        }

        if (empty($this->get_api_key())) {
            if (current_user_can('manage_options')) {
                return [
                    "html" => "<div class='ep-player-wrap'>" . $this->get_api_key_error_message() . "</div>",
                ];
            }
            return [];
        }

        $playlist_info = $this->get_playlist_info($playlist_id);
        $title         = !empty($playlist_info['title']) ? $playlist_info['title'] : '';
        $start_vid     = $this->getStartVideoID();
        if (!empty($start_vid)) {
            $playlist_info['start_vid'] = $start_vid;
        }

        return $this->buildGallery($playlist_id, $title, $playlist_info);
    }

    /**
     * Shared gallery renderer for both channel uploads playlists and
     * standalone playlist URLs. Extracted from getChannelGallery() so the
     * layout/pagination/iframe code path stays a single source of truth.
     *
     * @param string $playlist_id   YouTube playlist ID.
     * @param string $title         Display title (channel name or playlist title).
     * @param array  $playlist_info Optional playlist metadata from get_playlist_info() — non-empty when rendering a standalone playlist URL.
     */
    protected function buildGallery($playlist_id, $title = '', $playlist_info = []) {
        $params       = $this->getParams();
        $is_playlist  = !empty($playlist_info);
        $gallery_args = [
            'playlistId' => $playlist_id,
        ];
        // Carry the user-configured height through to the playlist shells
        // (queue/theatre) so it drives the whole wrapper, not just the
        // hardcoded CSS default. Width stays fluid (100%); only height is
        // user-controlled here.
        if (!empty($params['maxheight'])) {
            $gallery_args['maxheight'] = (int) $params['maxheight'];
        }
        if (!empty($params['pagesize'])) {
            $gallery_args['pagesize'] = $params['pagesize'];
        } elseif ($is_playlist) {
            // Queue layout — render enough items to fill the scrollable area
            // out of the box. The JS auto-fetches more on scroll regardless.
            $gallery_args['pagesize'] = 12;
        }

        // Layout selection differs by source:
        //   Channel URLs → ytChannelLayout (gallery/list/grid/carousel) [unchanged]
        //   Playlist URLs → ytPlaylistLayout (queue/theatre, more to come)
        // Each surface has its own attribute so a saved channel pick can't
        // leak into a playlist render and vice versa.
        // A layout without a renderer (see playlist_layouts() /
        // channel_layouts()) falls back to the free default.
        if ($is_playlist) {
            $picked = isset($params['ytPlaylistLayout']) ? $params['ytPlaylistLayout'] : '';
        } else {
            $picked = isset($params['ytChannelLayout']) ? $params['ytChannelLayout'] : '';
        }
        $layout = self::resolve_layout($picked, $is_playlist);

        // A playlist URL has no channel ID, so don't look one up.
        $layout_data                  = $this->layout_data(!$is_playlist);
        $layout_data['is_playlist']   = $is_playlist;
        $layout_data['playlist_info'] = $playlist_info;

        // For playlist URLs the channel-info fetch returns a string error
        // ("No channel information found") because get_channel_info() targets
        // channel URLs. Pro's youtube_carousel_layout dereferences this as
        // an array, so feed it a synthetic shape sourced from playlist_info.
        if ($is_playlist) {
            $layout_data['get_channel_info'] = [
                'snippet' => [
                    'title' => !empty($playlist_info['channel_title']) ? $playlist_info['channel_title'] : (!empty($playlist_info['title']) ? $playlist_info['title'] : ''),
                    'thumbnails' => [
                        'default' => ['url' => !empty($playlist_info['thumbnail']) ? $playlist_info['thumbnail'] : ''],
                        'high'    => ['url' => !empty($playlist_info['thumbnail']) ? $playlist_info['thumbnail'] : ''],
                    ],
                ],
            ];
        }

        $channel_layout = 'layout-' . $layout;

        $gallery = YoutubeLayout::create_youtube_layout($gallery_args, $layout_data, $layout, $this->url);

        $main_iframe = '';
        // Queue layout renders its own leading player; gallery layout uses ep-first-video block.
        if (!empty($gallery->first_vid) && $layout === 'gallery') {
            $rel           = esc_url("https://www.youtube.com/embed/{$gallery->first_vid}?feature=oembed");
            $iframe_width  = esc_attr($params['maxwidth']);
            $iframe_height = esc_attr($params['maxheight']);
            $iframe_title  = Helper::esc_attr_no_shortcodes($title);
            $main_iframe   = "<div class='ep-first-video'><iframe width='{$iframe_width}' height='{$iframe_height}' src='{$rel}' frameborder='0' allow='accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture' allowfullscreen title='{$iframe_title}'></iframe></div>";
        }

        if (!empty($gallery->html)) {
            // Queue layout owns its own styling; skip the gallery/grid <style> block.
            $styles       = $layout === 'queue' ? '' : $this->styles($params, $this->getUrl());
            // Titles and channel names come from YouTube. The layouts encode
            // them field by field; this second pass also covers markup that
            // extensions print through the layout actions (#487). The gallery
            // markup has no <script>/<style>, so encoding all of it is safe.
            $html_content = $main_iframe . Helper::no_shortcodes($gallery->html) . ' ' . $styles;

            return [
                "title" => $title,
                "html"  => "<div class='ep-player-wrap $channel_layout'>$html_content</div>",
            ];
        }

        return [];
    }
    

    public function get_channel_info() {
        $api_key = $this->get_api_key();
        $channel_id = $this->getChannel($this->url);
        $channel_id = $channel_id['id'];

        // Nothing to look up (a playlist URL, or a handle that did not resolve).
        if ($channel_id === '' || $channel_id === null) {
            return 'No channel information found';
        }

        // Create a unique transient key based on the channel ID
        $transient_key = 'youtube_channel_info_' . $channel_id;

        // Attempt to get cached response. A failed lookup is cached as its
        // error string for a minute, like the playlist lookups, so a quota
        // outage or a bad key does not cost one more request per view.
        $channel_info = get_transient($transient_key);

        if ($channel_info === false) {
            // No cached response, make the API call
            $endpoint = "https://www.googleapis.com/youtube/v3/channels?part=snippet%2Cstatistics&id=" . rawurlencode($channel_id) . "&key=$api_key";
            $response = wp_remote_get($endpoint);

            if (is_wp_error($response)) {
                set_transient($transient_key, 'Error fetching channel info', MINUTE_IN_SECONDS);
                return 'Error fetching channel info';
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (empty($data['items'])) {
                set_transient($transient_key, 'No channel information found', MINUTE_IN_SECONDS);
                return 'No channel information found';
            }

            $channel_info = $data['items'][0];
            

            // Cache the response for 1 hour
            set_transient($transient_key, $channel_info, HOUR_IN_SECONDS);
        }

        if (!is_array($channel_info)) {
            return $channel_info;
        }

        // The gallery page AJAX only has the channel URL. Keep the channel
        // info it needs in a transient instead of an autoloaded option per URL.
        set_transient(self::channel_info_url_key($this->url), $channel_info, DAY_IN_SECONDS);

        return $channel_info;
        
    }

    private static function channel_info_url_key($url) {
        return 'ep_yt_channel_info_' . md5((string) $url);
    }

    /**
     * Channel info cached by get_channel_info() for a channel URL. Falls back
     * to the option older versions stored per URL.
     */
    private static function get_cached_channel_info_for_url($url) {
        $channel_info = get_transient(self::channel_info_url_key($url));
        if (is_array($channel_info)) {
            return $channel_info;
        }
        return get_option('youtube_channel_info_' . md5((string) $url));
    }

    
    public function get_layout() {
        $params = $this->getParams();
        return isset($params['ytChannelLayout']) ? $params['ytChannelLayout'] : '';
    }

    /**
     * Undocumented function
     *
     * @param array $options
     * @return object
     */
    public function get_gallery_page($options) {

        $nextPageToken = '';
        $prevPageToken = '';
        $gallobj       = new \stdClass();
        $options       = wp_parse_args($options, [
            'playlistId'  => '',
            'pageToken'   => '',
            'pagesize'    => $this->get_pagesize() ? $this->get_pagesize() : 6,
            'currentpage' => '',
            'columns'     => 3,
            'ytChannelLayout' => 'gallery',
            'thumbnail'   => 'medium',
            'gallery'     => true,
            'autonext'    => true,
            'thumbplay'   => true,
            'apiKey'      => $this->get_api_key(),
            'hideprivate' => '',
        ]);
        $options['pagesize'] = $options['pagesize'] > 50 ? 50 : $options['pagesize'];
        $options['pagesize'] = $options['pagesize'] < 1 ? 1 : $options['pagesize'];

        if (empty($options['apiKey'])) {
            $gallobj->html = $this->get_api_key_error_message();
            return $gallobj;
        }

        $query = [
            'part'       => 'snippet,status,contentDetails',
            'playlistId' => $options['playlistId'],
            'maxResults' => (int) $options['pagesize'],
            'key'        => $options['apiKey'],
        ];
        if ($options['pageToken'] != null) {
            $query['pageToken'] = $options['pageToken'];
        }
        $apiEndpoint = 'https://www.googleapis.com/youtube/v3/playlistItems?' . http_build_query($query);



        $transient_key          = 'ep_embed_youtube_channel_' . md5($apiEndpoint);
        $gallobj->transient_key = $transient_key;
        $jsonResult             = get_transient($transient_key);


        if (empty($jsonResult)) {
            $apiResult = wp_remote_get($apiEndpoint, array('timeout' => self::$curltimeout));
            if (is_wp_error($apiResult)) {
                $gallobj->html = $this->clean_api_error_html($apiResult->get_error_message(), true);
                return $gallobj;
            }
            $jsonResult = json_decode($apiResult['body']);
            
            if (empty($jsonResult->error)) {
                set_transient($transient_key, $jsonResult, MINUTE_IN_SECONDS * 20);
            }
            else{
                set_transient($transient_key, $jsonResult, 10);
            }
        }



        if (isset($jsonResult->error)) {
            if(!empty($jsonResult->error->errors[0]->reason) && $jsonResult->error->errors[0]->reason == 'playlistNotFound'){
                $gallobj->html = $this->clean_api_error_html(__('There is nothing on the playlist.', 'embedpress'));
                return $gallobj;
            }
            if (isset($jsonResult->error->message)) {
                $gallobj->html = $this->clean_api_error_html($jsonResult->error->message);
                return $gallobj;
            }
            $gallobj->html = $this->clean_api_error_html(__('Sorry, there may be an issue with your YouTube API key.', 'embedpress'));
            return $gallobj;
        }



        $resultsPerPage = $jsonResult->pageInfo->resultsPerPage;
        $totalResults = $jsonResult->pageInfo->totalResults;
        $totalPages = ceil($totalResults / $resultsPerPage);

        if (isset($jsonResult->nextPageToken)) {
            $nextPageToken = $jsonResult->nextPageToken;
        }

        if (isset($jsonResult->prevPageToken)) {
            $prevPageToken = $jsonResult->prevPageToken;
        }


        if (!empty($jsonResult->items) && is_array($jsonResult->items)) :
            if($options['gallery'] === "false"){
                $gallobj->html = "";
                if(count($jsonResult->items) === 1){
                    $gallobj->first_vid = $this->get_id($jsonResult->items[0]);
                }
                return $gallobj;
            }

            if(count($jsonResult->items) === 1 && empty($nextPageToken) && empty($prevPageToken)){
                $gallobj->first_vid = $this->get_id($jsonResult->items[0]);
                $gallobj->html = "";
                return $gallobj;
            }

            if (strpos($options['playlistId'], 'UU') === 0) {
                // sort only channels
                usort($jsonResult->items, array(self::class, 'compare_vid_date')); // sorts in place
            }
            
            ob_start();

            ?>

            <div class="ep-youtube__content__block"  data-unique-id="<?php echo wp_rand(); ?>">
                <div class="youtube__content__body">
                    <?php 
                     ?>

                    <div class="content__wrap">

                    <?php 

                                $data = $this->layout_data(false);


                                $channel_info = self::get_cached_channel_info_for_url($options['channel_url']);
                                $data['get_channel_info'] = is_array($channel_info) ? $channel_info : [];

                                $channelTitle = isset($channel_info['snippet']['title']) ? $channel_info['snippet']['title'] : null;
                                $channelThumb = isset($channel_info['snippet']['thumbnails']['high']['url']) ? $channel_info['snippet']['thumbnails']['high']['url'] : null;
                                $layout = self::resolve_layout($this->get_layout(), false);

                                echo YoutubeLayout::render_channel_items($layout, $jsonResult, $gallobj, $options, $data, $channelTitle, $channelThumb);

                        ?>
<!--                         
                        <?php foreach ($jsonResult->items as $item) : ?>
                            <?php
                            $privacyStatus = isset($item->status->privacyStatus) ? $item->status->privacyStatus : null;
                            $thumbnail = $this->get_thumbnail_url($item, $options['thumbnail'], $privacyStatus);
                            $vid = $this->get_id($item);
                            if (empty($gallobj->first_vid)) {
                                $gallobj->first_vid = $vid;
                            }
                            if ($privacyStatus == 'private' && $options['hideprivate']) {
                                continue;
                            }
                            ?>
                            <div class="item" data-vid="<?php echo $vid; ?>" data-vid-sig="<?php echo esc_attr(Helper::yt_video_sig($vid)); ?>">
                                <div class="thumb" style="background: <?php echo "url({$thumbnail}) no-repeat center"; ?>">
                                    <div class="play-icon">
                                        <img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS. 'images/youtube.svg'); ?>" alt="">
                                    </div>
                                </div>
                                <div class="body">
                                    <p><?php echo Helper::esc_html_no_shortcodes($item->snippet->title); ?></p>
                                </div>
                            </div>

                        <?php endforeach; ?> -->

                        <div class="item" style="height: 0"></div>
                    </div>


                    <?php 
                    $layout_args = YoutubeLayout::channel_layout_args(self::resolve_layout($this->get_layout(), false), '', $options, $data);

                    if ($totalPages > 1 && $layout_args['show_pagination']) : ?>
                        <div class="ep-youtube__content__pagination <?php echo (empty($prevPageToken) && empty($nextPageToken)) ? ' hide ' : ''; ?>">
                            <div
                                class="ep-prev" <?php echo empty($prevPageToken) ? ' style="display:none" ' : ''; ?>
                                data-playlistid="<?php echo esc_attr($options['playlistId']) ?>"
                                data-pagetoken="<?php echo esc_attr($prevPageToken) ?>"
                                data-pagesize="<?php echo intval($options['pagesize']) ?>"
                                data-ep-sig="<?php echo esc_attr(Helper::yt_page_sig($options['playlistId'], $prevPageToken, $options['pagesize'])) ?>"
                            >
                                <span><?php _e("Prev", "embedpress"); ?></span>
                            </div>
                            <div class="is_desktop_device ep-page-numbers <?php echo $totalPages > 1 ? '' : 'hide'; ?>">
                                <?php

                                    $numOfPages = $totalPages;
                                    $renderedEllipses = false;

                                    $currentPage = !empty($options['currentpage'])?$options['currentpage'] : 1;

                                    for($i = 1; $i<=$numOfPages; $i++)
                                    {
                                        //render pages 1 - 3
                                        if($i < 4) {
                                            //render link
                                            $is_current = $i == (int)$currentPage? "active__current_page" : "";

                                            echo wp_kses_post("<span class='page-number  $is_current' data-page='$i'>$i</span>");

                                        }

                                        //render current page number
                                        else if($i == (int)$currentPage) {
                                            //render link
                                            echo wp_kses_post('<span class="page-number active__current_page" data-page="'.$i.'">'.$i.'</span>');
                                            //reset ellipses
                                            $renderedEllipses = false;
                                        }

                                        //last page number
                                        else if ($i >= $numOfPages - 1) {
                                            //render link
                                            echo wp_kses_post('<span class="page-number" data-page="'.$i.'">'.$i.'</span>');
                                        }

                                        //make sure you only do this once per ellipses group
                                        else {
                                        if (!$renderedEllipses){
                                            print("...");
                                            $renderedEllipses = true;
                                        }
                                        }
                                    }
                                ?>

                            </div>

                            <div class="is_mobile_device ep-page-numbers <?php echo $totalPages > 1 ? '' : 'hide'; ?>">
                                <?php

                                    $numOfPages = $totalPages;
                                    $renderedEllipses = false;

                                    $currentPage = !empty($options['currentpage'])?$options['currentpage'] : 1;

                                    for($i = 1; $i<=$numOfPages; $i++)
                                    {

                                        //render current page number
                                    if($i == (int)$currentPage) {
                                            //render link
                                            echo wp_kses_post('<span class="page-number-mobile" data-page="'.$i.'">'.$i.'</span>');
                                            //reset ellipses
                                            $renderedEllipses = false;
                                        }

                                        //last page number
                                        else if ($i >= $numOfPages ) {
                                            //render link
                                            echo wp_kses_post('...<span class="page-number-mobile" data-page="'.$i.'">'.$i.'</span>');
                                        }
                                    }
                                ?>

                            </div>


                            <div
                                class="ep-next " <?php echo empty($nextPageToken) ? ' style="display:none" ' : ''; ?>
                                data-playlistid="<?php echo esc_attr($options['playlistId']) ?>"
                                data-pagetoken="<?php echo esc_attr($nextPageToken) ?>"
                                data-pagesize="<?php echo intval($options['pagesize']) ?>"
                                data-ep-sig="<?php echo esc_attr(Helper::yt_page_sig($options['playlistId'], $nextPageToken, $options['pagesize'])) ?>"
                            >
                                <span><?php _e("Next ", "embedpress"); ?> </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="ep-loader-wrap">
                        <div class="ep-loader"><img alt="loading" src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS. 'images/youtube/spin.gif'); ?>"></div>
                    </div>

                </div>
            </div>
            
            <?php
            $gallobj->html = ob_get_clean();
        else:
            $gallobj->html = $this->clean_api_error_html(__("There is nothing on the playlist.", 'embedpress'));
        endif;

        return $gallobj;
    }

    public function get_api_key_error_message(){
        return '<div>' . sprintf(__("EmbedPress: Please enter your YouTube API key at <a class='ep-link' href='%s' target='_blank' style='color: #5b4e96; text-decoration: none'>EmbedPress > Platforms > YouTube</a> to embed YouTube Channel.", "embedpress"), admin_url('?page=embedpress&page_type=youtube#api_key'))  . '</div>';
    }

    public function get_id($item){
        $vid = isset($item->snippet->resourceId->videoId) ? $item->snippet->resourceId->videoId : null;
        $vid = $vid ? $vid : (isset($item->id->videoId) ? $item->id->videoId : null);
        $vid = $vid ? $vid : (isset($item->id) ? $item->id : null);
        return $vid;
    }
    public function get_thumbnail_url($item, $quality, $privacyStatus) {
        $url = "";
        if ($privacyStatus == 'private') {
            $url = EMBEDPRESS_URL_ASSETS. 'images/youtube/private.png';
        } elseif (isset($item->snippet->thumbnails->{$quality}->url)) {
            $url = $item->snippet->thumbnails->{$quality}->url;
        } elseif (isset($item->snippet->thumbnails->medium->url)) {
            $url = $item->snippet->thumbnails->medium->url;
        } elseif (isset($item->snippet->thumbnails->default->url)) {
            $url = $item->snippet->thumbnails->default->url;
        } elseif (isset($item->snippet->thumbnails->high->url)) {
            $url = $item->snippet->thumbnails->high->url;
        } else {
            $url = EMBEDPRESS_URL_ASSETS. 'images/youtube/deleted-video-thumb.png';
        }
        return $url;
    }

    public function compare_vid_date($a, $b) {
        if ($a->snippet->publishedAt == $b->snippet->publishedAt) {
            return 0;
        }
        return ($a->snippet->publishedAt > $b->snippet->publishedAt) ? -1 : 1;
    }

    public function clean_api_error($raw_message) {
        return htmlspecialchars(strip_tags(preg_replace('@&key=[^& ]+@i', '&key=*******', $raw_message)));
    }

    public function clean_api_error_html($raw_message) {
        $clean_html = '';
        if ((defined('REST_REQUEST') && REST_REQUEST) || current_user_can('manage_options')) {
            $clean_html = '<div>' . __('EmbedPress: ', 'embedpress') . $this->clean_api_error($raw_message) . '</div>';
        }
        return $clean_html;
    }

    /** inline {@inheritdoc} */
    public function getFakeResponse() {        
        preg_match('~v=([a-z0-9_\-]+)~i', (string) $this->url, $matches);

        $embedUrl = 'https://www.youtube.com/embed/' . $matches['1'] . '?feature=oembed';

        $attr = [];
        $attr[] = 'width="{width}"';
        $attr[] = 'height="{height}"';
        $attr[] = 'src="' . esc_url($embedUrl) . '"';
        $attr[] = 'frameborder="0"';
        $attr[] = 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"';
        $attr[] = 'allowfullscreen';

        return [
            'type' => 'video',
            'provider_name' => 'Youtube',
            'provider_url' => 'https://www.youtube.com',
            'title' => 'Unknown title',
            'html' => '<iframe ' . implode(' ', $attr) . '></iframe>',
        ];
    }

    // public $num = 0;



    public $x = 0;

    public function styles($params, $url){

        $uniqid = '.ose-youtube.ose-uid-'.md5($url);

        ob_start();
        ?>
        <style>
        
        <?php
        $attributes_data = $params;

        $is_pagination = 'flex';

        $gap = '30';
        $columns = '';

        if (isset($attributes_data['ispagination']) && $attributes_data['ispagination']) {
            $is_pagination = 'none';
        }
        if(isset($attributes_data['gapbetweenvideos'])){
            $gap = $attributes_data['gapbetweenvideos'];
        }
        if(isset($attributes_data['columns'])){
            $columns = $attributes_data['columns'];
        }


        if(!empty($columns) && (int) $columns > 0){
            $repeatCol = 'repeat(auto-fit, minmax('.esc_html('calc('.(100 / (int) $columns).'% - '.$gap.'px)').', 1fr))';
        }
        else{
            $repeatCol = 'repeat(auto-fit, minmax(calc(250px - '.$gap.'px), 1fr))';
        }

        ?>
        <?php echo esc_attr($uniqid); ?> .ep-youtube__content__block .youtube__content__body .content__wrap:not(.youtube-carousel) {
            gap: <?php echo esc_html($gap); ?>px !important;
            margin-top: <?php echo esc_html($gap); ?>px !important;
            grid-template-columns: <?php echo $repeatCol; ?>;
        }
        <?php echo esc_attr($uniqid); ?> .ep-youtube__content__block .ep-youtube__content__pagination {
            display: <?php echo esc_html($is_pagination); ?>!important;
        }

        <?php echo esc_attr($uniqid); ?> .layout-list .ep-youtube__content__block .youtube__content__body .content__wrap{
            grid-template-columns: repeat(auto-fit, minmax(calc(100% - 30px), 1fr))!important;
        }

        @media (max-width: 420px) {
            <?php echo esc_attr($uniqid); ?> .ep-youtube__content__block .youtube__content__body .content__wrap:not(.youtube-carousel) {
                gap: 30px !important;
            }
        }

        <?php
            if($is_pagination){
                echo esc_attr($uniqid) ?> {
                    height: 100%!important;
                }
                <?php
            }
        ?>
        </style>
        <?php
        return ob_get_clean();
    }
}
