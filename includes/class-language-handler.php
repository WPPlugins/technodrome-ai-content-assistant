<?php
/**
 * Language Handler Class
 *
 * @package TAICS_Content_Assistant
 * @version 2.5.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Language_Handler {

    /**
     * Get supported languages
     */
    public static function get_supported_languages() {
        return array(
            'en-US' => 'English (US)',
            'en-GB' => 'English (UK)',
            'sr-RS' => 'Serbian',
            'hr-HR' => 'Croatian',
            'de-DE' => 'German',
            'fr-FR' => 'French',
            'es-ES' => 'Spanish',
            'ru-RU' => 'Russian',
            'zh-CN' => 'Chinese (Simplified)',
            'zh-TW' => 'Chinese (Traditional)',
            'ja-JP' => 'Japanese',
            'pt-BR' => 'Portuguese (Brazil)',
            'pt-PT' => 'Portuguese (Portugal)',
            'it-IT' => 'Italian',
            'tr-TR' => 'Turkish',
            'ar-SA' => 'Arabic',
            'nl-NL' => 'Dutch',
            'pl-PL' => 'Polish',
            'cs-CZ' => 'Czech',
            'sk-SK' => 'Slovak',
            'hu-HU' => 'Hungarian',
            'ro-RO' => 'Romanian',
            'bg-BG' => 'Bulgarian',
            'sl-SI' => 'Slovenian',
            'el-GR' => 'Greek',
            'he-IL' => 'Hebrew',
            'ko-KR' => 'Korean',
            'fi-FI' => 'Finnish',
            'sv-SE' => 'Swedish',
            'da-DK' => 'Danish',
            'no-NO' => 'Norwegian',
            'lt-LT' => 'Lithuanian',
            'lv-LV' => 'Latvian',
            'et-EE' => 'Estonian',
            'uk-UA' => 'Ukrainian',
            'hi-IN' => 'Hindi',
            'vi-VN' => 'Vietnamese',
            'th-TH' => 'Thai',
            'is-IS' => 'Icelandic',
            'mt-MT' => 'Maltese'
        );
    }

    /**
     * Validate language code
     */
    public static function is_valid($code) {
        return array_key_exists($code, self::get_supported_languages());
    }

    /**
     * Get language name
     */
    public static function get_name($code) {
        $languages = self::get_supported_languages();
        return isset($languages[$code]) ? $languages[$code] : 'Unknown';
    }

    /**
     * Get languages formatted for JavaScript
     * 
     * @return array Languages in key-value format
     */
    public function get_languages_for_js() {
        $languages = self::get_supported_languages();
        $flags = array(
            'en-US' => '🇺🇸',
            'en-GB' => '🇬🇧',
            'sr-RS' => '🇷🇸',
            'hr-HR' => '🇭🇷',
            'de-DE' => '🇩🇪',
            'fr-FR' => '🇫🇷',
            'es-ES' => '🇪🇸',
            'ru-RU' => '🇷🇺',
            'zh-CN' => '🇨🇳',
            'zh-TW' => '🇹🇼',
            'ja-JP' => '🇯🇵',
            'pt-BR' => '🇧🇷',
            'pt-PT' => '🇵🇹',
            'it-IT' => '🇮🇹',
            'tr-TR' => '🇹🇷',
            'ar-SA' => '🇸🇦',
            'nl-NL' => '🇳🇱',
            'pl-PL' => '🇵🇱',
            'cs-CZ' => '🇨🇿',
            'sk-SK' => '🇸🇰',
            'hu-HU' => '🇭🇺',
            'ro-RO' => '🇷🇴',
            'bg-BG' => '🇧🇬',
            'sl-SI' => '🇸🇮',
            'el-GR' => '🇬🇷',
            'he-IL' => '🇮🇱',
            'ko-KR' => '🇰🇷',
            'fi-FI' => '🇫🇮',
            'sv-SE' => '🇸🇪',
            'da-DK' => '🇩🇰',
            'no-NO' => '🇳🇴',
            'lt-LT' => '🇱🇹',
            'lv-LV' => '🇱🇻',
            'et-EE' => '🇪🇪',
            'uk-UA' => '🇺🇦',
            'hi-IN' => '🇮🇳',
            'vi-VN' => '🇻🇳',
            'th-TH' => '🇹🇭',
            'is-IS' => '🇮🇸',
            'mt-MT' => '🇲🇹'
        );
        $js_languages = array();

        foreach ($languages as $code => $name) {
            $js_languages[] = array(
                'code' => $code,
                'name' => $name,
                'flag' => isset($flags[$code]) ? $flags[$code] : ''
            );
        }

        return $js_languages;
    }
}

