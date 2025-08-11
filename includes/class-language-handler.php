<?php
/**
 * Language Handler Class
 *
 * @package TAICS_Content_Assistant
 * @version 1.0.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Language_Handler {
    
    /**
     * Get all supported languages with flags and search terms
     */
    public function get_all_languages() {
        return array(
            array(
                'code' => 'en-US',
                'name' => 'English (United States)',
                'flag' => '🇺🇸',
                'search' => array('english', 'us', 'usa', 'united states', 'american')
            ),
            array(
                'code' => 'en-GB',
                'name' => 'English (United Kingdom)',
                'flag' => '🇬🇧',
                'search' => array('english', 'uk', 'britain', 'british', 'united kingdom')
            ),
            array(
                'code' => 'es-ES',
                'name' => 'Spanish (Spain)',
                'flag' => '🇪🇸',
                'search' => array('spanish', 'spain', 'español', 'es')
            ),
            array(
                'code' => 'es-MX',
                'name' => 'Spanish (Mexico)',
                'flag' => '🇲🇽',
                'search' => array('spanish', 'mexico', 'mexican', 'mx')
            ),
            array(
                'code' => 'fr-FR',
                'name' => 'French (France)',
                'flag' => '🇫🇷',
                'search' => array('french', 'france', 'français', 'fr')
            ),
            array(
                'code' => 'de-DE',
                'name' => 'German (Germany)',
                'flag' => '🇩🇪',
                'search' => array('german', 'germany', 'deutsch', 'de')
            ),
            array(
                'code' => 'it-IT',
                'name' => 'Italian (Italy)',
                'flag' => '🇮🇹',
                'search' => array('italian', 'italy', 'italiano', 'it')
            ),
            array(
                'code' => 'pt-BR',
                'name' => 'Portuguese (Brazil)',
                'flag' => '🇧🇷',
                'search' => array('portuguese', 'brazil', 'português', 'br')
            ),
            array(
                'code' => 'pt-PT',
                'name' => 'Portuguese (Portugal)',
                'flag' => '🇵🇹',
                'search' => array('portuguese', 'portugal', 'português', 'pt')
            ),
            array(
                'code' => 'ru-RU',
                'name' => 'Russian (Russia)',
                'flag' => '🇷🇺',
                'search' => array('russian', 'russia', 'русский', 'ru')
            ),
            array(
                'code' => 'zh-CN',
                'name' => 'Chinese (Simplified)',
                'flag' => '🇨🇳',
                'search' => array('chinese', 'china', '中文', 'cn', 'mandarin')
            ),
            array(
                'code' => 'zh-TW',
                'name' => 'Chinese (Traditional)',
                'flag' => '🇹🇼',
                'search' => array('chinese', 'taiwan', '中文', 'tw')
            ),
            array(
                'code' => 'ja-JP',
                'name' => 'Japanese (Japan)',
                'flag' => '🇯🇵',
                'search' => array('japanese', 'japan', '日本語', 'jp')
            ),
            array(
                'code' => 'ko-KR',
                'name' => 'Korean (South Korea)',
                'flag' => '🇰🇷',
                'search' => array('korean', 'korea', '한국어', 'kr')
            ),
            array(
                'code' => 'ar-SA',
                'name' => 'Arabic (Saudi Arabia)',
                'flag' => '🇸🇦',
                'search' => array('arabic', 'saudi', 'العربية', 'sa')
            ),
            array(
                'code' => 'hi-IN',
                'name' => 'Hindi (India)',
                'flag' => '🇮🇳',
                'search' => array('hindi', 'india', 'हिन्दी', 'in')
            ),
            array(
                'code' => 'nl-NL',
                'name' => 'Dutch (Netherlands)',
                'flag' => '🇳🇱',
                'search' => array('dutch', 'netherlands', 'nederlands', 'nl')
            ),
            array(
                'code' => 'sv-SE',
                'name' => 'Swedish (Sweden)',
                'flag' => '🇸🇪',
                'search' => array('swedish', 'sweden', 'svenska', 'se')
            ),
            array(
                'code' => 'da-DK',
                'name' => 'Danish (Denmark)',
                'flag' => '🇩🇰',
                'search' => array('danish', 'denmark', 'dansk', 'dk')
            ),
            array(
                'code' => 'no-NO',
                'name' => 'Norwegian (Norway)',
                'flag' => '🇳🇴',
                'search' => array('norwegian', 'norway', 'norsk', 'no')
            ),
            array(
                'code' => 'fi-FI',
                'name' => 'Finnish (Finland)',
                'flag' => '🇫🇮',
                'search' => array('finnish', 'finland', 'suomi', 'fi')
            ),
            array(
                'code' => 'pl-PL',
                'name' => 'Polish (Poland)',
                'flag' => '🇵🇱',
                'search' => array('polish', 'poland', 'polski', 'pl')
            ),
            array(
                'code' => 'cs-CZ',
                'name' => 'Czech (Czech Republic)',
                'flag' => '🇨🇿',
                'search' => array('czech', 'czechia', 'čeština', 'cz')
            ),
            array(
                'code' => 'sk-SK',
                'name' => 'Slovak (Slovakia)',
                'flag' => '🇸🇰',
                'search' => array('slovak', 'slovakia', 'slovenčina', 'sk')
            ),
            array(
                'code' => 'hu-HU',
                'name' => 'Hungarian (Hungary)',
                'flag' => '🇭🇺',
                'search' => array('hungarian', 'hungary', 'magyar', 'hu')
            ),
            array(
                'code' => 'ro-RO',
                'name' => 'Romanian (Romania)',
                'flag' => '🇷🇴',
                'search' => array('romanian', 'romania', 'română', 'ro')
            ),
            array(
                'code' => 'bg-BG',
                'name' => 'Bulgarian (Bulgaria)',
                'flag' => '🇧🇬',
                'search' => array('bulgarian', 'bulgaria', 'български', 'bg')
            ),
            array(
                'code' => 'hr-HR',
                'name' => 'Croatian (Croatia)',
                'flag' => '🇭🇷',
                'search' => array('croatian', 'croatia', 'hrvatski', 'hr')
            ),
            array(
                'code' => 'sr-RS',
                'name' => 'Serbian (Serbia)',
                'flag' => '🇷🇸',
                'search' => array('serbian', 'serbia', 'српски', 'rs', 'srbija')
            ),
            array(
                'code' => 'sl-SI',
                'name' => 'Slovenian (Slovenia)',
                'flag' => '🇸🇮',
                'search' => array('slovenian', 'slovenia', 'slovenščina', 'si')
            ),
            array(
                'code' => 'tr-TR',
                'name' => 'Turkish (Turkey)',
                'flag' => '🇹🇷',
                'search' => array('turkish', 'turkey', 'türkçe', 'tr')
            ),
            array(
                'code' => 'el-GR',
                'name' => 'Greek (Greece)',
                'flag' => '🇬🇷',
                'search' => array('greek', 'greece', 'ελληνικά', 'gr')
            ),
            array(
                'code' => 'he-IL',
                'name' => 'Hebrew (Israel)',
                'flag' => '🇮🇱',
                'search' => array('hebrew', 'israel', 'עברית', 'il')
            ),
            array(
                'code' => 'th-TH',
                'name' => 'Thai (Thailand)',
                'flag' => '🇹🇭',
                'search' => array('thai', 'thailand', 'ไทย', 'th')
            ),
            array(
                'code' => 'vi-VN',
                'name' => 'Vietnamese (Vietnam)',
                'flag' => '🇻🇳',
                'search' => array('vietnamese', 'vietnam', 'tiếng việt', 'vn')
            ),
            array(
                'code' => 'uk-UA',
                'name' => 'Ukrainian (Ukraine)',
                'flag' => '🇺🇦',
                'search' => array('ukrainian', 'ukraine', 'українська', 'ua')
            ),
            array(
                'code' => 'et-EE',
                'name' => 'Estonian (Estonia)',
                'flag' => '🇪🇪',
                'search' => array('estonian', 'estonia', 'eesti', 'ee')
            ),
            array(
                'code' => 'lv-LV',
                'name' => 'Latvian (Latvia)',
                'flag' => '🇱🇻',
                'search' => array('latvian', 'latvia', 'latviešu', 'lv')
            ),
            array(
                'code' => 'lt-LT',
                'name' => 'Lithuanian (Lithuania)',
                'flag' => '🇱🇹',
                'search' => array('lithuanian', 'lithuania', 'lietuvių', 'lt')
            ),
            array(
                'code' => 'is-IS',
                'name' => 'Icelandic (Iceland)',
                'flag' => '🇮🇸',
                'search' => array('icelandic', 'iceland', 'íslenska', 'is')
            ),
            array(
                'code' => 'mt-MT',
                'name' => 'Maltese (Malta)',
                'flag' => '🇲🇹',
                'search' => array('maltese', 'malta', 'malti', 'mt')
            ),
            array(
                'code' => 'ca-ES',
                'name' => 'Catalan (Spain)',
                'flag' => '🏴󠁥󠁳󠁣󠁴󠁿',
                'search' => array('catalan', 'catalunya', 'català', 'ca')
            ),
            array(
                'code' => 'eu-ES',
                'name' => 'Basque (Spain)',
                'flag' => '🏴󠁥󠁳󠁰󠁶󠁿',
                'search' => array('basque', 'euskera', 'euskera', 'eu')
            ),
            array(
                'code' => 'ga-IE',
                'name' => 'Irish (Ireland)',
                'flag' => '🇮🇪',
                'search' => array('irish', 'ireland', 'gaeilge', 'ie')
            ),
            array(
                'code' => 'cy-GB',
                'name' => 'Welsh (United Kingdom)',
                'flag' => '🏴󠁧󠁢󠁷󠁬󠁳󠁿',
                'search' => array('welsh', 'wales', 'cymraeg', 'cy')
            ),
            array(
                'code' => 'af-ZA',
                'name' => 'Afrikaans (South Africa)',
                'flag' => '🇿🇦',
                'search' => array('afrikaans', 'south africa', 'af')
            ),
            array(
                'code' => 'sw-KE',
                'name' => 'Swahili (Kenya)',
                'flag' => '🇰🇪',
                'search' => array('swahili', 'kenya', 'kiswahili', 'sw')
            ),
            array(
                'code' => 'id-ID',
                'name' => 'Indonesian (Indonesia)',
                'flag' => '🇮🇩',
                'search' => array('indonesian', 'indonesia', 'bahasa indonesia', 'id')
            ),
            array(
                'code' => 'ms-MY',
                'name' => 'Malay (Malaysia)',
                'flag' => '🇲🇾',
                'search' => array('malay', 'malaysia', 'bahasa melayu', 'ms')
            ),
            array(
                'code' => 'tl-PH',
                'name' => 'Filipino (Philippines)',
                'flag' => '🇵🇭',
                'search' => array('filipino', 'philippines', 'tagalog', 'tl')
            )
        );
    }
    
    /**
     * Get languages formatted for JavaScript
     */
    public function get_languages_for_js() {
        return $this->get_all_languages();
    }
    
    /**
     * Search languages by query
     */
    public function search_languages($query, $limit = 10) {
        if (empty($query)) {
            return array_slice($this->get_all_languages(), 0, $limit);
        }
        
        $query = strtolower($query);
        $languages = $this->get_all_languages();
        $matches = array();
        
        foreach ($languages as $language) {
            // Check if query matches any search terms
            $found = false;
            foreach ($language['search'] as $term) {
                if (strpos(strtolower($term), $query) !== false) {
                    $found = true;
                    break;
                }
            }
            
            // Also check language name and code
            if (!$found) {
                if (strpos(strtolower($language['name']), $query) !== false ||
                    strpos(strtolower($language['code']), $query) !== false) {
                    $found = true;
                }
            }
            
            if ($found) {
                $matches[] = $language;
            }
        }
        
        return array_slice($matches, 0, $limit);
    }
    
    /**
     * Get language by code
     */
    public function get_language_by_code($code) {
        $languages = $this->get_all_languages();
        
        foreach ($languages as $language) {
            if ($language['code'] === $code) {
                return $language;
            }
        }
        
        return null;
    }
    
    /**
     * Get language name for AI prompt
     */
    public function get_language_name_for_ai($code) {
        $language_map = array(
            'en-US' => 'English',
            'en-GB' => 'English',
            'es-ES' => 'Spanish',
            'es-MX' => 'Spanish',
            'fr-FR' => 'French',
            'de-DE' => 'German',
            'it-IT' => 'Italian',
            'pt-BR' => 'Portuguese',
            'pt-PT' => 'Portuguese',
            'ru-RU' => 'Russian',
            'zh-CN' => 'Chinese',
            'zh-TW' => 'Chinese',
            'ja-JP' => 'Japanese',
            'ko-KR' => 'Korean',
            'ar-SA' => 'Arabic',
            'hi-IN' => 'Hindi',
            'nl-NL' => 'Dutch',
            'sv-SE' => 'Swedish',
            'da-DK' => 'Danish',
            'no-NO' => 'Norwegian',
            'fi-FI' => 'Finnish',
            'pl-PL' => 'Polish',
            'cs-CZ' => 'Czech',
            'sk-SK' => 'Slovak',
            'hu-HU' => 'Hungarian',
            'ro-RO' => 'Romanian',
            'bg-BG' => 'Bulgarian',
            'hr-HR' => 'Croatian',
            'sr-RS' => 'Serbian',
            'sl-SI' => 'Slovenian',
            'tr-TR' => 'Turkish',
            'el-GR' => 'Greek',
            'he-IL' => 'Hebrew',
            'th-TH' => 'Thai',
            'vi-VN' => 'Vietnamese',
            'uk-UA' => 'Ukrainian',
            'et-EE' => 'Estonian',
            'lv-LV' => 'Latvian',
            'lt-LT' => 'Lithuanian',
            'is-IS' => 'Icelandic',
            'mt-MT' => 'Maltese',
            'ca-ES' => 'Catalan',
            'eu-ES' => 'Basque',
            'ga-IE' => 'Irish',
            'cy-GB' => 'Welsh',
            'af-ZA' => 'Afrikaans',
            'sw-KE' => 'Swahili',
            'id-ID' => 'Indonesian',
            'ms-MY' => 'Malay',
            'tl-PH' => 'Filipino'
        );
        
        return isset($language_map[$code]) ? $language_map[$code] : 'English';
    }
    
    /**
     * Get popular languages (most commonly used)
     */
    public function get_popular_languages() {
        $popular_codes = array(
            'en-US', 'en-GB', 'es-ES', 'fr-FR', 'de-DE',
            'it-IT', 'pt-BR', 'ru-RU', 'zh-CN', 'ja-JP',
            'ko-KR', 'ar-SA', 'hi-IN', 'nl-NL'
        );
        
        $languages = $this->get_all_languages();
        $popular = array();
        
        foreach ($popular_codes as $code) {
            foreach ($languages as $language) {
                if ($language['code'] === $code) {
                    $popular[] = $language;
                    break;
                }
            }
        }
        
        return $popular;
    }
    
    /**
     * Get languages by region
     */
    public function get_languages_by_region($region) {
        $regions = array(
            'europe' => array(
                'en-GB', 'fr-FR', 'de-DE', 'it-IT', 'es-ES',
                'pt-PT', 'nl-NL', 'sv-SE', 'da-DK', 'no-NO',
                'fi-FI', 'pl-PL', 'cs-CZ', 'sk-SK', 'hu-HU',
                'ro-RO', 'bg-BG', 'hr-HR', 'sr-RS', 'sl-SI',
                'tr-TR', 'el-GR', 'et-EE', 'lv-LV', 'lt-LT',
                'is-IS', 'mt-MT', 'ca-ES', 'eu-ES', 'ga-IE',
                'cy-GB', 'uk-UA'
            ),
            'asia' => array(
                'zh-CN', 'zh-TW', 'ja-JP', 'ko-KR', 'hi-IN',
                'th-TH', 'vi-VN', 'id-ID', 'ms-MY', 'tl-PH'
            ),
            'americas' => array(
                'en-US', 'es-MX', 'pt-BR', 'fr-FR'
            ),
            'africa' => array(
                'ar-SA', 'af-ZA', 'sw-KE'
            ),
            'middle_east' => array(
                'ar-SA', 'he-IL', 'tr-TR'
            )
        );
        
        if (!isset($regions[$region])) {
            return array();
        }
        
        $languages = $this->get_all_languages();
        $result = array();
        
        foreach ($regions[$region] as $code) {
            foreach ($languages as $language) {
                if ($language['code'] === $code) {
                    $result[] = $language;
                    break;
                }
            }
        }
        
        return $result;
    }
    
    /**
     * Validate language code
     */
    public function is_valid_language_code($code) {
        return $this->get_language_by_code($code) !== null;
    }
    
    /**
     * Get language statistics for AI providers
     */
    public function get_language_support_by_provider() {
        return array(
            'openai' => array(
                'total_languages' => 95,
                'quality' => 'excellent',
                'best_languages' => array('en-US', 'es-ES', 'fr-FR', 'de-DE', 'it-IT', 'pt-BR', 'ru-RU', 'zh-CN', 'ja-JP', 'ko-KR')
            ),
            'anthropic' => array(
                'total_languages' => 85,
                'quality' => 'excellent',
                'best_languages' => array('en-US', 'en-GB', 'es-ES', 'fr-FR', 'de-DE', 'it-IT', 'pt-BR', 'zh-CN', 'ja-JP')
            ),
            'google' => array(
                'total_languages' => 100,
                'quality' => 'very good',
                'best_languages' => array('en-US', 'es-ES', 'fr-FR', 'de-DE', 'it-IT', 'pt-BR', 'ru-RU', 'zh-CN', 'ja-JP', 'ko-KR', 'hi-IN', 'ar-SA')
            ),
            'deepseek' => array(
                'total_languages' => 50,
                'quality' => 'good',
                'best_languages' => array('en-US', 'zh-CN', 'ja-JP', 'ko-KR', 'es-ES', 'fr-FR', 'de-DE')
            ),
            'cohere' => array(
                'total_languages' => 75,
                'quality' => 'very good',
                'best_languages' => array('en-US', 'es-ES', 'fr-FR', 'de-DE', 'it-IT', 'pt-BR', 'nl-NL', 'pl-PL')
            )
        );
    }
    
    /**
     * Get localized content type names
     */
    public function get_localized_content_types($language_code) {
        $types = array(
            'en-US' => array(
                'post' => 'Blog Post',
                'page' => 'Page',
                'product' => 'Product Description',
                'review' => 'Review',
                'tutorial' => 'Tutorial',
                'news' => 'News Article'
            ),
            'es-ES' => array(
                'post' => 'Publicación de Blog',
                'page' => 'Página',
                'product' => 'Descripción de Producto',
                'review' => 'Reseña',
                'tutorial' => 'Tutorial',
                'news' => 'Artículo de Noticias'
            ),
            'fr-FR' => array(
                'post' => 'Article de Blog',
                'page' => 'Page',
                'product' => 'Description de Produit',
                'review' => 'Critique',
                'tutorial' => 'Tutoriel',
                'news' => 'Article de Presse'
            ),
            'de-DE' => array(
                'post' => 'Blog-Beitrag',
                'page' => 'Seite',
                'product' => 'Produktbeschreibung',
                'review' => 'Bewertung',
                'tutorial' => 'Anleitung',
                'news' => 'Nachrichtenartikel'
            ),
            'sr-RS' => array(
                'post' => 'Blog post',
                'page' => 'Stranica',
                'product' => 'Opis proizvoda',
                'review' => 'Recenzija',
                'tutorial' => 'Tutorijal',
                'news' => 'Vesti'
            )
        );
        
        // Default to English if language not found
        return isset($types[$language_code]) ? $types[$language_code] : $types['en-US'];
    }
    
    /**
     * Get default language from WordPress settings
     */
    public function get_wordpress_default_language() {
        $wp_locale = get_locale();
        
        // Convert WordPress locale to our format
        $locale_map = array(
            'en_US' => 'en-US',
            'en_GB' => 'en-GB',
            'es_ES' => 'es-ES',
            'es_MX' => 'es-MX',
            'fr_FR' => 'fr-FR',
            'de_DE' => 'de-DE',
            'it_IT' => 'it-IT',
            'pt_BR' => 'pt-BR',
            'pt_PT' => 'pt-PT',
            'ru_RU' => 'ru-RU',
            'zh_CN' => 'zh-CN',
            'zh_TW' => 'zh-TW',
            'ja' => 'ja-JP',
            'ko_KR' => 'ko-KR',
            'ar' => 'ar-SA',
            'hi_IN' => 'hi-IN',
            'nl_NL' => 'nl-NL',
            'sv_SE' => 'sv-SE',
            'da_DK' => 'da-DK',
            'nb_NO' => 'no-NO',
            'fi' => 'fi-FI',
            'pl_PL' => 'pl-PL',
            'cs_CZ' => 'cs-CZ',
            'sk_SK' => 'sk-SK',
            'hu_HU' => 'hu-HU',
            'ro_RO' => 'ro-RO',
            'bg_BG' => 'bg-BG',
            'hr' => 'hr-HR',
            'sr_RS' => 'sr-RS',
            'sl_SI' => 'sl-SI',
            'tr_TR' => 'tr-TR',
            'el' => 'el-GR',
            'he_IL' => 'he-IL',
            'th' => 'th-TH',
            'vi' => 'vi-VN',
            'uk' => 'uk-UA'
        );
        
        return isset($locale_map[$wp_locale]) ? $locale_map[$wp_locale] : 'en-US';
    }
}