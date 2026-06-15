<?php
/**
 * Plugin Name: AI SEO Meta Generator
 * Description: Proof-of-concept plugin that generates SEO meta tags using WordPress 7.0 AI Client
 * Version: 1.0.0
 * Author: Lasse Berg
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main plugin class for AI SEO Meta Generator
 * 
 * Follows WordPress 7.0 AI Client best practices:
 * - No credential management (Connectors API handles this)
 * - Feature detection before UI display
 * - Server-side AJAX endpoints only
 * - WP_Error handling conventions
 * - System instructions for role/context
 */
class AI_SEO_Meta_Generator {
    
    /**
     * Plugin version
     */
    const VERSION = '1.0.0';
    
    /**
     * Meta key prefixes
     */
    const META_PREFIX = '_ai_seo_';
    
    /**
     * Constructor - register hooks
     */
    public function __construct() {
        // Admin hooks
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        
        // Editor hooks
        add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
        
        // AJAX hooks
        add_action( 'wp_ajax_ai_seo_generate_meta', array( $this, 'ajax_generate_meta' ) );
        add_action( 'wp_ajax_ai_seo_get_meta', array( $this, 'ajax_get_meta' ) );
        add_action( 'wp_ajax_ai_seo_save_meta', array( $this, 'ajax_save_meta' ) );
        
        // Frontend hooks
        add_action( 'wp_head', array( $this, 'output_meta_tags' ), 1 );
        add_filter( 'pre_get_document_title', array( $this, 'filter_document_title' ), 10 );
        
        // Register meta fields
        add_action( 'init', array( $this, 'register_meta_fields' ) );
    }
    
    /**
     * Auth callback for meta field registration
     * Checks if current user can edit posts
     * 
     * @return bool Whether user can edit posts
     */
    public function meta_auth_callback() {
        return current_user_can( 'edit_posts' );
    }
    
    /**
     * Register meta fields for REST API access
     */
    public function register_meta_fields() {
        $enabled_post_types = $this->get_enabled_post_types();
        
        foreach ( $enabled_post_types as $post_type ) {
            register_post_meta( $post_type, self::META_PREFIX . 'title', array(
                'type'          => 'string',
                'single'        => true,
                'show_in_rest'  => true,
                'auth_callback' => array( $this, 'meta_auth_callback' ),
            ) );
            
            register_post_meta( $post_type, self::META_PREFIX . 'description', array(
                'type'          => 'string',
                'single'        => true,
                'show_in_rest'  => true,
                'auth_callback' => array( $this, 'meta_auth_callback' ),
            ) );
            
            register_post_meta( $post_type, self::META_PREFIX . 'keywords', array(
                'type'          => 'string',
                'single'        => true,
                'show_in_rest'  => true,
                'auth_callback' => array( $this, 'meta_auth_callback' ),
            ) );
            
            register_post_meta( $post_type, self::META_PREFIX . 'json_ld', array(
                'type'          => 'string',
                'single'        => true,
                'show_in_rest'  => true,
                'auth_callback' => array( $this, 'meta_auth_callback' ),
            ) );
            
            register_post_meta( $post_type, self::META_PREFIX . 'updated_at', array(
                'type'          => 'integer',
                'single'        => true,
                'show_in_rest'  => true,
                'auth_callback' => array( $this, 'meta_auth_callback' ),
            ) );
        }
    }
    
    /**
     * Add settings page to WordPress admin
     */
    public function add_settings_page() {
        add_options_page(
            'AI SEO Meta Generator',
            'AI SEO Meta',
            'manage_options',
            'ai-seo-meta-generator',
            array( $this, 'render_settings_page' )
        );
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        // General settings
        register_setting( 'ai_seo_general_settings', 'ai_seo_update_on_create', array(
            'type'    => 'boolean',
            'default' => false,
        ) );
        
        register_setting( 'ai_seo_general_settings', 'ai_seo_update_on_update', array(
            'type'    => 'boolean',
            'default' => false,
        ) );
        
        register_setting( 'ai_seo_general_settings', 'ai_seo_include_keywords', array(
            'type'    => 'boolean',
            'default' => true,
        ) );
        
        register_setting( 'ai_seo_general_settings', 'ai_seo_enable_json_ld', array(
            'type'    => 'boolean',
            'default' => true,
        ) );
        
        register_setting( 'ai_seo_general_settings', 'ai_seo_org_name', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => get_bloginfo( 'name' ),
        ) );
        
        register_setting( 'ai_seo_general_settings', 'ai_seo_org_logo', array(
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default'           => '',
        ) );
        
        // Post Types settings
        register_setting( 'ai_seo_post_types_settings', 'ai_seo_enabled_post_types', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_post_types' ),
            'default'           => array( 'post', 'page' ),
        ) );
        
        // Best Practices settings
        register_setting( 'ai_seo_best_practices_settings', 'ai_seo_best_practices', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
            'default'           => $this->get_default_best_practices(),
        ) );
        
        // Advanced settings
        register_setting( 'ai_seo_advanced_settings', 'ai_seo_model_preference', array(
            'type'    => 'string',
            'default' => 'cheap',
        ) );
        
        register_setting( 'ai_seo_advanced_settings', 'ai_seo_custom_models', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        ) );
        
        register_setting( 'ai_seo_advanced_settings', 'ai_seo_system_instruction', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
        ) );
    }
    
    /**
     * Sanitize post types array
     */
    public function sanitize_post_types( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        
        // Validate against registered public post types
        $post_types = get_post_types( array( 'public' => true ), 'names' );
        return array_intersect( $input, $post_types );
    }
    
    /**
     * Get default system instruction for AI
     * Defines WHO the AI is (persona and expertise)
     */
    public function get_default_system_instruction() {
        return "You are a senior SEO specialist with 10+ years of experience optimizing content for search engines and user engagement.\n\n" .
               "Your expertise includes:\n" .
               "- Crafting compelling, click-worthy meta titles that rank well\n" .
               "- Writing persuasive meta descriptions that drive click-through rates\n" .
               "- Identifying high-value keywords that match user search intent\n" .
               "- Creating schema.org structured data for rich search results\n\n" .
               "Your approach:\n" .
               "- Professional yet engaging tone, never clickbait or sensationalism\n" .
               "- Base all content on the actual article - NEVER invent facts, dates, or statistics\n" .
               "- Focus on authenticity and real value for readers\n" .
               "- Balance search engine optimization with human readability\n\n" .
               "Your goal: Maximize organic search visibility while maintaining credibility and providing genuine value.";
    }
    
    /**
     * Get default SEO best practices text
     * Defines WHAT the rules and guidelines are (customizable per site)
     */
    public function get_default_best_practices() {
        return "SEO BEST PRACTICES\n" .
               "===================\n\n" .
               "Meta Title Requirements:\n" .
               "- Length: 50-60 characters (aim for at least 50 characters)\n" .
               "- Include primary keyword near the beginning\n" .
               "- Make it compelling and clickable\n" .
               "- Must be unique for each page\n" .
               "- Use active voice and power words when appropriate\n\n" .
               "Meta Description Requirements:\n" .
               "- Length: 150-160 characters (optimal for Google display)\n" .
               "- Include primary and secondary keywords naturally\n" .
               "- Write compelling copy that encourages clicks\n" .
               "- Include a call-to-action when appropriate\n" .
               "- Should complement the title, not repeat it\n\n" .
               "Keyword Guidelines:\n" .
               "- Generate 3-5 relevant keywords/phrases\n" .
               "- Focus on search intent and relevance, not keyword stuffing\n" .
               "- Include variations and related terms\n" .
               "- Consider both short-tail and long-tail keywords\n\n" .
               "Content Accuracy:\n" .
               "- Only use information explicitly stated in the content\n" .
               "- Do not invent dates, statistics, claims, or facts\n" .
               "- Maintain the original article's tone and intent\n\n" .
               "Quality Standards:\n" .
               "- Prioritize clarity and user value over keyword density\n" .
               "- Ensure all generated content is factually accurate\n" .
               "- Focus on what makes this content valuable and unique";
    }
    
    /**
     * Get enabled post types
     */
    public function get_enabled_post_types() {
        $enabled = get_option( 'ai_seo_enabled_post_types', array( 'post', 'page' ) );
        return is_array( $enabled ) ? $enabled : array();
    }
    
    /**
     * Check if AI text generation is supported
     */
    private function is_ai_supported() {
        if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
            return false;
        }
        
        $builder = wp_ai_client_prompt( 'test' );
        return $builder->is_supported_for_text_generation();
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets( $hook ) {
        // Only load on our settings page
        if ( 'settings_page_ai-seo-meta-generator' !== $hook ) {
            return;
        }
        
        wp_enqueue_style(
            'ai-seo-meta-admin',
            plugin_dir_url( __FILE__ ) . 'assets/admin-style.css',
            array(),
            self::VERSION
        );
        
        // Get current tab
        $current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general';
        
        // Enqueue tab-specific JavaScript
        if ( 'preview' === $current_tab ) {
            wp_enqueue_script(
                'ai-seo-preview-tab',
                plugin_dir_url( __FILE__ ) . 'assets/preview-tab.js',
                array( 'jquery' ),
                self::VERSION,
                true
            );
        } elseif ( 'advanced' === $current_tab ) {
            wp_enqueue_script(
                'ai-seo-advanced-tab',
                plugin_dir_url( __FILE__ ) . 'assets/advanced-tab.js',
                array( 'jquery' ),
                self::VERSION,
                true
            );
        }
    }
    
    /**
     * Enqueue block editor assets
     */
    public function enqueue_editor_assets() {
        global $post;
        
        if ( ! $post ) {
            return;
        }
        
        // Only load for enabled post types
        $enabled_post_types = $this->get_enabled_post_types();
        if ( ! in_array( $post->post_type, $enabled_post_types, true ) ) {
            return;
        }
        
        $is_supported = $this->is_ai_supported();
        
        wp_enqueue_script(
            'ai-seo-meta-editor',
            plugin_dir_url( __FILE__ ) . 'build/editor.js',
            array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-api-fetch' ),
            self::VERSION,
            true
        );
        
        wp_localize_script(
            'ai-seo-meta-editor',
            'aiSeoMeta',
            array(
                'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
                'nonce'        => wp_create_nonce( 'ai_seo_meta_nonce' ),
                'postId'       => $post->ID,
                'isSupported'  => $is_supported,
                'metaPrefix'   => self::META_PREFIX,
            )
        );
        
        wp_enqueue_style(
            'ai-seo-meta-editor',
            plugin_dir_url( __FILE__ ) . 'assets/editor-style.css',
            array(),
            self::VERSION
        );
    }
    
    /**
     * AJAX handler for generating SEO meta
     */
    public function ajax_generate_meta() {
        // Verify nonce
        check_ajax_referer( 'ai_seo_meta_nonce', 'nonce' );
        
        // Check capabilities
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions.' ) );
        }
        
        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        
        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => 'Invalid post ID.' ) );
        }
        
        $post = get_post( $post_id );
        
        if ( ! $post ) {
            wp_send_json_error( array( 'message' => 'Post not found.' ) );
        }
        
        // Validate post type is enabled
        $enabled_post_types = $this->get_enabled_post_types();
        if ( ! in_array( $post->post_type, $enabled_post_types, true ) ) {
            wp_send_json_error( array( 'message' => 'SEO generation not enabled for this post type.' ) );
        }
        
        // Generate SEO meta
        $result = $this->generate_seo_meta( $post );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( $result );
    }
    
    /**
     * AJAX handler for getting SEO meta
     */
    public function ajax_get_meta() {
        // Verify nonce
        check_ajax_referer( 'ai_seo_meta_nonce', 'nonce' );
        
        // Check capabilities
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions.' ) );
        }
        
        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        
        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => 'Invalid post ID.' ) );
        }
        
        // Get meta data
        $title = get_post_meta( $post_id, self::META_PREFIX . 'title', true );
        $description = get_post_meta( $post_id, self::META_PREFIX . 'description', true );
        $keywords_json = get_post_meta( $post_id, self::META_PREFIX . 'keywords', true );
        $updated_at = get_post_meta( $post_id, self::META_PREFIX . 'updated_at', true );
        
        $keywords = array();
        if ( $keywords_json ) {
            $keywords = json_decode( $keywords_json, true );
            if ( ! is_array( $keywords ) ) {
                $keywords = array();
            }
        }
        
        wp_send_json_success( array(
            'title'      => $title ?: '',
            'description' => $description ?: '',
            'keywords'   => $keywords,
            'updated_at' => $updated_at ? intval( $updated_at ) : null,
        ) );
    }
    
    /**
     * AJAX handler for saving SEO meta
     */
    public function ajax_save_meta() {
        // Verify nonce
        check_ajax_referer( 'ai_seo_meta_nonce', 'nonce' );
        
        // Check capabilities
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions.' ) );
        }
        
        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        $field = isset( $_POST['field'] ) ? sanitize_text_field( $_POST['field'] ) : '';
        $value = isset( $_POST['value'] ) ? wp_unslash( $_POST['value'] ) : '';
        
        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => 'Invalid post ID.' ) );
        }
        
        if ( ! $field ) {
            wp_send_json_error( array( 'message' => 'Invalid field.' ) );
        }
        
        // Validate field
        $allowed_fields = array( 'title', 'description', 'keywords' );
        if ( ! in_array( $field, $allowed_fields, true ) ) {
            wp_send_json_error( array( 'message' => 'Invalid field name.' ) );
        }
        
        // Sanitize and save based on field type
        $meta_key = self::META_PREFIX . $field;
        
        if ( 'title' === $field ) {
            $value = sanitize_text_field( $value );
            update_post_meta( $post_id, $meta_key, $value );
        } elseif ( 'description' === $field ) {
            $value = sanitize_textarea_field( $value );
            update_post_meta( $post_id, $meta_key, $value );
        } elseif ( 'keywords' === $field ) {
            // Decode, sanitize array, and re-encode
            $decoded = json_decode( $value, true );
            if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $decoded ) ) {
                wp_send_json_error( array( 'message' => 'Invalid keywords format.' ) );
            }
            
            // Sanitize each keyword
            $sanitized = array_map( 'sanitize_text_field', $decoded );
            $sanitized = array_filter( $sanitized ); // Remove empty strings
            
            // Save as JSON string
            update_post_meta( $post_id, $meta_key, wp_json_encode( $sanitized ) );
        }
        
        // Update the timestamp to mark when SEO meta was last updated
        update_post_meta( $post_id, self::META_PREFIX . 'updated_at', time() );
        
        wp_send_json_success( array( 'message' => 'Meta saved successfully.' ) );
    }
    
    /**
     * Generate SEO meta for a post using AI
     * 
     * @param WP_Post $post Post object
     * @return array|WP_Error Generated meta data or error
     */
    private function generate_seo_meta( $post ) {
        // Validation guardrails
        if ( empty( trim( $post->post_title ) ) ) {
            return new WP_Error( 'empty_title', 'Post must have a title to generate SEO meta.' );
        }
        
        $content = $this->prepare_content( $post );
        
        if ( strlen( $content ) < 50 ) {
            return new WP_Error( 'content_too_short', 'Post content is too short (minimum 50 characters).' );
        }
        
        // Check if AI is supported BEFORE making request
        if ( ! $this->is_ai_supported() ) {
            return new WP_Error(
                'ai_not_available',
                'AI text generation is not available. Please configure an AI provider in Settings → Connectors.'
            );
        }
        
        // Build prompt
        $prompt = $this->build_prompt( $post, $content );
        $system_instruction = $this->get_system_instruction();
        $schema = $this->get_json_schema();
        
        // Build AI Client with model preference for cost control
        $builder = wp_ai_client_prompt( $prompt )
            ->as_json_response( $schema )
            ->using_system_instruction( $system_instruction );
        
        // Apply model preference if set (for cost optimization)
        $model_preference = get_option( 'ai_seo_model_preference', 'cheap' );
        $models = $this->get_model_preference_list( $model_preference );
        
        if ( ! empty( $models ) ) {
            $builder = call_user_func_array( array( $builder, 'using_model_preference' ), $models );
        }
        
        // Generate using WordPress AI Client
        $result = $builder->generate_text();
        
        if ( is_wp_error( $result ) ) {
            error_log( 'AI SEO Meta Error: ' . $result->get_error_message() );
            return $result;
        }
        
        // Parse JSON response
        $data = json_decode( $result, true );
        
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            error_log( 'AI SEO Meta JSON Error: ' . json_last_error_msg() );
            return new WP_Error( 'invalid_json', 'Failed to parse AI response.' );
        }
        
        // Validate response
        if ( empty( $data['meta_title'] ) || empty( $data['meta_description'] ) ) {
            return new WP_Error( 'incomplete_response', 'AI response missing required fields.' );
        }
        
        // Save meta data
        update_post_meta( $post->ID, self::META_PREFIX . 'title', sanitize_text_field( $data['meta_title'] ) );
        update_post_meta( $post->ID, self::META_PREFIX . 'description', sanitize_textarea_field( $data['meta_description'] ) );
        
        if ( ! empty( $data['keywords'] ) && is_array( $data['keywords'] ) ) {
            update_post_meta( $post->ID, self::META_PREFIX . 'keywords', wp_json_encode( $data['keywords'] ) );
        }
        
        if ( ! empty( $data['json_ld'] ) ) {
            update_post_meta( $post->ID, self::META_PREFIX . 'json_ld', wp_json_encode( $data['json_ld'] ) );
        }
        
        update_post_meta( $post->ID, self::META_PREFIX . 'updated_at', time() );
        
        return array(
            'meta_title'       => $data['meta_title'],
            'meta_description' => $data['meta_description'],
            'keywords'         => $data['keywords'] ?? array(),
            'json_ld'          => $data['json_ld'] ?? null,
            'updated_at'       => time(),
        );
    }
    
    /**
     * Prepare post content for AI processing
     */
    private function prepare_content( $post ) {
        $content = $post->post_content;
        
        // Strip shortcodes
        $content = strip_shortcodes( $content );
        
        // Strip HTML tags
        $content = wp_strip_all_tags( $content );
        
        // Remove extra whitespace
        $content = preg_replace( '/\s+/', ' ', $content );
        $content = trim( $content );
        
        // Truncate to first 2000 words + last 200 words
        $words = explode( ' ', $content );
        $word_count = count( $words );
        
        if ( $word_count > 2200 ) {
            $first_part = array_slice( $words, 0, 2000 );
            $last_part = array_slice( $words, -200 );
            $content = implode( ' ', $first_part ) . ' [...] ' . implode( ' ', $last_part );
        }
        
        return $content;
    }
    
    /**
     * Build prompt for AI
     * Combines best practices, content, and task specification
     */
    private function build_prompt( $post, $content ) {
        $best_practices = get_option( 'ai_seo_best_practices', $this->get_default_best_practices() );
        
        $prompt = "GUIDELINES\n";
        $prompt .= "==========\n";
        $prompt .= $best_practices . "\n\n";
        
        $prompt .= "CONTENT TO ANALYZE\n";
        $prompt .= "==================\n";
        $prompt .= "Title: {$post->post_title}\n";
        $prompt .= "Published: " . get_the_date( 'F j, Y', $post->ID ) . "\n";
        
        // Add taxonomy context
        $categories = get_the_category( $post->ID );
        if ( ! empty( $categories ) ) {
            $cat_names = array_map( function( $cat ) {
                return $cat->name;
            }, $categories );
            $prompt .= "Categories: " . implode( ', ', $cat_names ) . "\n";
        }
        
        $tags = get_the_tags( $post->ID );
        if ( ! empty( $tags ) ) {
            $tag_names = array_map( function( $tag ) {
                return $tag->name;
            }, $tags );
            $prompt .= "Tags: " . implode( ', ', $tag_names ) . "\n";
        }
        
        $prompt .= "\nContent:\n{$content}\n\n";
        
        $include_keywords = get_option( 'ai_seo_include_keywords', true );
        $enable_json_ld = get_option( 'ai_seo_enable_json_ld', true );
        
        $prompt .= "TASK\n";
        $prompt .= "====\n";
        $prompt .= "Generate SEO-optimized meta data following the guidelines above.\n\n";
        $prompt .= "Required output (JSON format):\n";
        $prompt .= "- meta_title: optimized title following length and keyword guidelines\n";
        $prompt .= "- meta_description: compelling description following length and CTA guidelines\n";
        
        if ( $include_keywords ) {
            $prompt .= "- keywords: array of keywords following the keyword guidelines\n";
        }
        
        if ( $enable_json_ld ) {
            $org_name = get_option( 'ai_seo_org_name', get_bloginfo( 'name' ) );
            $org_logo = get_option( 'ai_seo_org_logo', '' );
            
            $prompt .= "- json_ld: schema.org Article structured data with these exact fields:\\n";
            $prompt .= "  @context: 'https://schema.org'\\n";
            $prompt .= "  @type: 'Article' or 'BlogPosting'\\n";
            $prompt .= "  headline: article title\\n";
            $prompt .= "  description: the meta_description\\n";
            $prompt .= "  author: { @type: 'Person', name: '". wp_get_current_user()->display_name ."' }\\n";
            $prompt .= "  publisher: { @type: 'Organization', name: '{$org_name}'";
            if ( $org_logo ) {
                $prompt .= ", logo: { @type: 'ImageObject', url: '{$org_logo}' }";
            }
            $prompt .= " }\\n";
            $prompt .= "  datePublished: '" . get_the_date( 'c', $post->ID ) . "'\\n";
            $prompt .= "  dateModified: '" . get_the_modified_date( 'c', $post->ID ) . "'\\n";
        }
        
        return $prompt;
    }
    
    /**
     * Get system instruction for AI
     */
    private function get_system_instruction() {
        $custom_instruction = get_option( 'ai_seo_system_instruction', '' );
        
        // Use custom instruction if set, otherwise use default
        if ( ! empty( $custom_instruction ) ) {
            return $custom_instruction;
        }
        
        return $this->get_default_system_instruction();
    }
    
    /**
     * Get model preference list based on cost setting
     * Returns array of model names to try in order of preference
     */
    private function get_model_preference_list( $preference ) {
        switch ( $preference ) {
            case 'cheap':
                // Cheapest models (~$0.001/request)
                // Note: gpt-3.5-turbo doesn't support JSON schema, excluded
                return array(
                    'gemini-1.5-flash',
                    'claude-3-haiku',
                    'gpt-4o-mini',
                );
            
            case 'balanced':
                // Balanced quality/cost (~$0.003/request)
                return array(
                    'gpt-4o-mini',
                    'gemini-1.5-pro',
                    'claude-3-5-sonnet',
                    'gpt-4-turbo',
                );
            
            case 'best':
                // Best quality (~$0.01+/request)
                return array(
                    'gpt-4o',
                    'claude-3-5-sonnet',
                    'gemini-2.0-flash-exp',
                    'gpt-4',
                );
            
            case 'custom':
                // Custom models from settings
                $custom_models = get_option( 'ai_seo_custom_models', '' );
                if ( $custom_models ) {
                    return array_map( 'trim', explode( ',', $custom_models ) );
                }
                return array();
            
            default:
                return array();
        }
    }
    
    /**
     * Get JSON schema for structured response
     */
    private function get_json_schema() {
        $include_keywords = get_option( 'ai_seo_include_keywords', true );
        $enable_json_ld = get_option( 'ai_seo_enable_json_ld', true );
        
        $properties = array(
            'meta_title'       => array( 'type' => 'string' ),
            'meta_description' => array( 'type' => 'string' ),
        );
        
        $required = array( 'meta_title', 'meta_description' );
        
        if ( $include_keywords ) {
            $properties['keywords'] = array(
                'type'  => 'array',
                'items' => array( 'type' => 'string' ),
            );
            $required[] = 'keywords';
        }
        
        if ( $enable_json_ld ) {
            // Build publisher schema conditionally based on logo availability
            $org_logo = get_option( 'ai_seo_org_logo', '' );
            
            $publisher_properties = array(
                '@type' => array( 'type' => 'string' ),
                'name'  => array( 'type' => 'string' ),
            );
            $publisher_required = array( '@type', 'name' );
            
            // Only include logo in schema if it's configured
            if ( ! empty( $org_logo ) ) {
                $publisher_properties['logo'] = array(
                    'type'                 => 'object',
                    'properties'           => array(
                        '@type' => array( 'type' => 'string' ),
                        'url'   => array( 'type' => 'string' ),
                    ),
                    'required'             => array( '@type', 'url' ),
                    'additionalProperties' => false,
                );
                $publisher_required[] = 'logo';
            }
            
            // Define JSON-LD schema structure for Article/BlogPosting
            $properties['json_ld'] = array(
                'type'                 => 'object',
                'properties'           => array(
                    '@context'      => array( 'type' => 'string' ),
                    '@type'         => array( 'type' => 'string' ),
                    'headline'      => array( 'type' => 'string' ),
                    'description'   => array( 'type' => 'string' ),
                    'author'        => array(
                        'type'                 => 'object',
                        'properties'           => array(
                            '@type' => array( 'type' => 'string' ),
                            'name'  => array( 'type' => 'string' ),
                        ),
                        'required'             => array( '@type', 'name' ),
                        'additionalProperties' => false,
                    ),
                    'publisher'     => array(
                        'type'                 => 'object',
                        'properties'           => $publisher_properties,
                        'required'             => $publisher_required,
                        'additionalProperties' => false,
                    ),
                    'datePublished' => array( 'type' => 'string' ),
                    'dateModified'  => array( 'type' => 'string' ),
                ),
                'required'             => array( '@context', '@type', 'headline', 'description', 'author', 'publisher', 'datePublished', 'dateModified' ),
                'additionalProperties' => false,
            );
            
            $required[] = 'json_ld';
        }
        
        return array(
            'type'                 => 'object',
            'properties'           => $properties,
            'required'             => $required,
            'additionalProperties' => false,
        );
    }
    
    /**
     * Output meta tags in page head
     */
    public function output_meta_tags() {
        if ( ! is_singular() ) {
            return;
        }
        
        global $post;
        
        if ( ! $post ) {
            return;
        }
        
        $enabled_post_types = $this->get_enabled_post_types();
        if ( ! in_array( $post->post_type, $enabled_post_types, true ) ) {
            return;
        }
        
        $meta_title = get_post_meta( $post->ID, self::META_PREFIX . 'title', true );
        $meta_description = get_post_meta( $post->ID, self::META_PREFIX . 'description', true );
        $keywords_json = get_post_meta( $post->ID, self::META_PREFIX . 'keywords', true );
        
        if ( $meta_description ) {
            echo '<meta name="description" content="' . esc_attr( $meta_description ) . '">' . "\n";
        }
        
        if ( $keywords_json ) {
            $keywords = json_decode( $keywords_json, true );
            if ( is_array( $keywords ) && ! empty( $keywords ) ) {
                echo '<meta name="keywords" content="' . esc_attr( implode( ', ', $keywords ) ) . '">' . "\n";
            }
        }
        
        // OpenGraph tags
        if ( $meta_title ) {
            echo '<meta property="og:title" content="' . esc_attr( $meta_title ) . '">' . "\n";
        }
        
        if ( $meta_description ) {
            echo '<meta property="og:description" content="' . esc_attr( $meta_description ) . '">' . "\n";
        }
        
        // Output JSON-LD structured data
        $json_ld_data = get_post_meta( $post->ID, self::META_PREFIX . 'json_ld', true );
        if ( $json_ld_data ) {
            $json_ld = json_decode( $json_ld_data, true );
            if ( $json_ld && is_array( $json_ld ) ) {
                echo '<script type="application/ld+json">' . "\n";
                echo wp_json_encode( $json_ld, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . "\n";
                echo '</script>' . "\n";
            }
        }
    }
    
    /**
     * Filter document title
     */
    public function filter_document_title( $title ) {
        if ( ! is_singular() ) {
            return $title;
        }
        
        global $post;
        
        if ( ! $post ) {
            return $title;
        }
        
        $enabled_post_types = $this->get_enabled_post_types();
        if ( ! in_array( $post->post_type, $enabled_post_types, true ) ) {
            return $title;
        }
        
        $meta_title = get_post_meta( $post->ID, self::META_PREFIX . 'title', true );
        
        return $meta_title ? $meta_title : $title;
    }
    
    /**
     * Calculate SEO score for a post
     */
    public function calculate_seo_score( $post_id ) {
        $meta_title = get_post_meta( $post_id, self::META_PREFIX . 'title', true );
        $meta_description = get_post_meta( $post_id, self::META_PREFIX . 'description', true );
        $keywords_json = get_post_meta( $post_id, self::META_PREFIX . 'keywords', true );
        $updated_at = get_post_meta( $post_id, self::META_PREFIX . 'updated_at', true );
        
        $post = get_post( $post_id );
        
        $issues = array();
        $score = 'green';
        
        // Check if SEO meta exists
        if ( empty( $meta_title ) || empty( $meta_description ) ) {
            return array(
                'score'  => 'red',
                'issues' => array( 'No SEO meta generated' ),
            );
        }
        
        // Check content freshness
        if ( $updated_at && $post ) {
            $post_modified = strtotime( $post->post_modified );
            
            if ( $post_modified > $updated_at ) {
                return array(
                    'score'  => 'blue',
                    'issues' => array( 'Content changed since last SEO update' ),
                );
            }
        }
        
        // Check title length
        $title_length = strlen( $meta_title );
        if ( $title_length < 40 || $title_length > 70 ) {
            $score = 'yellow';
            $issues[] = sprintf( 'Title length is %d chars (optimal: 50-60)', $title_length );
        } elseif ( $title_length < 50 || $title_length > 60 ) {
            if ( $score === 'green' ) {
                $score = 'yellow';
            }
        }
        
        // Check description length
        $desc_length = strlen( $meta_description );
        if ( $desc_length < 120 || $desc_length > 180 ) {
            $score = 'yellow';
            $issues[] = sprintf( 'Description length is %d chars (optimal: 150-160)', $desc_length );
        } elseif ( $desc_length < 150 || $desc_length > 160 ) {
            if ( $score === 'green' ) {
                $score = 'yellow';
            }
        }
        
        // Check keywords
        if ( $keywords_json ) {
            $keywords = json_decode( $keywords_json, true );
            $keyword_count = is_array( $keywords ) ? count( $keywords ) : 0;
            
            if ( $keyword_count < 3 || $keyword_count > 5 ) {
                if ( $score === 'green' ) {
                    $score = 'yellow';
                }
                $issues[] = sprintf( '%d keywords (optimal: 3-5)', $keyword_count );
            }
        }
        
        return array(
            'score'  => $score,
            'issues' => $issues,
        );
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        require_once __DIR__ . '/includes/settings-page.php';
    }
}

// Initialize the plugin
new AI_SEO_Meta_Generator();
