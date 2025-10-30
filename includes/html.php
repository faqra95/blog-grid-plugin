<h2 class="blog-heading">Recent Blog Posts</h2>

<div class="blog-container">

 <div class="blog-filters">
    <select id="category-select">
        <option value="">Select Category</option>
        <?php
        $categories = get_categories();
        foreach ($categories as $cat) {
            echo '<option value="' . esc_attr($cat->slug) . '">' . esc_html($cat->name) . '</option>';
            echo '<option value="' . esc_attr($cat->slug) . '-recent">' . esc_html($cat->name) . ' - Recent Posts</option>';
        }
        ?>
    </select>
    <button class="filter-btn" data-cat="all">All</button>
</div>



  <div class="blog-grid" id="blog-grid">
    <?php
    if ($query->have_posts()) :
      while ($query->have_posts()) : $query->the_post();
    ?>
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
    <?php
      endwhile;
      wp_reset_postdata();
    else :
      echo '<p>No posts found.</p>';
    endif;
    ?>
  </div>
</div>
