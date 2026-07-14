<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-header">
  <div class="mccs-container site-header__inner">
    <div class="site-branding"><?php the_custom_logo(); ?></div>
    <nav aria-label="Primary navigation">
      <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_class' => 'primary-menu', 'fallback_cb' => false]); ?>
    </nav>
    <a class="mccs-button" href="<?php echo esc_url(home_url('/submit-claim/')); ?>">Submit a Claim</a>
  </div>
</header>
<main class="site-main">
