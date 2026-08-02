<?php
/**
 * TAICS Photo Manager
 *
 * Secure WordPress Media Library upload/delete wrapper for layout photos.
 *
 * @package TAICS_Content_Assistant
 * @version 4.9.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Photo_Manager {
    public function handle_upload(array $uploaded_file) {
        if (!current_user_can('upload_files')) {
            return array('success' => false, 'message' => esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
        }
        if (empty($uploaded_file['tmp_name']) || !is_uploaded_file($uploaded_file['tmp_name'])) {
            return array('success' => false, 'message' => esc_html__('Invalid file upload - not a valid uploaded file', 'technodrome-ai-content-assistant'));
        }

        $allowed_mimes = array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        );
        $check = wp_check_filetype_and_ext($uploaded_file['tmp_name'], $uploaded_file['name'], $allowed_mimes);
        if (empty($check['type']) || empty($check['ext'])) {
            return array('success' => false, 'message' => esc_html__('Invalid file type. Only images are allowed.', 'technodrome-ai-content-assistant'));
        }

        $image_info = @getimagesize($uploaded_file['tmp_name']);
        if (!$image_info || empty($image_info['mime']) || $image_info['mime'] !== $check['type']) {
            return array('success' => false, 'message' => esc_html__('Invalid image file.', 'technodrome-ai-content-assistant'));
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $upload = wp_handle_upload($uploaded_file, array('test_form' => false, 'mimes' => $allowed_mimes));
        if (isset($upload['error'])) {
            return array('success' => false, 'message' => esc_html($upload['error']));
        }

        $attachment = array(
            'post_mime_type' => $upload['type'],
            'post_title' => sanitize_text_field(pathinfo($uploaded_file['name'], PATHINFO_FILENAME)),
            'post_content' => '',
            'post_status' => 'inherit',
            'post_author' => get_current_user_id(),
        );
        $attachment_id = wp_insert_attachment($attachment, $upload['file']);
        if (is_wp_error($attachment_id)) {
            return array('success' => false, 'message' => esc_html($attachment_id->get_error_message()));
        }
        $metadata = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        wp_update_attachment_metadata($attachment_id, $metadata);

        return array(
            'success' => true,
            'data' => array(
                'id' => $attachment_id,
                'url' => esc_url_raw($upload['url']),
                'alt' => get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
                'width' => isset($image_info[0]) ? (int) $image_info[0] : 0,
                'height' => isset($image_info[1]) ? (int) $image_info[1] : 0,
            ),
        );
    }

    public function delete_photo($photo_id) {
        $photo_id = absint($photo_id);
        if (!$photo_id) {
            return false;
        }
        $attachment = get_post($photo_id);
        if (!$attachment || $attachment->post_type !== 'attachment') {
            return false;
        }
        if ((int) $attachment->post_author !== get_current_user_id() && !current_user_can('delete_others_posts')) {
            return false;
        }
        return (bool) wp_delete_attachment($photo_id, true);
    }
}
