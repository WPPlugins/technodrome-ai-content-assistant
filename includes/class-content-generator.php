<?php
/**
 * Content Generator Class - FINAL CLEAN VERSION
 *
 * @package TAICS_Content_Assistant
 * @version 2.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-generation-guard.php';

class TAICS_Content_Generator {

    /**
     * Singleton instance holder
     */
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * v6.0.3: the three generation modes; anything else becomes 'ai_only'.
     */
    public static function normalize_mode($mode) {
        $mode = (string) $mode;
        return in_array($mode, array('ai_with_video_url_context', 'ai_with_video_channel_context', 'ai_with_video_context'), true) ? $mode : 'ai_only';
    }

    /**
     * Generate content based on provider
     */
    public static function generate($args) {
        // v6.0.3: three modes. Old profiles with ai_with_rules / rules_only (or an
        // empty value) use "AI", which applies the Content Rules when they are filled.
        $args['generation_mode'] = self::normalize_mode($args['generation_mode'] ?? 'ai_only');
        // v4.0.0: For video context mode, topic is derived from video metadata
        // Check if we have video context metadata which will provide the topic
        $generation_mode = $args['generation_mode'] ?? 'ai_only';
        $is_video_context_mode = ($generation_mode === 'ai_with_video_context' || $generation_mode === 'ai_with_video_url_context' || $generation_mode === 'ai_with_video_channel_context');
        
        if (!$is_video_context_mode && empty($args['topic'])) {
            throw new Exception(esc_html__('Topic is required', 'technodrome-ai-content-assistant'));
        }

        // For video context mode, topic should be set from video metadata in AJAX handler
        // But if somehow it's still empty, try to use video context title
        if ($is_video_context_mode && empty($args['topic'])) {
            if (!empty($args['video_context_metadata']['title'])) {
                $args['topic'] = $args['video_context_metadata']['title'];
            } elseif (!empty($args['video_context_metadata']['video_url'])) {
                $args['topic'] = $args['video_context_metadata']['video_url'];
            } else {
                throw new Exception(esc_html__('Video context metadata is required for video context mode', 'technodrome-ai-content-assistant'));
            }
        }

        if (empty($args['active_profile_id'])) {
            throw new Exception(esc_html__('Active profile ID is required.', 'technodrome-ai-content-assistant'));
        }

        // Load profile settings based on the active profile ID
        require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
        $profile_manager = new TAICS_Profile_Manager();
        $profile = $profile_manager->get_profile(intval($args['active_profile_id']));

        if (empty($profile)) {
            throw new Exception(esc_html__('Could not load settings for the specified profile.', 'technodrome-ai-content-assistant'));
        }
        
        // The profile itself is the array of settings
        $generation_args = $profile;
        $generation_args['topic'] = sanitize_text_field($args['topic']);
        $generation_args['publish'] = ($args['publish'] ?? false) === true;
        $generation_args['generation_mode'] = self::normalize_mode($args['generation_mode'] ?? $generation_args['generation_mode'] ?? 'ai_only');
        
        // v4.0.3: Pass video context data to generation
        if (!empty($args['video_url'])) {
            $generation_args['video_url'] = $args['video_url'];
        }
        if (!empty($args['video_context_metadata'])) {
            $generation_args['video_context_metadata'] = $args['video_context_metadata'];
        }
        if (!empty($args['video_channel_metadata'])) {
            $generation_args['video_channel_metadata'] = $args['video_channel_metadata'];
        }
        // v4.0.7 FIX: Proslijedi channel_videos i channel_description za Mode 5
        if (!empty($args['channel_videos'])) {
            $generation_args['channel_videos'] = $args['channel_videos'];
        }
        if (!empty($args['channel_description'])) {
            $generation_args['channel_description'] = $args['channel_description'];
        }
        // v4.1.5: Pass video description for richer AI context
        if (!empty($args['video_description'])) {
            $generation_args['video_description'] = $args['video_description'];
        }

        // CRITICAL FIX v3.4.2: Merge photos, videos, layout_template, and web_sources from AJAX args
        // These may have been updated from the frontend and shouldn't be lost
        if (!empty($args['photos'])) {
            $generation_args['photos'] = $args['photos'];
        }
        if (!empty($args['videos'])) {
            $generation_args['videos'] = $args['videos'];
        }
        if (!empty($args['layout_template'])) {
            if (!isset($generation_args['layout_template'])) {
                $generation_args['layout_template'] = [];
            }
            $generation_args['layout_template'] = array_merge(
                $generation_args['layout_template'],
                $args['layout_template']
            );
        }
        if (!empty($args['web_sources'])) {
            $generation_args['content_rules']['web_sources'] = $args['web_sources'];
        }

        $provider = sanitize_key($profile['ai_settings']['ai_provider'] ?? 'demo');
        if (!empty($args['provider']) && $args['provider'] !== $provider) {
            throw new RuntimeException('Provider changed. Save the active profile before generating.');
        }
        if (!empty($args['model'])) {
            $generation_args['ai_settings']['ai_model'] = $args['model'];
        }
        $generation_args['ai_provider'] = $provider;
        $generation_args['api_key'] = trim((string) ($profile['ai_settings']['api_key'] ?? ''));
        $generation_args['ai_image'] = $args['ai_image'] ?? [];
        $generation_args['generate_ai_image'] = ($args['generate_ai_image'] ?? '') === '1';
        if ($generation_args['generate_ai_image'] && (!in_array($provider, ['openai', 'google'], true) || !current_user_can('upload_files'))) {
            throw new RuntimeException('AI image unavailable for this provider or user. Switch AI Image off to continue.');
        }
        $generation_args['status'] = $generation_args['publish'] ? 'publish' : (($args['status'] ?? '') === 'pending' ? 'pending' : 'draft');
        self::check_permissions($generation_args);
        $guard = new TAICS_Generation_Guard();
        $generation_args['_guard'] = $guard;
        $user = get_current_user_id();
        try {
            if (!empty($args['request_id'])) {
                $guard->claim(['request', $user, $args['request_id']], DAY_IN_SECONDS);
            }
            if (!empty($args['_job_key'])) {
                $job = $args['_job_key'];
                $guard->claim(['job', $job], DAY_IN_SECONDS);
                if (get_posts(['post_type' => ['post', 'page'], 'post_status' => array_keys(get_post_stati()),
                    'meta_key' => '_taics_job_key', 'meta_value' => $job, 'fields' => 'ids', 'numberposts' => 1])) {
                    throw new RuntimeException('This job has already generated an article.');
                }
                $generation_args['_job_key'] = $job;
                $generation_args['photos'] = $profile['layout_template']['photos'] ?? [];
                $generation_args['videos'] = $profile['layout_template']['videos'] ?? [];
            }
            $topic = TAICS_Generation_Guard::topic($generation_args['topic']);
            if ($topic === '') {
                throw new RuntimeException('Enter an article topic.');
            }
            $guard->claim(['topic', $user, (int) $args['active_profile_id'], $topic], 60);
            TAICS_Generation_Progress::step('prepare');
            $result = $provider === 'demo' ? self::generate_enhanced_demo_content($generation_args)
                : self::generate_ai_content($generation_args);
            $result['status'] = get_post_status($result['post_id']);
            $result['published'] = $result['status'] === 'publish';
            return $result;
        } finally {
            $guard->release();
        }
    }

    private static function check_permissions($args) {
        $type = ($args['type'] ?? '') === 'page' ? 'pages' : 'posts';
        if (!current_user_can('edit_' . $type) || ($args['publish'] && !current_user_can('publish_' . $type))) {
            throw new RuntimeException('Insufficient permissions for the requested article status.');
        }
    }

    public static function run_as_owner($owner, array $args) {
        $previous = get_current_user_id();
        try {
            $owner = (int) $owner;
            if (!$owner || !get_userdata($owner)) {
                throw new RuntimeException('Missing job owner.');
            }
            wp_set_current_user($owner);
            $profile = get_user_meta($owner, TAICS_Profile_Manager::PROFILE_META_PREFIX . (int) $args['active_profile_id'], true);
            if (is_string($profile)) {
                $profile = json_decode($profile, true);
            }
            if (empty($profile['ai_settings']['ai_provider'])) {
                throw new RuntimeException('Save the profile before using automatic generation.');
            }
            return self::generate($args);
        } finally {
            wp_set_current_user($previous);
        }
    }

    private static function request_text($class, $provider, &$args) {
        require_once __DIR__ . '/class-model-manager.php';
        $model = TAICS_Model_Manager::migrate($args['model'], $provider);
        $models = array_merge([$model], TAICS_Model_Manager::alternatives($provider, $model));
        foreach ($models as $index => $model) {
            $args['model'] = $model;
            if ($index) {
                TAICS_Generation_Progress::step('fallback');
            }
            try {
                $content = $class::generate($args);
                if (!is_string($content) || trim(wp_strip_all_tags($content)) === '') {
                    throw new RuntimeException('No article text returned by ' . $model);
                }
                $content = wp_kses_post($content);
                if (trim(wp_strip_all_tags($content)) === '') {
                    throw new RuntimeException('No usable article text returned.');
                }
                return $content;
            } catch (Exception $e) {
                $message = $e->getMessage();
                if (!isset($models[$index + 1]) || !in_array($e->getCode(), [400, 404, 410], true)
                    || preg_match('/quota|billing|credit|rate limit|permission|auth|api.key|access|timeout|balance/i', $message)
                    || !preg_match('/model.{0,100}(not.found|does not exist|unavailable|retired|decommissioned|no longer supported)|unknown model/i', $message)) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Generate enhanced demo content with smart templates
     */
    private static function generate_enhanced_demo_content($args) {
        TAICS_Generation_Progress::step('demo');
        usleep(wp_rand(500000, 1500000));
        $topic = sanitize_text_field($args['topic']);
        $language = sanitize_text_field($args['language'] ?? 'en-US');
        $length = sanitize_text_field($args['content_length'] ?? 'medium');
        $content_type = sanitize_text_field($args['content_type'] ?? 'blog');
        
        $category = self::analyze_topic($topic);
        $content = self::generate_smart_demo_content($topic, $category, $length, $language);
        $content = self::insert_images_into_content($content, $args); // Insert images
        $content = self::insert_videos_into_content($content, $args); // Insert videos - THIS WAS MISSING!

        // v3.8.0: Conditional demo notice based on user preference
        $show_credits = get_user_meta(get_current_user_id(), 'taics_show_credits', true) !== '0';
        if ($show_credits) {
            $content .= self::get_demo_notice();
        }

        $title = ucfirst(trim($topic));
        $post_id = self::create_post($title, $content, $args);
        
        return array(
            'post_id' => $post_id,
            'title' => $title,
            'word_count' => str_word_count(wp_strip_all_tags($content)),
            'type' => $args['type'] ?? 'post',
            'tone' => $args['tone'] ?? 'professional',
            'language' => $language,
            'published' => $args['publish'] ?? false,
            'provider' => 'demo-enhanced',
            'demo_mode' => true
        );
    }

    /**
     * Analyze topic to determine content category
     */
    private static function analyze_topic($topic) {
        $topic_lower = strtolower($topic);
        
        if (preg_match('/\b(grad|city|town|village|mesto|mjesto|location|destination|country|region|area|territory|municipality|district|province|county|state|republic|federation|capital|metropolis|settlement)\b/i', $topic_lower) ||
            preg_match('/\b(zvornik|beograd|zagreb|sarajevo|podgorica|skopje|ljubljana|novi sad|split|rijeka|osijek|tuzla|zenica|mostar|banja luka|kragujevac|nis|subotica)\b/i', $topic_lower) ||
            preg_match('/\b(serbia|croatia|bosnia|montenegro|macedonia|slovenia|srbija|hrvatska|bosna|crna gora|makedonija|slovenija|herzegovina|vojvodina|kosovo|dalmatia|slavonija|istra)\b/i', $topic_lower)) {
            return 'geography';
        }
        
        if (preg_match('/\b(ai|artificial intelligence|technology|software|app|digital|computer|internet|blockchain|crypto|programming|coding|web|mobile|startup|tech|innovation|automation|data|analytics|cloud|cybersecurity)\b/i', $topic_lower)) {
            return 'technology';
        }
        
        if (preg_match('/\b(health|fitness|medical|nutrition|diet|exercise|wellness|mental health|healthcare|medicine|treatment|therapy|disease|prevention|recovery|immune|vitamin|supplement)\b/i', $topic_lower)) {
            return 'health';
        }
        
        if (preg_match('/\b(business|marketing|sales|entrepreneurship|finance|investment|economy|startup|company|corporate|leadership|management|strategy|revenue|profit|growth|productivity)\b/i', $topic_lower)) {
            return 'business';
        }
        
        if (preg_match('/\b(education|learning|school|university|teaching|course|training|skill|knowledge|study|academic|research|student|teacher|curriculum)\b/i', $topic_lower)) {
            return 'education';
        }
        
        return 'general';
    }
    
    /**
     * Generate smart demo content
     */
    private static function generate_smart_demo_content($topic, $category, $length, $language) {
        $content = '';
        
        $language_map = self::get_language_map();
        $language_name = isset($language_map[$language]) ? $language_map[$language] : 'English';
        
        $intros = array(
            'geography' => array(
                'sr-RS' => "Grad {topic} predstavlja značajno mesto koje ima bogatu istoriju i kulturu, privlačeći posetioce svojom prirodnom lepotom i istorijskim nasleđem.",
                'en-US' => "The city of {topic} represents a significant location with rich history and culture, attracting visitors with its natural beauty and historical heritage.",
                'default' => "The location of {topic} holds special significance with its unique characteristics, cultural heritage, and natural attractions."
            ),
            'technology' => array(
                'sr-RS' => "U današnjem brzo razvijajućem digitalnom svetu, {topic} je postalo transformacijska snaga koja menja način na koji pristupamo tehnologiji i rešavamo probleme.",
                'en-US' => "In today's rapidly evolving digital landscape, {topic} has emerged as a transformative force that's reshaping how we interact with technology and approach problem-solving.",
                'default' => "In the modern technological world, {topic} represents an important development that influences how we work and solve challenges."
            ),
            'health' => array(
                'sr-RS' => "Razumevanje {topic} postalo je veoma važno za održavanje optimalnog zdravlja i dobrobiti u našem modernom načinu života.",
                'en-US' => "Understanding {topic} has become increasingly crucial for maintaining optimal health and well-being in our modern lifestyle.",
                'default' => "Understanding {topic} is important for health and wellness in today's world."
            ),
            'business' => array(
                'sr-RS' => "U konkurentnom poslovnom okruženju danas, {topic} predstavlja strateška prilika za organizacije koje traže održiv rast i tržišno liderstvo.",
                'en-US' => "In the competitive business environment of today, {topic} represents a strategic opportunity for organizations seeking sustainable growth and market leadership.",
                'default' => "In business today, {topic} represents important opportunities for growth and success."
            ),
            'education' => array(
                'sr-RS' => "Značaj {topic} u obrazovnom razvoju ne može se preceniti, jer pruža osnovno znanje neophodno za lični i profesionalni uspeh.",
                'en-US' => "The importance of {topic} in educational development cannot be overstated, as it provides foundational knowledge essential for personal and professional success.",
                'default' => "The importance of {topic} in education provides essential knowledge for personal and professional development."
            ),
            'general' => array(
                'sr-RS' => "Istraživanje višestruke prirode {topic} otkriva uvide koji su fascinantni i praktično vredni za svakodnevnu primenu.",
                'en-US' => "Exploring the multifaceted nature of {topic} reveals insights that are both fascinating and practically valuable for everyday application.",
                'default' => "Exploring {topic} reveals interesting insights that have practical value."
            )
        );
        
        $category_intros = $intros[$category] ?? $intros['general'];
        $intro_text = '';
        
        if (isset($category_intros[$language])) {
            $intro_text = $category_intros[$language];
        } elseif (isset($category_intros['en-US'])) {
            $intro_text = $category_intros['en-US'];
        } else {
            $intro_text = $category_intros['default'];
        }
        
        $intro = str_replace('{topic}', $topic, $intro_text);
        $content .= "<p><strong>{$intro}</strong></p>\n\n";

        if ($length === 'short') {
            $content .= self::generate_short_demo_content($topic, $category, $language);
        } elseif ($length === 'long' || $length === 'extended') {
            $content .= self::generate_long_demo_content($topic, $category, $language);
        } else {
            $content .= self::generate_medium_demo_content($topic, $category, $language);
        }

        return $content;
    }
    
    /**
     * Generate short demo content (400 words)
     */
    private static function generate_short_demo_content($topic, $category, $language) {
        $content = '';
        
        $sections = array(
            'geography' => array(
                'sr-RS' => array(
                    "Istorijski značaj {topic} seže daleko u prošlost, a kroz vekove je ovaj grad bio svedok mnogih važnih događaja. Njegova strateška pozicija čini ga važnim centrom trgovine i kulture.",
                    "Prirodne lepote koje okružuju {topic} privlače turiste iz celog sveta. Reka, planine i zelene površine stvaraju savršenu kombinaciju za odmor i rekreaciju.",
                    "Današnji {topic} kombinuje tradicionalnu arhitekturu sa modernim sadržajima, pružajući stanovnicima i posetiocima jedinstveno iskustvo."
                ),
                'en-US' => array(
                    "The historical significance of {topic} extends deep into the past, and through the centuries this location has witnessed many important events and developments.",
                    "The natural beauty surrounding {topic} attracts visitors from around the world, offering perfect combinations of landscapes and recreational opportunities.",
                    "Today's {topic} combines traditional architecture with modern amenities, providing residents and visitors with a unique experience."
                )
            ),
            'technology' => array(
                'sr-RS' => array(
                    "Nedavni razvoji u oblasti {topic} pokazali su izuzetne mogućnosti za rešavanje složenih izazova. Ključne inovacije uključuju poboljšano korisničko iskustvo i optimizaciju performansi.",
                    "Praktične primene {topic} prostiru se kroz više industrija, od zdravstva i finansija do obrazovanja i zabave.",
                    "Gledajući unapred, {topic} je pozicionirano da igra još važniju ulogu u digitalnoj transformaciji."
                ),
                'en-US' => array(
                    "Recent developments in {topic} have demonstrated remarkable potential for solving complex challenges.",
                    "The practical applications of {topic} extend across multiple industries, from healthcare and finance to education and entertainment.",
                    "Looking ahead, {topic} is positioned to play an even more crucial role in digital transformation initiatives."
                )
            ),
            'health' => array(
                'sr-RS' => array(
                    "Benefiti {topic} za opšte zdravlje podržani su opsežnim istraživanjima i kliničkim dokazima.",
                    "Implementacija {topic} u dnevne rutine ne zahteva drastične promene načina života.",
                    "Zdravstveni profesionalci sve više preporučuju {topic} kao deo sveobuhvatnih strategija za wellness."
                ),
                'en-US' => array(
                    "The benefits of {topic} for overall wellness are supported by extensive research and clinical evidence.",
                    "Implementing {topic} into daily routines doesn't require dramatic lifestyle changes.",
                    "Healthcare professionals increasingly recommend {topic} as part of comprehensive wellness strategies."
                )
            )
        );
        
        $default_sections = array(
            "The significance of {topic} becomes apparent when examining its impact across different contexts and applications.",
            "Key aspects of {topic} include foundational principles, practical applications, and measurable outcomes.",
            "As we continue to explore {topic}, new opportunities emerge for innovation and improvement."
        );
        
        $section_content = array();
        if (isset($sections[$category]) && isset($sections[$category][$language])) {
            $section_content = $sections[$category][$language];
        } elseif (isset($sections[$category]) && isset($sections[$category]['en-US'])) {
            $section_content = $sections[$category]['en-US'];
        } else {
            $section_content = $default_sections;
        }

        foreach ($section_content as $paragraph) {
            $text = str_replace('{topic}', $topic, $paragraph);
            $content .= "<p>{$text}</p>\n\n";
        }

        $conclusions = array(
            'sr-RS' => "Zaključno, {topic} predstavlja i priliku i odgovornost za kontinuiran rast i razvoj.",
            'en-US' => "In conclusion, {topic} represents both an opportunity and a responsibility for continued growth and development.",
            'default' => "In conclusion, {topic} offers important opportunities for future development."
        );
        
        $conclusion_text = isset($conclusions[$language]) ? $conclusions[$language] : $conclusions['en-US'];
        $conclusion = str_replace('{topic}', $topic, $conclusion_text);
        $content .= "<p><strong>{$conclusion}</strong></p>\n\n";

        return $content;
    }

    /**
     * Generate medium demo content (650 words)
     */
    private static function generate_medium_demo_content($topic, $category, $language) {
        $content = '';

        $sections = array(
            'geography' => array(
                'sr-RS' => array(
                    'Istorijski kontekst' => "Kroz vekove, {topic} je igrao značajnu ulogu u regionu. Njegova strateška pozicija i kulturno nasleđe čine ga važnim centrom koji privlači pažnju istoričara i turista.",
                    'Prirodne karakteristike' => "Geografski položaj {topic} odlikuju reke, planine i bogata vegetacija koja stvara jedinstven prirodni ambijent pogodan za različite aktivnosti.",
                    'Savremeni razvoj' => "Danas {topic} kombinuje očuvanje tradicije sa modernim potrebama, pružajući stanovnicima i posetiocima kvalitetne usluge i sadržaje.",
                    'Budućnost i mogućnosti' => "Planovi za razvoj {topic} uključuju investicije u infrastrukturu, turizam i očuvanje prirodnog nasleđa."
                ),
                'en-US' => array(
                    'Historical Context' => "Throughout the centuries, {topic} has played a significant role in the region, with its strategic position and cultural heritage making it an important center.",
                    'Natural Features' => "The geographical location of {topic} is characterized by rivers, mountains, and rich vegetation creating a unique natural environment.",
                    'Modern Development' => "Today, {topic} combines preservation of tradition with modern needs, providing quality services and amenities.",
                    'Future Prospects' => "Development plans for {topic} include investments in infrastructure, tourism, and preservation of natural heritage."
                )
            )
        );
        
        $default_sections = array(
            'sr-RS' => array(
                'Osnove i pozadina' => "Razumevanje {topic} zahteva ispitivanje osnovnih principa i faktora koji su doprineli njegovoj trenutnoj važnosti.",
                'Trenutne primene' => "Danas, {topic} utiče na različite sektore i nastavlja da se razvija sa tehnološkim napretkom.",
                'Strategije implementacije' => "Uspešna primena {topic} uključuje sistematsko planiranje i kontinuirano praćenje rezultata.",
                'Buduće implikacije' => "Gledajući unapred, {topic} predstavlja i prilike i izazove koji će oblikovati buduće razvoje."
            ),
            'en-US' => array(
                'Foundation and Background' => "Understanding {topic} requires examining its core principles and the factors that have contributed to its current importance.",
                'Current Applications' => "Today, {topic} influences various sectors and continues to evolve with technological advances.",
                'Implementation Strategies' => "Successful application of {topic} involves systematic planning and continuous monitoring of results.",
                'Future Implications' => "Looking ahead, {topic} presents both opportunities and challenges that will shape future developments."
            )
        );

        $section_content = array();
        if (isset($sections[$category]) && isset($sections[$category][$language])) {
            $section_content = $sections[$category][$language];
        } elseif (isset($default_sections[$language])) {
            $section_content = $default_sections[$language];
        } else {
            $section_content = $default_sections['en-US'];
        }

        foreach ($section_content as $heading => $paragraph) {
            $processed_heading = str_replace('{topic}', $topic, $heading);
            $processed_text = str_replace('{topic}', $topic, $paragraph);
            $content .= "<h2>{$processed_heading}</h2>\n";
            $content .= "<p>{$processed_text}</p>\n\n";
        }

        return $content;
    }

    /**
     * Generate long demo content (1000+ words)
     */
    private static function generate_long_demo_content($topic, $category, $language) {
        $content = '';

        $sections = array(
            'geography' => array(
                'sr-RS' => array(
                    'Geografski položaj i prirodne karakteristike' => "Grad {topic} se nalazi na strategijski važnoj lokaciji koja je kroz istoriju određivala njegov razvoj i značaj.",
                    'Istorijski razvoj i kulturno nasleđe' => "Bogata istorija {topic} seže kroz različite periode, ostavljajući trajna obeležja u arhitekturi i kulturi.",
                    'Ekonomski razvoj i privredne aktivnosti' => "Privredni život {topic} zasniva se na kombinaciji tradicionalnih i savremenih ekonomskih aktivnosti.",
                    'Demografske karakteristike' => "Stanovništvo {topic} čini raznorvrsnu zajednicu sa bogatim kulturnim identitetom.",
                    'Turističke atrakcije i sadržaji' => "Turistička ponuda {topic} uključuje prirodne lepote, istorijske spomenike i savremene sadržaje.",
                    'Infrastruktura i saobraćaj' => "Saobraćajna povezanost {topic} omogućava lako pristupanje i povezivanje sa drugim centrima.",
                    'Budućnost i planovi razvoja' => "Vizija razvoja {topic} uključuje održive projekte koji čuvaju identitet grada."
                )
            )
        );

        $default_sections = array(
            'sr-RS' => array(
                'Sveobuhvatan pregled' => "Oblast {topic} obuhvata više dimenzija i zahteva temeljno ispitivanje da se razume njen pun obim.",
                'Istorijski kontekst' => "Razvoj {topic} odražava menjanje prioriteta i mogućnosti kroz vreme.",
                'Trenutno stanje' => "Današnje primene {topic} demonstriraju praktičnu vrednost u različitim kontekstima.",
                'Tehnički aspekti' => "Razumevanje osnovnih mehanizama {topic} pruža uvid u efikasnost i ograničenja.",
                'Praktične primene' => "Implementacije u stvarnom svetu pokazuju fleksibilnost {topic}.",
                'Izazovi i mogućnosti' => "Kao i svaki značajan razvoj, {topic} predstavlja i prepreke i mogućnosti.",
            ),
            'en-US' => array(
                'Comprehensive Overview' => "The field of {topic} encompasses multiple dimensions and requires thorough examination.",
                'Historical Context' => "The development of {topic} reflects changing priorities and capabilities over time.",
                'Current State' => "Present-day applications of {topic} demonstrate practical value across various contexts.",
                'Technical Aspects' => "Understanding the underlying mechanisms of {topic} provides insight into effectiveness.",
                'Practical Applications' => "Real-world implementations showcase the versatility of {topic}.",
                'Challenges and Opportunities' => "Like any significant development, {topic} presents both obstacles and possibilities.",
                'Future Outlook' => "Emerging trends suggest continued growth and innovation in {topic}."
            )
        );

        $section_content = array();
        if (isset($sections[$category]) && isset($sections[$category][$language])) {
            $section_content = $sections[$category][$language];
        } elseif (isset($default_sections[$language])) {
            $section_content = $default_sections[$language];
        } else {
            $section_content = $default_sections['en-US'];
        }

        foreach ($section_content as $heading => $paragraph) {
            $processed_heading = str_replace('{topic}', $topic, $heading);
            $processed_text = str_replace('{topic}', $topic, $paragraph);
            $content .= "<h2>{$processed_heading}</h2>\n";
            $content .= "<p>{$processed_text}</p>\n\n";
        }

        return $content;
    }

    /**
     * Get demo notice
     */
    private static function get_demo_notice() {
        return "\n\n<div class=\"taics-demo-notice\">" .
               "<p class=\"taics-demo-notice-title\"><strong>Enhanced Demo Content</strong></p>" .
               "<p class=\"taics-demo-notice-text\">This content was generated using Technodrome AI's Enhanced Demo System with smart templates and contextual analysis. For real AI-powered content generation with your custom settings, configure an AI provider with your API key.</p>" .
               "</div>";
    }

    /**
     * Generate content using AI provider - FIXED all escaping issues
     */
    private static function generate_ai_content($args) {
        require_once plugin_dir_path(__FILE__) . 'class-ai-providers.php';

        $ai_provider = strtolower($args['ai_provider']);
        $api_key = $args['api_key'] ?? ''; // <<< THIS LINE FIXES THE BUG
        
        if (empty($api_key)) {
            throw new Exception(esc_html__('API key is required for AI provider', 'technodrome-ai-content-assistant'));
        }
        
        $class = 'TAICS_Provider_' . ucfirst($ai_provider);

        if (!class_exists($class)) {
            /* translators: %s: AI provider name. */
            throw new Exception(sprintf(esc_html__('Unsupported AI provider: %s', 'technodrome-ai-content-assistant'), esc_html($ai_provider)));
        }

        // Correctly map data from the loaded profile structure ($args)
        $ai_args = array(
            'topic'                   => $args['topic'] ?? '',
            'language'                => $args['language'] ?? 'en-US',
            'model'                   => $args['ai_settings']['ai_model'] ?? '',
            'api_key'                 => $api_key,
            'tone'                    => $args['default_tone'] ?? 'professional',
            'content_length'          => $args['content_length'] ?? 'medium',
            'content_type'            => $args['content_type'] ?? 'blog',
            'category'                => $args['category'] ?? 1,
            'word_count'              => self::get_word_count_from_length($args['content_length'] ?? 'medium'),
            'generation_mode'         => $args['generation_mode'] ?? 'ai_only',
            'headings'                => $args['content_rules']['headings'] ?? '',
            'guidelines'              => $args['content_rules']['guidelines'] ?? '',
            'web_sources'             => $args['content_rules']['web_sources'] ?? array(),
            'video_context_metadata'   => $args['video_context_metadata'] ?? array(), // v3.9.0: Video Context
            'video_channel_metadata'  => $args['video_channel_metadata'] ?? [],
            'channel_videos'           => $args['channel_videos'] ?? [],
            'channel_description'      => $args['channel_description'] ?? '',
            'video_description'        => $args['video_description'] ?? '' // v4.1.5: Video description for richer context
        );

        $content = self::request_text($class, $ai_provider, $ai_args);
        TAICS_Generation_Progress::step('written');

        // ========== AI IMAGE GENERATION (NEW FEATURE v3.3.0) ==========
        // Check if AI image generation is requested
        // AUTOSAVE REVOLUCIJA: Support both old format (generate_ai_image string) and new profile format (ai_image array)
        $ai_generated_image_id = null;
        $ai_image_message = null;

        $generate_ai_image = $args['generate_ai_image'];
        if ($generate_ai_image) {
            TAICS_Generation_Progress::step('image');
            try {
                // Load AI Image Generator class
                require_once plugin_dir_path(__FILE__) . 'class-ai-image-generator.php';

                // Only generate if provider supports it
                if (TAICS_AI_Image_Generator::supports_image_generation($ai_provider)) {
                    // Use a single dedicated image request for Auto and explicit models.
                    $image_model = $args['ai_image']['model'] ?? 'auto';
                    $ai_image_message = ($image_model === 'auto' || $image_model === '')
                        ? 'Generating AI image...'
                        : 'Generating AI image with ' . $image_model . '...';

                    // v5.0.0: honour the user's own description and style choice
                    // v5.0.0: in the video modes the video title describes the
                    // subject better than the topic field
                    $image_prompt = TAICS_AI_Image_Generator::build_prompt(
                        TAICS_AI_Image_Generator::resolve_subject($args),
                        $args['ai_image']['prompt'] ?? '',
                        $args['ai_image']['style'] ?? 'photo'
                    );

                    $image_args = array(
                        'prompt' => $image_prompt,
                        'api_key' => $api_key,
                        'provider' => $ai_provider,
                        'image_model' => $image_model,
                        'image_size' => $args['ai_image']['size'] ?? '1024x1024',
                        'image_quality' => $args['ai_image']['quality'] ?? 'standard',

                    );
                    $image_result = TAICS_AI_Image_Generator::generate_image($image_args);
                    $ai_image_message = 'Saving AI image to media library...';

                    // Save to WordPress Media Library
                    $current_user = wp_get_current_user();
                    if (!empty($image_result['b64_json'])) {
                        $ai_generated_image_id = TAICS_AI_Image_Generator::save_base64_to_media_library(
                            $image_result['b64_json'],
                            $args['topic'],
                            $current_user->ID
                        );
                    } else {
                        $ai_generated_image_id = TAICS_AI_Image_Generator::save_to_media_library(
                            $image_result['url'],
                            $args['topic'],
                            $current_user->ID
                        );
                    }
                    if (!$ai_generated_image_id || is_wp_error($ai_generated_image_id)) {
                        $ai_generated_image_id = null;
                        throw new RuntimeException('Could not save the image to the Media Library.');
                    }
                    $ai_image_message = 'Featured image saved · ' . ($image_result['model'] ?? $image_model);
                } else {
                    $ai_image_message = 'Provider ' . $ai_provider . ' does not support image generation - skipping.';
                }
            } catch (Exception $e) {
                // Log error but continue - non-blocking
                $ai_image_message = 'AI image generation failed: ' . str_replace($api_key, '[redacted]', $e->getMessage());
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log('TAICS ' . $ai_image_message);
                }
                // Article generation continues even if image fails
            }
        }
        if ($generate_ai_image) {
            TAICS_Generation_Progress::step($ai_generated_image_id ? 'illustrated' : 'imageFailed');
        }
        TAICS_Generation_Progress::step('layout');
        $content = self::insert_images_into_content($content, $args);
        $content = self::insert_videos_into_content($content, $args);

        $provider_name = esc_html(ucfirst($ai_provider));
        $current_date = esc_html(current_time('F j, Y'));

        // v3.8.0: Conditional credit footer based on user preference
        $show_credits = get_user_meta(get_current_user_id(), 'taics_show_credits', true) !== '0';

        if ($show_credits) {
            // v3.4.2: Add link to Technodrome website
            $content .= "\n\n<hr><p><em><small>🤖 Generated with <a href=\"https://technodrome.nasrpskom.com\" target=\"_blank\" rel=\"noopener noreferrer\">Technodrome</a> AI Content Assistant using " . $provider_name . " on " . $current_date . "</small></em></p>";
        }

        // v4.0.0: Video Context Attribution - Support both old and new mode names
        // v4.0.1: REMOVED duplicate video embed - video is now added ONLY in insert_videos_into_content()
        $generation_mode = $args['generation_mode'] ?? 'ai_only';
        $is_video_context = ($generation_mode === 'ai_with_video_context' || $generation_mode === 'ai_with_video_url_context' || $generation_mode === 'ai_with_video_channel_context');
        
        if ($is_video_context && !empty($args['video_url'])) {
            // Add attribution section (without duplicate video embed)
            $video_platform = !empty($args['video_context_metadata']['video_platform']) ? $args['video_context_metadata']['video_platform'] : 'Video';
            $video_author = !empty($args['video_context_metadata']['video_author']) ? $args['video_context_metadata']['video_author'] : '';
            $channel_name = !empty($args['video_channel_metadata']['channel_name']) ? $args['video_channel_metadata']['channel_name'] : '';
            
            $content .= "

<div class='taics-video-attribution'>";
            $content .= "<p><strong>📺 Source:</strong> " . esc_html($video_platform) . "</p>";
            if (!empty($channel_name)) {
                $content .= "<p><strong>👤 Channel:</strong> " . esc_html($channel_name) . "</p>";
            } elseif (!empty($video_author)) {
                $content .= "<p><strong>👤 Creator:</strong> " . esc_html($video_author) . "</p>";
            }
            $content .= "<p><strong>🎬 Original:</strong> <a href='" . esc_url($args['video_url']) . "' target='_blank' rel='noopener noreferrer'>Watch Video</a></p>";
            $content .= "</div>";
        } elseif ($generation_mode === 'ai_with_video_context' && !empty($args['video_context_metadata'])) {
            // Legacy support
            $video_context = $args['video_context_metadata'];
            $content .= "

<div class='taics-video-attribution'>";
            $content .= "<p><strong>📺 Video Source:</strong> " . esc_html($video_context['video_platform']) . "</p>";
            $content .= "<p><strong>👤 Creator:</strong> " . esc_html($video_context['video_author']) . "</p>";
            $content .= "<p><strong>🎬 Original Video:</strong> <a href='" . esc_url($video_context['video_url']) . "' target='_blank' rel='noopener noreferrer'>Watch</a></p>";
            if (!empty($video_context['video_title'])) {
                $content .= "<p><strong>📝 Based on:</strong> " . esc_html($video_context['video_title']) . "</p>";
            }
            $content .= "</div>";
        }

        // v4.0.1: Title translation - for video context modes, generate title in selected language
        $title = self::generate_translated_title($args);
        $args['model'] = $ai_args['model'];
        $post_id = self::create_post($title, $content, $args);

        // Attach AI generated image if exists
        if (!empty($ai_generated_image_id)) {
            require_once plugin_dir_path(__FILE__) . 'class-ai-image-generator.php';
            try {
                $attached = TAICS_AI_Image_Generator::attach_to_post($ai_generated_image_id, $post_id);
            } catch (Throwable $error) {
                $attached = false;
            }
            if (!$attached) {
                $ai_image_message = 'Image saved to Media Library but could not be set as the featured image.';
                $ai_generated_image_id = null;
                TAICS_Generation_Progress::step('imageFailed');
            }
        }

        return array(
            'post_id'             => $post_id,
            'title'               => $title,
            'word_count'          => str_word_count(wp_strip_all_tags($content)),
            'type'                => $args['type'] ?? 'post',
            'tone'                => $args['default_tone'] ?? 'professional',
            'language'            => $args['language'] ?? 'en-US',
            'published'           => $args['publish'] ?? false,
            'provider'            => $provider_name,
            'api_used'            => $provider_name,
            'model'               => $ai_args['model'],
            'ai_image_message'    => $ai_image_message,
            'ai_image_generated'  => !empty($ai_generated_image_id)
        );
    }

    /**
     * Get word count from content length
     */
    private static function get_word_count_from_length($length) {
        $word_counts = array(
            'short' => 400,
            'medium' => 650,
            'long' => 1000,
            'extended' => 1500
        );
        
        return $word_counts[$length] ?? 650;
    }

    /**
     * Build prompt for AI providers
     */
    public static function build_prompt($args) {
        $topic = sanitize_text_field($args['topic']);
        $language = sanitize_text_field($args['language'] ?? 'en-US');
        $content_length = sanitize_text_field($args['content_length'] ?? 'medium');
        $content_type = sanitize_text_field($args['content_type'] ?? 'blog');
        $tone = sanitize_text_field($args['tone'] ?? 'professional');
        $generation_mode = sanitize_text_field($args['generation_mode'] ?? 'ai_only');
        
        $language_map = self::get_language_map();
        $language_name = $language_map[$language] ?? 'English';
        $target_words = self::get_word_count_from_length($content_length);
        
        $prompt = '';

        // v3.9.0: AI + Video Context Mode (NEW)
        // v4.0.1: Use TOPIC as subject, video title is just context information
        if ($generation_mode === 'ai_with_video_context' || $generation_mode === 'ai_with_video_url_context' || $generation_mode === 'ai_with_video_channel_context') {
            $prompt .= "You are an expert writer creating an article for a website. Your task is to write a high-quality, well-structured {$content_type}.\n\n";
            $prompt .= "VIDEO CONTEXT:
";
            
            if (!empty($args['video_context_metadata'])) {
                $video_context = $args['video_context_metadata'];
                $prompt .= "Platform: {$video_context['video_platform']}\n";
                $prompt .= "Creator: {$video_context['video_author']}\n";
                $prompt .= "Video Title: {$video_context['video_title']}\n";
                $prompt .= "Video URL: {$video_context['video_url']}\n";
                // v4.1.5: Include video description for richer AI context
                if (!empty($args['video_description'])) {
                    $desc = sanitize_textarea_field($args['video_description']);
                    if (!empty($desc)) {
                        $prompt .= "Video Description: {$desc}\n";
                    }
                }
                $prompt .= "\n";
            }

            // v4.0.7: Channel metadata i channel videos za Mode 5
            if ($generation_mode === 'ai_with_video_channel_context') {
                if (!empty($args['video_channel_metadata'])) {
                    $ch_meta = $args['video_channel_metadata'];
                    $prompt .= "CHANNEL CONTEXT:\n";
                    if (!empty($ch_meta['channel_name'])) {
                        $prompt .= "Channel Name: {$ch_meta['channel_name']}\n";
                    }
                    if (!empty($ch_meta['channel_type'])) {
                        $prompt .= "Platform: {$ch_meta['channel_type']}\n";
                    }
                    if (!empty($args['channel_description'])) {
                        $prompt .= "Channel Description: {$args['channel_description']}\n";
                    }
                    $prompt .= "\n";
                }
                if (!empty($args['channel_videos']) && is_array($args['channel_videos'])) {
                    $prompt .= "RECENT CHANNEL VIDEOS:\n";
                    $vid_num = 1;
                    foreach ($args['channel_videos'] as $ch_video) {
                        $vid_title = $ch_video['title'] ?? $ch_video['video_title'] ?? 'Unknown';
                        $vid_url = $ch_video['url'] ?? $ch_video['video_url'] ?? '';
                        $prompt .= "{$vid_num}. {$vid_title}";
                        if (!empty($vid_url)) {
                            $prompt .= " ({$vid_url})";
                        }
                        $prompt .= "\n";
                        $vid_num++;
                    }
                    $prompt .= "\nUse the channel's recent videos as context to write a comprehensive article about this channel's content and themes.\n\n";
                }
            }

            // v4.0.1: Use topic as the main subject for article generation
            $prompt .= "ARTICLE TOPIC: {$topic}\n";
            $prompt .= "IMPORTANT: The article, including the title, MUST be written in {$language_name}.\n";
            $prompt .= "LANGUAGE: {$language_name}\n";
            $prompt .= "TONE OF VOICE: {$tone}\n";
            $prompt .= "APPROXIMATE WORD COUNT: {$target_words} words\n\n";
        } elseif ($generation_mode === 'ai_only' || $generation_mode === 'ai_with_rules') {
            // Za 'ai_only' i 'ai_with_rules' kreiramo standardni uvod
            $prompt .= "You are an expert writer creating an article for a website. Your task is to write a high-quality, well-structured {$content_type}.\n\n";
            $prompt .= "TOPIC: {$topic}\n";
            $prompt .= "LANGUAGE: {$language_name}\n";
            $prompt .= "TONE OF VOICE: {$tone}\n";
            $prompt .= "APPROXIMATE WORD COUNT: {$target_words} words\n\n";
        } else {
            // v6.0.2: 'rules_only' writes the FULL article strictly by the rules. It
            // used to ask only for an "article structure", without tone or length,
            // which is why these articles came out short.
            $prompt .= "You are an expert writer. Write a complete {$content_type} that follows the HEADINGS and the GUIDELINES below exactly. Do not add sections that are not listed and do not skip any.\n\n";
            $prompt .= "TOPIC: {$topic}\n";
            $prompt .= "LANGUAGE: {$language_name}\n";
            $prompt .= "TONE OF VOICE: {$tone}\n";
            $prompt .= "APPROXIMATE WORD COUNT: {$target_words} words\n\n";
        }

        // v6.0.3: Content Rules (headings, guidelines, web sources) are used in
        // every mode whenever the user filled them.
        if (is_array($args['headings'] ?? null)) {
            $args['headings'] = implode("\n", array_filter($args['headings'], 'is_string'));
        }
        if (!empty($args['headings'])) {
            $prompt .= "HEADINGS STRUCTURE (must be followed strictly):\n" . wp_strip_all_tags($args['headings']) . "\n\n";
        }
        if (!empty($args['guidelines'])) {
            $prompt .= "CONTENT GUIDELINES (must be followed strictly):\n" . wp_strip_all_tags($args['guidelines']) . "\n\n";
        }
        if (!empty($args['web_sources']) && is_array($args['web_sources'])) {
            // v6.0.2: the pages are really read now. Before, only the URLs were
            // put in the prompt; a model cannot open links, so it invented facts.
            TAICS_Generation_Progress::step('sources');
            $source_texts = self::fetch_web_sources($args['web_sources']);
            if (!empty($source_texts)) {
                $prompt .= "REFERENCE SOURCES - base the facts of the article on this material, do not invent facts that are not in it:\n\n";
                foreach ($source_texts as $source_url => $source_text) {
                    $prompt .= "SOURCE: {$source_url}\n{$source_text}\n\n";
                }
            }
        }

        $prompt .= "INSTRUCTIONS:\n";
        $prompt .= "1. The entire article, including headings, MUST be written in {$language_name}.\n";
        $prompt .= "2. The article must be formatted in clean HTML. Use `<h2>` for main headings and `<p>` for paragraphs.\n";
        $prompt .= "3. IMPORTANT: Start the response DIRECTLY with the article's HTML content. Do NOT include any introductory phrases, explanations, or markdown formatting like ```html.\n";
        $prompt .= "4. The response must contain ONLY the raw HTML of the article itself. Nothing before it, nothing after it.\n\n";
        $prompt .= "BEGIN ARTICLE:\n";

        TAICS_Generation_Progress::step('text');
        return $prompt;
    }

    /**
     * Read up to 3 web sources and return their main text (v6.0.2).
     * Uses wp_safe_remote_get (blocks local/private addresses), caches each
     * page for an hour and keeps at most 4000 characters per source.
     *
     * @param array $sources URLs or domains from the Content Rules tab
     * @return array url => text
     */
    private static function fetch_web_sources($sources) {
        $result = array();

        foreach (array_slice(array_filter((array) $sources), 0, 3) as $source) {
            $url = trim((string) $source);
            if ($url !== '' && !preg_match('#^https?://#i', $url)) {
                $url = 'https://' . $url;
            }
            $url = esc_url_raw($url);
            if ($url === '') {
                continue;
            }

            $cache_key = 'taics_src_' . md5($url);
            $text = get_transient($cache_key);

            if ($text === false) {
                $response = wp_safe_remote_get($url, array(
                    'timeout' => 10,
                    'redirection' => 3,
                    'limit_response_size' => 1048576,
                    'user-agent' => 'Mozilla/5.0 (compatible; TechnodromeAIContentAssistant/' . TAICS_VERSION . ')',
                ));
                $text = '';
                if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                    $html = (string) wp_remote_retrieve_body($response);
                    if (preg_match('#<(article|main)\b[^>]*>(.*?)</\1>#is', $html, $m)) {
                        $html = $m[2];
                    }
                    $html = preg_replace('#<(script|style|nav|header|footer|aside|form|noscript)\b[^>]*>.*?</\1>#is', ' ', $html);
                    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES, 'UTF-8')));
                    $text = mb_substr($text, 0, 4000);
                }
                set_transient($cache_key, $text, HOUR_IN_SECONDS);
            }

            if ($text !== '') {
                $result[$url] = $text;
            }
        }

        return $result;
    }

    /**
     * Insert images into content based on layout template
     * Preserves ALL HTML structure (headings, lists, etc.)
     */
    private static function insert_images_into_content($content, $args) {
        // CRITICAL FIX: Use layout_template from AJAX request, not from profile
        $layout_template = isset($args['layout_template']) ? $args['layout_template'] : [];
        $template_id = isset($layout_template['template_id']) ? intval($layout_template['template_id']) : 1;
        $photos = isset($args['photos']) && is_array($args['photos']) ? $args['photos'] : [];

        // Template 1 or no photos
        if ($template_id == 1 || empty($photos)) {
            return $content;
        }

        // Prepare image HTML blocks
        $image_blocks = [];
        foreach ($photos as $photo) {
            if (isset($photo['url']) && !empty($photo['url'])) {
                $slot = isset($photo['slot']) ? intval($photo['slot']) : 0;
                $has_link = !empty($photo['link']);

                // Build image tag
                $img_tag = sprintf(
                    '<img src="%s" alt="%s" class="wp-image-%d"/>',
                    esc_url($photo['url']),
                    esc_attr($photo['alt'] ?? ''),
                    intval($photo['id'])
                );

                // Wrap in link if photo has a link
                if ($has_link) {
                    $img_tag = sprintf(
                        '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
                        esc_url($photo['link']),
                        $img_tag
                    );
                }

                // Wrap in figure
                $image_blocks[$slot] = sprintf(
                    '<figure class="wp-block-image size-large">%s</figure>',
                    $img_tag
                );
            }
        }
    
        // Use DOMDocument for robust HTML manipulation
        libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
    
        // Wrap content to ensure proper parsing
        $wrapped_content = '<?xml encoding="UTF-8"><body>' . $content . '</body>';
        $dom->loadHTML($wrapped_content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
    
        $xpath = new DOMXPath($dom);
    
        // Find all block-level elements (p, h1-h6, ul, ol, blockquote, etc.)
        $blocks = $xpath->query('//body/*');
        $total_blocks = $blocks->length;
    
        if ($total_blocks == 0) {
            // Fallback: simple string insertion
            return self::insert_images_simple($content, $image_blocks, $template_id);
        }

        switch ($template_id) {
            case 2: // Single Image - after first block
                // v3.4.0: Fallback - use ANY available photo if slot 1 doesn't exist
                $photo_to_use = isset($image_blocks[1]) ? $image_blocks[1] : (count($image_blocks) > 0 ? reset($image_blocks) : null);
                
                if ($photo_to_use && $blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    self::insert_after_node($dom, $first_block, $photo_to_use);
                }
                break;
    
            case 3: // Two Images - after first, then middle
                if (isset($image_blocks[1]) && $blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    self::insert_after_node($dom, $first_block, $image_blocks[1]);
                }
    
                // Re-query after first insertion
                $blocks = $xpath->query('//body/*');
                if (isset($image_blocks[2]) && $blocks->length > 3) {
                    $middle_index = floor($blocks->length / 2);
                    $middle_block = $blocks->item($middle_index);
                    self::insert_after_node($dom, $middle_block, $image_blocks[2]);
                }
                break;
    
            case 4: // Gallery - all at beginning
                if ($blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    $gallery = '';
                    if (isset($image_blocks[1])) $gallery .= $image_blocks[1];
                    if (isset($image_blocks[2])) $gallery .= $image_blocks[2];
                    if (isset($image_blocks[3])) $gallery .= $image_blocks[3];
    
                    if (!empty($gallery)) {
                        self::insert_before_node($dom, $first_block, $gallery);
                    }
                }
                break;
    
            case 5: // Magazine - first, then distributed
                if (isset($image_blocks[1]) && $blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    self::insert_after_node($dom, $first_block, $image_blocks[1]);
                }
    
                $blocks = $xpath->query('//body/*');
                $total = $blocks->length;
    
                if (isset($image_blocks[2]) && $total > 4) {
                    $pos = floor($total / 3);
                    $target = $blocks->item($pos);
                    self::insert_after_node($dom, $target, $image_blocks[2]);
                }
    
                $blocks = $xpath->query('//body/*');
                $total = $blocks->length;
    
                if (isset($image_blocks[3]) && $total > 6) {
                    $pos = floor(($total * 2) / 3);
                    $target = $blocks->item($pos);
                    self::insert_after_node($dom, $target, $image_blocks[3]);
                }
                break;
    
            case 6: // Custom Builder - Advanced Template
                // CRITICAL FIX: Use layout_template from AJAX request, not from profile
                $advanced_canvas = isset($layout_template['advanced_template_canvas'])
                    ? $layout_template['advanced_template_canvas']
                    : array();

                // Canvas data is now processed without debug logging

                if (!empty($advanced_canvas) && is_array($advanced_canvas)) {
                    // Process custom builder elements - REPLACES content entirely
                    // Pass global videos data for slot lookup
                    // v3.4.2: Convert new video format to legacy format for process_advanced_template_elements
                    $global_videos = isset($args['videos']) ? $args['videos'] : array();
                    $legacy_videos = array();

                    if (is_array($global_videos)) {
                        foreach ($global_videos as $video_data) {
                            if (is_array($video_data) && isset($video_data['slot']) && isset($video_data['url'])) {
                                $slot = intval($video_data['slot']);
                                $legacy_videos["video-url-$slot"] = $video_data['url'];
                            }
                        }
                    }

                    $custom_content = self::process_advanced_template_elements($advanced_canvas, $image_blocks, $content, $legacy_videos);

                    // Return custom content directly - don't use DOM manipulation
                    return $custom_content;
                } else {
                    // Fallback: Old Grid layout (if no advanced template data)
                    if (isset($image_blocks[1]) && $blocks->length > 0) {
                        $first_block = $blocks->item(0);
                        self::insert_after_node($dom, $first_block, $image_blocks[1]);
                    }

                    $blocks = $xpath->query('//body/*');
                    if ($blocks->length > 0) {
                        $last_block = $blocks->item($blocks->length - 1);
                        $end_images = '';
                        if (isset($image_blocks[2])) $end_images .= $image_blocks[2];
                        if (isset($image_blocks[3])) $end_images .= $image_blocks[3];

                        if (!empty($end_images)) {
                            self::insert_after_node($dom, $last_block, $end_images);
                        }
                    }
                }
                break;
        }
    
        // Extract only body content
        $body = $dom->getElementsByTagName('body')->item(0);
        $output = '';
        if ($body) {
            foreach ($body->childNodes as $node) {
                $html = $dom->saveHTML($node);
                $output .= $html;
            }
        }
    
        return $output;
    }
    
    /**
     * Helper: Insert HTML after a node - FIXED for complex HTML like iframes
     */
    private static function insert_after_node($dom, $node, $html) {
        if (!$node) return;

        // Remove newlines and excessive whitespace from HTML for XML compatibility
        $html = preg_replace('/\s+/', ' ', $html);
        $html = trim($html);

        // Try document fragment first (works for simple HTML)
        $fragment = $dom->createDocumentFragment();
        $xml_loaded = $fragment->appendXML($html);

        if ($xml_loaded !== false && $fragment->childNodes->length > 0) {
            if ($node->nextSibling) {
                $node->parentNode->insertBefore($fragment, $node->nextSibling);
            } else {
                $node->parentNode->appendChild($fragment);
            }
            return;
        }

        // Fallback: Use loadHTML approach for complex HTML (iframes, etc.)
        $temp_doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $temp_doc->loadHTML('<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        
        $imported_node = $dom->importNode($temp_doc->documentElement->firstChild, true);
        
        if ($imported_node) {
            if ($node->nextSibling) {
                $node->parentNode->insertBefore($imported_node, $node->nextSibling);
            } else {
                $node->parentNode->appendChild($imported_node);
            }
        }
    }
    
    /**
     * Helper: Insert HTML before a node - FIXED for complex HTML like iframes
     */
    private static function insert_before_node($dom, $node, $html) {
        if (!$node) return;

        // Remove newlines and excessive whitespace from HTML for XML compatibility
        $html = preg_replace('/\s+/', ' ', $html);
        $html = trim($html);

        // Try document fragment first (works for simple HTML)
        $fragment = $dom->createDocumentFragment();
        $xml_loaded = $fragment->appendXML($html);

        if ($xml_loaded !== false && $fragment->childNodes->length > 0) {
            $node->parentNode->insertBefore($fragment, $node);
            return;
        }

        // Fallback: Use loadHTML approach for complex HTML (iframes, etc.)
        $temp_doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $temp_doc->loadHTML('<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        
        $imported_node = $dom->importNode($temp_doc->documentElement->firstChild, true);
        
        if ($imported_node) {
            $node->parentNode->insertBefore($imported_node, $node);
        }
    }
    
    /**
     * Fallback: Simple string-based insertion
     */
    private static function insert_images_simple($content, $image_blocks, $template_id) {
        switch ($template_id) {
            case 2:
                if (isset($image_blocks[1])) {
                    $pos = strpos($content, '</p>');
                    if ($pos !== false) {
                        $pos += 4; // After </p>
                        return substr_replace($content, "\n\n" . $image_blocks[1] . "\n\n", $pos, 0);
                    }
                }
                break;
    
            // Add more fallback cases as needed
        }
    
        // Default fallback: prepend all images
        $all_images = implode("\n\n", array_reverse($image_blocks));
        return $all_images . "\n\n" . $content;
    }

    /**
     * Process Template 6 Advanced Builder elements
     * Converts canvas data into HTML blocks
     */
    private static function process_advanced_template_elements($canvas_data, $image_blocks, $ai_content, $videos = array()) {
        if (empty($canvas_data) || !is_array($canvas_data)) {
            // v4.0.4 FIX: Return original AI content if no canvas data
            return $ai_content;
        }

        $output = '';
        $ai_text_inserted = false;

        foreach ($canvas_data as $element) {
            $type = $element['type'] ?? '';
            $config = $element['config'] ?? array();

            switch ($type) {
                case 'ai-text':
                    if (!$ai_text_inserted) {
                        $output .= $ai_content . "\n\n";
                        $ai_text_inserted = true;
                    }
                    break;

                case 'photo':
                    // Handle photo elements with slot reference
                    $photo_slot = isset($config['slot']) ? intval($config['slot']) : 0;
                    if ($photo_slot > 0 && isset($image_blocks[$photo_slot])) {
                        $output .= $image_blocks[$photo_slot] . "\n\n";
                    }
                    break;

                case 'photo-1':
                    // Handle Custom Builder photo-1 element
                    if (isset($image_blocks[1])) {
                        $output .= $image_blocks[1] . "\n\n";
                    }
                    break;

                case 'photo-2':
                    // Handle Custom Builder photo-2 element
                    if (isset($image_blocks[2])) {
                        $output .= $image_blocks[2] . "\n\n";
                    }
                    break;

                case 'photo-3':
                    // Handle Custom Builder photo-3 element
                    if (isset($image_blocks[3])) {
                        $output .= $image_blocks[3] . "\n\n";
                    }
                    break;

                case 'video':
                    // Handle video elements with slot reference
                    $video_slot = isset($config['slot']) ? intval($config['slot']) : 0;
                    $video_url = '';
                    $video_title = '';

                    if ($video_slot > 0 && !empty($videos["video-url-$video_slot"])) {
                        // Get URL from global video slot
                        $video_url = $videos["video-url-$video_slot"];
                        // v3.4.2: Try to get title from video-title slot if available
                        if (!empty($videos["video-title-$video_slot"])) {
                            $video_title = $videos["video-title-$video_slot"];
                        }
                    }

                    if (!empty($video_url)) {
                        $video_manager = TAICS_Video_Manager::get_instance();
                        // v3.4.2: Use get_video_html instead of convert_video_to_embed for consistency
                        $embed_html = $video_manager->get_video_html($video_url, $video_title);
                        if (!empty($embed_html)) {
                            $output .= '<div class="taics-video-container">' . $embed_html . '</div>' . "\n\n";
                        }
                    }
                    break;

                case 'video-embed':
                    // Check for slot selection first (new behavior)
                    $video_slot = isset($config['video-slot']) ? intval($config['video-slot']) : 0;
                    $video_url = '';
                    $video_title = '';

                    if ($video_slot > 0 && !empty($videos["video-url-$video_slot"])) {
                        // Get URL from global video slot
                        $video_url = $videos["video-url-$video_slot"];
                        // v3.4.2: Try to get title from video-title slot if available
                        if (!empty($videos["video-title-$video_slot"])) {
                            $video_title = $videos["video-title-$video_slot"];
                        }
                    } elseif (!empty($config['video-url'])) {
                        // Fallback to direct URL (legacy support)
                        $video_url = $config['video-url'];
                        $video_title = $config['video-title'] ?? '';
                    }

                    if (!empty($video_url)) {
                        $video_manager = TAICS_Video_Manager::get_instance();
                        // v3.4.2: Use get_video_html instead of convert_video_to_embed for consistency
                        $embed_html = $video_manager->get_video_html($video_url, $video_title);
                        if (!empty($embed_html)) {
                            $output .= '<div class="taics-video-container">' . $embed_html . '</div>' . "\n\n";
                        }
                    }
                    break;

                case 'iframe-embed':
                    $iframe_url = $config['iframe-url'] ?? '';
                    if (!empty($iframe_url)) {
                        $iframe_height = $config['iframe-height'] ?? '450';
                        $output .= '<div class="taics-iframe-embed"><iframe src="' . esc_url($iframe_url) . '" width="100%" height="' . intval($iframe_height) . '" frameborder="0" allowfullscreen></iframe></div>' . "\n\n";
                    }
                    break;

                case 'custom-text':
                    $custom_content = $config['custom-content'] ?? '';
                    if (!empty($custom_content)) {
                        $output .= '<div class="taics-custom-text">' . wpautop($custom_content) . '</div>' . "\n\n";
                    }
                    break;

                default:
                    // Unknown element type - skip
                    break;
            }
        }

        // Fallback: if no AI text was inserted, append it at the end
        if (!$ai_text_inserted && !empty($ai_content)) {
            $output .= $ai_content . "\n\n";
        }

        return $output;
    }


    /**
     * Create WordPress post
     */
    private static function create_post($title, $content, $args) {
        $current_user = wp_get_current_user();
        self::check_permissions($args);
        if (trim($title) === '' || trim(wp_strip_all_tags($content)) === '') {
            throw new RuntimeException('Empty title or article. Nothing was saved.');
        }

        $post_data = array(
            'post_title'   => $title,
            'post_content' => $content,
            'post_status'  => $args['status'],
            'post_type'    => (!empty($args['type']) && $args['type'] === 'page') ? 'page' : 'post',
            'post_author'  => $current_user->ID,
            'post_category'=> array($args['category'] ?? 1)
        );

        if (!empty($args['_job_key'])) {
            $post_data['meta_input'] = ['_taics_job_key' => $args['_job_key']];
        }
        TAICS_Generation_Progress::step('save');
        $post_id = wp_insert_post(wp_slash($post_data), true);
        if (!$post_id || is_wp_error($post_id)) {
            throw new RuntimeException('Failed to create post. ' . (is_wp_error($post_id) ? $post_id->get_error_message() : ''));
        }
        $args['_guard']->release($post_id);
        update_post_meta($post_id, '_taics_generated', '1');
        update_post_meta($post_id, '_taics_model', $args['model'] ?? '');
        update_post_meta($post_id, '_taics_provider', $args['ai_provider'] ?? '');
        update_post_meta($post_id, '_taics_language', $args['language'] ?? '');
        update_post_meta($post_id, '_taics_tone', $args['tone'] ?? 'professional');
        update_post_meta($post_id, '_taics_word_count', str_word_count(wp_strip_all_tags($content)));
        update_post_meta($post_id, '_taics_generation_date', current_time('mysql'));

        return $post_id;
    }

    /**
     * v4.0.1: Generate title - use topic as-is (AI handles translation in prompt)
     * For all modes, use the topic which AI has already processed in the selected language
     */
    private static function generate_translated_title($args) {
        // v4.0.1: Simply use the topic - AI prompt already includes language instruction
        // The topic should already be in the correct language based on the AI prompt
        $topic = $args['topic'] ?? '';
        if (!empty($topic)) {
            $title = ucfirst(trim($topic));
            // Clean up special characters
            $title = sanitize_text_field($title);
            return $title;
        }
        return '';
    }

    /**
     * Language map
     */
    private static function get_language_map() {
        return array(
            'en-US' => 'English', 'sr-RS' => 'Serbian', 'de-DE' => 'German',
            'fr-FR' => 'French', 'es-ES' => 'Spanish', 'ru-RU' => 'Russian',
            'zh-CN' => 'Chinese', 'ja-JP' => 'Japanese', 'pt-BR' => 'Portuguese',
            'it-IT' => 'Italian', 'tr-TR' => 'Turkish', 'ar-SA' => 'Arabic',
            'nl-NL' => 'Dutch', 'pl-PL' => 'Polish', 'cs-CZ' => 'Czech',
            'sk-SK' => 'Slovak', 'hu-HU' => 'Hungarian', 'ro-RO' => 'Romanian',
            'bg-BG' => 'Bulgarian', 'hr-HR' => 'Croatian', 'sl-SI' => 'Slovenian',
            'el-GR' => 'Greek', 'he-IL' => 'Hebrew', 'ko-KR' => 'Korean',
            'fi-FI' => 'Finnish', 'sv-SE' => 'Swedish', 'da-DK' => 'Danish',
            'no-NO' => 'Norwegian', 'lt-LT' => 'Lithuanian', 'lv-LV' => 'Latvian',
            'et-EE' => 'Estonian', 'uk-UA' => 'Ukrainian', 'hi-IN' => 'Hindi',
            'vi-VN' => 'Vietnamese', 'th-TH' => 'Thai', 'is-IS' => 'Icelandic',
            'mt-MT' => 'Maltese'
        );
    }

    /**
     * Get recent generated content
     */
    public function get_recent_content($limit = 5) {
        $args = array(
            'post_type'      => array('post', 'page'),
            'posts_per_page' => $limit,
            'meta_key'       => '_taics_generated',
            'meta_value'     => '1',
            'orderby'        => 'date',
            'order'          => 'DESC'
        );

        $query = new WP_Query($args);
        $recent_posts = array();

        if ($query->have_posts()) {
            foreach ($query->posts as $post) {
                $recent_posts[] = $post;
            }
            wp_reset_postdata();
        }

        return $recent_posts;
    }

    /**
     * Get user generation stats
     */
    public function get_user_stats() {
        $current_user = wp_get_current_user();
        $args = array(
            'post_type'      => array('post', 'page'),
            'posts_per_page' => -1,
            'author'         => $current_user->ID,
            'meta_key'       => '_taics_generated',
            'meta_value'     => '1'
        );

        $query = new WP_Query($args);

        $total_words = 0;
        if ($query->have_posts()) {
            foreach ($query->posts as $post) {
                $count = get_post_meta($post->ID, '_taics_word_count', true);
                $total_words += intval($count);
            }
        }

        return array(
            'total_generated'   => $query->found_posts,
            'total_words'       => $total_words,
            'last_generation'   => $query->have_posts() ? get_post_meta($query->posts[0]->ID, '_taics_generation_date', true) : null
        );
    }

    /**
     * Generate content ONLY, without creating a post.
     * Returns the raw HTML content.
     * This is ideal for scheduled posts where the post already exists.
     *
     * @param array $args Generation arguments.
     * @return string The generated HTML content.
     * @throws Exception If generation fails.
     */
    public static function generate_content_only($args) {
        require_once plugin_dir_path(__FILE__) . 'class-ai-providers.php';

        $ai_provider = strtolower($args['ai_provider']);
        $api_key = $args['api_key'] ?? '';
        
        if (empty($api_key) && $ai_provider !== 'demo') {
            throw new Exception(esc_html__('API key is required for AI provider', 'technodrome-ai-content-assistant'));
        }
        
        if ($ai_provider === 'demo') {
            $topic = sanitize_text_field($args['topic']);
            $category = self::analyze_topic($topic);
            $length = sanitize_text_field($args['content_length'] ?? 'medium');
            $language = sanitize_text_field($args['language'] ?? 'en-US');
            return self::generate_smart_demo_content($topic, $category, $length, $language);
        }

        $class = 'TAICS_Provider_' . ucfirst($ai_provider);

        if (!class_exists($class)) {
            /* translators: %s: AI provider name. */
            throw new Exception(sprintf(esc_html__('Unsupported AI provider: %s', 'technodrome-ai-content-assistant'), esc_html($ai_provider)));
        }

        $ai_args = array(
            'topic'           => $args['topic'] ?? '',
            'language'        => $args['language'] ?? 'en-US',
            'model'           => $args['ai_settings']['ai_model'] ?? '',
            'api_key'         => $api_key,
            'tone'            => $args['default_tone'] ?? 'professional',
            'content_length'  => $args['content_length'] ?? 'medium',
            'content_type'    => $args['content_type'] ?? 'blog',
            'word_count'      => self::get_word_count_from_length($args['content_length'] ?? 'medium'),
            'generation_mode' => $args['generation_mode'] ?? 'ai_only',
            'headings'        => $args['content_rules']['headings'] ?? '',
            'guidelines'      => $args['content_rules']['guidelines'] ?? '',
            'web_sources'     => $args['content_rules']['web_sources'] ?? array(),
            'video_description' => $args['video_description'] ?? '' // v4.1.5
        );

        $content = self::request_text($class, $ai_provider, $ai_args);

        // ========== TEMPLATE PROCESSING FOR SCHEDULED POSTS ==========

        // Get user_id from args (passed from scheduler)
        $user_id = $args['user_id'] ?? get_current_user_id();

        // Check if layout_template exists in profile
        if (isset($args['layout_template']) && isset($args['layout_template']['template_id'])) {
            $template_id = intval($args['layout_template']['template_id']);

            // Template 1 = text only, no processing needed
            if ($template_id === 1) {
                return $content;
            }

            // v3.4.0 AutoSave: Photos and videos are now in layout_template, not global storage
            // Extract photos and videos from layout_template
            $photos = isset($args['layout_template']['photos']) ? $args['layout_template']['photos'] : array();
            $videos = isset($args['layout_template']['videos']) ? $args['layout_template']['videos'] : array();

            // Ensure arrays are valid
            if (!is_array($photos)) {
                $photos = array();
            }
            if (!is_array($videos)) {
                $videos = array();
            }

            // Template 2-6: Insert images and videos
            if ($template_id >= 2 && $template_id <= 6) {
                // Prepare args for insert_images_into_content function
                $template_args = array(
                    'layout_template' => $args['layout_template'],
                    'photos' => $photos,
                    'videos' => $videos
                );

                // Insert images based on template (handles templates 2-6 including custom builder)
                $content = self::insert_images_into_content($content, $template_args);
            }
        }

        // ========== END TEMPLATE PROCESSING ==========

        return $content;
    }

    /**
     * Insert videos into generated content
     * Fixed to avoid duplicate videos in Template 6
     */
    private static function insert_videos_into_content($content, $args) {
        // Check for video context mode FIRST
        $generation_mode = $args['generation_mode'] ?? 'ai_only';
        $is_video_context = ($generation_mode === 'ai_with_video_context' || 
                            $generation_mode === 'ai_with_video_url_context' || 
                            $generation_mode === 'ai_with_video_channel_context');
        
        $video_context_url = isset($args['video_url']) ? $args['video_url'] : '';
        
        // For video context mode, ONLY use video_url from args, ignore layout_template videos
        if ($is_video_context && !empty($video_context_url)) {
            $video_manager = TAICS_Video_Manager::get_instance();
            $video_html = $video_manager->get_video_html($video_context_url, '');
            if (!empty($video_html)) {
                $content = '<div class="taics-video-container">' . $video_html . '</div>' . "\n\n" . $content;
            }
            return $content;
        }
        
        // Get template info
        $layout_template = isset($args['layout_template']) ? $args['layout_template'] : [];
        $template_id = isset($layout_template['template_id']) ? intval($layout_template['template_id']) : 1;
        $advanced_canvas = isset($layout_template['advanced_template_canvas']) ? $layout_template['advanced_template_canvas'] : [];
        
        // For Template 6 WITH canvas data, videos are handled in process_advanced_template_elements
        // Skip video insertion to avoid duplicates
        if ($template_id == 6 && !empty($advanced_canvas) && is_array($advanced_canvas)) {
            return $content;
        }
        
        // Get videos array
        $videos = isset($args['videos']) && is_array($args['videos']) ? $args['videos'] : [];

        // Template 1 or no videos - return early
        if ($template_id == 1 || empty($videos)) {
            return $content;
        }

        // Prepare video HTML blocks
        $video_blocks = [];
        $video_manager = TAICS_Video_Manager::get_instance();

        // Support both old format (associative array) and new profile format (array of objects)
        foreach ($videos as $slot => $video_data) {
            $video_url = '';
            $video_title = '';
            $actual_slot = $slot;

            // New profile format: array of objects with {slot, platform, video_id, url, thumbnail}
            if (is_object($video_data) || (is_array($video_data) && isset($video_data['url']))) {
                $video_array = is_object($video_data) ? (array)$video_data : $video_data;
                $video_url = $video_array['url'] ?? '';
                $video_title = $video_array['title'] ?? '';
                if (isset($video_array['slot'])) {
                    $actual_slot = intval($video_array['slot']);
                }
            }
            // Old format: string value or array with video-title key
            else if (is_string($video_data)) {
                $video_url = $video_data;
                $video_title = $videos["video-title-$slot"] ?? '';
            }

            if (!empty($video_url)) {
                $video_html = $video_manager->get_video_html($video_url, $video_title);

                if (!empty($video_html)) {
                    $video_blocks[$actual_slot] = sprintf(
                        '<div class="taics-video-container">%s</div>',
                        $video_html
                    );
                }
            }
        }

        // No videos to insert
        if (empty($video_blocks)) {
            return $content;
        }

        // Sort videos by slot number and re-index
        ksort($video_blocks);
        $video_blocks = array_values($video_blocks);

        // Ensure content is not empty before processing
        if (empty(trim($content))) {
            return $content;
        }

        // Use DOM manipulation for precise insertion
        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>' . $content . '</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $blocks = $xpath->query('//body/*');
        $total_blocks = $blocks->length;

        if ($total_blocks == 0) {
            return self::insert_videos_simple($content, $video_blocks, $template_id);
        }

        switch ($template_id) {
            case 2:
                if (isset($video_blocks[0]) && $blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    self::insert_after_node($dom, $first_block, $video_blocks[0]);
                }
                break;

            case 3:
                if (isset($video_blocks[0]) && $blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    self::insert_after_node($dom, $first_block, $video_blocks[0]);
                }
                $blocks = $xpath->query('//body/*');
                if (isset($video_blocks[1]) && $blocks->length > 3) {
                    $middle_block = $blocks->item(floor($blocks->length / 2));
                    self::insert_after_node($dom, $middle_block, $video_blocks[1]);
                }
                break;

            case 4:
                if (isset($video_blocks[0]) && $blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    self::insert_after_node($dom, $first_block, $video_blocks[0]);
                }
                $blocks = $xpath->query('//body/*');
                if (isset($video_blocks[1]) && $blocks->length > 2) {
                    $third_block = $blocks->item(2);
                    self::insert_after_node($dom, $third_block, $video_blocks[1]);
                }
                $blocks = $xpath->query('//body/*');
                if (isset($video_blocks[2]) && $blocks->length > 4) {
                    $middle_block = $blocks->item(floor($blocks->length / 2));
                    self::insert_after_node($dom, $middle_block, $video_blocks[2]);
                }
                break;

            case 5:
                if (isset($video_blocks[0]) && $blocks->length > 0) {
                    $first_block = $blocks->item(0);
                    self::insert_after_node($dom, $first_block, $video_blocks[0]);
                }
                $blocks = $xpath->query('//body/*');
                $total = $blocks->length;
                if (isset($video_blocks[1]) && $total > 4) {
                    $pos = floor($total / 3);
                    $target = $blocks->item($pos);
                    self::insert_after_node($dom, $target, $video_blocks[1]);
                }
                $blocks = $xpath->query('//body/*');
                $total = $blocks->length;
                if (isset($video_blocks[2]) && $total > 6) {
                    $pos = floor(($total * 2) / 3);
                    $target = $blocks->item($pos);
                    self::insert_after_node($dom, $target, $video_blocks[2]);
                }
                break;

            case 6:
                // Template 6 Custom Builder fallback grid - insert at specific positions
                if (isset($video_blocks[0]) && $blocks->length > 1) {
                    $intro_block = $blocks->item(0);
                    self::insert_after_node($dom, $intro_block, $video_blocks[0]);
                }
                $blocks = $xpath->query('//body/*');
                if (isset($video_blocks[1]) && $blocks->length > 4) {
                    $main_content_block = $blocks->item(3);
                    self::insert_after_node($dom, $main_content_block, $video_blocks[1]);
                }
                break;
        }

        // Save modified content
        $body = $dom->getElementsByTagName('body')->item(0);
        if ($body) {
            $output = '';
            foreach ($body->childNodes as $node) {
                $html = $dom->saveHTML($node);
                $output .= $html;
            }
            return $output;
        }

        return $content;
    }

    /**
     * Simple video insertion fallback
     */
    private static function insert_videos_simple($content, $video_blocks, $template_id) {
        $video_html = implode("\n\n", $video_blocks);

        switch ($template_id) {
            case 2:
                // Insert after first paragraph
                $first_p_pos = strpos($content, '</p>');
                if ($first_p_pos !== false) {
                    return substr($content, 0, $first_p_pos + 4) . "\n\n" . $video_html . "\n\n" . substr($content, $first_p_pos + 4);
                }
                break;
            case 3:
            case 4:
            case 5:
            case 6:
                // Distribute videos throughout content
                $paragraphs = explode('</p>', $content);
                $video_count = count($video_blocks);

                if ($video_count > 0 && count($paragraphs) > 1) {
                    $interval = floor(count($paragraphs) / ($video_count + 1));
                    $insert_pos = $interval;

                    foreach ($video_blocks as $video) {
                        if ($insert_pos < count($paragraphs)) {
                            $paragraphs[$insert_pos] .= "\n\n" . $video;
                            $insert_pos += $interval + 1;
                        }
                    }

                    return implode('</p>', $paragraphs);
                }
                break;
        }

        return $content;
    }
}
