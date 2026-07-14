<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['height' => 120, 'width' => 360, 'flex-height' => true, 'flex-width' => true]);
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['primary' => __('Primary Menu', 'masterclass-enterprise'), 'footer' => __('Footer Menu', 'masterclass-enterprise')]);
});

add_action('wp_enqueue_scripts', static function (): void {
    wp_enqueue_style('masterclass-enterprise', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
});
