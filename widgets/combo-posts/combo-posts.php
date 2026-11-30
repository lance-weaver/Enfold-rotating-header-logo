<?php
/**
 * Combo Posts module bootstrap.
 *
 * @package Enfold_Extras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/select-posts.php';
require_once __DIR__ . '/includes/tags.php';
require_once __DIR__ . '/includes/feed-parse.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/render.php';
require_once __DIR__ . '/class-ee-combo-posts-widget.php';

add_action( 'init', 'ee_combo_register_assets' );
add_action( 'widgets_init', 'ee_combo_register_widget' );
add_action( 'wp_enqueue_scripts', 'ee_combo_maybe_enqueue' );
add_action( 'wp_footer', 'ee_combo_print_late_assets', 5 );
add_action( 'rest_api_init', 'ee_combo_register_rest_field' );

/**
 * Register style and tab behavior. The static embed ships its own copy.
 */
function ee_combo_register_assets() {
	wp_register_style(
		'ee-combo-posts',
		plugins_url( 'static/combo-posts.css', __FILE__ ),
		array(),
		RLE_VERSION
	);
	wp_register_script(
		'ee-combo-tabs',
		plugins_url( 'assets/tabs.js', __FILE__ ),
		array(),
		RLE_VERSION,
		true
	);
}

/**
 * Register the widget when the module is on.
 */
function ee_combo_register_widget() {
	if ( ! ee_module_enabled( 'combo_posts' ) ) {
		return;
	}
	register_widget( 'EE_Combo_Posts_Widget' );
}

/**
 * Enqueue assets when the widget is placed in a sidebar.
 */
function ee_combo_maybe_enqueue() {
	if ( ! ee_module_enabled( 'combo_posts' ) ) {
		return;
	}
	if ( is_active_widget( false, false, 'ee_combo_posts' ) ) {
		wp_enqueue_style( 'ee-combo-posts' );
		wp_enqueue_script( 'ee-combo-tabs' );
	}
}

/**
 * Print assets that were requested after the head was rendered.
 */
function ee_combo_print_late_assets() {
	if ( wp_style_is( 'ee-combo-posts', 'enqueued' ) && ! wp_style_is( 'ee-combo-posts', 'done' ) ) {
		wp_print_styles( 'ee-combo-posts' );
	}
	if ( wp_script_is( 'ee-combo-tabs', 'enqueued' ) && ! wp_script_is( 'ee-combo-tabs', 'done' ) ) {
		wp_print_scripts( 'ee-combo-tabs' );
	}
}

/**
 * Extra fields so a static page can sort this site's posts by comments.
 */
function ee_combo_register_rest_field() {
	if ( ! ee_module_enabled( 'combo_posts' ) ) {
		return;
	}
	register_rest_field(
		'post',
		'ee_combo',
		array(
			'schema'       => array(
				'description' => __( 'Comment count, sticky flag, and tag names for the Combo Posts embed.', 'enfold-rotating-header-logo' ),
				'type'        => 'object',
				'context'     => array( 'view', 'embed' ),
				'readonly'    => true,
			),
			'get_callback' => 'ee_combo_rest_field',
		)
	);
}

/**
 * REST field callback.
 *
 * @param array $post REST post array.
 * @return array
 */
function ee_combo_rest_field( $post ) {
	$id   = isset( $post['id'] ) ? (int) $post['id'] : 0;
	$tags = wp_get_post_tags( $id, array( 'fields' => 'names' ) );
	if ( is_wp_error( $tags ) || ! is_array( $tags ) ) {
		$tags = array();
	}
	return array(
		'comment_count' => (int) get_comments_number( $id ),
		'sticky'        => is_sticky( $id ),
		'tags'          => array_values( $tags ),
	);
}
