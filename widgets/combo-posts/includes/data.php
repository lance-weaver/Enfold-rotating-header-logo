<?php
/**
 * WordPress queries and cached feed fetches for Combo Posts.
 *
 * @package Enfold_Extras
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default widget settings.
 *
 * @return array
 */
function ee_combo_defaults() {
	return array(
		'title'          => __( 'Posts', 'enfold-rotating-header-logo' ),
		'count'          => 5,
		'show_popular'   => 1,
		'show_recent'    => 1,
		'show_comments'  => 1,
		'show_tags'      => 1,
		'tag_count'      => 24,
		'tag_sort'       => 'count',
		'feeds'          => '',
		'merge_feeds'    => 0,
		'cache_minutes'  => 60,
		'theme'          => 'light',
	);
}

/**
 * Sanitize a widget instance.
 *
 * @param mixed $input Raw instance.
 * @return array
 */
function ee_combo_sanitize_settings( $input ) {
	$defaults = ee_combo_defaults();
	$input    = is_array( $input ) ? $input : array();

	$theme = isset( $input['theme'] ) ? (string) $input['theme'] : $defaults['theme'];
	if ( ! in_array( $theme, array( 'light', 'dark', 'auto' ), true ) ) {
		$theme = 'light';
	}

	$sort = isset( $input['tag_sort'] ) ? (string) $input['tag_sort'] : 'count';
	if ( 'name' !== $sort ) {
		$sort = 'count';
	}

	$show_popular  = ee_combo_flag( $input, 'show_popular', 1 );
	$show_recent   = ee_combo_flag( $input, 'show_recent', 1 );
	$show_comments = ee_combo_flag( $input, 'show_comments', 1 );
	$show_tags     = ee_combo_flag( $input, 'show_tags', 1 );
	if ( ! $show_popular && ! $show_recent && ! $show_comments && ! $show_tags ) {
		$show_popular  = 1;
		$show_recent   = 1;
		$show_comments = 1;
		$show_tags     = 1;
	}

	$feeds = isset( $input['feeds'] ) ? (string) $input['feeds'] : '';
	$feeds = implode( "\n", ee_combo_split_urls( $feeds ) );

	return array(
		'title'         => sanitize_text_field( isset( $input['title'] ) ? $input['title'] : '' ),
		'count'         => ee_combo_bounds( isset( $input['count'] ) ? $input['count'] : $defaults['count'], 1, 20, 5 ),
		'show_popular'  => $show_popular,
		'show_recent'   => $show_recent,
		'show_comments' => $show_comments,
		'show_tags'     => $show_tags,
		'tag_count'     => ee_combo_bounds( isset( $input['tag_count'] ) ? $input['tag_count'] : $defaults['tag_count'], 1, 80, 24 ),
		'tag_sort'      => $sort,
		'feeds'         => $feeds,
		'merge_feeds'   => empty( $input['merge_feeds'] ) ? 0 : 1,
		'cache_minutes' => ee_combo_bounds( isset( $input['cache_minutes'] ) ? $input['cache_minutes'] : $defaults['cache_minutes'], 5, 1440, 60 ),
		'theme'         => $theme,
	);
}

/**
 * Read a checkbox that may be missing on older saved widgets.
 *
 * @param array  $input   Raw instance.
 * @param string $key     Field name.
 * @param int    $default Default when the key was never saved.
 * @return int
 */
function ee_combo_flag( $input, $key, $default ) {
	if ( ! is_array( $input ) || ! array_key_exists( $key, $input ) ) {
		return (int) $default;
	}
	return empty( $input[ $key ] ) ? 0 : 1;
}

/**
 * Split a textarea of feed URLs into a short list of public http(s) URLs.
 *
 * @param string $raw Raw textarea.
 * @return array
 */
function ee_combo_split_urls( $raw ) {
	$parts = preg_split( '/[\s,]+/', (string) $raw );
	$urls  = array();
	if ( ! is_array( $parts ) ) {
		return $urls;
	}
	foreach ( $parts as $part ) {
		$part = trim( $part );
		if ( '' === $part ) {
			continue;
		}
		$url = esc_url_raw( $part );
		if ( ! $url || ! wp_http_validate_url( $url ) ) {
			continue;
		}
		$urls[] = $url;
	}
	return array_slice( array_values( array_unique( $urls ) ), 0, 8 );
}

/**
 * Load every configured feed, from cache when possible.
 *
 * A failed feed becomes an empty payload. The widget still renders.
 *
 * @param string $raw_urls      Newline-separated URLs.
 * @param int    $cache_minutes Cache lifetime.
 * @return array
 */
function ee_combo_load_feeds( $raw_urls, $cache_minutes ) {
	$collected = array(
		'items'    => array(),
		'comments' => array(),
		'tags'     => array(),
	);
	$urls      = ee_combo_split_urls( $raw_urls );
	$ttl       = (int) $cache_minutes * MINUTE_IN_SECONDS;
	if ( $ttl < 5 * MINUTE_IN_SECONDS ) {
		$ttl = 5 * MINUTE_IN_SECONDS;
	}
	foreach ( $urls as $url ) {
		$feed                  = ee_combo_fetch_feed_cached( $url, $ttl );
		$collected['items']    = array_merge( $collected['items'], $feed['items'] );
		$collected['comments'] = array_merge( $collected['comments'], $feed['comments'] );
		$collected['tags']     = array_merge( $collected['tags'], $feed['tags'] );
	}
	return $collected;
}

/**
 * Fetch one feed through a transient.
 *
 * @param string $url Feed URL.
 * @param int    $ttl Success cache lifetime in seconds.
 * @return array
 */
function ee_combo_fetch_feed_cached( $url, $ttl ) {
	$key    = 'ee_cpf_' . md5( $url );
	$cached = get_transient( $key );
	if ( is_array( $cached ) && isset( $cached['items'], $cached['comments'], $cached['tags'] ) ) {
		return $cached;
	}

	$result = ee_combo_fetch_feed( $url );
	$ok     = ! empty( $result['ok'] );
	unset( $result['ok'] );
	set_transient( $key, $result, $ok ? (int) $ttl : 5 * MINUTE_IN_SECONDS );
	return $result;
}

/**
 * Download and parse one feed. Network and parse errors return an empty feed.
 *
 * @param string $url Feed URL.
 * @return array
 */
function ee_combo_fetch_feed( $url ) {
	$blank    = ee_combo_empty_feed();
	$blank['ok'] = false;
	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 5,
			'redirection'         => 3,
			'limit_response_size' => 400000,
			'user-agent'          => 'EnfoldExtras/' . ( defined( 'RLE_VERSION' ) ? RLE_VERSION : '1.2' ) . '; ' . home_url( '/' ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $blank;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 200 || $code >= 300 ) {
		return $blank;
	}

	$body = wp_remote_retrieve_body( $response );
	if ( ! is_string( $body ) || '' === $body ) {
		return $blank;
	}

	$parsed         = ee_combo_parse_feed_string( $body, $url );
	$parsed['ok']   = true;
	return $parsed;
}

/**
 * Published sticky post IDs, in the order WordPress stores them.
 *
 * @return array
 */
function ee_combo_published_sticky_ids() {
	$ids = get_option( 'sticky_posts', array() );
	if ( ! is_array( $ids ) ) {
		return array();
	}
	$ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
	if ( ! $ids ) {
		return array();
	}

	$posts  = ee_combo_posts_by_ids( $ids );
	$by_id  = array();
	$found  = array();
	foreach ( $posts as $post ) {
		$by_id[ (int) $post->ID ] = true;
	}
	foreach ( $ids as $id ) {
		if ( isset( $by_id[ $id ] ) ) {
			$found[] = $id;
		}
	}
	return $found;
}

/**
 * Load published posts by ID, ignoring sticky prepending.
 *
 * @param array $ids Post IDs.
 * @return array
 */
function ee_combo_posts_by_ids( $ids ) {
	return ee_combo_query_posts(
		array(
			'post__in'       => array_map( 'absint', $ids ),
			'posts_per_page' => count( $ids ),
			'orderby'        => 'post__in',
		)
	);
}

/**
 * Query published posts. Sticky posts are never prepended by core.
 *
 * @param array $args Extra WP_Query arguments.
 * @return array
 */
function ee_combo_query_posts( $args ) {
	if ( isset( $args['post__not_in'] ) && empty( $args['post__not_in'] ) ) {
		unset( $args['post__not_in'] );
	}
	$query_args                         = array_merge(
		array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'no_found_rows' => true,
			'perm'          => 'readable',
		),
		$args
	);
	$query_args['post_type']            = 'post';
	$query_args['post_status']          = 'publish';
	$query_args['ignore_sticky_posts']  = true;
	$query_args['no_found_rows']        = true;
	$query                              = new WP_Query( $query_args );
	$posts = is_array( $query->posts ) ? $query->posts : array();
	wp_reset_postdata();
	return $posts;
}

/**
 * Hostname of this site, used when a merged list needs a local label.
 *
 * @return string
 */
function ee_combo_local_source() {
	return ee_combo_host_label( home_url( '/' ) );
}

/**
 * Shape a WP_Post like a feed item.
 *
 * @param WP_Post $post   Post object.
 * @param string  $source Source label, or empty when the list is local only.
 * @return array
 */
function ee_combo_item_from_post( $post, $source ) {
	$id        = (int) $post->ID;
	$timestamp = strtotime( $post->post_date_gmt . ' GMT' );
	if ( ! $timestamp ) {
		$timestamp = strtotime( $post->post_date );
	}
	$image = get_the_post_thumbnail_url( $id, 'thumbnail' );
	$tags  = array();
	$terms = get_the_terms( $id, 'post_tag' );
	if ( is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			$tags[] = $term->name;
		}
	}

	return array(
		'title'         => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
		'url'           => get_permalink( $post ),
		'timestamp'     => $timestamp ? (int) $timestamp : 0,
		'excerpt'       => '',
		'image'         => $image ? $image : '',
		'tags'          => $tags,
		'comment_count' => (int) $post->comment_count,
		'sticky'        => false,
		'source'        => (string) $source,
	);
}

/**
 * Recent list. Stickies are pinned and count toward $count.
 *
 * When feed items are passed, they are merged with local posts by date
 * into the slots that remain after stickies.
 *
 * @param int   $count      Total rows.
 * @param array $feed_items Normalized external items.
 * @param bool  $with_source Whether local rows should carry a source label.
 * @return array
 */
function ee_combo_recent_items( $count, $feed_items, $with_source ) {
	$count      = ee_combo_bounds( $count, 1, 20, 5 );
	$source     = $with_source ? ee_combo_local_source() : '';
	$sticky_ids = ee_combo_published_sticky_ids();
	$stickies   = array();

	if ( $sticky_ids ) {
		$posts = ee_combo_posts_by_ids( $sticky_ids );
		$by_id = array();
		foreach ( $posts as $post ) {
			$by_id[ (int) $post->ID ] = $post;
		}
		foreach ( $sticky_ids as $id ) {
			if ( ! isset( $by_id[ $id ] ) ) {
				continue;
			}
			$item             = ee_combo_item_from_post( $by_id[ $id ], $source );
			$item['sticky']   = true;
			$stickies[]       = $item;
		}
	}

	$regular_posts = ee_combo_query_posts(
		array(
			'posts_per_page' => $count,
			'post__not_in'   => $sticky_ids,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	$regulars = array();
	foreach ( $regular_posts as $post ) {
		$regulars[] = ee_combo_item_from_post( $post, $source );
	}

	if ( is_array( $feed_items ) && $feed_items ) {
		foreach ( $feed_items as $item ) {
			if ( ! is_array( $item ) || empty( $item['url'] ) || empty( $item['title'] ) ) {
				continue;
			}
			if ( ! empty( $item['sticky'] ) ) {
				$item['sticky'] = true;
				$stickies[]     = $item;
			} else {
				$regulars[] = $item;
			}
		}
		usort( $stickies, 'ee_combo_sort_by_date_desc' );
		usort( $regulars, 'ee_combo_sort_by_date_desc' );
	}

	return ee_combo_limit_with_stickies( $stickies, $regulars, $count );
}

/**
 * Popular posts. The count is a hard cap. Stickies are not added on top.
 *
 * @param int $count Total rows.
 * @return array
 */
function ee_combo_popular_items( $count ) {
	$count = ee_combo_bounds( $count, 1, 20, 5 );
	$posts = ee_combo_query_posts(
		array(
			'posts_per_page' => $count,
			'orderby'        => 'comment_count',
			'order'          => 'DESC',
		)
	);
	$items = array();
	foreach ( $posts as $post ) {
		$items[] = ee_combo_item_from_post( $post, '' );
	}
	return $items;
}

/**
 * Approved comments, optionally interleaved with feed comments by date.
 *
 * @param int   $count          Total rows.
 * @param array $feed_comments  Normalized external comments.
 * @param bool  $with_source    Whether local rows should carry a source label.
 * @return array
 */
function ee_combo_comment_items( $count, $feed_comments, $with_source ) {
	$count    = ee_combo_bounds( $count, 1, 20, 5 );
	$comments = get_comments(
		array(
			'number'      => $with_source ? 20 : $count,
			'status'      => 'approve',
			'post_status' => 'publish',
			'post_type'   => 'post',
			'type'        => 'comment',
			'orderby'     => 'comment_date_gmt',
			'order'       => 'DESC',
		)
	);

	$items  = array();
	$source = $with_source ? ee_combo_local_source() : '';
	if ( is_array( $comments ) ) {
		foreach ( $comments as $comment ) {
			$timestamp = strtotime( $comment->comment_date_gmt . ' GMT' );
			$author    = ( '' !== $comment->comment_author ) ? $comment->comment_author : __( 'Someone', 'enfold-rotating-header-logo' );
			$items[]   = array(
				'author'     => $author,
				'text'       => wp_trim_words( wp_strip_all_tags( $comment->comment_content ), 22, '…' ),
				'post_title' => html_entity_decode( wp_strip_all_tags( get_the_title( $comment->comment_post_ID ) ), ENT_QUOTES, 'UTF-8' ),
				'url'        => get_comment_link( $comment ),
				'timestamp'  => $timestamp ? (int) $timestamp : 0,
				'source'     => $source,
			);
		}
	}

	if ( $with_source && is_array( $feed_comments ) ) {
		foreach ( $feed_comments as $comment ) {
			if ( is_array( $comment ) ) {
				$items[] = $comment;
			}
		}
		usort( $items, 'ee_combo_sort_by_date_desc' );
	}

	return array_slice( $items, 0, $count );
}

/**
 * Tag cloud rows, optionally merged with feed tags.
 *
 * @param array $settings   Sanitized settings.
 * @param array $feed_tags  Explicit feed tags.
 * @param array $feed_items Feed items, used when a feed has no tag list.
 * @return array
 */
function ee_combo_tag_items( $settings, $feed_tags, $feed_items ) {
	$max   = ee_combo_bounds( isset( $settings['tag_count'] ) ? $settings['tag_count'] : 24, 1, 80, 24 );
	$sort  = ( isset( $settings['tag_sort'] ) && 'name' === $settings['tag_sort'] ) ? 'name' : 'count';
	$extra = is_array( $feed_tags ) ? $feed_tags : array();
	if ( ! $extra && is_array( $feed_items ) ) {
		$extra = ee_combo_tags_from_items( $feed_items );
	}
	return ee_combo_merge_tags( array( ee_combo_wp_tags( 100 ), $extra ), $max, $sort );
}

/**
 * Local tags for the cloud.
 *
 * @param int $number Maximum terms to read before the later cap.
 * @return array
 */
function ee_combo_wp_tags( $number ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'post_tag',
			'number'     => (int) $number,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return array();
	}
	$tags = array();
	foreach ( $terms as $term ) {
		$link   = get_term_link( $term );
		$tags[] = array(
			'name'  => $term->name,
			'url'   => is_wp_error( $link ) ? '' : $link,
			'count' => (int) $term->count,
		);
	}
	return $tags;
}

/**
 * Show a source chip only when the list actually mixes sources.
 *
 * @param array $items Items.
 * @return array
 */
function ee_combo_apply_source_visibility( $items ) {
	$sources = array();
	foreach ( $items as $item ) {
		if ( ! empty( $item['source'] ) ) {
			$sources[ $item['source'] ] = true;
		}
	}
	$show = count( $sources ) > 1;
	foreach ( $items as $index => $item ) {
		$items[ $index ]['show_source'] = $show && ! empty( $item['source'] );
	}
	return $items;
}

/**
 * Collect every tab for a widget instance.
 *
 * @param array $settings Sanitized settings.
 * @return array
 */
function ee_combo_collect( $settings ) {
	$merge = ! empty( $settings['merge_feeds'] );
	$feeds = array(
		'items'    => array(),
		'comments' => array(),
		'tags'     => array(),
	);
	if ( $merge && '' !== $settings['feeds'] ) {
		$feeds = ee_combo_load_feeds( $settings['feeds'], $settings['cache_minutes'] );
	}

	$tabs = array();
	if ( ! empty( $settings['show_popular'] ) ) {
		$tabs['popular'] = array(
			'label' => __( 'Popular', 'enfold-rotating-header-logo' ),
			'type'  => 'posts',
			'items' => ee_combo_popular_items( $settings['count'] ),
		);
	}
	if ( ! empty( $settings['show_recent'] ) ) {
		$tabs['recent'] = array(
			'label' => __( 'Recent', 'enfold-rotating-header-logo' ),
			'type'  => 'posts',
			'items' => ee_combo_recent_items( $settings['count'], $merge ? $feeds['items'] : array(), $merge ),
		);
	}
	if ( ! empty( $settings['show_comments'] ) ) {
		$tabs['comments'] = array(
			'label' => __( 'Comments', 'enfold-rotating-header-logo' ),
			'type'  => 'comments',
			'items' => ee_combo_comment_items( $settings['count'], $merge ? $feeds['comments'] : array(), $merge ),
		);
	}
	if ( ! empty( $settings['show_tags'] ) ) {
		$tabs['tags'] = array(
			'label' => __( 'Tags', 'enfold-rotating-header-logo' ),
			'type'  => 'tags',
			'items' => ee_combo_tag_items( $settings, $merge ? $feeds['tags'] : array(), $merge ? $feeds['items'] : array() ),
		);
	}
	return $tabs;
}
