<?php
/**
 * Pure list helpers for Combo Posts.
 *
 * Sticky posts are pinned first and consume slots in the requested total.
 * They are not added on top of that total. No WordPress functions are used
 * here so the count rule can be tested on its own.
 *
 * @package Enfold_Extras
 */

if ( ! function_exists( 'ee_combo_limit_with_stickies' ) ) {
	/**
	 * Pin stickies, then fill the remaining slots from the regular list.
	 *
	 * Example: limit 5, two stickies, and a longer regular list returns
	 * those two stickies plus the first three regular entries.
	 *
	 * @param array         $stickies  Items to pin, in the order to show them.
	 * @param array         $regulars  Fallback items, already sorted.
	 * @param int           $limit     Total number of items to return.
	 * @param callable|null $key       Identity used to skip duplicates.
	 * @return array
	 */
	function ee_combo_limit_with_stickies( array $stickies, array $regulars, $limit, $key = null ) {
		$limit = (int) $limit;
		if ( $limit < 1 ) {
			return array();
		}

		if ( ! is_callable( $key ) ) {
			$key = 'ee_combo_default_item_key';
		}

		$chosen = array();
		$seen   = array();

		foreach ( array( $stickies, $regulars ) as $bucket ) {
			foreach ( $bucket as $item ) {
				if ( count( $chosen ) >= $limit ) {
					break 2;
				}
				$id = (string) call_user_func( $key, $item );
				if ( '' !== $id && isset( $seen[ $id ] ) ) {
					continue;
				}
				if ( '' !== $id ) {
					$seen[ $id ] = true;
				}
				$chosen[] = $item;
			}
		}

		return $chosen;
	}
}

if ( ! function_exists( 'ee_combo_default_item_key' ) ) {
	/**
	 * Identity for a post-like item.
	 *
	 * @param mixed $item Item or scalar id.
	 * @return string
	 */
	function ee_combo_default_item_key( $item ) {
		if ( is_array( $item ) ) {
			if ( isset( $item['url'] ) && '' !== $item['url'] ) {
				return (string) $item['url'];
			}
			if ( isset( $item['id'] ) ) {
				return (string) $item['id'];
			}
		}
		return (string) $item;
	}
}

if ( ! function_exists( 'ee_combo_sort_by_date_desc' ) ) {
	/**
	 * Newest first. Equal dates fall back to title so the order is stable on PHP 7.4.
	 *
	 * @param array $a Item.
	 * @param array $b Item.
	 * @return int
	 */
	function ee_combo_sort_by_date_desc( $a, $b ) {
		$at = ( isset( $a['timestamp'] ) ) ? (int) $a['timestamp'] : 0;
		$bt = ( isset( $b['timestamp'] ) ) ? (int) $b['timestamp'] : 0;
		if ( $at === $bt ) {
			$an = isset( $a['title'] ) ? (string) $a['title'] : '';
			$bn = isset( $b['title'] ) ? (string) $b['title'] : '';
			return strcasecmp( $an, $bn );
		}
		return ( $at < $bt ) ? 1 : -1;
	}
}

if ( ! function_exists( 'ee_combo_tag_step' ) ) {
	/**
	 * Map a tag count onto a gentle 1–3 weight step. Never a huge or tiny font.
	 *
	 * @param int $count Tag count.
	 * @param int $min   Smallest count in the visible set.
	 * @param int $max   Largest count in the visible set.
	 * @return int
	 */
	function ee_combo_tag_step( $count, $min, $max ) {
		$count = (int) $count;
		$min   = (int) $min;
		$max   = (int) $max;
		if ( $max <= $min ) {
			return 2;
		}
		$ratio = ( $count - $min ) / ( $max - $min );
		if ( $ratio >= 0.75 ) {
			return 3;
		}
		if ( $ratio >= 0.4 ) {
			return 2;
		}
		return 1;
	}
}

if ( ! function_exists( 'ee_combo_assign_tag_steps' ) ) {
	/**
	 * Add a step key to each tag.
	 *
	 * @param array $tags Tag rows with a count.
	 * @return array
	 */
	function ee_combo_assign_tag_steps( array $tags ) {
		if ( ! $tags ) {
			return array();
		}
		$counts = array();
		foreach ( $tags as $tag ) {
			$counts[] = isset( $tag['count'] ) ? (int) $tag['count'] : 0;
		}
		$min = min( $counts );
		$max = max( $counts );
		foreach ( $tags as $index => $tag ) {
			$count                 = isset( $tag['count'] ) ? (int) $tag['count'] : 0;
			$tags[ $index ]['step'] = ee_combo_tag_step( $count, $min, $max );
		}
		return $tags;
	}
}
