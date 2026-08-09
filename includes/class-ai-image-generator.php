<?php
/**
 * AI Image Generator Service Class
 *
 * Centralized service for AI image generation across all providers.
 * v5.0.0: routes Auto mode to the article's own model (OpenAI Responses API
 * image tool, or Gemini native image output) and handles WordPress Media
 * Library integration and featured image attachment.
 *
 * @package TAICS_Content_Assistant
 * @version 5.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_AI_Image_Generator {

    /**
     * Generate an AI image using the specified provider
     *
     * @param array $args {
     *     @type string $prompt      The image generation prompt
     *     @type string $provider    The AI provider ('openai' or 'google')
     *     @type string $api_key     The API key for the provider
     *     @type string $image_model The image model, or 'auto' for the article's model
     *     @type string $main_model  The model that wrote the article (Auto mode)
     * }
     * @return array {
     *     @type string $url            Temporary URL of the generated image, if any
     *     @type string $b64_json       Base64 image bytes, if returned inline
     *     @type string $revised_prompt The prompt the provider actually used
     * }
     * @throws Exception If provider doesn't support images or generation fails
     */
    public static function generate_image($args) {
        // Validate required arguments
        if (empty($args['prompt']) || empty($args['provider']) || empty($args['api_key'])) {
            throw new Exception('Missing required arguments for image generation');
        }

        // Validate provider support
        if (!self::supports_image_generation($args['provider'])) {
            throw new Exception('Provider ' . esc_html($args['provider']) . ' does not support image generation');
        }

        require_once plugin_dir_path(__FILE__) . 'class-ai-providers.php';

        // Route to provider-specific implementation
        if ($args['provider'] === 'openai') {
            return TAICS_Provider_Openai::generate_image($args);
        }

        // v5.0.0: Gemini returns images natively from generateContent, so there is
        // no separate "image model" to pick — it is always the Auto path.
        if ($args['provider'] === 'google') {
            return TAICS_Provider_Google::generate_image_native($args);
        }

        throw new Exception('Unsupported provider for image generation');
    }

    /**
     * Check if a provider supports image generation
     *
     * @param string $provider The provider name
     * @return bool True if provider supports image generation
     */
    public static function supports_image_generation($provider) {
        // v5.0.0: Gemini added — it produces images natively via responseModalities
        $supported_providers = array('openai', 'google');
        return in_array($provider, $supported_providers, true);
    }

    /**
     * Build the final image prompt from the user's description, the article
     * topic and the chosen style.
     *
     * v5.0.0: in Auto mode this prompt is handed to the same model that just
     * wrote the article, so it can be an instruction rather than a full
     * standalone description.
     *
     * @param string $topic       Article topic.
     * @param string $description Optional user instruction from the dashboard.
     * @param string $style       Style key from the Style dropdown.
     * @return string The prompt to send.
     */
    /**
     * What is the image actually about?
     *
     * In the video-driven generation modes the article is built from a video, so
     * the video's own title describes the subject far better than the topic field
     * (which the user often leaves as a short note). Everywhere else the article
     * title is the subject.
     *
     * @param array $args The generation payload.
     * @return string The subject, or '' when nothing usable was supplied.
     */
    public static function resolve_subject($args) {
        $mode = isset($args['generation_mode']) ? (string) $args['generation_mode'] : '';
        $video_modes = array('ai-video-url-context', 'ai-channel-context', 'video_url', 'channel');

        if (in_array($mode, $video_modes, true)) {
            foreach (array('video_title', 'videoTitle') as $key) {
                $video_title = isset($args[$key]) ? trim((string) $args[$key]) : '';

                if ($video_title !== '' && strcasecmp($video_title, 'Video') !== 0) {
                    return $video_title;
                }
            }

            // Video metadata may arrive nested
            if (!empty($args['video_context_metadata']['title'])) {
                return trim((string) $args['video_context_metadata']['title']);
            }
        }

        foreach (array('topic', 'title') as $key) {
            $value = isset($args[$key]) ? trim((string) $args[$key]) : '';

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    public static function build_prompt($topic, $description = '', $style = 'photo') {
        $description = trim(wp_strip_all_tags((string) $description));
        $subject = trim(wp_strip_all_tags((string) $topic));

        if ($description === '') {
            // No description: draw the subject itself (the video title in the
            // video-driven modes, otherwise the article title).
            $prompt = 'A high-quality, professional image representing: ' . sanitize_text_field($subject)
                . '. The image should be clear, well-lit, and suitable for use as a featured image in a blog article.';
        } else {
            // Description given: use it, and add the subject as extra context so
            // the image comes out MORE precise, not less.
            $prompt = $description;

            if ($subject !== '') {
                $prompt .= "\n\nThe image accompanies an article about: " . sanitize_text_field($subject) . '.';
            }
        }

        $style_map = array(
            'photo'        => 'photorealistic photograph',
            'illustration' => 'digital art illustration',
            'abstract'     => 'abstract artwork',
            'painting'     => 'oil painting',
            'sketch'       => 'pencil sketch',
            'anime'        => 'anime/manga art style',
            'realistic'    => 'photorealistic photograph',
        );

        $style_key = sanitize_text_field((string) $style);
        if (isset($style_map[$style_key])) {
            $prompt .= "\n\nStyle: " . $style_map[$style_key] . '.';
        }

        // Never let the model bake captions into the picture
        $prompt .= ' Do not include any text, watermarks or logos in the image.';

        return $prompt;
    }

    /**
     * Download image from URL and save to WordPress Media Library
     *
     * @param string $image_url The temporary image URL from AI provider
     * @param string $topic     The article topic (used for image title/alt text)
     * @param int    $user_id   The user ID who owns this image
     * @return int The attachment ID in Media Library
     * @throws Exception If download or upload fails
     */
    public static function save_to_media_library($image_url, $topic, $user_id) {
        // Download the image from temporary URL
        $response = wp_remote_get($image_url, array(
            'timeout' => 60,
            'sslverify' => true
        ));

        if (is_wp_error($response)) {
            throw new Exception('Failed to download image: ' . esc_html($response->get_error_message()));
        }

        $image_data = wp_remote_retrieve_body($response);

        if (empty($image_data)) {
            throw new Exception('Downloaded image is empty');
        }

        // Generate filename from topic
        $filename = sanitize_file_name($topic) . '-' . time() . '.png';

        // Upload to WordPress
        $upload = wp_upload_bits($filename, null, $image_data);

        if (!empty($upload['error'])) {
            throw new Exception('Failed to upload image: ' . esc_html($upload['error']));
        }

        // Prepare attachment data
        $file_path = $upload['file'];
        $file_type = wp_check_filetype($filename, null);

        $attachment = array(
            'post_mime_type' => $file_type['type'],
            'post_title'     => sanitize_text_field($topic),
            'post_content'   => '',
            'post_status'    => 'inherit',
            'post_author'    => intval($user_id)
        );

        // Insert attachment into Media Library
        $attachment_id = wp_insert_attachment($attachment, $file_path);

        if (is_wp_error($attachment_id)) {
            throw new Exception('Failed to create attachment: ' . esc_html($attachment_id->get_error_message()));
        }

        // Generate attachment metadata
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attachment_metadata = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $attachment_metadata);

        // Set alt text for accessibility
        update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($topic));

        return $attachment_id;
    }


    /**
     * Save a base64 image payload returned by OpenAI GPT Image models.
     *
     * @param string $base64_image Base64 encoded image bytes.
     * @param string $topic        Article topic.
     * @param int    $user_id      Owner user ID.
     * @return int Attachment ID.
     * @throws Exception If decoding or upload fails.
     */
    public static function save_base64_to_media_library($base64_image, $topic, $user_id) {
        $image_data = base64_decode($base64_image, true);
        if (empty($image_data)) {
            throw new Exception('Generated image payload is invalid');
        }

        $filename = sanitize_file_name($topic) . '-' . time() . '.png';
        $upload = wp_upload_bits($filename, null, $image_data);
        if (!empty($upload['error'])) {
            throw new Exception('Failed to upload image: ' . esc_html($upload['error']));
        }

        $file_path = $upload['file'];
        $file_type = wp_check_filetype($filename, null);
        $attachment = array(
            'post_mime_type' => $file_type['type'],
            'post_title' => sanitize_text_field($topic),
            'post_content' => '',
            'post_status' => 'inherit',
            'post_author' => intval($user_id),
        );
        $attachment_id = wp_insert_attachment($attachment, $file_path);
        if (is_wp_error($attachment_id)) {
            throw new Exception('Failed to create attachment: ' . esc_html($attachment_id->get_error_message()));
        }
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attachment_metadata = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $attachment_metadata);
        update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($topic));
        return $attachment_id;
    }
    /**
     * Attach an image to a post as featured image
     *
     * @param int $attachment_id The attachment ID from Media Library
     * @param int $post_id       The post ID to attach to
     * @return bool True on success, false on failure
     */
    public static function attach_to_post($attachment_id, $post_id) {
        // Set as featured image
        $result = set_post_thumbnail($post_id, $attachment_id);

        if ($result) {
            // Store metadata for tracking
            update_post_meta($post_id, '_taics_ai_image_generated', '1');
            update_post_meta($post_id, '_taics_ai_image_id', $attachment_id);
        }

        return $result;
    }

}
