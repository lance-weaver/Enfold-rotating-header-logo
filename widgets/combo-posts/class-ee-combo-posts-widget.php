<?php
/**
 * Combo Posts classic widget.
 *
 * @package Enfold_Extras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabbed popular, recent, comments, and tags list.
 */
class EE_Combo_Posts_Widget extends WP_Widget {

	/**
	 * Register the widget.
	 */
	public function __construct() {
		parent::__construct(
			'ee_combo_posts',
			__( 'Combo Posts', 'enfold-rotating-header-logo' ),
			array(
				'description' => __( 'Popular, recent, comments, and tags. Sticky posts count toward the total. Optional feeds from static sites.', 'enfold-rotating-header-logo' ),
				'classname'   => 'widget_ee_combo_posts',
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
		wp_enqueue_style( 'ee-combo-posts' );
		wp_enqueue_script( 'ee-combo-tabs' );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core sidebar HTML.

		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		try {
			echo ee_combo_render( $instance ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the renderer.
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Combo Posts: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			echo '<p class="ee-combo__empty">' . esc_html__( 'Posts are unavailable just now.', 'enfold-rotating-header-logo' ) . '</p>';
		}

		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Saved settings.
	 */
	public function form( $instance ) {
		$instance = wp_parse_args( is_array( $instance ) ? $instance : array(), ee_combo_defaults() );
		$theme    = in_array( $instance['theme'], array( 'light', 'dark', 'auto' ), true ) ? $instance['theme'] : 'light';
		$sort     = ( 'name' === $instance['tag_sort'] ) ? 'name' : 'count';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'enfold-rotating-header-logo' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( 'Number of entries', 'enfold-rotating-header-logo' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="1" max="20" step="1" value="<?php echo esc_attr( (int) $instance['count'] ); ?>" />
		</p>
		<p class="description">
			<?php esc_html_e( 'This number is the total. Sticky posts are pinned on Recent and count toward it. Five entries with two stickies shows two pinned posts and three others.', 'enfold-rotating-header-logo' ); ?>
		</p>
		<p>
			<?php $this->checkbox( $instance, 'show_popular', __( 'Popular', 'enfold-rotating-header-logo' ) ); ?>
			<?php $this->checkbox( $instance, 'show_recent', __( 'Recent', 'enfold-rotating-header-logo' ) ); ?>
			<?php $this->checkbox( $instance, 'show_comments', __( 'Comments', 'enfold-rotating-header-logo' ) ); ?>
			<?php $this->checkbox( $instance, 'show_tags', __( 'Tags', 'enfold-rotating-header-logo' ) ); ?>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'tag_count' ) ); ?>"><?php esc_html_e( 'Maximum tags', 'enfold-rotating-header-logo' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'tag_count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tag_count' ) ); ?>" type="number" min="1" max="80" step="1" value="<?php echo esc_attr( (int) $instance['tag_count'] ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'tag_sort' ) ); ?>"><?php esc_html_e( 'Sort tags', 'enfold-rotating-header-logo' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'tag_sort' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tag_sort' ) ); ?>">
				<option value="count" <?php selected( $sort, 'count' ); ?>><?php esc_html_e( 'Popularity', 'enfold-rotating-header-logo' ); ?></option>
				<option value="name" <?php selected( $sort, 'name' ); ?>><?php esc_html_e( 'Name', 'enfold-rotating-header-logo' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>"><?php esc_html_e( 'Color scheme', 'enfold-rotating-header-logo' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'theme' ) ); ?>">
				<option value="light" <?php selected( $theme, 'light' ); ?>><?php esc_html_e( 'Light', 'enfold-rotating-header-logo' ); ?></option>
				<option value="dark" <?php selected( $theme, 'dark' ); ?>><?php esc_html_e( 'Dark', 'enfold-rotating-header-logo' ); ?></option>
				<option value="auto" <?php selected( $theme, 'auto' ); ?>><?php esc_html_e( 'Match the visitor’s system', 'enfold-rotating-header-logo' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'feeds' ) ); ?>"><?php esc_html_e( 'Feed URLs', 'enfold-rotating-header-logo' ); ?></label>
			<textarea class="widefat" rows="4" id="<?php echo esc_attr( $this->get_field_id( 'feeds' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'feeds' ) ); ?>" placeholder="https://pages.gatheredin.one/feed.json"><?php echo esc_textarea( $instance['feeds'] ); ?></textarea>
		</p>
		<p class="description">
			<?php esc_html_e( 'One http(s) URL per line. RSS, Atom, or the JSON feed described in the plugin readme. Feeds are cached and skipped if a site does not answer.', 'enfold-rotating-header-logo' ); ?>
		</p>
		<p>
			<?php $this->checkbox( $instance, 'merge_feeds', __( 'Merge feeds into Recent, comments, and tags', 'enfold-rotating-header-logo' ) ); ?>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'cache_minutes' ) ); ?>"><?php esc_html_e( 'Cache feeds (minutes)', 'enfold-rotating-header-logo' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'cache_minutes' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'cache_minutes' ) ); ?>" type="number" min="5" max="1440" step="1" value="<?php echo esc_attr( (int) $instance['cache_minutes'] ); ?>" />
		</p>
		<?php
	}

	/**
	 * Checkbox with a hidden 0 so an unchecked box is saved.
	 *
	 * @param array  $instance Saved settings.
	 * @param string $key      Field name.
	 * @param string $label    Visible label.
	 */
	private function checkbox( $instance, $key, $label ) {
		?>
		<label style="display:block;margin:2px 0;">
			<input type="hidden" name="<?php echo esc_attr( $this->get_field_name( $key ) ); ?>" value="0" />
			<input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( $key ) ); ?>" value="1" <?php checked( ! empty( $instance[ $key ] ) ); ?> />
			<?php echo esc_html( $label ); ?>
		</label>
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
		return ee_combo_sanitize_settings( $new );
	}
}
