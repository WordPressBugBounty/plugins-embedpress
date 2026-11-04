<?php

namespace EmbedPress\Includes\Classes;

use Embera\Http\HttpClientInterface;
use Exception;
use InvalidArgumentException;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Embera HTTP client backed by the WordPress HTTP API.
 *
 * Embera's default client (\Embera\Http\HttpClient) fetches oEmbed endpoints
 * directly with cURL/file_get_contents, so neither core's wp_http_validate_url()
 * nor EmbedPress's own pre_http_request guard (Helper::block_internal_http_requests)
 * ever sees those requests. Providers that build their endpoint from a slice of the
 * user-supplied URL (Didacte, MediaLab, Pitchhub, SlateApp) could therefore be steered
 * at an internal host. Routing the fetch through wp_safe_remote_get() restores both
 * layers of SSRF protection for oEmbed discovery.
 *
 * @since 4.7.1
 */
class WPRemoteHttpClient implements HttpClientInterface
{
    /**
     * @var array
     */
    protected $config = [];

    /**
     * @param array $config
     */
    public function __construct(array $config = [])
    {
        $this->setConfig($config);
    }

    /** inline {@inheritdoc} */
    public function setConfig(array $config = [])
    {
        $this->config = array_merge([
            'user_agent' => 'Mozilla/5.0 (compatible; EmbedPress; +https://embedpress.com)',
            'referer'    => '',
        ], $config);
    }

    /**
     * Executes the request through the WordPress HTTP API.
     *
     * wp_safe_remote_get() runs the URL through wp_http_validate_url() (which blocks
     * loopback and the RFC1918 ranges) and dispatches via WP_Http, so the
     * pre_http_request filter — including Helper::block_internal_http_requests() for the
     * link-local/CGNAT/benchmark ranges core misses — fires on this request and on every
     * redirect hop.
     *
     * @param string $url
     * @param array  $params
     * @return string
     *
     * @throws InvalidArgumentException when the url is malformed.
     * @throws Exception when the request fails or the response is empty/non-200.
     */
    public function fetch($url, array $params = [])
    {
        if (!filter_var($url, \FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException(sprintf('Invalid url %s', $url));
        }

        $args = [
            'timeout'     => 40,
            'redirection' => 5,
            'sslverify'   => true,
            'user-agent'  => $this->config['user_agent'],
        ];

        if (!empty($this->config['referer'])) {
            $args['headers'] = ['Referer' => $this->config['referer']];
        }

        $response = wp_safe_remote_get($url, $args);

        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message() . ' for ' . $url);
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body   = wp_remote_retrieve_body($response);

        if ($status !== 200 || '' === $body) {
            throw new Exception($status . ': Invalid response for ' . $url);
        }

        return $body;
    }
}
