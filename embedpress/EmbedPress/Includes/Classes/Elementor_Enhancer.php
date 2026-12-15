<?php

namespace EmbedPress\Includes\Classes;

use Elementor\Utils;
use SplMinHeap;
use EmbedPress\Includes\Classes\Helper;

class Elementor_Enhancer {
	
	public static function youtube( $embed, $setting ) {
		if ( isset( $setting['embedpress_pro_embeded_source'] ) && 'youtube' === $setting['embedpress_pro_embeded_source'] && isset( $embed->embed ) && preg_match( '/src=\"(.+?)\"/', $embed->embed, $match ) ) {

			$url_full = $match[1];
			$query = parse_url($url_full, PHP_URL_QUERY);
			if (!empty($query)) {
				parse_str($query, $params);
			} else {
				$params = [];
			}

			// Select and switcher values are not validated by Elementor on save,
			// so only accept the values the controls actually offer.
			$controls                 = isset( $setting['embedpress_pro_youtube_display_controls'] ) ? (string) $setting['embedpress_pro_youtube_display_controls'] : '1';
			$params['controls']       = in_array( $controls, [ '0', '1', '2' ], true ) ? $controls : '1';
			$annotations              = isset( $setting['embedpress_pro_youtube_display_video_annotations'] ) ? (string) $setting['embedpress_pro_youtube_display_video_annotations'] : '';
			$params['iv_load_policy'] = in_array( $annotations, [ 'yes', '1' ], true ) ? 1 : 3;
			$params['fs']             = ( $setting['embedpress_pro_youtube_enable_fullscreen_button'] === 'yes' ) ? 1 : 0;
			$params['rel']             = ( $setting['embedpress_pro_youtube_display_related_videos'] === 'yes' ) ? 1 : 0;
			$params['end']            = isset( $setting['embedpress_pro_youtube_end_time'] ) && '' !== $setting['embedpress_pro_youtube_end_time'] ? absint( $setting['embedpress_pro_youtube_end_time'] ) : '';
			$params['playsinline']    = 1;
			if ( $setting['embedpress_pro_youtube_auto_play'] === 'yes' ) {
				$params['autoplay'] = 1;
			}
			if (isset($setting['embedpress_pro_youtube_mute']) && $setting['embedpress_pro_youtube_mute'] === 'yes' ) {
				$params['mute'] = 1;
			}
			$params['start'] = isset( $setting['embedpress_pro_video_start_time'] ) && '' !== $setting['embedpress_pro_video_start_time'] ? absint( $setting['embedpress_pro_video_start_time'] ) : '';

			$color           = isset( $setting['embedpress_pro_youtube_progress_bar_color'] ) ? (string) $setting['embedpress_pro_youtube_progress_bar_color'] : 'red';
			$params['color'] = in_array( $color, [ 'red', 'white' ], true ) ? $color : 'red';

			$params = apply_filters('embedpress/elementor_enhancer_youtube', $params, $setting);

			preg_match( '/(.+)?\?/', $url_full, $url );
			if ( empty( $url) ) {
               return $embed;
			}
			$url = $url[1];

			// Reassemble the url with the new variables.
			// Every name and value is URL-encoded, so a setting (or a value added
			// by the filter above) can never leave the iframe's src attribute.
			$url_modified = $url . '?';
			foreach ( $params as $paramName => $paramValue ) {
				if ( is_array( $paramValue ) || is_object( $paramValue ) ) {
					continue;
				}
				$url_modified .= rawurlencode( (string) $paramName ) . '=' . rawurlencode( (string) $paramValue ) . '&';
			}
			// Replaces the old url with the new one.
			$embed->embed = str_replace( $url_full, rtrim( $url_modified, '&' ), $embed->embed );

			$embed = apply_filters('embedpress/elementor_enhancer_youtube_cta', $embed, $setting);

		}

		return $embed;
	}

	/**
	 * Custom Branding (logo + call-to-action) for Elementor embeds.
	 *
	 * Custom Branding is an EmbedPress Pro feature; free renders no branding.
	 * This method is kept only as a stable entry point for callers that still
	 * reference it. It does nothing itself and hands the embed to the
	 * `embedpress/branding/elementor_markup` filter, which EmbedPress Pro fills.
	 *
	 * @param object $embed         Embed object; `$embed->embed` holds the HTML.
	 * @param array  $settings      Elementor widget settings.
	 * @param string $provider_name Provider slug, e.g. 'youtube'.
	 * @return object
	 */
	public static function apply_cta_markup( $embed, $settings, $provider_name = '' ) {
		/**
		 * Filters an Elementor embed so a custom logo / CTA overlay can be added.
		 *
		 * @param object $embed         Embed object; `$embed->embed` holds the HTML.
		 * @param array  $settings      Elementor widget settings.
		 * @param string $provider_name Provider slug, e.g. 'youtube'.
		 */
		return apply_filters( 'embedpress/branding/elementor_markup', $embed, $settings, $provider_name );
	}

	public static function get_link_attributes( $url_control ) {
		$attributes = [];

		if ( ! empty( $url_control['url'] ) ) {
			$allowed_protocols = array_merge( wp_allowed_protocols(), [
				'skype',
				'viber',
			] );

			$attributes['href'] = esc_url( $url_control['url'], $allowed_protocols );
		}

		if ( ! empty( $url_control['is_external'] ) ) {
			$attributes['target'] = '_blank';
		}

		if ( ! empty( $url_control['nofollow'] ) ) {
			$attributes['rel'] = 'nofollow';
		}

		if ( ! empty( $url_control['custom_attributes'] ) ) {
			// Custom URL attributes should come as a string of comma-delimited key|value pairs
			$attributes = array_merge( $attributes, Utils::parse_custom_attributes( $url_control['custom_attributes'] ) );
		}

		return $attributes;
	}

	public static function vimeo( $embed, $setting ) {

		if ( ! isset( $embed->provider_name ) || strtoupper( $embed->provider_name ) !== 'VIMEO' || ! isset( $embed->embed ) || $setting['embedpress_pro_embeded_source'] !== 'vimeo' ) {
			return $embed;
		}
		preg_match( '/src=\"(.+?)\"/', $embed->embed, $match );
		$url_full = $match[1];
		$params   = [
			'color' => str_replace('#', '', isset($setting['embedpress_pro_vimeo_color']) ? $setting['embedpress_pro_vimeo_color'] : ''),
			'title'    => $setting['embedpress_pro_vimeo_display_title'] === 'yes' ? 1 : 0,
			'byline'   => $setting['embedpress_pro_vimeo_display_author'] === 'yes' ? 1 : 0,
			'portrait' => $setting['embedpress_pro_vimeo_avatar'] === 'yes' ? 1 : 0,
			'autopause' => 0,
		];
		if ( $setting['embedpress_pro_vimeo_auto_play'] === 'yes' ) {
			$params['autoplay'] = 1;
		}

		$params = apply_filters('embedpress/elementor_enhancer_vimeo', $params, $setting);
		

		// The oEmbed src is HTML-encoded (`?dnt=1&amp;app_id=...`). Stripping the
		// literal "dnt=1&" left "amp;app_id" behind as a parameter name, so Vimeo
		// never got app_id. Decode first, then drop dnt=1 as a real parameter.
		$url_modified = html_entity_decode( $url_full, ENT_QUOTES );
		parse_str( (string) wp_parse_url( $url_modified, PHP_URL_QUERY ), $vimeo_query );
		if ( isset( $vimeo_query['dnt'] ) && '1' === (string) $vimeo_query['dnt'] ) {
			$url_modified = remove_query_arg( 'dnt', $url_modified );
		}

		foreach ( $params as $param => $value ) {
			$url_modified = add_query_arg( $param, $value, $url_modified );
		}


		$url_modified .= '#t=' . $setting['embedpress_pro_video_start_time'];
		// Replaces the old url with the new one.
		$embed->embed = str_replace( $url_full, esc_url( $url_modified ), $embed->embed );

		$embed = apply_filters('embedpress/elementor_enhancer_vimeo_cta', $embed, $setting);

		return $embed;
	}

	public static function wistia( $embed, $setting ) {

		// echo '<pre>';
		// print_r($setting);
		// die;
		
		if ( ! isset( $embed->provider_name ) || (strtoupper( $embed->provider_name ) !== 'WISTIA, INC.' && strtoupper( $embed->provider_name ) !== 'WISTIA') || ! isset( $embed->embed ) || $setting['embedpress_pro_embeded_source'] !== 'wistia' ) {
			
			return $embed;
		}
		preg_match( '/src=\"(.+?)\"/', $embed->embed, $match );

		$url_full = $match[1];

		// Parse the url to retrieve all its info like variables etc.
		$query = parse_url( $embed->url, PHP_URL_QUERY );
		$url   = str_replace( '?' . $query, '', $url_full );

		if ($query !== null) {
			parse_str($query, $params);
		}

		// Set the class in the attributes
		$embed->attributes->class = str_replace( '{provider_alias}', 'wistia', $embed->attributes->class );
		$embed->embed             = str_replace( 'ose-wistia, inc.', 'ose-wistia', $embed->embed );

		// Embed Options
		$embedOptions                   = new \stdClass;
		$embedOptions->videoFoam        = false;
		$embedOptions->fullscreenButton = ( $setting['embedpress_pro_wistia_fullscreen_button'] === 'yes' );
		$embedOptions->smallPlayButton  = ( $setting['embedpress_pro_wistia_small_play_button'] === 'yes' );
		$embedOptions->autoPlay         = ( $setting['embedpress_pro_wistia_auto_play'] === 'yes' );
		$embedOptions->playerColor      = $setting['embedpress_pro_wistia_color'];
		$embedOptions->playbar          = ( $setting['embedpress_pro_wistia_playbar'] === 'yes' );
		if($setting['embedpress_pro_video_start_time']){
			$embedOptions->time             = $setting['embedpress_pro_video_start_time'];
		}

		$embedOptions = apply_filters('embedpress/elementor_enhancer_wistia', $embedOptions, $setting);


		// Plugins
		$pluginsBaseURL = plugins_url( '../assets/js/wistia/min', dirname( __DIR__ ) . '/embedpress-Wistia.php' );

		$pluginList = [];


		$embedOptions = apply_filters('embedpress/elementor_enhancer_wistia_captions', $embedOptions, $setting, $pluginList);
		// This filter's first argument is the options object, not the list, so
		// only run it when something is hooked (an empty run would return the
		// options object as the plugin list).
		if (has_filter('embedpress/elementor_enhancer_wistia_pluginlist')) {
			$pluginList = apply_filters('embedpress/elementor_enhancer_wistia_pluginlist', $embedOptions, $setting, $pluginList);
		}


		$embedOptions->plugin = $pluginList;
		$embedOptions         = json_encode( $embedOptions );

		// Get the video ID
		$videoId      = self::get_wistia_video_from_url( $embed->url );
		$shortVideoId = substr( $videoId, 0, 3 );

		// Responsive?

		$class = [
			'wistia_embed',
			'wistia_async_' . $videoId,
		];

		$attribs = [
			sprintf( 'id="wistia_%s"', $videoId ),
			sprintf( 'class="%s"', join( ' ', $class ) ),
			sprintf( 'style="width:%spx; height:%spx;"', $embed->attributes->{'data-width'}, $embed->attributes->{'data-height'} ),
		];

		$labels = [
			'watch_from_beginning'       => __( 'Watch from the beginning', 'embedpress-pro' ),
			'skip_to_where_you_left_off' => __( 'Skip to where you left off', 'embedpress-pro' ),
			'you_have_watched_it_before' => __( 'It looks like you\'ve watched<br />part of this video before!', 'embedpress-pro' ),
		];
		$labels = json_encode( $labels );

		preg_match( '/ose-uid-([a-z0-9]*)/', $embed->embed, $matches );
		$uid = $matches[1];

		$html         = "<div class=\"embedpress-wrapper ose-wistia ose-uid-{$uid} responsive\">";
		$html         .= '<script src="https://fast.wistia.com/assets/external/E-v1.js" async></script>';
		$html         .= "<script>window.pp_embed_wistia_labels = {$labels};</script>\n";
		$html         .= "<script>window._wq = window._wq || []; _wq.push({\"{$shortVideoId}\": {$embedOptions}});</script>\n";
		$html         .= '<div ' . join( ' ', $attribs ) . "></div>\n";
		$html         .= '</div>';
		$embed->embed = $html;

		$embed = apply_filters('embedpress/elementor_enhancer_wistia_cta', $embed, $setting);


		return $embed;
	}

	/**
	 * Get the Video ID from the URL
	 *
	 * @param string $url
	 *
	 * @return string
	 */
	public static function get_wistia_video_from_url( $url ) {
		// https://fast.wistia.com/embed/medias/xf1edjzn92.jsonp
		// https://ostraining-1.wistia.com/medias/xf1edjzn92
		preg_match( '#\/medias\\\?\/([a-z0-9]+)\.?#i', $url, $matches );

		$id = false;
		if ( isset( $matches[1] ) ) {
			$id = $matches[1];
		}

		return $id;
	}

	public static function soundcloud( $embed, $setting ) {

		if ( ! isset( $embed->provider_name ) || strtoupper( $embed->provider_name ) !== 'SOUNDCLOUD' || ! isset( $embed->embed ) || $setting['embedpress_pro_embeded_source'] !== 'soundcloud' ) {
			return $embed;
		}
		preg_match( '/src=\"(.+?)\"/', $embed->embed, $match );
		$url_full = $match[1];
		$params   = [
			'color'          => str_replace( '#', '', $setting['embedpress_pro_soundcloud_color'] ),
			'visual'         => $setting['embedpress_pro_soundcloud_visual'] === 'yes' ? 'true' : 'false',
			'auto_play'      => $setting['embedpress_pro_soundcloud_autoplay'] === 'yes' ? 'true' : 'false',
			'sharing'        => $setting['embedpress_pro_soundcloud_share_button'] === 'yes' ? 'true' : 'false',
			'show_comments'  => $setting['embedpress_pro_soundcloud_comments'] === 'yes' ? 'true' : 'false',
			'show_artwork'   => $setting['embedpress_pro_soundcloud_artwork'] === 'yes' ? 'true' : 'false',
			'show_playcount' => $setting['embedpress_pro_soundcloud_play_count'] === 'yes' ? 'true' : 'false',
			'show_user'      => $setting['embedpress_pro_soundcloud_user_name'] === 'yes' ? 'true' : 'false',
			'buying'         => 'false',
			'download'       => 'false',
		];

		$params = apply_filters('embedpress/elementor_enhancer_soundcloud', $params, $setting);	

		$url_modified = $url_full;
		foreach ( $params as $param => $value ) {
			$url_modified = add_query_arg( $param, $value, $url_modified );
		}

		// Replaces the old url with the new one.
		$embed->embed = str_replace( $url_full, $url_modified, $embed->embed );
		if ( 'false' === $params['visual'] ) {
			$embed->embed = str_replace( 'height="400"', 'height="200 !important"', $embed->embed );
		}

		return $embed;
	}

	public static function dailymotion( $embed, $setting ) {
		if ( ! isset( $embed->provider_name ) || strtoupper( $embed->provider_name ) !== 'DAILYMOTION' || ! isset( $embed->embed ) || $setting['embedpress_pro_embeded_source'] !== 'dailymotion' ) {
			return $embed;
		}

		// The upstream Embera provider hard-codes `http://www.dailymotion.com/embed/...`,
		// which HTTPS pages block as mixed content. Match the page scheme, as
		// Feature_Enhancer::enhance_dailymotion() does for the block and shortcode.
		$scheme       = is_ssl() ? 'https' : 'http';
		$embed->embed = preg_replace( '#https?://www\.dailymotion\.com#', $scheme . '://www.dailymotion.com', $embed->embed );

		preg_match( '/src=\"(.+?)\"/', $embed->embed, $match );

		if (isset($match[1])) {
			$url_full = $match[1];
		} else {
			$url_full = null;
		}

		$params   = [
			'ui-highlight'         => str_replace( '#', '', $setting['embedpress_pro_dailymotion_control_color'] ),
			'start'                => isset( $setting['embedpress_pro_video_start_time'] ) ? (int) $setting['embedpress_pro_video_start_time'] : 0,
			'mute'                 => $setting['embedpress_pro_dailymotion_mute'] === 'yes' ? 1 : 0,
			'autoplay'             => $setting['embedpress_pro_dailymotion_autoplay'] === 'yes' ? 1 : 0,
			'controls'             => $setting['embedpress_pro_dailymotion_player_control'] === 'yes' ? 1 : 0,
			'ui-start-screen-info' => $setting['embedpress_pro_dailymotion_video_info'] === 'yes' ? 1 : 0,
			'endscreen-enable'     => 0,
		];

		if ( $setting['embedpress_pro_dailymotion_play_on_mobile'] === 'yes' ) {
			$params['playsinline'] = 1;
		}

		$params = apply_filters('embedpress/elementor_enhancer_dailymotion', $params, $setting);

		$url_modified = $url_full;
		foreach ( $params as $param => $value ) {
			$url_modified = add_query_arg( $param, $value, $url_modified );
		}
		$embed->embed = str_replace( $url_full, $url_modified, $embed->embed );

		$embed = apply_filters('embedpress/elementor_enhancer_dailymotion_cta', $embed, $setting);

		return $embed;
	}

	public static function twitch( $embed_content, $settings ) {
		if ( ! isset( $embed_content->embed ) || $settings['embedpress_pro_embeded_source'] !== 'twitch' ) {
			return $embed_content;
		}
		if (is_object($embed_content)) {
			$embed_content_array = (array) $embed_content;
			$e = current($embed_content_array);
		} else {
			$e = current($embed_content); // Assuming it's already an array
		}

		if ( ! isset( $e['provider_name'] ) || strtoupper( $e['provider_name'] ) !== 'TWITCH' ) {
            return $embed_content;
		}
		$time        = '0h0m0s';
		$type        = isset( $e['type'] ) ? $e['type'] : '';
		$content_id  = isset( $e['content_id'] ) ? $e['content_id'] : '';
		$channel     = 'channel' === $type ? $content_id : '';
		$video       = 'video' === $type ? $content_id : '';
		$full_screen = ( 'yes' === $settings['embedpress_pro_fs'] ) ? 'true' : 'false';
		$autoplay    = ( 'yes' === $settings['embedpress_pro_twitch_autoplay'] ) ? 'true' : 'false';
		$layout      = 'video';
		$width  = isset($settings['width']['size']) ? (int) $settings['width']['size'] : 600;  // Default to 0 if not set
		$height = isset($settings['height']['size']) ? (int) $settings['height']['size'] : 340; // Default to 0

		if ( ! empty( $settings['embedpress_pro_video_start_time'] ) ) {
			$ta   = explode( ':', gmdate( "G:i:s", $settings['embedpress_pro_video_start_time'] ) );
			$h    = $ta[0] . 'h';
			$m    = ( $ta[1] * 1 ) . 'm';
			$s    = ( $ta[2] * 1 ) . 's';
			$time = $h . $m . $s;
		}
		$muted = ( 'yes' === $settings['embedpress_pro_twitch_mute'] ) ? 'true' : 'false';
		$theme = !empty($settings['embedpress_pro_twitch_theme']) ? esc_attr($settings['embedpress_pro_twitch_theme']) : 'dark';
	

		$layout = apply_filters('embedpress/elementor_enhancer_twitch', 'video', $settings);


		$url      = "https://embed.twitch.tv?autoplay={$autoplay}&channel={$channel}&height={$height}&layout={$layout}&migration=true&muted={$muted}&theme={$theme}&time={$time}&video={$video}&width={$width}&allowfullscreen={$full_screen}";

		$pars_url = wp_parse_url( get_site_url() );
		$url      = ! empty( $pars_url['host'] ) ? $url . '&parent=' . $pars_url['host'] : $url;

		preg_match( '/src=\"(.+?)\"/', $embed_content->embed, $match );
		$url_full             = $match[1];
		$embed_content->embed = str_replace( $url_full, $url, $embed_content->embed );

		$embed_content = apply_filters('embedpress/elementor_enhancer_twitch_cta', $embed_content, $settings);


		return $embed_content;
	}

	public static function spotify( $embed, $setting ) {
		if ( ! isset( $embed->provider_name ) || strtolower( $embed->provider_name ) !== 'spotify' || ! isset( $embed->embed ) ) {
			return $embed;
		}
		preg_match( '/src=\"(.+?)\"/', $embed->embed, $match );
		$url_full     = $match[1];
		$modified_url = str_replace( 'playlist-v2', 'playlist', $url_full );
		if ( $setting['embedpress_pro_embeded_source'] == 'spotify' ) {
			// apply elementor related mod
			if ( isset( $setting['spotify_theme'] ) ) {
				if ( strpos( $modified_url, '?' ) !== false ) {
					$modified_url .= '&theme=' . sanitize_text_field( $setting['spotify_theme'] );
				} else {
					$modified_url .= '?theme=' . sanitize_text_field( $setting['spotify_theme'] );
				}
			}
		}

		$embed->embed = str_replace( $url_full, $modified_url, $embed->embed );

		return $embed;
	}
}