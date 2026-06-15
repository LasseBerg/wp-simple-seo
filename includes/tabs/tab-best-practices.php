<?php
/**
 * SEO Best Practices tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$best_practices = get_option( 'ai_seo_best_practices', '' );

if ( empty( $best_practices ) ) {
    $ai_seo_generator = new AI_SEO_Meta_Generator();
    $best_practices = $ai_seo_generator->get_default_best_practices();
}
?>

<form method="post" action="options.php">
    <?php settings_fields( 'ai_seo_best_practices_settings' ); ?>
    
    <div class="ai-seo-settings-section">
        <h2>SEO Best Practices</h2>
        <p class="description">
            Define WHAT the technical rules and guidelines are. These are sent with every request as the SEO requirements the AI must follow.
            <br><strong>Best Practices</strong> = your site's technical SEO rules (character limits, keyword strategy, quality standards) | <strong>Advanced tab</strong> = the AI's persona
        </p>
        
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="ai_seo_best_practices">SEO Guidelines</label>
                </th>
                <td>
                    <textarea 
                        id="ai_seo_best_practices" 
                        name="ai_seo_best_practices" 
                        rows="20" 
                        class="large-text code"
                        style="font-family: monospace;"><?php echo esc_textarea( $best_practices ); ?></textarea>
                    <p class="description">
                        The AI will follow these guidelines when generating meta titles, descriptions, and keywords. 
                        Be specific about character limits, keyword usage, and content style.
                    </p>
                </td>
            </tr>
        </table>
        
        <div class="ai-seo-help-box">
            <h3>Tips for Effective SEO Guidelines</h3>
            <ul>
                <li><strong>Be specific about lengths:</strong> "50-60 characters" is better than "short"</li>
                <li><strong>Include examples:</strong> Show the AI what good meta tags look like</li>
                <li><strong>Mention your audience:</strong> Help the AI match your reader's expectations</li>
                <li><strong>Specify keyword strategy:</strong> Natural integration vs. keyword density</li>
                <li><strong>Add constraints:</strong> Words to avoid, tone preferences, CTAs to include</li>
            </ul>
        </div>
        
        <?php submit_button(); ?>
    </div>
</form>
