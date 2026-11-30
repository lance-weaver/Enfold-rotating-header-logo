<?php
/**
 * Book a Tour classic widget.
 *
 * @package Enfold_Extras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sidebar booking box.
 */
class EE_Book_Tour_Widget extends WP_Widget {

	/**
	 * Register the widget.
	 */
	public function __construct() {
		parent::__construct(
			'ee_book_a_tour',
			__( 'Book a Tour', 'enfold-rotating-header-logo' ),
			array(
				'description' => __( 'A booking box with an image, short text, price, and a Book a Tour button.', 'enfold-rotating-header-logo' ),
				'classname'   => 'widget_ee_book_tour',
			)
		);
	}

	/**
	 * Front end.
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Saved settings.
	 */
	public function widget( $args, $instance ) {
		wp_enqueue_style( 'ee-book-tour' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core sidebar HTML.
		echo ee_book_tour_render_from_input( $instance ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the renderer.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Saved settings.
	 */
	public function form( $instance ) {
		$instance = wp_parse_args( is_array( $instance ) ? $instance : array(), ee_book_tour_defaults() );
		$tours    = ( isset( $instance['tours'] ) && is_array( $instance['tours'] ) ) ? $instance['tours'] : array();
		$theme    = ee_book_tour_sanitize_theme( isset( $instance['theme'] ) ? $instance['theme'] : 'light' );
		$image_id = absint( isset( $instance['image_id'] ) ? $instance['image_id'] : 0 );
		$preview  = ( $image_id && function_exists( 'wp_get_attachment_image_url' ) ) ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
		$name     = $this->get_field_name( 'tours' );
		?>
		<div class="ee-bt-admin" data-tours-name="<?php echo esc_attr( $name ); ?>">
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>" />
			</p>
			<div class="ee-bt-image" style="margin-bottom:12px;">
				<img class="ee-bt-image-preview" src="<?php echo esc_url( $preview ); ?>" alt="" style="max-width:100%;height:auto;display:<?php echo $preview ? 'block' : 'none'; ?>;margin-bottom:8px;" />
				<input class="ee-bt-image-id" type="hidden" name="<?php echo esc_attr( $this->get_field_name( 'image_id' ) ); ?>" value="<?php echo esc_attr( $image_id ); ?>" />
				<button type="button" class="button ee-bt-select"><?php esc_html_e( 'Select image', 'enfold-rotating-header-logo' ); ?></button>
				<button type="button" class="button ee-bt-remove-image" <?php echo $preview ? '' : 'style="display:none;"'; ?>><?php esc_html_e( 'Remove image', 'enfold-rotating-header-logo' ); ?></button>
			</div>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'image_alt' ) ); ?>"><?php esc_html_e( 'Image description', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'image_alt' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'image_alt' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['image_alt'] ); ?>" />
			</p>
			<p class="description"><?php esc_html_e( 'Leave this blank to use the description stored with the image. Decorative photos can stay blank.', 'enfold-rotating-header-logo' ); ?></p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>"><?php esc_html_e( 'Short text', 'enfold-rotating-header-logo' ); ?></label>
				<textarea class="widefat" rows="3" id="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'text' ) ); ?>"><?php echo esc_textarea( $instance['text'] ); ?></textarea>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'price' ) ); ?>"><?php esc_html_e( 'Price', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'price' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'price' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['price'] ); ?>" placeholder="$89" />
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'duration' ) ); ?>"><?php esc_html_e( 'Duration', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'duration' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'duration' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['duration'] ); ?>" placeholder="<?php esc_attr_e( '3 hours', 'enfold-rotating-header-logo' ); ?>" />
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'button_text' ) ); ?>"><?php esc_html_e( 'Button text', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'button_text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'button_text' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['button_text'] ); ?>" />
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'button_url' ) ); ?>"><?php esc_html_e( 'Button URL', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'button_url' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'button_url' ) ); ?>" type="url" value="<?php echo esc_attr( $instance['button_url'] ); ?>" />
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'fareharbor_url' ) ); ?>"><?php esc_html_e( 'FareHarbor Book Now URL', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'fareharbor_url' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'fareharbor_url' ) ); ?>" type="url" value="<?php echo esc_attr( $instance['fareharbor_url'] ); ?>" />
			</p>
			<p class="description"><?php esc_html_e( 'Optional. When set, the main button uses this booking page instead of the button URL. Paste a link only — the widget does not load FareHarbor’s script.', 'enfold-rotating-header-logo' ); ?></p>
			<p><strong><?php esc_html_e( 'Tours', 'enfold-rotating-header-logo' ); ?></strong></p>
			<p class="description"><?php esc_html_e( 'Optional. Each row is its own link. The main button stays below the list.', 'enfold-rotating-header-logo' ); ?></p>
			<div class="ee-bt-tours">
				<?php foreach ( $tours as $index => $tour ) : ?>
					<?php $this->tour_fields( $name, $index, $tour ); ?>
				<?php endforeach; ?>
			</div>
			<p>
				<button type="button" class="button ee-bt-add-tour"><?php esc_html_e( 'Add tour', 'enfold-rotating-header-logo' ); ?></button>
			</p>
			<template class="ee-bt-tour-template">
				<?php $this->tour_fields( '__NAME__', '__INDEX__', array( 'title' => '', 'url' => '', 'price' => '', 'duration' => '' ) ); ?>
			</template>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>"><?php esc_html_e( 'Color scheme', 'enfold-rotating-header-logo' ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'theme' ) ); ?>">
					<option value="light" <?php selected( $theme, 'light' ); ?>><?php esc_html_e( 'Light', 'enfold-rotating-header-logo' ); ?></option>
					<option value="dark" <?php selected( $theme, 'dark' ); ?>><?php esc_html_e( 'Dark', 'enfold-rotating-header-logo' ); ?></option>
					<option value="auto" <?php selected( $theme, 'auto' ); ?>><?php esc_html_e( 'Match the visitor’s system', 'enfold-rotating-header-logo' ); ?></option>
				</select>
			</p>
		</div>
		<?php
	}

	/**
	 * One tour row.
	 *
	 * @param string $name  Field name base.
	 * @param mixed  $index Row index or placeholder.
	 * @param array  $tour  Row values.
	 */
	private function tour_fields( $name, $index, $tour ) {
		$tour = wp_parse_args(
			is_array( $tour ) ? $tour : array(),
			array(
				'title'    => '',
				'url'      => '',
				'price'    => '',
				'duration' => '',
			)
		);
		$base = $name . '[' . $index . ']';
		?>
		<div class="ee-bt-tour" data-index="<?php echo esc_attr( $index ); ?>" style="margin:0 0 10px;padding:8px;border:1px solid #dcdcde;">
			<p>
				<label><?php esc_html_e( 'Tour name', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" type="text" name="<?php echo esc_attr( $base ); ?>[title]" value="<?php echo esc_attr( $tour['title'] ); ?>" />
			</p>
			<p>
				<label><?php esc_html_e( 'Link', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" type="url" name="<?php echo esc_attr( $base ); ?>[url]" value="<?php echo esc_attr( $tour['url'] ); ?>" />
			</p>
			<p>
				<label><?php esc_html_e( 'Price', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" type="text" name="<?php echo esc_attr( $base ); ?>[price]" value="<?php echo esc_attr( $tour['price'] ); ?>" />
			</p>
			<p>
				<label><?php esc_html_e( 'Duration', 'enfold-rotating-header-logo' ); ?></label>
				<input class="widefat" type="text" name="<?php echo esc_attr( $base ); ?>[duration]" value="<?php echo esc_attr( $tour['duration'] ); ?>" />
			</p>
			<button type="button" class="button-link ee-bt-remove-tour"><?php esc_html_e( 'Remove tour', 'enfold-rotating-header-logo' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Save settings.
	 *
	 * @param array $new New instance.
	 * @param array $old Previous instance.
	 * @return array
	 */
	public function update( $new, $old ) {
		unset( $old );
		return ee_book_tour_sanitize_config( $new );
	}
}
