<?php

namespace EmbedPress\Providers;

use Embera\Provider\ProviderAdapter;
use Embera\Provider\ProviderInterface;
use Embera\Url;

(defined('ABSPATH') && defined('EMBEDPRESS_IS_LOADED')) or die("No direct script access allowed.");

/**
 * Entity responsible to support Calendly embeds.
 *
 * @package     EmbedPress
 * @subpackage  EmbedPress/Providers
 * @author      EmbedPress <help@embedpress.com>
 * @copyright   Copyright (C) 2023 WPDeveloper. All rights reserved.
 * @license     GPLv3 or later
 * @since       1.0.0
 */
class Calendly extends ProviderAdapter implements ProviderInterface
{
    /** inline {@inheritdoc} */
    protected static $hosts = ["calendly.com"];
    /**
     * Method that verifies if the embed URL belongs to Calendly.
     *
     * @param Url $url
     * @return  boolean
     * @since   1.0.0
     *
     */

      /** inline {@inheritdoc} */
    /** @var array Array with allowed params for the current Provider */
    protected $allowedParams = [
        'cEmbedType',
        'calendlyData',
        'hideCookieBanner',
        'hideEventTypeDetails',
        'cBackgroundColor',
        'cTextColor',
        'cButtonLinkColor',
        'cPopupButtonText',
        'cPopupButtonBGColor',
        'cPopupButtonTextColor',
        'cPopupLinkText'
    ];


    /** inline {@inheritdoc} */
    protected $httpsSupport = true;

    public function getAllowedParams(){
        return $this->allowedParams;
    }

    /**
     * WordPress lowercases shortcode attribute names, so `[embedpress
     * cEmbedType="popup_button"]` arrives as `cembedtype`. Map the lowercase
     * keys back to the camelCase ones the block and Elementor widget use (#521).
     *
     * @return array
     */
    public function getParams()
    {
        $params = parent::getParams();

        foreach ($this->allowedParams as $canon) {
            $lower = strtolower($canon);
            if (!isset($params[$canon]) && isset($this->config[$lower])) {
                $params[$canon] = $this->config[$lower];
            }
        }

        return $params;
    }

    public function validateUrl(Url $url)
    {
        return  (bool) preg_match(
            "/^https:\/\/calendly\.com\/[a-zA-Z0-9_-]+\/.*/",
            (string) $url
        );
    }

    public function validateCalendly($url)
    {
        return  (bool) preg_match(
            "/^https:\/\/calendly\.com\/[a-zA-Z0-9_-]+\/.*/",
            (string) $url
        );
    }

    /**
     * This method fakes an Oembed response.
     *
     * @since   1.0.0
     *
     * @return  array
     */
    public function fakeResponse()
    {
        $params = $this->getParams();

        $parameters = array();

        if (!empty($params['calendlyData']) && $params['calendlyData'] !== 'false') {
            $parameters['calendlyData'] = 1;
        }

        if (!empty($params['hideCookieBanner']) && $params['hideCookieBanner'] !== 'false') {
            $parameters['hide_gdpr_banner'] = 1;
        }

        if (!empty($params['hideEventTypeDetails']) && $params['hideEventTypeDetails'] !== 'false') {
            $parameters['hide_event_type_details'] = 1;
        }

        if (!empty($params['cBackgroundColor']) && $params['cBackgroundColor'] !== 'false') {
            $parameters['background_color'] = ltrim($params['cBackgroundColor'], '#');
        }

        if (!empty($params['cTextColor']) && $params['cTextColor'] !== 'false') {
            $parameters['text_color'] = ltrim($params['cTextColor'], '#');
        }
        
        if (!empty($params['cButtonLinkColor']) && $params['cButtonLinkColor'] !== 'false') {
            $parameters['primary_color'] = ltrim($params['cButtonLinkColor'], '#');
        }
        
        $query_string = http_build_query($parameters);

        $src_url = $this->url.'?'.$query_string;


        $cButtonLinkColor = !empty($params['cButtonLinkColor']) ? $params['cButtonLinkColor'] : '';
        $cPopupButtonText = !empty($params['cPopupButtonText']) ? $params['cPopupButtonText'] : '';
        $cPopupButtonBGColor = !empty($params['cPopupButtonBGColor']) ? self::sanitize_color($params['cPopupButtonBGColor']) : '';

        $cPopupButtonTextColor = !empty($params['cPopupButtonTextColor']) ? self::sanitize_color($params['cPopupButtonTextColor']) : '';

        $cPopupLinkText = !empty($params['cPopupLinkText']) ? $params['cPopupLinkText'] : '';

        
        $width = isset($this->config['maxwidth']) ? $this->config['maxwidth'] : 600;
        $height = isset($this->config['maxheight']) ? $this->config['maxheight'] : 350;

        // The shortcode has no embed type by default; render inline like the
        // block and the Elementor widget do (#521).
        $cEmbedType = (!empty($params['cEmbedType']) && in_array($params['cEmbedType'], ['inline', 'popup_button'], true)) ? $params['cEmbedType'] : 'inline';
        
        // Check if the url is already converted to the embed format  
        if ($this->validateCalendly($src_url)) {
            
            if($cEmbedType == 'inline'){
                $html =    '<script type="text/javascript" src="https://assets.calendly.com/assets/external/widget.js" async></script>
                <link href="https://assets.calendly.com/assets/external/widget.css" rel="stylesheet">
                <div class="calendly-inline-widget" data-url="'.esc_url($src_url).'" style="min-width:'. esc_attr( $width ).'px;height:'.esc_attr($height).'px;"></div>';
            }
            else if($cEmbedType == 'popup_button'){
                // JSON-encode the config so no value can end its string or the <script>.
                $badge_config = wp_json_encode([
                    'url'       => esc_url_raw($src_url),
                    'text'      => esc_html($cPopupButtonText),
                    'color'     => $cPopupButtonBGColor,
                    'textColor' => $cPopupButtonTextColor,
                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
                $html = '<!-- Calendly badge widget begin -->
                <link href="https://assets.calendly.com/assets/external/widget.css" rel="stylesheet">
                <script src="https://assets.calendly.com/assets/external/widget.js" type="text/javascript" async></script>
                
                <script type="text/javascript">window.onload = function() { Calendly.initBadgeWidget(' . $badge_config . '); }</script>';

                if (class_exists('Elementor\Plugin')) {
                    if (\Elementor\Plugin::$instance->editor->is_edit_mode() && $cEmbedType === 'popup_button') {
                        $html = $html .'
                            <div class="elementor-cbutton-preview-wrapper">
                                <h4 class="cbutton-preview-text">Preview Popup Button</h4>
                                <div style="position: static" class="calendly-badge-widget">
                                    <div class="calendly-badge-content" style="color: ' . esc_attr($cPopupButtonTextColor) . '; background: ' . esc_attr($cPopupButtonBGColor) . ';">' . esc_html( $cPopupButtonText ) . '</div>
                                </div>
                            </div>
                        ';
                    } 
                }
                
            }
            else{
                $html = '';

            }
            
        } else {
            $html = '';
        }


        


        return [
            'type'          => 'rich',
            'provider_name' => 'Calendly',
            'provider_url'  => 'https://calendly.com',
            'title'         => 'Unknown title',
            'html'          => $html,
        ];
    }
    /**
     * Keep a popup-button colour only when it looks like a CSS colour
     * (hex with or without #, rgb()/rgba()/hsl()/hsla(), or a colour name).
     *
     * @param mixed $color
     * @return string The colour, or '' when it is not one.
     */
    private static function sanitize_color($color)
    {
        $color = trim((string) $color);
        if (preg_match('/^#?(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)
            || preg_match('/^(?:rgba?|hsla?)\(\s*[0-9.,%\s\/deg]+\)$/i', $color)
            || preg_match('/^[a-z]{3,20}$/i', $color)) {
            return $color;
        }
        return '';
    }

    /** inline @inheritDoc */
    public function modifyResponse(array $response = [])
    {
        return $this->fakeResponse();
    }
}
