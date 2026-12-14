<?php
/**
 * Harbor theme setup: network home for the Tourbook multisite demo.
 *
 * The directory reads every subsite's name, tagline, hero image and location
 * from the database and caches the result in a site transient. Nothing is
 * written to disk, so it runs on Autoscale's read-only code filesystem.
 */

const HARBOR_SITES_TRANSIENT = 'harbor_network_sites_v1';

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
		$ver = wp_get_theme()->get( 'Version' );
		wp_enqueue_style( 'harbor-style', get_stylesheet_uri(), array(), $ver );
		wp_register_script( 'harbor-directory', get_theme_file_uri( 'assets/js/directory.js' ), array(), $ver, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

/**
 * Tourbook favicon. Skipped when a Site Icon is set in wp-admin, so that one wins.
 */
add_action(
	'wp_head',
	function () {
		if ( has_site_icon() ) {
			return;
		}
		$ver = rawurlencode( wp_get_theme()->get( 'Version' ) );
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'assets/icons/favicon.svg' ) . '?ver=' . $ver ) );
		printf( '<link rel="icon" href="%s" sizes="32x32" type="image/png">' . "\n", esc_url( get_theme_file_uri( 'assets/icons/favicon-32.png' ) . '?ver=' . $ver ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/icons/apple-touch-icon.png' ) . '?ver=' . $ver ) );
	},
	5
);

add_action(
	'init',
	function () {
		register_block_style( 'core/button', array( 'name' => 'hb-accent', 'label' => __( 'Sun', 'harbor' ) ) );
		register_block_style( 'core/button', array( 'name' => 'hb-ghost', 'label' => __( 'Ghost', 'harbor' ) ) );
	}
);

/**
 * Clear the cached directory when the network changes.
 */
function harbor_flush_sites() {
	delete_site_transient( HARBOR_SITES_TRANSIENT );
}
add_action( 'wp_initialize_site', 'harbor_flush_sites' );
add_action( 'wp_delete_site', 'harbor_flush_sites' );
add_action( 'wp_update_site', 'harbor_flush_sites' );
add_action( 'update_option_blogname', 'harbor_flush_sites' );
add_action( 'update_option_blogdescription', 'harbor_flush_sites' );

/**
 * First image on a site's front page, falling back to its first image upload.
 *
 * Must be called inside switch_to_blog().
 *
 * @return string Image URL, or '' if the site has no images.
 */
function harbor_site_image() {
	$front = (int) get_option( 'page_on_front' );
	if ( $front ) {
		$content = (string) get_post_field( 'post_content', $front );
		if ( preg_match( '/wp-image-(\d+)/', $content, $m ) ) {
			$url = wp_get_attachment_image_url( (int) $m[1], 'medium_large' );
			if ( $url ) {
				return $url;
			}
		}
	}
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'post_status'    => 'inherit',
			'numberposts'    => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
		)
	);
	return $ids ? (string) wp_get_attachment_image_url( (int) $ids[0], 'medium_large' ) : '';
}

/**
 * Location of a site's first tour (tourbook-core stores it in tour meta).
 *
 * Must be called inside switch_to_blog().
 */
function harbor_site_location() {
	$ids = get_posts(
		array(
			'post_type'   => 'tour',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	return $ids ? (string) get_post_meta( (int) $ids[0], 'location', true ) : '';
}

/**
 * Every live subsite (main site excluded), ordered by site ID. Cached for 12 hours.
 *
 * @return array[] Each item has id, name, tagline, url, image, location.
 */
function harbor_network_sites() {
	if ( ! is_multisite() ) {
		return array();
	}
	$cached = get_site_transient( HARBOR_SITES_TRANSIENT );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$sites = get_sites(
		array(
			'number'       => 1000,
			'site__not_in' => array( get_main_site_id() ),
			'archived'     => 0,
			'deleted'      => 0,
			'spam'         => 0,
			'orderby'      => 'id',
			'order'        => 'ASC',
		)
	);

	$out = array();
	foreach ( $sites as $site ) {
		switch_to_blog( (int) $site->blog_id );
		$out[] = array(
			'id'       => (int) $site->blog_id,
			'name'     => (string) get_option( 'blogname' ),
			'tagline'  => (string) get_option( 'blogdescription' ),
			'url'      => home_url( '/' ),
			'image'    => harbor_site_image(),
			'location' => harbor_site_location(),
		);
		restore_current_blog();
	}

	set_site_transient( HARBOR_SITES_TRANSIENT, $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

/**
 * [harbor_count] Number of operator sites in the network.
 */
add_shortcode(
	'harbor_count',
	function () {
		return esc_html( number_format_i18n( count( harbor_network_sites() ) ) );
	}
);

/**
 * [harbor_collage] Four hero tiles, spread across the network so each layout family shows up.
 */
add_shortcode(
	'harbor_collage',
	function () {
		$with_images = array_values(
			array_filter(
				harbor_network_sites(),
				function ( $s ) {
					return '' !== $s['image'];
				}
			)
		);
		$n = count( $with_images );
		if ( 0 === $n ) {
			return '';
		}
		$picked = array();
		foreach ( array( 0, 0.25, 0.5, 0.75 ) as $f ) {
			$picked[ (int) floor( $f * $n ) ] = true;
		}
		$html = '<div class="hb-collage">';
		foreach ( array_keys( $picked ) as $i ) {
			$s     = $with_images[ $i ];
			$html .= sprintf(
				'<a href="%1$s"><img src="%2$s" alt="" loading="eager" decoding="async"><span>%3$s</span></a>',
				esc_url( $s['url'] ),
				esc_url( $s['image'] ),
				esc_html( $s['name'] )
			);
		}
		return $html . '</div>';
	}
);

/**
 * [harbor_directory] Searchable grid of every operator site.
 */
add_shortcode(
	'harbor_directory',
	function () {
		$sites = harbor_network_sites();
		wp_enqueue_script( 'harbor-directory' );

		$search_icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';

		$html  = '<div class="hb-directory" data-hb-directory>';
		$html .= '<div class="hb-dir-tools">';
		$html .= '<label class="hb-search">' . $search_icon . '<span class="screen-reader-text">' . esc_html__( 'Search sites', 'harbor' ) . '</span>';
		$html .= '<input type="search" data-hb-search placeholder="' . esc_attr__( 'Search by name, place or activity', 'harbor' ) . '" autocomplete="off"></label>';
		/* translators: %s: number of sites. */
		$html .= '<p class="hb-count" data-hb-count aria-live="polite">' . esc_html( sprintf( _n( '%s site', '%s sites', count( $sites ), 'harbor' ), number_format_i18n( count( $sites ) ) ) ) . '</p>';
		$html .= '</div><div class="hb-grid">';

		foreach ( $sites as $s ) {
			$haystack = strtolower( $s['name'] . ' ' . $s['tagline'] . ' ' . $s['location'] );
			$img      = '' !== $s['image']
				? '<img src="' . esc_url( $s['image'] ) . '" alt="" loading="lazy" decoding="async">'
				: '';
			$html    .= sprintf(
				'<a class="hb-site" href="%1$s" data-hb-text="%2$s"><div class="hb-site-img">%3$s</div><div class="hb-site-body"><p class="hb-site-name">%4$s</p><p class="hb-site-tag">%5$s</p><div class="hb-site-meta"><span class="hb-site-loc">%6$s</span><span class="hb-site-go">%7$s &rarr;</span></div></div></a>',
				esc_url( $s['url'] ),
				esc_attr( $haystack ),
				$img,
				esc_html( $s['name'] ),
				esc_html( $s['tagline'] ),
				esc_html( $s['location'] ),
				esc_html__( 'Visit', 'harbor' )
			);
		}

		$html .= '</div><p class="hb-empty" data-hb-empty>' . esc_html__( 'No sites match that search.', 'harbor' ) . '</p></div>';
		return $html;
	}
);
