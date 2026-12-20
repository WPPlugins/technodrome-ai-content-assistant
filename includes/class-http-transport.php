<?php
/**
 * TAICS HTTP Transport
 *
 * Central outbound HTTP helper for AI providers and provider model discovery.
 * Uses the WordPress HTTP API first so SSL verification, proxy settings, and
 * the bundled WordPress CA store remain active. A narrow IPv4 cURL retry is
 * used only after connection-level failures that commonly happen on shared hosting.
 *
 * @package TAICS_Content_Assistant
 * @version 4.9.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_HTTP_Transport {
    public static function post_json($url, array $payload, array $headers = array(), $timeout = 120) {
        $headers = array_merge(array('Content-Type' => 'application/json'), $headers);
        return self::request($url, array(
            'method' => 'POST',
            'headers' => $headers,
            'body' => wp_json_encode($payload),
            'timeout' => $timeout,
        ));
    }

    public static function get($url, array $headers = array(), $timeout = 20) {
        return self::request($url, array(
            'method' => 'GET',
            'headers' => $headers,
            'timeout' => $timeout,
        ));
    }

    public static function request($url, array $args = array()) {
        $args = wp_parse_args($args, array(
            'timeout' => 120,
            'sslverify' => true,
            'redirection' => 3,
            'headers' => array(),
        ));

        $response = wp_remote_request($url, $args);
        if (!is_wp_error($response) || !self::should_retry_ipv4($response)) {
            return $response;
        }

        $retry = self::request_with_ipv4_curl($url, $args);
        return $retry ? $retry : $response;
    }

    public static function decode_json_response($response, $provider_name) {
        if (is_wp_error($response)) {
            throw new Exception($provider_name . ' network error: ' . esc_html($response->get_error_message()));
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($status < 200 || $status >= 300) {
            $message = isset($data['error']['message']) ? $data['error']['message'] : ($data['message'] ?? wp_remote_retrieve_response_message($response));
            if (empty($message)) {
                $message = 'HTTP ' . $status;
            }
            throw new Exception($provider_name . ' API error (HTTP ' . $status . '): ' . wp_strip_all_tags((string) $message), $status);
        }

        if (!is_array($data)) {
            throw new Exception($provider_name . ' API error: invalid JSON response');
        }

        return $data;
    }

    private static function should_retry_ipv4($response) {
        if (!is_wp_error($response) || !function_exists('curl_init')) {
            return false;
        }
        $message = strtolower($response->get_error_message());
        foreach (array('could not resolve', 'failed to connect') as $needle) {
            if (strpos($message, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    private static function request_with_ipv4_curl($url, array $args) {
        $ch = curl_init($url);
        if (!$ch) {
            return false;
        }

        $headers = array();
        foreach ((array) $args['headers'] as $name => $value) {
            $headers[] = $name . ': ' . $value;
        }

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper(isset($args['method']) ? $args['method'] : 'GET'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int) $args['timeout']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(20, (int) $args['timeout']));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

        $ca_bundle = ABSPATH . WPINC . '/certificates/ca-bundle.crt';
        if (file_exists($ca_bundle)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca_bundle);
        }
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        if (isset($args['body']) && $args['body'] !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $args['body']);
        }
        if (defined('WP_PROXY_HOST') && WP_PROXY_HOST) {
            $proxy = WP_PROXY_HOST . (defined('WP_PROXY_PORT') && WP_PROXY_PORT ? ':' . WP_PROXY_PORT : '');
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
            if (defined('WP_PROXY_USERNAME') && WP_PROXY_USERNAME) {
                curl_setopt($ch, CURLOPT_PROXYUSERPWD, WP_PROXY_USERNAME . ':' . (defined('WP_PROXY_PASSWORD') ? WP_PROXY_PASSWORD : ''));
            }
        }

        $body = curl_exec($ch);
        if ($body === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return new WP_Error('taics_http_ipv4_retry_failed', $error);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return array(
            'headers' => array(),
            'body' => $body,
            'response' => array('code' => $status, 'message' => ''),
            'cookies' => array(),
            'filename' => null,
        );
    }
}
