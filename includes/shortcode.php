<?php
function blog_grid_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'posts'  => '',
            'category' => 'all'
        ),
        $atts,
        'blog_grid'
    );

    // 🔹 Query for blog posts
    $args = array(
        'post_type' => 'post',
        'posts_per_page' => $atts['posts'],
        'orderby' => 'date',
        'order' => 'DESC'
    );

    if ($atts['category'] !== 'all') {
        $args['category_name'] = $atts['category'];
    }

    $query = new WP_Query($args);

    // 🔹 Output Buffer Start
    ob_start();

    // Include the HTML file for output
    include plugin_dir_path(__FILE__) . 'html.php'; // agar shortcode.php hi includes folder me hai

    // 🔹 Return the generated HTML
    return ob_get_clean();
}
add_shortcode('blog_grid', 'blog_grid_shortcode');

function blog_grid_reload() {
    $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';

    $args = array(
        'post_type' => 'post',
        'posts_per_page' => -1,  
        'orderby' => 'date',
        'order' => 'DESC',
    );

    if ($category) {
        $args['category_name'] = $category;  
    }

    $query = new WP_Query($args);

    if ($query->have_posts()) :
        while ($query->have_posts()) : $query->the_post(); ?>
            <div class="blog-card" data-cat="<?php echo esc_attr(get_the_category()[0]->slug); ?>">
                <?php if (has_post_thumbnail()) : ?>
                    <div class="blog-image"><?php the_post_thumbnail('medium'); ?></div>
                <?php endif; ?>
                <div class="blog-content">
                    <span class="blog-category"><?php echo esc_html(get_the_category()[0]->name); ?></span>
                    <span class="blog-date"><?php echo get_the_date(); ?></span>
                    <h3 class="blog-title"><?php the_title(); ?></h3>
                    <a href="<?php the_permalink(); ?>" class="read-more">Read More →</a>
                </div>
            </div>
        <?php endwhile;
        wp_reset_postdata();
    endif;

    wp_die();
}
add_action('wp_ajax_blog_grid_reload', 'blog_grid_reload');
add_action('wp_ajax_nopriv_blog_grid_reload', 'blog_grid_reload');
?>