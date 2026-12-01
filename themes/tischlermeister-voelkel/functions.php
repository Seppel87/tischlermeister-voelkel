<?php
/**
 * Tischlermeister Völkel – Theme-Funktionen.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', static function (): void {
    add_theme_support('wp-block-styles');
    add_theme_support('editor-styles');
});

add_action('wp_enqueue_scripts', static function (): void {
    wp_enqueue_style(
        'tmv-style',
        get_stylesheet_uri(),
        [],
        wp_get_theme()->get('Version')
    );
});
