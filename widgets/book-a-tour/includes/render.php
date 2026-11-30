<?php
/**
 * Shared Book a Tour markup for the widget, shortcode, and block.
 *
 * @package Enfold_Extras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default booking URL.
 */
if ( ! defined( 'EE_BOOK_TOUR_DEFAULT_URL' ) ) {
	define( 'EE_BOOK_TOUR_DEFAULT_URL', 'https://tours.utahgeology.com/' );
}

/**
 * Default field values.
 *
 * @return array
 */
function ee_book_tour_defaults() {
	return array(
		'title'           => __( 'Book a Tour', 'enfold-rotating-header-logo' ),
		'text'            => '',
		'price'           => '',
		'duration'        => '',
		'button_text'     => __( 'Book a Tour', 'enfold-rotating-header-logo' ),
		'button_url'      => EE_BOOK_TOUR_DEFAULT_URL,
		'fareharbor_url'  => '',
		'image_id'        => 0,
		'image_url'       => '',
		'image_alt'       => '',
		'tours'           => array(),
		'theme'           => 'light',
	);
}

/**
 * Keep the color scheme to a known value.
 *
 * @param mixed $theme Raw value.
 * @return string
 */
function ee_book_tour_sanitize_theme( $theme ) {
	$theme = is_string( $theme ) ? $theme : '';
	if ( ! in_array( $theme, array( 'light', 'dark', 'auto' ), true ) ) {
		return 'light';
	}
	return $theme;
}

/**
 * Parse the shortcode's tours attribute.
 *
 * Pipe rows: Title|https://example.com/tour|$89|3 hours
 * Several tours are separated by semicolons. A JSON array is also accepted.
 *
 * @param string $raw Attribute value.
 * @return array
 */
function ee_book_tour_parse_tours_attribute( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return array();
	}
	if ( '[' === $raw[0] ) {
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	$tours = array();
	$rows  = explode( ';', $raw );
	foreach ( $rows as $row ) {
		$row = trim( $row );
		if ( '' === $row ) {
			continue;
		}
		$parts   = array_map( 'trim', explode( '|', $row ) );
		$tours[] = array(
			'title'    => isset( $parts[0] ) ? $parts[0] : '',
			'url'      => isset( $parts[1] ) ? $parts[1] : '',
			'price'    => isset( $parts[2] ) ? $parts[2] : '',
			'duration' => isset( $parts[3] ) ? $parts[3] : '',
		);
	}
	return $tours;
}

/**
 * Sanitize every configurable field.
 *
 * @param mixed $input Raw config.
 * @return array
 */
function ee_book_tour_sanitize_config( $input ) {
	$defaults = ee_book_tour_defaults();
	$input    = is_array( $input ) ? $input : array();
	$tours    = array();
	$raw      = ( isset( $input['tours'] ) && is_array( $input['tours'] ) ) ? $input['tours'] : array();

	foreach ( $raw as $tour ) {
		if ( ! is_array( $tour ) ) {
			continue;
		}
		$title = sanitize_text_field( isset( $tour['title'] ) ? $tour['title'] : '' );
		$url   = esc_url_raw( isset( $tour['url'] ) ? $tour['url'] : '' );
		if ( '' === $url ) {
			continue;
		}
		if ( '' === $title ) {
			$title = __( 'Book a Tour', 'enfold-rotating-header-logo' );
		}
		$tours[] = array(
			'title'    => $title,
			'url'      => $url,
			'price'    => sanitize_text_field( isset( $tour['price'] ) ? $tour['price'] : '' ),
			'duration' => sanitize_text_field( isset( $tour['duration'] ) ? $tour['duration'] : '' ),
		);
		if ( count( $tours ) >= 8 ) {
			break;
		}
	}

	$button_url = esc_url_raw( isset( $input['button_url'] ) ? $input['button_url'] : '' );
	if ( '' === $button_url ) {
		$button_url = EE_BOOK_TOUR_DEFAULT_URL;
	}

	$button_text = sanitize_text_field( isset( $input['button_text'] ) ? $input['button_text'] : '' );
	if ( '' === $button_text ) {
		$button_text = __( 'Book a Tour', 'enfold-rotating-header-logo' );
	}

	return array(
		'title'          => sanitize_text_field( isset( $input['title'] ) ? $input['title'] : $defaults['title'] ),
		'text'           => wp_kses_post( isset( $input['text'] ) ? $input['text'] : '' ),
		'price'          => sanitize_text_field( isset( $input['price'] ) ? $input['price'] : '' ),
		'duration'       => sanitize_text_field( isset( $input['duration'] ) ? $input['duration'] : '' ),
		'button_text'    => $button_text,
		'button_url'     => $button_url,
		'fareharbor_url' => esc_url_raw( isset( $input['fareharbor_url'] ) ? $input['fareharbor_url'] : '' ),
		'image_id'       => absint( isset( $input['image_id'] ) ? $input['image_id'] : 0 ),
		'image_url'      => esc_url_raw( isset( $input['image_url'] ) ? $input['image_url'] : '' ),
		'image_alt'      => sanitize_text_field( isset( $input['image_alt'] ) ? $input['image_alt'] : '' ),
		'tours'          => $tours,
		'theme'          => ee_book_tour_sanitize_theme( isset( $input['theme'] ) ? $input['theme'] : 'light' ),
	);
}

/**
 * Button target. A FareHarbor booking URL wins over the general button URL.
 *
 * The widget links to that page. It does not load FareHarbor's script.
 *
 * @param array $config Sanitized config.
 * @return string
 */
function ee_book_tour_primary_url( $config ) {
	if ( ! empty( $config['fareharbor_url'] ) ) {
		return $config['fareharbor_url'];
	}
	if ( ! empty( $config['button_url'] ) ) {
		return $config['button_url'];
	}
	return EE_BOOK_TOUR_DEFAULT_URL;
}

/**
 * Price and duration on one line.
 *
 * @param string $price    Price text.
 * @param string $duration Duration text.
 * @return string
 */
function ee_book_tour_meta_line( $price, $duration ) {
	$parts = array();
	if ( '' !== $price ) {
		$parts[] = $price;
	}
	if ( '' !== $duration ) {
		$parts[] = $duration;
	}
	return implode( ' · ', $parts );
}

/**
 * Resolve the optional image from the media library or a direct URL.
 *
 * @param array $config Sanitized config.
 * @return array
 */
function ee_book_tour_resolve_image( $config ) {
	$src = '';
	$alt = isset( $config['image_alt'] ) ? $config['image_alt'] : '';

	if ( ! empty( $config['image_id'] ) && function_exists( 'wp_get_attachment_image_url' ) ) {
		$found = wp_get_attachment_image_url( (int) $config['image_id'], 'large' );
		if ( $found ) {
			$src = $found;
		}
		if ( '' === $alt ) {
			$stored = get_post_meta( (int) $config['image_id'], '_wp_attachment_image_alt', true );
			if ( is_string( $stored ) ) {
				$alt = $stored;
			}
		}
	}

	if ( '' === $src && ! empty( $config['image_url'] ) ) {
		$src = $config['image_url'];
	}

	return array(
		'src' => $src,
		'alt' => $alt,
	);
}

/**
 * Sanitize, resolve the image, and render.
 *
 * @param array $input Raw config.
 * @return string
 */
function ee_book_tour_render_from_input( $input ) {
	$config = ee_book_tour_sanitize_config( $input );
	return ee_book_tour_render( $config, ee_book_tour_resolve_image( $config ) );
}

/**
 * Render the booking box.
 *
 * @param array $config Sanitized config.
 * @param array $image  src and alt.
 * @return string
 */
function ee_book_tour_render( $config, $image ) {
	static $sequence = 0;
	$sequence++;
	$id          = 'ee-book-tour-' . $sequence;
	$title_id    = $id . '-title';
	$primary     = ee_book_tour_primary_url( $config );
	$meta        = ee_book_tour_meta_line( $config['price'], $config['duration'] );
	$button_text = '' !== $config['button_text'] ? $config['button_text'] : __( 'Book a Tour', 'enfold-rotating-header-logo' );
	$text        = trim( wp_strip_all_tags( $config['text'] ) );
	$labelled    = '' !== $config['title'];

	ob_start();
	?>
	<aside class="ee-book-tour" data-theme="<?php echo esc_attr( $config['theme'] ); ?>"<?php echo $labelled ? ' aria-labelledby="' . esc_attr( $title_id ) . '"' : ''; ?>>
		<?php if ( ! empty( $image['src'] ) ) : ?>
			<div class="ee-book-tour__media">
				<img src="<?php echo esc_url( $image['src'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>" loading="lazy" decoding="async" />
			</div>
		<?php endif; ?>
		<div class="ee-book-tour__body">
			<?php if ( $labelled ) : ?>
				<h3 class="ee-book-tour__title" id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $config['title'] ); ?></h3>
			<?php endif; ?>
			<?php if ( '' !== $text ) : ?>
				<div class="ee-book-tour__text"><?php echo wp_kses_post( wpautop( $config['text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>
			<?php if ( '' !== $meta ) : ?>
				<p class="ee-book-tour__meta"><?php echo esc_html( $meta ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $config['tours'] ) ) : ?>
				<ul class="ee-book-tour__tours">
					<?php foreach ( $config['tours'] as $tour ) : ?>
						<?php $tour_meta = ee_book_tour_meta_line( $tour['price'], $tour['duration'] ); ?>
						<li>
							<a class="ee-book-tour__tour" href="<?php echo esc_url( $tour['url'] ); ?>">
								<span class="ee-book-tour__tour-name"><?php echo esc_html( $tour['title'] ); ?></span>
								<?php if ( '' !== $tour_meta ) : ?>
									<span class="ee-book-tour__tour-meta"><?php echo esc_html( $tour_meta ); ?></span>
								<?php endif; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( '' !== $primary ) : ?>
				<a class="ee-book-tour__button" href="<?php echo esc_url( $primary ); ?>"><?php echo esc_html( $button_text ); ?></a>
			<?php endif; ?>
		</div>
	</aside>
	<?php
	return ob_get_clean();
}
