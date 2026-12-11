<?php
/**
 * Tourbook theme setup. All CSS is static; nothing is written to disk at runtime.
 */

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'wp-block-styles' );
		add_editor_style( 'style.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'tourbook-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	}
);

// Make the style sheet load in the block editor iframe too.
add_action(
	'enqueue_block_assets',
	function () {
		if ( is_admin() ) {
			wp_enqueue_style( 'tourbook-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
		}
	}
);
