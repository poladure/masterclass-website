<?php get_header(); ?>
<div class="mccs-container entry-content">
<?php if (have_posts()): while (have_posts()): the_post(); ?>
<article <?php post_class(); ?>><h1><?php the_title(); ?></h1><?php the_content(); ?></article>
<?php endwhile; else: ?><h1>Page not found</h1><p>The requested page could not be found.</p><?php endif; ?>
</div>
<?php get_footer(); ?>
