<?php
/**
 * AI Image Generator Service Class
 *
 * Centralized service for AI image generation across all providers
 * Handles DALL-E 3 image generation, WordPress Media Library integration,
 * and featured image attachment.
 *
 * @package TAICS_Content_Assistant
 * @version 4.9.0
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
     *     @type string $provider    The AI provider (currently only 'openai' supported)
     *     @type string $api_key     The API key for the provider
     * }
     * @return array {
     *     @type string $url            Temporary URL of generated image
     *     @type string $revised_prompt The prompt DALL-E actually used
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

        // Route to provider-specific implementation
        if ($args['provider'] === 'openai') {
            require_once plugin_dir_path(__FILE__) . 'class-ai-providers.php';
            return TAICS_Provider_Openai::generate_image($args);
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
        // Currently only OpenAI (DALL-E 3) is supported
        $supported_providers = array('openai');
        return in_array($provider, $supported_providers, true);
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

    /**
     * Build an optimized image prompt from article topic
     *
     * @param string $topic           The article topic
     * @param string $article_content Optional article content for context
     * @return string The optimized prompt for DALL-E
     */
    private static function build_image_prompt($topic, $article_content = '') {
        // Start with base prompt
        $prompt = 'A high-quality, professional, photorealistic image representing: ' . sanitize_text_field($topic);

        // Add style directives for better results
        $prompt .= '. The image should be clear, well-lit, and suitable for use as a featured image in a blog article.';

        // Optional: Future enhancement - analyze article content for additional context
        // For now, keep it simple with just the topic

        return $prompt;
    }
}
