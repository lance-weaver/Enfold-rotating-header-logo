<?php
/**
 * Front-end markup for Combo Posts.
 *
 * @package Enfold_Extras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a widget instance to HTML.
 *
 * @param array $settings Raw or sanitized settings.
 * @return string
 */
function ee_combo_render( $settings ) {
	$settings = ee_combo_sanitize_settings( $settings );
	$tabs     = ee_combo_collect( $settings );
	if ( ! $tabs ) {
		return '<p class="ee-combo__empty">' . esc_html__( 'No posts yet.', 'enfold-rotating-header-logo' ) . '</p>';
	}
	return ee_combo_render_markup( $tabs, $settings['theme'] );
}

/**
 * Render the tab shell.
 *
 * @param array  $tabs  Tab definitions.
 * @param string $theme light, dark, or auto.
 * @return string
 */
function ee_combo_render_markup( $tabs, $theme ) {
	static $sequence = 0;
	$sequence++;
	$base    = 'ee-combo-' . $sequence;
	$keys    = array_keys( $tabs );
	$first   = $keys[0];
	$multi   = count( $tabs ) > 1;
	$allowed = array( 'light', 'dark', 'auto' );
	if ( ! in_array( $theme, $allowed, true ) ) {
		$theme = 'light';
	}

	ob_start();
	?>
	<div class="ee-combo" data-theme="<?php echo esc_attr( $theme ); ?>" data-ee-static="0">
		<?php if ( $multi ) : ?>
			<div class="ee-combo__tabs" role="tablist" aria-label="<?php echo esc_attr__( 'Posts', 'enfold-rotating-header-logo' ); ?>">
				<?php foreach ( $tabs as $key => $tab ) : ?>
					<?php
					$tab_id   = $base . '-tab-' . $key;
					$panel_id = $base . '-panel-' . $key;
					$selected = ( $key === $first );
					?>
					<button
						type="button"
						class="ee-combo__tab"
						role="tab"
						id="<?php echo esc_attr( $tab_id ); ?>"
						aria-controls="<?php echo esc_attr( $panel_id ); ?>"
						aria-selected="<?php echo $selected ? 'true' : 'false'; ?>"
						tabindex="<?php echo $selected ? '0' : '-1'; ?>"
					><?php echo esc_html( $tab['label'] ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php foreach ( $tabs as $key => $tab ) : ?>
			<?php
			$panel_id = $base . '-panel-' . $key;
			$tab_id   = $base . '-tab-' . $key;
			$selected = ( $key === $first );
			?>
			<div
				class="ee-combo__panel"
				<?php if ( $multi ) : ?>
					role="tabpanel"
					id="<?php echo esc_attr( $panel_id ); ?>"
					aria-labelledby="<?php echo esc_attr( $tab_id ); ?>"
					<?php echo $selected ? '' : 'hidden'; ?>
				<?php endif; ?>
			>
				<?php
				if ( 'tags' === $tab['type'] ) {
					echo ee_combo_render_tags( $tab['items'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the renderer.
				} elseif ( 'comments' === $tab['type'] ) {
					echo ee_combo_render_comments( ee_combo_apply_source_visibility( $tab['items'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} else {
					echo ee_combo_render_posts( ee_combo_apply_source_visibility( $tab['items'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Post list.
 *
 * @param array $items Normalized items.
 * @return string
 */
function ee_combo_render_posts( $items ) {
	if ( ! $items ) {
		return '<p class="ee-combo__empty">' . esc_html__( 'No posts yet.', 'enfold-rotating-header-logo' ) . '</p>';
	}

	$html = '<ol class="ee-combo__list">';
	foreach ( $items as $item ) {
		$url = isset( $item['url'] ) ? $item['url'] : '';
		if ( '' === $url ) {
			continue;
		}
		$html .= '<li class="ee-combo__item">';
		$html .= '<a class="ee-combo__link" href="' . esc_url( $url ) . '">';
		if ( ! empty( $item['image'] ) ) {
			$html .= '<img class="ee-combo__thumb" src="' . esc_url( $item['image'] ) . '" alt="" width="56" height="56" loading="lazy" decoding="async" />';
		}
		$html .= '<span class="ee-combo__copy">';
		$html .= '<span class="ee-combo__headline">' . esc_html( isset( $item['title'] ) ? $item['title'] : '' ) . '</span>';
		$html .= ee_combo_render_meta( $item );
		$html .= '</span></a></li>';
	}
	$html .= '</ol>';
	return $html;
}

/**
 * Comment list.
 *
 * @param array $items Normalized comments.
 * @return string
 */
function ee_combo_render_comments( $items ) {
	if ( ! $items ) {
		return '<p class="ee-combo__empty">' . esc_html__( 'No comments yet.', 'enfold-rotating-header-logo' ) . '</p>';
	}

	$html = '<ol class="ee-combo__list">';
	foreach ( $items as $item ) {
		$author = isset( $item['author'] ) ? $item['author'] : '';
		$title  = isset( $item['post_title'] ) ? $item['post_title'] : '';
		if ( '' !== $title ) {
			$headline = sprintf(
				/* translators: 1: comment author, 2: post title */
				__( '%1$s on %2$s', 'enfold-rotating-header-logo' ),
				'' !== $author ? $author : __( 'Someone', 'enfold-rotating-header-logo' ),
				$title
			);
		} else {
			$headline = '' !== $author ? $author : __( 'Comment', 'enfold-rotating-header-logo' );
		}

		$url   = isset( $item['url'] ) ? $item['url'] : '';
		$inner = '<span class="ee-combo__copy">';
		$inner .= '<span class="ee-combo__headline">' . esc_html( $headline ) . '</span>';
		if ( ! empty( $item['text'] ) ) {
			$inner .= '<span class="ee-combo__excerpt">' . esc_html( $item['text'] ) . '</span>';
		}
		$inner .= ee_combo_render_meta( $item );
		$inner .= '</span>';

		$html .= '<li class="ee-combo__item">';
		if ( '' !== $url ) {
			$html .= '<a class="ee-combo__link" href="' . esc_url( $url ) . '">' . $inner . '</a>';
		} else {
			$html .= '<div class="ee-combo__link">' . $inner . '</div>';
		}
		$html .= '</li>';
	}
	$html .= '</ol>';
	return $html;
}

/**
 * Date, pin, and source line.
 *
 * @param array $item Item.
 * @return string
 */
function ee_combo_render_meta( $item ) {
	$bits = array();
	if ( ! empty( $item['sticky'] ) ) {
		$bits[] = '<span class="ee-combo__pin">' . esc_html__( 'Pinned', 'enfold-rotating-header-logo' ) . '</span>';
	}
	if ( ! empty( $item['timestamp'] ) ) {
		$timestamp = (int) $item['timestamp'];
		$display   = function_exists( 'wp_date' )
			? wp_date( get_option( 'date_format' ), $timestamp )
			: gmdate( 'M j, Y', $timestamp );
		$bits[]    = '<time datetime="' . esc_attr( gmdate( 'c', $timestamp ) ) . '">' . esc_html( $display ) . '</time>';
	}
	if ( ! empty( $item['show_source'] ) && ! empty( $item['source'] ) ) {
		$bits[] = '<span class="ee-combo__source">' . esc_html( $item['source'] ) . '</span>';
	}
	if ( ! $bits ) {
		return '';
	}
	return '<span class="ee-combo__meta">' . implode( ' ', $bits ) . '</span>';
}

/**
 * Pill tag cloud.
 *
 * @param array $tags Tags with name, url, count, and step.
 * @return string
 */
function ee_combo_render_tags( $tags ) {
	if ( ! $tags ) {
		return '<p class="ee-combo__empty">' . esc_html__( 'No tags yet.', 'enfold-rotating-header-logo' ) . '</p>';
	}

	$html = '<div class="ee-combo__tags">';
	foreach ( $tags as $tag ) {
		$name = isset( $tag['name'] ) ? $tag['name'] : '';
		if ( '' === $name ) {
			continue;
		}
		$step = isset( $tag['step'] ) ? (int) $tag['step'] : 2;
		if ( $step < 1 || $step > 3 ) {
			$step = 2;
		}
		$class = 'ee-tag ee-tag--' . $step;
		$count = isset( $tag['count'] ) ? (int) $tag['count'] : 0;
		$label = $count > 0
			? sprintf(
				/* translators: 1: tag name, 2: number of posts */
				__( '%1$s, %2$d posts', 'enfold-rotating-header-logo' ),
				$name,
				$count
			)
			: $name;

		if ( ! empty( $tag['url'] ) ) {
			$html .= '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $tag['url'] ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( $name ) . '</a>';
		} else {
			$html .= '<span class="' . esc_attr( $class ) . '">' . esc_html( $name ) . '</span>';
		}
	}
	$html .= '</div>';
	return $html;
}
