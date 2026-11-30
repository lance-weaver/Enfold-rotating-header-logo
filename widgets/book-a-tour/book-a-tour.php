<?php
/**
 * Book a Tour module bootstrap.
 *
 * @package Enfold_Extras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/render.php';
require_once __DIR__ . '/class-ee-book-tour-widget.php';

add_action( 'init', 'ee_book_tour_register' );
add_action( 'widgets_init', 'ee_book_tour_register_widget' );
add_action( 'wp_enqueue_scripts', 'ee_book_tour_maybe_enqueue' );
add_action( 'admin_enqueue_scripts', 'ee_book_tour_admin_assets' );
add_action( 'wp_footer', 'ee_book_tour_print_late_style', 5 );
add_shortcode( 'book_a_tour', 'ee_book_tour_shortcode' );

/**
 * Register assets, and the block when the module is on.
 */
function ee_book_tour_register() {
	wp_register_style(
		'ee-book-tour',
		plugins_url( 'assets/book-a-tour.css', __FILE__ ),
		array(),
		RLE_VERSION
	);

	if ( ! ee_module_enabled( 'book_a_tour' ) || ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'ee-book-tour-block',
		plugins_url( 'assets/book-a-tour-block.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
		RLE_VERSION,
		true
	);

	register_block_type(
		__DIR__ . '/block.json',
		array(
			'render_callback' => 'ee_book_tour_render_block',
			'editor_script'   => 'ee-book-tour-block',
			'style'           => 'ee-book-tour',
		)
	);
}

/**
 * Register the classic widget when the module is on.
 */
function ee_book_tour_register_widget() {
	if ( ! ee_module_enabled( 'book_a_tour' ) ) {
		return;
	}
	register_widget( 'EE_Book_Tour_Widget' );
}

/**
 * Load the stylesheet when a sidebar or the current post needs it.
 */
function ee_book_tour_maybe_enqueue() {
	if ( ! ee_module_enabled( 'book_a_tour' ) ) {
		return;
	}
	if ( is_active_widget( false, false, 'ee_book_a_tour' ) || ee_book_tour_post_needs_style() ) {
		wp_enqueue_style( 'ee-book-tour' );
	}
}

/**
 * True when the current singular post contains the shortcode or block.
 *
 * @return bool
 */
function ee_book_tour_post_needs_style() {
	if ( ! is_singular() ) {
		return false;
	}
	$post = get_post();
	if ( ! $post ) {
		return false;
	}
	if ( has_shortcode( $post->post_content, 'book_a_tour' ) ) {
		return true;
	}
	return function_exists( 'has_block' ) && has_block( 'enfold-extras/book-a-tour', $post );
}

/**
 * Media picker for the classic widget form.
 *
 * @param string $hook Current admin page.
 */
function ee_book_tour_admin_assets( $hook ) {
	if ( ! ee_module_enabled( 'book_a_tour' ) ) {
		return;
	}
	if ( ! in_array( $hook, array( 'widgets.php', 'customize.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script(
		'ee-book-tour-admin',
		plugins_url( 'assets/book-a-tour-admin.js', __FILE__ ),
		array( 'jquery' ),
		RLE_VERSION,
		true
	);
}

/**
 * Print the stylesheet if a shortcode or widget asked for it after wp_head.
 */
function ee_book_tour_print_late_style() {
	if ( wp_style_is( 'ee-book-tour', 'enqueued' ) && ! wp_style_is( 'ee-book-tour', 'done' ) ) {
		wp_print_styles( 'ee-book-tour' );
	}
}

/**
 * Shortcode renderer. A disabled module prints nothing.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function ee_book_tour_shortcode( $atts ) {
	if ( ! ee_module_enabled( 'book_a_tour' ) ) {
		return '';
	}
	wp_enqueue_style( 'ee-book-tour' );
	$atts = shortcode_atts(
		array(
			'title'          => __( 'Book a Tour', 'enfold-rotating-header-logo' ),
			'text'           => '',
			'price'          => '',
			'duration'       => '',
			'button_text'    => __( 'Book a Tour', 'enfold-rotating-header-logo' ),
			'button_url'     => EE_BOOK_TOUR_DEFAULT_URL,
			'fareharbor_url' => '',
			'image'          => 0,
			'image_url'      => '',
			'image_alt'      => '',
			'tours'          => '',
			'theme'          => 'light',
		),
		$atts,
		'book_a_tour'
	);

	return ee_book_tour_render_from_input(
		array(
			'title'          => $atts['title'],
			'text'           => $atts['text'],
			'price'          => $atts['price'],
			'duration'       => $atts['duration'],
			'button_text'    => $atts['button_text'],
			'button_url'     => $atts['button_url'],
			'fareharbor_url' => $atts['fareharbor_url'],
			'image_id'       => $atts['image'],
			'image_url'      => $atts['image_url'],
			'image_alt'      => $atts['image_alt'],
			'tours'          => ee_book_tour_parse_tours_attribute( $atts['tours'] ),
			'theme'          => $atts['theme'],
		)
	);
}

/**
 * Dynamic block renderer.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function ee_book_tour_render_block( $attributes ) {
	if ( ! ee_module_enabled( 'book_a_tour' ) ) {
		return '';
	}
	wp_enqueue_style( 'ee-book-tour' );
	$attributes = is_array( $attributes ) ? $attributes : array();
	return ee_book_tour_render_from_input(
		array(
			'title'          => isset( $attributes['title'] ) ? $attributes['title'] : '',
			'text'           => isset( $attributes['text'] ) ? $attributes['text'] : '',
			'price'          => isset( $attributes['price'] ) ? $attributes['price'] : '',
			'duration'       => isset( $attributes['duration'] ) ? $attributes['duration'] : '',
			'button_text'    => isset( $attributes['buttonText'] ) ? $attributes['buttonText'] : '',
			'button_url'     => isset( $attributes['buttonUrl'] ) ? $attributes['buttonUrl'] : '',
			'fareharbor_url' => isset( $attributes['fareharborUrl'] ) ? $attributes['fareharborUrl'] : '',
			'image_id'       => isset( $attributes['imageId'] ) ? $attributes['imageId'] : 0,
			'image_url'      => isset( $attributes['imageUrl'] ) ? $attributes['imageUrl'] : '',
			'image_alt'      => isset( $attributes['imageAlt'] ) ? $attributes['imageAlt'] : '',
			'tours'          => isset( $attributes['tours'] ) ? $attributes['tours'] : array(),
			'theme'          => isset( $attributes['theme'] ) ? $attributes['theme'] : 'light',
		)
	);
}
