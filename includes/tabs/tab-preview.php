<?php
/**
 * Preview/Dashboard tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$enabled_post_types = get_option( 'ai_seo_enabled_post_types', array( 'post', 'page' ) );

if ( empty( $enabled_post_types ) ) {
    ?>
    <div class="ai-seo-settings-section">
        <h2>SEO Meta Preview</h2>
        <div class="notice notice-info inline">
            <p>
                No post types are enabled. 
                Go to the <a href="?page=ai-seo-meta-generator&tab=post-types">Post Types tab</a> 
                to enable SEO generation for your content.
            </p>
        </div>
    </div>
    <?php
    return;
}

// Verify nonce if filters are applied
if ( isset( $_GET['filter_type'] ) || isset( $_GET['filter_status'] ) ) {
    if ( ! isset( $_GET['ai_seo_filter_nonce'] ) || ! wp_verify_nonce( $_GET['ai_seo_filter_nonce'], 'ai_seo_filter_action' ) ) {
        wp_die( 'Security check failed' );
    }
}

// Get filter parameters
$filter_post_type = isset( $_GET['filter_type'] ) ? sanitize_text_field( $_GET['filter_type'] ) : '';
$filter_status = isset( $_GET['filter_status'] ) ? sanitize_text_field( $_GET['filter_status'] ) : '';
$paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;

// Build query args
$query_args = array(
    'post_type'      => $enabled_post_types,
    'posts_per_page' => 50,
    'paged'          => $paged,
    'post_status'    => array( 'publish', 'draft', 'pending' ),
    'orderby'        => 'modified',
    'order'          => 'DESC',
);

if ( $filter_post_type && in_array( $filter_post_type, $enabled_post_types, true ) ) {
    $query_args['post_type'] = $filter_post_type;
}

$posts_query = new WP_Query( $query_args );

// Calculate stats
$stats = array(
    'total'   => 0,
    'green'   => 0,
    'yellow'  => 0,
    'red'     => 0,
    'blue'    => 0,
);

$ai_seo_generator = new AI_SEO_Meta_Generator();
?>

<div class="ai-seo-settings-section">
    <h2>SEO Meta Preview</h2>
    <p class="description">
        Review all posts with AI-generated SEO meta tags. 
        Color codes indicate quality: 
        <span class="status-indicator status-green">●</span> Good
        <span class="status-indicator status-yellow">●</span> Needs Improvement
        <span class="status-indicator status-red">●</span> Missing/Critical
        <span class="status-indicator status-blue">●</span> Content Changed
    </p>
    
    <!-- Filters -->
    <form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">
        <input type="hidden" name="page" value="ai-seo-meta-generator" />
        <input type="hidden" name="tab" value="preview" />
        <?php wp_nonce_field( 'ai_seo_filter_action', 'ai_seo_filter_nonce' ); ?>
    <div class="tablenav top">
        <div class="alignleft actions">
            <label for="filter-post-type" class="screen-reader-text">Filter by post type</label>
            <select name="filter_type" id="filter-post-type">
                <option value="">All Post Types</option>
                <?php foreach ( $enabled_post_types as $pt ) : ?>
                    <?php $pt_obj = get_post_type_object( $pt ); ?>
                    <option value="<?php echo esc_attr( $pt ); ?>" <?php selected( $filter_post_type, $pt ); ?>>
                        <?php echo esc_html( $pt_obj->labels->name ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="filter-status" class="screen-reader-text">Filter by status</label>
            <select name="filter_status" id="filter-status">
                <option value="">All Statuses</option>
                <option value="green" <?php selected( $filter_status, 'green' ); ?>>Good (Green)</option>
                <option value="yellow" <?php selected( $filter_status, 'yellow' ); ?>>Needs Improvement (Yellow)</option>
                <option value="red" <?php selected( $filter_status, 'red' ); ?>>Missing (Red)</option>
                <option value="blue" <?php selected( $filter_status, 'blue' ); ?>>Content Changed (Blue)</option>
            </select>
            
            <button type="submit" class="button">Apply Filters</button>
        </div>
    </div>
    </form>
    
    <!-- Posts table -->
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col" class="column-status" style="width: 50px;">Status</th>
                <th scope="col" class="column-title">Post</th>
                <th scope="col" class="column-type" style="width: 100px;">Type</th>
                <th scope="col" class="column-meta-title">Meta Title</th>
                <th scope="col" class="column-meta-desc">Meta Description</th>
                <th scope="col" class="column-keywords" style="width: 150px;">Keywords</th>
                <th scope="col" class="column-json-ld" style="width: 80px;">JSON-LD</th>
            </tr>
        </thead>
        <tbody>
            <?php if ( $posts_query->have_posts() ) : ?>
                <?php while ( $posts_query->have_posts() ) : $posts_query->the_post(); ?>
                    <?php
                    global $post;
                    
                    $meta_title = get_post_meta( $post->ID, '_ai_seo_title', true );
                    $meta_description = get_post_meta( $post->ID, '_ai_seo_description', true );
                    $keywords_json = get_post_meta( $post->ID, '_ai_seo_keywords', true );
                    $keywords = $keywords_json ? json_decode( $keywords_json, true ) : array();
                    $json_ld_data = get_post_meta( $post->ID, '_ai_seo_json_ld', true );
                    
                    // Calculate score
                    $score_data = $ai_seo_generator->calculate_seo_score( $post->ID );
                    
                    $score = $score_data['score'];
                    $issues = $score_data['issues'];
                    
                    // Update stats
                    $stats['total']++;
                    $stats[ $score ]++;
                    
                    // Apply status filter
                    if ( $filter_status && $filter_status !== $score ) {
                        continue;
                    }
                    
                    $title_length = strlen( $meta_title );
                    $desc_length = strlen( $meta_description );
                    ?>
                    <tr>
                        <td class="column-status">
                            <span class="status-indicator status-<?php echo esc_attr( $score ); ?>" 
                                  title="<?php echo esc_attr( implode( ', ', $issues ) ); ?>">
                                ●
                            </span>
                        </td>
                        <td class="column-title">
                            <strong>
                                <a href="<?php echo get_edit_post_link( $post->ID ); ?>">
                                    <?php echo esc_html( get_the_title() ?: '(No title)' ); ?>
                                </a>
                            </strong>
                            <div class="row-actions">
                                <span class="edit">
                                    <a href="<?php echo get_edit_post_link( $post->ID ); ?>">Edit</a> | 
                                </span>
                                <span class="view">
                                    <a href="<?php echo get_permalink( $post->ID ); ?>" target="_blank">View</a>
                                </span>
                            </div>
                        </td>
                        <td class="column-type">
                            <?php
                            $pt_obj = get_post_type_object( $post->post_type );
                            echo esc_html( $pt_obj->labels->singular_name );
                            ?>
                        </td>
                        <td class="column-meta-title">
                            <?php if ( $meta_title ) : ?>
                                <div class="meta-content">
                                    <?php echo esc_html( $meta_title ); ?>
                                </div>
                                <div class="meta-length <?php echo $title_length >= 50 && $title_length <= 60 ? 'good' : 'warning'; ?>">
                                    <?php echo intval( $title_length ); ?> chars
                                </div>
                            <?php else : ?>
                                <span class="description">Not generated</span>
                            <?php endif; ?>
                        </td>
                        <td class="column-meta-desc">
                            <?php if ( $meta_description ) : ?>
                                <div class="meta-content" title="<?php echo esc_attr( $meta_description ); ?>">
                                    <?php echo esc_html( $meta_description ); ?>
                                </div>
                                <div class="meta-length <?php echo $desc_length >= 150 && $desc_length <= 160 ? 'good' : 'warning'; ?>">
                                    <?php echo intval( $desc_length ); ?> chars
                                </div>
                            <?php else : ?>
                                <span class="description">Not generated</span>
                            <?php endif; ?>
                        </td>
                        <td class="column-keywords">
                            <?php if ( ! empty( $keywords ) && is_array( $keywords ) ) : ?>
                                <div class="keywords-list">
                                    <?php echo esc_html( implode( ', ', array_slice( $keywords, 0, 3 ) ) ); ?>
                                    <?php if ( count( $keywords ) > 3 ) : ?>
                                        <span class="description">+<?php echo count( $keywords ) - 3; ?> more</span>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <span class="description">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="column-json-ld" style="text-align: center;">
                            <?php if ( $json_ld_data ) : ?>
                                <?php
                                // Decode the JSON string and re-encode for safe HTML attribute
                                $json_ld_decoded = json_decode( $json_ld_data, true );
                                $json_ld_safe = htmlspecialchars( wp_json_encode( $json_ld_decoded ), ENT_QUOTES, 'UTF-8' );
                                ?>
                                <button type="button" class="button button-small view-json-ld" 
                                        data-post-id="<?php echo esc_attr( $post->ID ); ?>"
                                        data-json-ld="<?php echo $json_ld_safe; ?>">
                                    View
                                </button>
                            <?php else : ?>
                                <span class="description">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php wp_reset_postdata(); ?>
            <?php else : ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px;">
                        <p>No posts found for the selected post types.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ( $posts_query->max_num_pages > 1 ) : ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                $page_links = paginate_links( array(
                    'base'      => add_query_arg( 'paged', '%#%' ),
                    'format'    => '',
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                    'total'     => $posts_query->max_num_pages,
                    'current'   => $paged,
                ) );
                
                if ( $page_links ) {
                    echo '<span class="displaying-num">' . sprintf( _n( '%s item', '%s items', $stats['total'] ), number_format_i18n( $stats['total'] ) ) . '</span>';
                    echo wp_kses_post( $page_links );
                }
                ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Stats summary -->
    <div class="ai-seo-stats" style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 4px;">
        <h3 style="margin-top: 0;">Statistics</h3>
        <p>
            <span class="status-indicator status-green">●</span> <strong>Good:</strong> <?php echo intval( $stats['green'] ); ?> posts
            &nbsp;|&nbsp;
            <span class="status-indicator status-yellow">●</span> <strong>Needs Improvement:</strong> <?php echo intval( $stats['yellow'] ); ?> posts
            &nbsp;|&nbsp;
            <span class="status-indicator status-red">●</span> <strong>Missing:</strong> <?php echo intval( $stats['red'] ); ?> posts
            &nbsp;|&nbsp;
            <span class="status-indicator status-blue">●</span> <strong>Content Changed:</strong> <?php echo intval( $stats['blue'] ); ?> posts
        </p>
    </div>
</div>

<!-- JSON-LD Modal -->
<div id="json-ld-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 100000;">
    <div style="position: relative; width: 80%; max-width: 800px; margin: 50px auto; background: white; padding: 20px; border-radius: 8px; max-height: 80vh; overflow: auto;">
        <h2 style="margin-top: 0;">JSON-LD Structured Data</h2>
        <button id="close-json-ld-modal" style="position: absolute; top: 15px; right: 15px; background: #f0f0f0; border: none; padding: 8px 12px; cursor: pointer; border-radius: 4px;">Close</button>
        <pre id="json-ld-content" style="background: #f5f5f5; padding: 15px; border-radius: 4px; overflow-x: auto; font-size: 12px; line-height: 1.5;"></pre>
    </div>
</div>
