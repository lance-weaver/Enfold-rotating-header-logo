<?php
/**
 * Render Book a Tour without WordPress and check the important fields.
 *
 * Run: php tests/render-book-tour.php
 */

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		$text = strip_tags( (string) $text );
		$text = preg_replace( '/[\r\n\t ]+/', ' ', $text );
		return trim( $text );
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return esc_html( $text );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		$url = trim( (string) $url );
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		$url = trim( (string) $url );
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		return $url;
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $text ) {
		return strip_tags( (string) $text, '<a><br><em><strong><p>' );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
	}
}
if ( ! function_exists( 'wpautop' ) ) {
	function wpautop( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text || false !== strpos( $text, '<' ) ) {
			return $text;
		}
		return '<p>' . nl2br( $text ) . '</p>';
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = null ) {
		unset( $domain );
		return $text;
	}
}

define( 'ABSPATH', __DIR__ );
require_once dirname( __DIR__ ) . '/widgets/book-a-tour/includes/render.php';

$failures = 0;
function ee_bt_test( $name, $cond ) {
	global $failures;
	if ( $cond ) {
		echo "PASS  {$name}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$name}\n";
}

$default = ee_book_tour_render_from_input( array() );
ee_bt_test( 'default button URL is the tours site', false !== strpos( $default, 'href="https://tours.utahgeology.com/"' ) );
ee_bt_test( 'default button text is Book a Tour', false !== strpos( $default, '>Book a Tour</a>' ) );

$fare = ee_book_tour_render_from_input(
	array(
		'title'          => '<script>nope</script>Walk the Narrows',
		'fareharbor_url' => 'https://fareharbor.com/embeds/book/utahgeology/items/42/',
		'button_url'     => 'https://tours.utahgeology.com/',
		'price'          => '$189',
		'duration'       => '6 hours',
	)
);
ee_bt_test( 'FareHarbor URL replaces the button URL', false !== strpos( $fare, 'href="https://fareharbor.com/embeds/book/utahgeology/items/42/"' ) );
ee_bt_test( 'the general button URL is not the button when FareHarbor is set', false === strpos( $fare, 'class="ee-book-tour__button" href="https://tours.utahgeology.com/"' ) );
ee_bt_test( 'title HTML is escaped', false === strpos( $fare, '<script>' ) && false !== strpos( $fare, 'Walk the Narrows' ) );
ee_bt_test( 'price and duration share one line', false !== strpos( $fare, '$189 · 6 hours' ) );

$tours = ee_book_tour_render_from_input(
	array(
		'title' => 'Book a Tour',
		'tours' => ee_book_tour_parse_tours_attribute( 'Zion Narrows|https://tours.utahgeology.com/narrows/|$189|6 hours; Canyon Overlook|https://tours.utahgeology.com/overlook/|$79|2 hours' ),
	)
);
ee_bt_test( 'each tour keeps its own link', false !== strpos( $tours, 'href="https://tours.utahgeology.com/narrows/"' ) && false !== strpos( $tours, 'href="https://tours.utahgeology.com/overlook/"' ) );
ee_bt_test( 'the main button remains under the tour list', false !== strpos( $tours, 'ee-book-tour__button' ) );

$bad = ee_book_tour_render_from_input(
	array(
		'button_url'     => 'javascript:alert(1)',
		'fareharbor_url' => 'javascript:alert(2)',
		'tours'          => array(
			array(
				'title' => 'Bad',
				'url'   => 'javascript:alert(3)',
			),
		),
	)
);
ee_bt_test( 'javascript URLs are dropped', false === strpos( $bad, 'javascript:' ) );
ee_bt_test( 'a rejected button URL falls back to the tours site', false !== strpos( $bad, 'https://tours.utahgeology.com/' ) );

if ( in_array( '--html', $argv, true ) ) {
	echo ee_book_tour_render_from_input(
		array(
			'title'      => 'Book a Tour',
			'text'       => 'Small groups, a working geologist, and a day in the canyon. You leave knowing which rock you were standing on.',
			'price'      => 'From $79',
			'duration'   => 'Half day or full day',
			'image_url'  => 'media/canyon.svg',
			'image_alt'  => 'Sunlit sandstone canyon',
			'button_text'=> 'Book a Tour',
			'button_url' => 'https://tours.utahgeology.com/',
			'tours'      => array(
				array(
					'title'    => 'Zion Narrows',
					'url'      => 'https://tours.utahgeology.com/narrows/',
					'price'    => '$189',
					'duration' => '6 hours',
				),
				array(
					'title'    => 'Canyon Overlook',
					'url'      => 'https://tours.utahgeology.com/overlook/',
					'price'    => '$79',
					'duration' => '2 hours',
				),
			),
		)
	);
}

if ( $failures > 0 ) {
	fwrite( STDERR, "\n{$failures} failed.\n" );
	exit( 1 );
}

fwrite( STDERR, "\nBook a Tour render checks passed.\n" );
exit( 0 );
