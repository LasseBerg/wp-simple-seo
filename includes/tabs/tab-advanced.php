<?php
/**
 * Advanced Settings Tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$model_preference = get_option( 'ai_seo_model_preference', 'cheap' );
$custom_models = get_option( 'ai_seo_custom_models', '' );
$system_instruction = get_option( 'ai_seo_system_instruction', '' );

$ai_seo_generator = new AI_SEO_Meta_Generator();
$default_instruction = $ai_seo_generator->get_default_system_instruction();

if ( empty( $system_instruction ) ) {
    $system_instruction = $default_instruction;
}
?>

<form method="post" action="options.php">
    <?php settings_fields( 'ai_seo_advanced_settings' ); ?>
    
    <div class="ai-seo-settings-section">
        <h2>AI Model Selection</h2>
        <p class="description">Configure which AI models to use for SEO generation. Lower cost models work great for this task.</p>

<table class="form-table">
    <tr>
        <th scope="row">
            <label for="ai_seo_model_preference">Model Preference</label>
        </th>
        <td>
            <select name="ai_seo_model_preference" id="ai_seo_model_preference">
                <option value="cheap" <?php selected( $model_preference, 'cheap' ); ?>>
                    Cheap (~$0.001/request) - Fast, simple models
                </option>
                <option value="balanced" <?php selected( $model_preference, 'balanced' ); ?>>
                    Balanced (~$0.003/request) - Good quality/cost ratio
                </option>
                <option value="best" <?php selected( $model_preference, 'best' ); ?>>
                    Best (~$0.01+/request) - Highest quality
                </option>
                <option value="custom" <?php selected( $model_preference, 'custom' ); ?>>
                    Custom - Specify your own models
                </option>
            </select>
            <p class="description">
                Choose model quality/cost tradeoff. Cheaper models are recommended for SEO meta generation.
                <br><strong>Cheap models:</strong> gemini-1.5-flash, claude-3-haiku, gpt-4o-mini
                <br><strong>Balanced:</strong> gpt-4o-mini, gemini-1.5-pro, claude-3-5-sonnet
                <br><strong>Best:</strong> gpt-4o, claude-3-5-sonnet, gemini-2.0-flash-exp
                <br><em>Note: gpt-3.5-turbo doesn't support JSON schema and is excluded.</em>
            </p>
        </td>
    </tr>
    
    <tr id="custom-models-row" style="display: <?php echo $model_preference === 'custom' ? 'table-row' : 'none'; ?>;">
        <th scope="row">
            <label for="ai_seo_custom_models">Custom Models</label>
        </th>
        <td>
            <input 
                type="text" 
                name="ai_seo_custom_models" 
                id="ai_seo_custom_models" 
                value="<?php echo esc_attr( $custom_models ); ?>" 
                class="regular-text"
            />
            <p class="description">
                Comma-separated list of model names to try in order (e.g., "gpt-4,gemini-pro").
            </p>
        </td>
    </tr>
</table>

<h2 style="margin-top: 30px;">AI System Instruction</h2>
<p class="description">
    Define WHO the AI is - its persona, expertise, and approach. This is sent as a system message to set the AI's character and mindset.
    <br><strong>System Instruction</strong> = the AI's identity (rarely changed) | <strong>Best Practices tab</strong> = your site's technical rules (customize freely)
</p>

<table class="form-table">
    <tr>
        <th scope="row">
            <label for="ai_seo_system_instruction">System Instruction</label>
        </th>
        <td>
            <textarea 
                id="ai_seo_system_instruction" 
                name="ai_seo_system_instruction" 
                rows="12" 
                class="large-text code"
                style="font-family: monospace;"><?php echo esc_textarea( $system_instruction ); ?></textarea>
            <p class="description">
                This defines the AI's persona, expertise areas, and philosophical approach. Character limits and technical SEO rules belong in the "Best Practices" tab instead.
                <br><button type="button" class="button button-secondary" id="reset-system-instruction" style="margin-top: 8px;">Reset to Default</button>
            </p>
        </td>
    </tr>
</table>

<script>
jQuery(document).ready(function($) {
    $('#reset-system-instruction').on('click', function() {
        if (confirm('Reset system instruction to default? Your custom instruction will be lost.')) {
            $('#ai_seo_system_instruction').val(<?php echo wp_json_encode( $default_instruction ); ?>);
        }
    });
});
</script>
        
        <?php submit_button(); ?>
    </div>
</form>
