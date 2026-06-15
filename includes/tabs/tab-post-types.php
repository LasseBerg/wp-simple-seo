<?php
/**
 * Post Types settings tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$enabled_post_types = get_option( 'ai_seo_enabled_post_types', array( 'post', 'page' ) );
$post_types = get_post_types( array( 'public' => true ), 'objects' );
?>

<form method="post" action="options.php">
    <?php settings_fields( 'ai_seo_post_types_settings' ); ?>
    
    <div class="ai-seo-settings-section">
        <h2>Enabled Post Types</h2>
        <p class="description">Select which post types should have AI-generated SEO meta tags.</p>
        
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">Post Types</th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text"><span>Select post types</span></legend>
                        
                        <?php foreach ( $post_types as $post_type ) : ?>
                            <?php
                            $count = wp_count_posts( $post_type->name );
                            $total = $count->publish + $count->draft + $count->pending;
                            ?>
                            <label style="display: block; margin-bottom: 10px;">
                                <input type="checkbox" 
                                       name="ai_seo_enabled_post_types[]" 
                                       value="<?php echo esc_attr( $post_type->name ); ?>" 
                                       <?php checked( in_array( $post_type->name, $enabled_post_types, true ) ); ?> />
                                <strong><?php echo esc_html( $post_type->labels->name ); ?></strong>
                                <span class="description">(<?php echo esc_html( $post_type->name ); ?> - <?php echo intval( $total ); ?> items)</span>
                            </label>
                        <?php endforeach; ?>
                        
                        <p class="description" style="margin-top: 15px;">
                            The "Generate SEO Meta" button will only appear in the editor for selected post types. 
                            Meta tags will only be output on the frontend for these post types.
                        </p>
                    </fieldset>
                </td>
            </tr>
        </table>
        
        <?php submit_button(); ?>
    </div>
</form>
