<?php
/*
Plugin Name: Blog Grid Plugin
Plugin URI: https://example.com
Description: Display posts in a horizontal grid slider with dynamic category, latest posts, and post limit via shortcode.
Version: 2.2
Author: Your Name
Author URI: https://example.com
License: GPL2
*/

add_action('admin_menu', 'bgp_add_admin_menu');
function bgp_add_admin_menu() {
    add_menu_page(
        'Blog Grid Settings',
        'Blog Grid Plugin',
        'manage_options',
        'blog-grid-plugin',
        'bgp_settings_page',
        'dashicons-grid-view',
        20
    );
}

function bgp_settings_page() {
    $saved_category = get_option('bgp_category', '');
    $saved_number   = get_option('bgp_number', '');
    $saved_type     = get_option('bgp_post_type', 'all');

    if(isset($_POST['bgp_save_changes'])){
        update_option('bgp_category', sanitize_text_field($_POST['bgp_category']));
        update_option('bgp_number', intval($_POST['bgp_number']));
        update_option('bgp_post_type', sanitize_text_field($_POST['bgp_post_type']));
        echo '<div class="updated notice"><p>Settings saved successfully!</p></div>';

        $saved_category = get_option('bgp_category', '');
        $saved_number   = get_option('bgp_number', '');
        $saved_type     = get_option('bgp_post_type', 'all');
    }
    ?>
    <div class="wrap">
        <h1>Blog Grid Plugin Settings</h1>
        <p>Create your custom shortcode here:</p>

        <form method="post" action="">
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Post Type</th>
                    <td>
                        <select name="bgp_post_type" id="bgp_post_type">
                            <option value="all" <?php selected($saved_type,'all'); ?>>All Posts</option>
                            <option value="category" <?php selected($saved_type,'category'); ?>>Category Posts</option>
                            <option value="latest" <?php selected($saved_type,'latest'); ?>>Latest Posts</option>
                        </select>
                    </td>
                </tr>

                <tr valign="top" id="bgp_cat_row">
                    <th scope="row" id="bgp_cat_label">Select Category</th>
                    <td>
                        <select name="bgp_category" id="bgp_cat_select">
                            <option value="">--All Categories--</option>
                            <?php
                            $categories = get_categories();
                            foreach($categories as $cat) {
                                echo '<option value="'.$cat->term_id.'" '.selected($saved_category, $cat->term_id, false).'>'.$cat->name.'</option>';
                            }
                            ?>
                        </select>
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Number of Posts</th>
                    <td>
                        <input type="number" name="bgp_number" id="bgp_post_number" value="<?php echo esc_attr($saved_number); ?>" placeholder="Enter number or leave blank for all">
                    </td>
                </tr>
            </table>

            <p>
                <input type="submit" name="bgp_save_changes" class="button button-primary" value="Save Changes">
            </p>

            <p><strong>Generated Shortcode:</strong></p>
            <div style="display:flex; align-items:center; gap:10px;">
                <input type="text" id="bgp_shortcode_output" readonly style="width:350px; font-size:16px; padding:5px;">
                <button type="button" id="bgp_copy_btn" class="button button-secondary">Copy Shortcode</button>
                <span id="bgp_copy_msg" style="color:green; display:none;">Copied!</span>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const catSelect = document.getElementById('bgp_cat_select');
        const postNumber = document.getElementById('bgp_post_number');
        const postType = document.getElementById('bgp_post_type');
        const catRow = document.getElementById('bgp_cat_row');
        const catLabel = document.getElementById('bgp_cat_label');
        const output = document.getElementById('bgp_shortcode_output');
        const copyBtn = document.getElementById('bgp_copy_btn');
        const copyMsg = document.getElementById('bgp_copy_msg');

        function toggleCategoryRow() {
            if(postType.value === 'category') {
                catRow.style.display = '';
                catLabel.textContent = 'Select Category';
            } else if(postType.value === 'latest') {
                catRow.style.display = '';
                catLabel.textContent = 'Select Category for Latest Posts';
            } else {
                catRow.style.display = 'none';
            }
        }

        function generateShortcode() {
            let shortcode = '[blog_grid_posts';
            if(postType.value) shortcode += ' type="' + postType.value + '"';
            if(catSelect.value !== '') shortcode += ' category="' + catSelect.value + '"';
            if(postNumber.value !== '') shortcode += ' number="' + postNumber.value + '"';
            shortcode += ']';
            output.value = shortcode;
        }

        postType.addEventListener('change', function() {
            toggleCategoryRow();
            generateShortcode();
        });
        catSelect.addEventListener('change', generateShortcode);
        postNumber.addEventListener('input', generateShortcode);

        toggleCategoryRow();
        generateShortcode();

        copyBtn.addEventListener('click', function() {
            const shortcodeText = output.value.trim();
            if (!shortcodeText) return;
            const tempInput = document.createElement("textarea");
            tempInput.value = shortcodeText;
            document.body.appendChild(tempInput);
            tempInput.select();
            tempInput.setSelectionRange(0, 99999);
            document.execCommand("copy");
            document.body.removeChild(tempInput);
            copyMsg.style.display = "inline";
            copyBtn.textContent = "Copied!";
            setTimeout(() => {
                copyMsg.style.display = "none";
                copyBtn.textContent = "Copy Shortcode";
            }, 2000);
        });
    });
    </script>
    <?php
}

add_action('admin_init', function(){
    register_setting('bgp_settings_group', 'bgp_category');
    register_setting('bgp_settings_group', 'bgp_number');
    register_setting('bgp_settings_group', 'bgp_post_type');
});

add_shortcode('blog_grid_posts', 'bgp_display_posts');
function bgp_display_posts($atts) {
    $saved_category = get_option('bgp_category', '');
    $saved_number   = get_option('bgp_number', -1);
    $saved_type     = get_option('bgp_post_type', 'all');

    $atts = shortcode_atts(array(
        'category' => $saved_category,
        'number'   => $saved_number,
        'type'     => $saved_type
    ), $atts, 'blog_grid_posts');

    $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

    $args = array(
        'post_type' => 'post',
        'paged'     => $paged
    );

    if(!empty($atts['number']) && intval($atts['number']) > 0){
        $args['posts_per_page'] = intval($atts['number']);
    } else {
        $args['posts_per_page'] = -1; 
    }

    if($atts['type'] === 'category' && !empty($atts['category'])){
        $args['cat'] = intval($atts['category']);
    } elseif($atts['type'] === 'latest'){
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
        if(!empty($atts['category'])){
            $args['cat'] = intval($atts['category']); 
        }
    }

    $query = new WP_Query($args);
    ob_start();

    if($query->have_posts()){
        echo '<div class="bgp-container" data-type="'.$atts['type'].'" data-category="'.$atts['category'].'" data-number="'.$atts['number'].'">';

        echo '<div class="bgp-slider">';
        while($query->have_posts()): $query->the_post();
            $categories = get_the_category();
            $cat_name = !empty($categories) ? esc_html($categories[0]->name) : '';
            echo '<div class="bgp-post">';
                if(has_post_thumbnail()){
                    echo '<div class="bgp-thumb">'.get_the_post_thumbnail(get_the_ID(),'medium').'</div>';
                }
                echo '<h3 class="bgp-title"><a href="'.get_permalink().'">'.get_the_title().'</a></h3>';
                echo '<p class="bgp-cat">'.$cat_name.'</p>';
                echo '<p class="bgp-excerpt">'.wp_trim_words(get_the_excerpt(),15).'</p>';
            echo '</div>';
        endwhile;
        echo '</div></div>';
    } else {
        echo '<p>No posts found.</p>';
    }

    wp_reset_postdata();
    return ob_get_clean();
}

add_action('wp_enqueue_scripts','bgp_enqueue_assets');
function bgp_enqueue_assets(){
    wp_enqueue_style('bgp-style', plugin_dir_url(__FILE__) . 'assets/style.css');
   wp_enqueue_script('bgp-slider', plugin_dir_url(__FILE__) . 'assets/slider.js', array('jquery'), false, true);
wp_localize_script('bgp-slider', 'bgp_ajax', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nocache' => wp_create_nonce('bgp_nonce')
));

}

// === AJAX handler for live updates ===
add_action('wp_ajax_bgp_refresh_posts', 'bgp_refresh_posts_callback');
add_action('wp_ajax_nopriv_bgp_refresh_posts', 'bgp_refresh_posts_callback');

function bgp_refresh_posts_callback() {

    $selected_type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : 'all';
    $selected_category = isset($_POST['category']) ? intval($_POST['category']) : '';
    $posts_number = isset($_POST['number']) ? intval($_POST['number']) : -1;

    $args = array(
        'post_type' => 'post',
        'posts_per_page' => $posts_number,
        'orderby' => ($selected_type === 'latest') ? 'date' : 'ID',
        'order' => 'DESC',
    );

    if (!empty($selected_category) && $selected_type !== 'all') {
        $args['cat'] = $selected_category;
    }

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $categories = get_the_category();
            $cat_name = !empty($categories) ? esc_html($categories[0]->name) : '';
            ?>
            <div class="bgp-post">
                <?php if (has_post_thumbnail()) { ?>
                    <div class="bgp-thumb"><?php the_post_thumbnail('medium'); ?></div>
                <?php } ?>
                <h3 class="bgp-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                <p class="bgp-cat"><?php echo $cat_name; ?></p>
                <p class="bgp-excerpt"><?php echo wp_trim_words(get_the_excerpt(), 15); ?></p>
            </div>
            <?php
        }
    }

    wp_reset_postdata();
    wp_send_json_success(ob_get_clean());
}
?>