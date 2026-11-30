<?php
/**
 * Pure tag-cloud helpers for Combo Posts.
 *
 * @package Enfold_Extras
 */

require_once __DIR__ . '/select-posts.php';

if ( ! function_exists( 'ee_combo_merge_tags' ) ) {
	/**
	 * Combine tag lists, cap the total, and sort by popularity or name.
	 *
	 * @param array  $groups Arrays of tag rows: name, url, count.
	 * @param int    $max    Maximum tags to keep.
	 * @param string $sort   "count" or "name".
	 * @return array
	 */
	function ee_combo_merge_tags( $groups, $max, $sort ) {
		$map = array();
		if ( ! is_array( $groups ) ) {
			$groups = array();
		}

		foreach ( $groups as $tags ) {
			if ( ! is_array( $tags ) ) {
				continue;
			}
			foreach ( $tags as $tag ) {
				if ( ! is_array( $tag ) || empty( $tag['name'] ) ) {
					continue;
				}
				$name = (string) $tag['name'];
				$key  = strtolower( $name );
				if ( ! isset( $map[ $key ] ) ) {
					$map[ $key ] = array(
						'name'  => $name,
						'url'   => isset( $tag['url'] ) ? (string) $tag['url'] : '',
						'count' => 0,
					);
				}
				$map[ $key ]['count'] += isset( $tag['count'] ) ? (int) $tag['count'] : 0;
				if ( '' === $map[ $key ]['url'] && ! empty( $tag['url'] ) ) {
					$map[ $key ]['url'] = (string) $tag['url'];
				}
			}
		}

		$tags = array_values( $map );
		if ( 'name' === $sort ) {
			usort(
				$tags,
				function ( $a, $b ) {
					return strcasecmp( $a['name'], $b['name'] );
				}
			);
		} else {
			usort(
				$tags,
				function ( $a, $b ) {
					if ( $a['count'] === $b['count'] ) {
						return strcasecmp( $a['name'], $b['name'] );
					}
					return ( $a['count'] < $b['count'] ) ? 1 : -1;
				}
			);
		}

		$max = (int) $max;
		if ( $max < 1 ) {
			$max = 1;
		}
		if ( $max > 80 ) {
			$max = 80;
		}

		return ee_combo_assign_tag_steps( array_slice( $tags, 0, $max ) );
	}
}
