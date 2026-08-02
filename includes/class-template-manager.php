<?php
/**
 * TAICS Template Manager Class
 *
 * @package TAICS_Content_Assistant
 * @version 2.5.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Template_Manager {
    
    /**
     * Available layout templates
     */
    private static $templates = array(
        1 => array(
            'id' => 1,
            'name' => 'Text Only',
            'description' => 'Simple text-based content without images',
            'photos' => 0,
            'layout' => 'text-only',
            'preview' => 'template-1.svg'
        ),
        2 => array(
            'id' => 2,
            'name' => 'Single Image',
            'description' => 'Article with one featured image',
            'photos' => 1,
            'layout' => 'single-image',
            'preview' => 'template-2.svg'
        ),
        3 => array(
            'id' => 3,
            'name' => 'Dual Images',
            'description' => 'Content with two images side by side',
            'photos' => 2,
            'layout' => 'dual-image',
            'preview' => 'template-3.svg'
        ),
        4 => array(
            'id' => 4,
            'name' => 'Triple Images',
            'description' => 'Content with three images in grid',
            'photos' => 3,
            'layout' => 'triple-image',
            'preview' => 'template-4.svg'
        ),
        5 => array(
            'id' => 5,
            'name' => 'Centered Image',
            'description' => 'Article with centered featured image',
            'photos' => 1,
            'layout' => 'centered-image',
            'preview' => 'template-5.svg'
        ),
        6 => array(
            'id' => 6,
            'name' => 'Side Images',
            'description' => 'Text with images on the sides',
            'photos' => 2,
            'layout' => 'side-images',
            'preview' => 'template-6.svg'
        ),
        7 => array(
            'id' => 7,
            'name' => 'Gallery Style',
            'description' => 'Magazine-style image gallery',
            'photos' => 3,
            'layout' => 'gallery-style',
            'preview' => 'template-7.svg'
        ),
        8 => array(
            'id' => 8,
            'name' => 'Magazine Style',
            'description' => 'Professional magazine layout',
            'photos' => 3,
            'layout' => 'magazine-style',
            'preview' => 'template-8.svg'
        ),
        9 => array(
            'id' => 9,
            'name' => 'Professional Style',
            'description' => 'Corporate professional layout',
            'photos' => 3,
            'layout' => 'professional-style',
            'preview' => 'template-9.svg'
        )
    );
    
    /**
     * Get all available templates
     */
    public static function get_all_templates() {
        return self::$templates;
    }
    
    /**
     * Get specific template by ID
     */
    public static function get_template($template_id) {
        $template_id = intval($template_id);
        return isset(self::$templates[$template_id]) ? self::$templates[$template_id] : null;
    }
    
    /**
     * Get templates by photo count
     */
    public static function get_templates_by_photo_count($photo_count) {
        $photo_count = intval($photo_count);
        $filtered = array();
        
        foreach (self::$templates as $template) {
            if ($template['photos'] === $photo_count) {
                $filtered[] = $template;
            }
        }
        
        return $filtered;
    }
    
    /**
     * Apply template to content
     */
    public static function apply_template($content, $template_id, $photos = array()) {
        $template = self::get_template($template_id);
        
        if (!$template) {
            return $content;
        }
        
        switch ($template['layout']) {
            case 'text-only':
                return self::apply_text_only_template($content);
                
            case 'single-image':
                return self::apply_single_image_template($content, $photos);
                
            case 'dual-image':
                return self::apply_dual_image_template($content, $photos);
                
            case 'triple-image':
                return self::apply_triple_image_template($content, $photos);
                
            case 'centered-image':
                return self::apply_centered_image_template($content, $photos);
                
            case 'side-images':
                return self::apply_side_images_template($content, $photos);
                
            case 'gallery-style':
                return self::apply_gallery_style_template($content, $photos);
                
            case 'magazine-style':
                return self::apply_magazine_style_template($content, $photos);
                
            case 'professional-style':
                return self::apply_professional_style_template($content, $photos);
                
            default:
                return $content;
        }
    }
    
    /**
     * Apply text-only template
     */
    private static function apply_text_only_template($content) {
        // Simple text formatting with proper paragraph structure
        $paragraphs = explode("\n\n", $content);
        $formatted = '';
        
        foreach ($paragraphs as $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-text-paragraph">' . trim($paragraph) . '</p>' . "\n";
            }
        }
        
        return '<div class="taics-template taics-template-text-only">' . $formatted . '</div>';
    }
    
    /**
     * Apply single image template
     */
    private static function apply_single_image_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '';
        
        // Add featured image at the beginning
        if (!empty($photos) && is_array($photos)) {
            $first_image = reset($photos);
            $formatted .= '<div class="taics-featured-image">';
            $formatted .= '<img src="' . esc_url($first_image) . '" alt="Featured Image" class="taics-single-image" />';
            $formatted .= '</div>' . "\n";
        }
        
        // Add content paragraphs
        foreach ($paragraphs as $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($paragraph) . '</p>' . "\n";
            }
        }
        
        return '<div class="taics-template taics-template-single-image">' . $formatted . '</div>';
    }
    
    /**
     * Apply dual image template
     */
    private static function apply_dual_image_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '';
        $paragraph_count = count($paragraphs);
        $insert_point = intval($paragraph_count / 2);
        
        foreach ($paragraphs as $index => $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($paragraph) . '</p>' . "\n";
            }
            
            // Insert images at strategic points
            if ($index === 1 && !empty($photos[0])) {
                $formatted .= '<div class="taics-image-left">';
                $formatted .= '<img src="' . esc_url($photos[0]) . '" alt="Image 1" class="taics-dual-image" />';
                $formatted .= '</div>' . "\n";
            }
            
            if ($index === $insert_point && !empty($photos[1])) {
                $formatted .= '<div class="taics-image-right">';
                $formatted .= '<img src="' . esc_url($photos[1]) . '" alt="Image 2" class="taics-dual-image" />';
                $formatted .= '</div>' . "\n";
            }
        }
        
        return '<div class="taics-template taics-template-dual-image">' . $formatted . '</div>';
    }
    
    /**
     * Apply triple image template
     */
    private static function apply_triple_image_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '';
        $paragraph_count = count($paragraphs);
        
        foreach ($paragraphs as $index => $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($paragraph) . '</p>' . "\n";
            }
            
            // Insert images at strategic points
            if ($index === 1 && !empty($photos[0])) {
                $formatted .= '<div class="taics-image-container">';
                $formatted .= '<img src="' . esc_url($photos[0]) . '" alt="Image 1" class="taics-triple-image" />';
                $formatted .= '</div>' . "\n";
            }
            
            if ($index === intval($paragraph_count / 2) && !empty($photos[1])) {
                $formatted .= '<div class="taics-image-container">';
                $formatted .= '<img src="' . esc_url($photos[1]) . '" alt="Image 2" class="taics-triple-image" />';
                $formatted .= '</div>' . "\n";
            }
            
            if ($index === ($paragraph_count - 2) && !empty($photos[2])) {
                $formatted .= '<div class="taics-image-container">';
                $formatted .= '<img src="' . esc_url($photos[2]) . '" alt="Image 3" class="taics-triple-image" />';
                $formatted .= '</div>' . "\n";
            }
        }
        
        return '<div class="taics-template taics-template-triple-image">' . $formatted . '</div>';
    }
    
    /**
     * Apply centered image template
     */
    private static function apply_centered_image_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '';
        $paragraph_count = count($paragraphs);
        $center_point = intval($paragraph_count / 2);
        
        foreach ($paragraphs as $index => $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($paragraph) . '</p>' . "\n";
            }
            
            // Insert centered image at the middle
            if ($index === $center_point && !empty($photos[0])) {
                $formatted .= '<div class="taics-centered-image-container">';
                $formatted .= '<img src="' . esc_url($photos[0]) . '" alt="Centered Image" class="taics-centered-image" />';
                $formatted .= '</div>' . "\n";
            }
        }
        
        return '<div class="taics-template taics-template-centered-image">' . $formatted . '</div>';
    }
    
    /**
     * Apply side images template
     */
    private static function apply_side_images_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '<div class="taics-side-images-layout">';
        
        // Left sidebar with first image
        if (!empty($photos[0])) {
            $formatted .= '<div class="taics-sidebar-left">';
            $formatted .= '<img src="' . esc_url($photos[0]) . '" alt="Side Image 1" class="taics-side-image" />';
            $formatted .= '</div>';
        }
        
        // Main content
        $formatted .= '<div class="taics-main-content">';
        foreach ($paragraphs as $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($paragraph) . '</p>' . "\n";
            }
        }
        $formatted .= '</div>';
        
        // Right sidebar with second image
        if (!empty($photos[1])) {
            $formatted .= '<div class="taics-sidebar-right">';
            $formatted .= '<img src="' . esc_url($photos[1]) . '" alt="Side Image 2" class="taics-side-image" />';
            $formatted .= '</div>';
        }
        
        $formatted .= '</div>';
        return '<div class="taics-template taics-template-side-images">' . $formatted . '</div>';
    }
    
    /**
     * Apply gallery style template
     */
    private static function apply_gallery_style_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '';
        
        // Image gallery at the top
        if (!empty($photos) && count($photos) >= 3) {
            $formatted .= '<div class="taics-image-gallery">';
            foreach (array_slice($photos, 0, 3) as $index => $photo) {
                $formatted .= '<div class="taics-gallery-item">';
                $formatted .= '<img src="' . esc_url($photo) . '" alt="Gallery Image ' . ($index + 1) . '" class="taics-gallery-image" />';
                $formatted .= '</div>';
            }
            $formatted .= '</div>' . "\n";
        }
        
        // Content below gallery
        foreach ($paragraphs as $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($paragraph) . '</p>' . "\n";
            }
        }
        
        return '<div class="taics-template taics-template-gallery-style">' . $formatted . '</div>';
    }
    
    /**
     * Apply magazine style template
     */
    private static function apply_magazine_style_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '<div class="taics-magazine-layout">';
        
        // Feature section with large image
        if (!empty($photos[0])) {
            $formatted .= '<div class="taics-feature-section">';
            $formatted .= '<img src="' . esc_url($photos[0]) . '" alt="Feature Image" class="taics-feature-image" />';
            $formatted .= '<div class="taics-feature-text">';
            if (!empty($paragraphs[0])) {
                $formatted .= '<p class="taics-feature-paragraph">' . trim($paragraphs[0]) . '</p>';
            }
            $formatted .= '</div></div>';
        }
        
        // Two column layout with remaining content and images
        $formatted .= '<div class="taics-magazine-columns">';
        $formatted .= '<div class="taics-magazine-column">';
        
        // Left column content
        $remaining_paragraphs = array_slice($paragraphs, 1);
        $half_point = intval(count($remaining_paragraphs) / 2);
        
        for ($i = 0; $i < $half_point; $i++) {
            if (!empty($remaining_paragraphs[$i])) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($remaining_paragraphs[$i]) . '</p>';
            }
        }
        
        // Add second image to left column
        if (!empty($photos[1])) {
            $formatted .= '<img src="' . esc_url($photos[1]) . '" alt="Column Image" class="taics-column-image" />';
        }
        
        $formatted .= '</div><div class="taics-magazine-column">';
        
        // Right column content
        for ($i = $half_point; $i < count($remaining_paragraphs); $i++) {
            if (!empty($remaining_paragraphs[$i])) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($remaining_paragraphs[$i]) . '</p>';
            }
        }
        
        // Add third image to right column
        if (!empty($photos[2])) {
            $formatted .= '<img src="' . esc_url($photos[2]) . '" alt="Column Image" class="taics-column-image" />';
        }
        
        $formatted .= '</div></div></div>';
        return '<div class="taics-template taics-template-magazine-style">' . $formatted . '</div>';
    }
    
    /**
     * Apply professional style template
     */
    private static function apply_professional_style_template($content, $photos) {
        $paragraphs = explode("\n\n", $content);
        $formatted = '<div class="taics-professional-layout">';
        
        // Header with title and lead image
        if (!empty($photos[0])) {
            $formatted .= '<div class="taics-professional-header">';
            $formatted .= '<img src="' . esc_url($photos[0]) . '" alt="Header Image" class="taics-professional-header-image" />';
            $formatted .= '</div>';
        }
        
        // Main content area
        $formatted .= '<div class="taics-professional-content">';
        
        // Introduction paragraph
        if (!empty($paragraphs[0])) {
            $formatted .= '<div class="taics-professional-intro">';
            $formatted .= '<p class="taics-intro-paragraph">' . trim($paragraphs[0]) . '</p>';
            $formatted .= '</div>';
        }
        
        // Content with integrated images
        $remaining_paragraphs = array_slice($paragraphs, 1);
        $paragraph_count = count($remaining_paragraphs);
        
        foreach ($remaining_paragraphs as $index => $paragraph) {
            if (trim($paragraph)) {
                $formatted .= '<p class="taics-content-paragraph">' . trim($paragraph) . '</p>';
            }
            
            // Insert images at strategic points
            if ($index === intval($paragraph_count / 3) && !empty($photos[1])) {
                $formatted .= '<div class="taics-professional-image-section">';
                $formatted .= '<img src="' . esc_url($photos[1]) . '" alt="Content Image" class="taics-professional-content-image" />';
                $formatted .= '</div>';
            }
            
            if ($index === intval($paragraph_count * 2/3) && !empty($photos[2])) {
                $formatted .= '<div class="taics-professional-image-section">';
                $formatted .= '<img src="' . esc_url($photos[2]) . '" alt="Content Image" class="taics-professional-content-image" />';
                $formatted .= '</div>';
            }
        }
        
        $formatted .= '</div></div>';
        return '<div class="taics-template taics-template-professional-style">' . $formatted . '</div>';
    }
    
    /**
     * Get template preview HTML
     */
    public static function get_template_preview($template_id) {
        $template = self::get_template($template_id);
        
        if (!$template) {
            return '';
        }
        
        $preview = '<div class="taics-template-preview taics-preview-' . $template['layout'] . '">';
        $preview .= '<div class="taics-preview-header">';
        $preview .= '<h4>' . esc_html($template['name']) . '</h4>';
        $preview .= '<p>' . esc_html($template['description']) . '</p>';
        $preview .= '</div>';
        
        // Add preview content based on template type
        switch ($template['photos']) {
            case 0:
                $preview .= '<div class="taics-preview-content">';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '</div>';
                break;
                
            case 1:
                $preview .= '<div class="taics-preview-content">';
                $preview .= '<div class="taics-image-placeholder"></div>';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '</div>';
                break;
                
            case 2:
                $preview .= '<div class="taics-preview-content">';
                $preview .= '<div class="taics-image-placeholder small"></div>';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '<div class="taics-image-placeholder small"></div>';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '</div>';
                break;
                
            case 3:
                $preview .= '<div class="taics-preview-content">';
                $preview .= '<div class="taics-image-row">';
                $preview .= '<div class="taics-image-placeholder mini"></div>';
                $preview .= '<div class="taics-image-placeholder mini"></div>';
                $preview .= '<div class="taics-image-placeholder mini"></div>';
                $preview .= '</div>';
                $preview .= '<div class="taics-text-block"></div>';
                $preview .= '</div>';
                break;
        }
        
        $preview .= '<div class="taics-preview-footer">';
        $preview .= '<span class="taics-photo-count">' . $template['photos'] . ' photos</span>';
        $preview .= '</div>';
        $preview .= '</div>';
        
        return $preview;
    }
    
    /**
     * Get template CSS classes
     */
    public static function get_template_css_classes($template_id) {
        $template = self::get_template($template_id);
        
        if (!$template) {
            return '';
        }
        
        $classes = array(
            'taics-template',
            'taics-template-' . $template['layout'],
            'taics-photos-' . $template['photos']
        );
        
        return implode(' ', $classes);
    }
    
    /**
     * Validate template configuration
     */
    public static function validate_template_config($template_id, $photos) {
        $template = self::get_template($template_id);
        
        if (!$template) {
            return array(
                'valid' => false,
                'message' => 'Invalid template ID'
            );
        }
        
        $required_photos = $template['photos'];
        $provided_photos = is_array($photos) ? count(array_filter($photos)) : 0;
        
        if ($required_photos > 0 && $provided_photos < $required_photos) {
            return array(
                'valid' => false,
                'message' => sprintf(
                    'Template "%s" requires %d photos, but only %d provided',
                    $template['name'],
                    $required_photos,
                    $provided_photos
                )
            );
        }
        
        return array('valid' => true);
    }
    
    /**
     * Get templates for JavaScript
     */
    public static function get_templates_for_js() {
        return array_values(self::$templates);
    }
}
