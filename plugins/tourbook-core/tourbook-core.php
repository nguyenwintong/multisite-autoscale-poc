<?php
/**
 * Plugin Name: Tourbook Core
 * Description: Tour post type, tour meta and a demo (fake) booking form for the Tourbook theme. Nothing is sent to external services and nothing is written to disk.
 * Version: 1.0.0
 * Network: true
 * License: GPL-2.0-or-later
 * Text Domain: tourbook-core
 */

defined( 'ABSPATH' ) || exit;

const TOURBOOK_META = array(
	'price_from' => 'number',
	'duration'   => 'string',
	'min_age'    => 'string',
	'group_size' => 'string',
	'badge'      => 'string',
	'difficulty' => 'string',
	'location'   => 'string',
	'tour_kind'  => 'string',
);

add_action(
	'init',
	function () {
		register_post_type(
			'tour',
			array(
				'labels'       => array(
					'name'          => 'Tours',
					'singular_name' => 'Tour',
					'add_new_item'  => 'Add New Tour',
					'edit_item'     => 'Edit Tour',
				),
				'public'       => true,
				'query_var'    => false,
				'has_archive'  => 'tours-archive',
				'menu_icon'    => 'dashicons-palmtree',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
				'rewrite'      => array( 'slug' => 'tours', 'with_front' => false ),
			)
		);

		register_taxonomy(
			'tour_type',
			'tour',
			array(
				'label'        => 'Tour types',
				'public'       => true,
				'hierarchical' => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'tour-type', 'with_front' => false ),
			)
		);

		foreach ( TOURBOOK_META as $key => $type ) {
			register_post_meta(
				'tour',
				$key,
				array(
					'type'         => $type,
					'single'       => true,
					'show_in_rest' => true,
				)
			);
		}
	}
);

/**
 * Header "Book Now" buttons use href="#book" in the shared template part.
 * Point them at this site's booking page at render time so the markup works on any subsite and any domain.
 */
add_filter(
	'render_block_core/button',
	function ( $html ) {
		if ( false !== strpos( $html, 'href="#book"' ) ) {
			$html = str_replace( 'href="#book"', 'href="' . esc_url( home_url( '/book/' ) ) . '"', $html );
		}
		return $html;
	}
);

/**
 * [tourbook_booking] demo booking form. Pure client-side; the submit handler only shows a confirmation.
 */
add_shortcode(
	'tourbook_booking',
	function () {
		$selected = isset( $_GET['exp'] ) ? sanitize_title( wp_unslash( $_GET['exp'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$tours    = get_posts(
			array(
				'post_type'      => 'tour',
				'posts_per_page' => 50,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		if ( ! $tours ) {
			return '<p>No tours are available yet.</p>';
		}
		ob_start();
		?>
		<div class="tb-booking" id="tb-booking">
			<form id="tb-booking-form" novalidate>
				<label for="tb-tour">Experience</label>
				<select id="tb-tour" name="tour">
					<?php foreach ( $tours as $t ) : ?>
						<option value="<?php echo esc_attr( $t->post_name ); ?>"
							data-price="<?php echo esc_attr( (string) get_post_meta( $t->ID, 'price_from', true ) ); ?>"
							<?php selected( $selected, $t->post_name ); ?>><?php echo esc_html( $t->post_title ); ?></option>
					<?php endforeach; ?>
				</select>
				<label for="tb-date">Date</label>
				<input type="date" id="tb-date" name="date" required min="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
				<label for="tb-guests">Guests</label>
				<input type="number" id="tb-guests" name="guests" value="2" min="1" max="20" required>
				<label for="tb-name">Name</label>
				<input type="text" id="tb-name" name="name" autocomplete="name" required>
				<label for="tb-email">Email</label>
				<input type="email" id="tb-email" name="email" autocomplete="email" required>
				<p class="tb-total" id="tb-total" aria-live="polite"></p>
				<button type="submit">Request Booking</button>
				<p style="font-size:.8rem;opacity:.7;margin-top:1rem">Demo only: no payment is taken and nothing is sent anywhere.</p>
			</form>
			<div class="tb-booking-done" id="tb-booking-done" hidden>
				<h3>Booking request received</h3>
				<p id="tb-done-text"></p>
				<p><em>This is a demo site. No booking was made.</em></p>
			</div>
		</div>
		<script>
		(function(){
			var f=document.getElementById('tb-booking-form'); if(!f) return;
			var tour=f.tour, guests=f.guests, total=document.getElementById('tb-total');
			function upd(){var p=parseFloat(tour.selectedOptions[0].getAttribute('data-price'))||0;var g=parseInt(guests.value,10)||1;total.textContent=p?('Estimated total: $'+(p*g).toLocaleString()+' ('+g+' × $'+p+')'):'';}
			tour.addEventListener('change',upd); guests.addEventListener('input',upd); upd();
			f.addEventListener('submit',function(e){e.preventDefault();
				if(!f.reportValidity()) return;
				document.getElementById('tb-done-text').textContent='Thanks '+f.name.value+'! We\'ll email '+f.email.value+' to confirm '+tour.selectedOptions[0].text+' for '+guests.value+' guest(s) on '+f.date.value+'.';
				f.hidden=true; document.getElementById('tb-booking-done').hidden=false;});
		})();
		</script>
		<?php
		return ob_get_clean();
	}
);
