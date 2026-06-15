<?php
/**
 * Settings page template
 * Displays tabbed interface for AI SEO Meta Generator settings
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get current tab
$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'preview';

// Check AI support
$ai_supported = function_exists( 'wp_ai_client_prompt' ) && 
                wp_ai_client_prompt( 'test' )->is_supported_for_text_generation();
?>

<div class="wrap ai-seo-meta-settings">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
    <p class="description">
        Generate SEO-optimized meta tags using AI. Configure settings and manage your content's SEO metadata.
    </p>
    
    <?php if ( ! $ai_supported ) : ?>
        <div class="notice notice-warning">
            <p>
                <strong>AI Not Available:</strong> 
                AI text generation is not configured. 
                Please set up an AI provider in 
                <a href="<?php echo admin_url( 'options-general.php?page=connectors' ); ?>">Settings → Connectors</a> 
                to use this plugin.
            </p>
        </div>
    <?php endif; ?>
    
    <!-- Tabs -->
    <nav class="nav-tab-wrapper wp-clearfix" id="ai-seo-tabs">
        <a href="#preview" data-tab="preview"
           class="nav-tab <?php echo $current_tab === 'preview' ? 'nav-tab-active' : ''; ?>">
            Preview
        </a>
        <a href="#general" data-tab="general"
           class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">
            General
        </a>
        <a href="#best-practices" data-tab="best-practices"
           class="nav-tab <?php echo $current_tab === 'best-practices' ? 'nav-tab-active' : ''; ?>">
            SEO Best Practices
        </a>
        <a href="#post-types" data-tab="post-types"
           class="nav-tab <?php echo $current_tab === 'post-types' ? 'nav-tab-active' : ''; ?>">
            Post Types
        </a>
        <a href="#advanced" data-tab="advanced"
           class="nav-tab <?php echo $current_tab === 'advanced' ? 'nav-tab-active' : ''; ?>">
            Advanced
        </a>
    </nav>
    
    <!-- Tab Contents (all loaded, shown/hidden via JS) -->
    <div class="tab-content-preview" data-tab-content="preview" style="<?php echo $current_tab !== 'preview' ? 'display:none;' : ''; ?>">
        <?php require __DIR__ . '/tabs/tab-preview.php'; ?>
    </div>
    
    <div class="tab-content-general" data-tab-content="general" style="<?php echo $current_tab !== 'general' ? 'display:none;' : ''; ?>">
        <?php require __DIR__ . '/tabs/tab-general.php'; ?>
    </div>
    
    <div class="tab-content-best-practices" data-tab-content="best-practices" style="<?php echo $current_tab !== 'best-practices' ? 'display:none;' : ''; ?>">
        <?php require __DIR__ . '/tabs/tab-best-practices.php'; ?>
    </div>
    
    <div class="tab-content-post-types" data-tab-content="post-types" style="<?php echo $current_tab !== 'post-types' ? 'display:none;' : ''; ?>">
        <?php require __DIR__ . '/tabs/tab-post-types.php'; ?>
    </div>
    
    <div class="tab-content-advanced" data-tab-content="advanced" style="<?php echo $current_tab !== 'advanced' ? 'display:none;' : ''; ?>">
        <?php require __DIR__ . '/tabs/tab-advanced.php'; ?>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // Client-side tab switching
        $('#ai-seo-tabs a').on('click', function(e) {
            e.preventDefault();
            
            var targetTab = $(this).data('tab');
            
            // Update tab active state
            $('#ai-seo-tabs a').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            
            // Hide all tab contents
            $('[data-tab-content]').hide();
            
            // Show target tab content
            $('[data-tab-content="' + targetTab + '"]').show();
            
            // Update URL without page reload (History API)
            var newUrl = '?page=ai-seo-meta-generator&tab=' + targetTab;
            history.pushState({ tab: targetTab }, '', newUrl);
        });
        
        // Handle browser back/forward buttons
        window.addEventListener('popstate', function(event) {
            if (event.state && event.state.tab) {
                var targetTab = event.state.tab;
                
                // Update tab active state
                $('#ai-seo-tabs a').removeClass('nav-tab-active');
                $('#ai-seo-tabs a[data-tab="' + targetTab + '"]').addClass('nav-tab-active');
                
                // Hide all tab contents
                $('[data-tab-content]').hide();
                
                // Show target tab content
                $('[data-tab-content="' + targetTab + '"]').show();
            }
        });
    });
    </script>
</div>
