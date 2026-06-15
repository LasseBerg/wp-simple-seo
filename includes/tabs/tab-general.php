<?php
/**
 * General settings tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<form method="post" action="options.php">
    <?php settings_fields( 'ai_seo_general_settings' ); ?>
    
    <div class="ai-seo-settings-section">
        <h2>General Settings</h2>
        <p class="description">Configure automatic SEO generation behavior (coming soon).</p>
        
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">Auto-Generate SEO Meta</th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text"><span>Auto-generate options</span></legend>
                        
                        <label>
                            <input type="checkbox" 
                                   name="ai_seo_update_on_create" 
                                   value="1" 
                                   disabled
                                   <?php checked( get_option( 'ai_seo_update_on_create' ), true ); ?> />
                            Generate SEO meta when creating new posts
                            <span class="badge">Coming Soon</span>
                        </label>
                        <br><br>
                        
                        <label>
                            <input type="checkbox" 
                                   name="ai_seo_update_on_update" 
                                   value="1" 
                                   disabled
                                   <?php checked( get_option( 'ai_seo_update_on_update' ), true ); ?> />
                            Generate SEO meta when updating posts
                            <span class="badge">Coming Soon</span>
                        </label>
                        
                        <p class="description" style="margin-top: 10px;">
                            <strong>Note:</strong> Auto-generation is currently disabled. 
                            Use the manual "Generate SEO Meta" button in the post editor for now. 
                            Auto-generation will be added in a future update to give you full control over API costs.
                        </p>
                    </fieldset>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_seo_include_keywords">Include Meta Keywords</label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" 
                               id="ai_seo_include_keywords" 
                               name="ai_seo_include_keywords" 
                               value="1" 
                               <?php checked( get_option( 'ai_seo_include_keywords', true ), true ); ?> />
                        Generate and output meta keywords tag
                    </label>
                    <p class="description">
                        Modern search engines largely ignore the meta keywords tag (Google stopped using it in 2009). 
                        However, the AI can generate relevant keywords at minimal cost. 
                        Uncheck this if you want to skip keywords entirely.
                    </p>
                </td>
            </tr>
        </table>
        
        <h3>JSON-LD Structured Data</h3>
        
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="ai_seo_enable_json_ld">Enable JSON-LD</label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" 
                               id="ai_seo_enable_json_ld" 
                               name="ai_seo_enable_json_ld" 
                               value="1" 
                               <?php checked( get_option( 'ai_seo_enable_json_ld', true ), true ); ?> />
                        Generate JSON-LD structured data for posts
                    </label>
                    <p class="description">
                        JSON-LD helps search engines understand your content better with rich results and enhanced SEO.
                        <br>Generates Article/BlogPosting schema with author, publisher, dates, and more.
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_seo_org_name">Organization Name</label>
                </th>
                <td>
                    <input type="text" 
                           id="ai_seo_org_name" 
                           name="ai_seo_org_name" 
                           value="<?php echo esc_attr( get_option( 'ai_seo_org_name', get_bloginfo( 'name' ) ) ); ?>" 
                           class="regular-text" />
                    <p class="description">
                        Your organization or website name (used in JSON-LD publisher field).
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="ai_seo_org_logo">Organization Logo URL</label>
                </th>
                <td>
                    <input type="url" 
                           id="ai_seo_org_logo" 
                           name="ai_seo_org_logo" 
                           value="<?php echo esc_attr( get_option( 'ai_seo_org_logo', '' ) ); ?>" 
                           class="regular-text"
                           placeholder="https://example.com/logo.png" />
                    <p class="description">
                        Full URL to your organization's logo image (recommended for JSON-LD).
                    </p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(); ?>
    </div>
</form>
