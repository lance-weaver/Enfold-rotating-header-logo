<?php
/**
 * Parse Combo Posts JSON, RSS, and Atom feeds.
 *
 * The result is plain data. Callers cache it and escape it on output.
 * No WordPress functions and no network calls live in this file.
 *
 * JSON feed (object or a bare array of items):
 *
 * {
 *   "title": "Gathered In",
 *   "home": "https://pages.gatheredin.one",
 *   "items": [
 *     {
 *       "title": "Post title",
 *       "url": "https://pages.gatheredin.one/post/",
 *       "date": "2026-11-20T15:00:00Z",
 *       "excerpt": "Plain text.",
 *       "image": "https://pages.gatheredin.one/image.jpg",
 *       "tags": ["geology"],
 *       "comment_count": 2,
 *       "sticky": false,
 *       "source": "Gathered In"
 *     }
 *   ],
 *   "comments": [
 *     {
 *       "author": "Alex",
 *       "text": "Loved this.",
 *       "post_title": "Post title",
 *       "post_url": "https://pages.gatheredin.one/post/",
 *       "date": "2026-11-21T12:00:00Z"
 *     }
 *   ],
 *   "tags": [
 *     { "name": "geology", "url": "https://pages.gatheredin.one/tags/geology/", "count": 4 }
 *   ]
 * }
 *
 * `date` may be ISO-8601 or a Unix timestamp. `sticky: true` pins the item
 * inside the recent list, and it still counts toward the total.
 *
 * @package Enfold_Extras
 */

if ( ! function_exists( 'ee_combo_empty_feed' ) ) {
	/**
	 * Empty feed payload.
	 *
	 * @return array
	 */
	function ee_combo_empty_feed() {
		return array(
			'items'    => array(),
			'comments' => array(),
			'tags'     => array(),
			'title'    => '',
			'home'     => '',
		);
	}
}

if ( ! function_exists( 'ee_combo_bounds' ) ) {
	/**
	 * Clamp an integer setting.
	 *
	 * @param mixed $value   Raw value.
	 * @param int   $min     Minimum.
	 * @param int   $max     Maximum.
	 * @param int   $default Value used when the input is empty.
	 * @return int
	 */
	function ee_combo_bounds( $value, $min, $max, $default ) {
		if ( null === $value || '' === $value || false === $value ) {
			return (int) $default;
		}
		$number = (int) $value;
		if ( $number < (int) $min ) {
			return (int) $min;
		}
		if ( $number > (int) $max ) {
			return (int) $max;
		}
		return $number;
	}
}

if ( ! function_exists( 'ee_combo_parse_feed_string' ) ) {
	/**
	 * Parse a JSON, RSS, or Atom document.
	 *
	 * @param string $body       Response body.
	 * @param string $source_url Feed URL, used only as a label fallback.
	 * @return array
	 */
	function ee_combo_parse_feed_string( $body, $source_url ) {
		$body = is_string( $body ) ? $body : '';
		$body = preg_replace( '/^\xEF\xBB\xBF/', '', $body );
		if ( ! is_string( $body ) ) {
			return ee_combo_empty_feed();
		}
		$body = ltrim( $body );
		if ( '' === $body ) {
			return ee_combo_empty_feed();
		}

		$first = $body[0];
		if ( '{' === $first || '[' === $first ) {
			$data = json_decode( $body, true );
			if ( ! is_array( $data ) ) {
				return ee_combo_empty_feed();
			}
			return ee_combo_items_from_json( $data, $source_url );
		}

		if ( '<' === $first ) {
			return ee_combo_items_from_xml( $body, $source_url );
		}

		return ee_combo_empty_feed();
	}
}

if ( ! function_exists( 'ee_combo_items_from_json' ) ) {
	/**
	 * Normalize a decoded JSON feed.
	 *
	 * @param array  $data       Decoded JSON.
	 * @param string $source_url Feed URL.
	 * @return array
	 */
	function ee_combo_items_from_json( $data, $source_url ) {
		$feed       = ee_combo_empty_feed();
		$feed_title = '';
		$home       = '';
		$raw_items  = array();

		if ( ee_combo_is_list( $data ) ) {
			$raw_items = $data;
		} else {
			$feed_title    = isset( $data['title'] ) ? ee_combo_plain( $data['title'], 80, false ) : '';
			$feed['title'] = $feed_title;
			if ( isset( $data['home'] ) ) {
				$home = ee_combo_clean_url( $data['home'] );
			} elseif ( isset( $data['site_url'] ) ) {
				$home = ee_combo_clean_url( $data['site_url'] );
			}
			$feed['home'] = $home;

			if ( isset( $data['items'] ) && is_array( $data['items'] ) ) {
				$raw_items = $data['items'];
			}

			if ( isset( $data['comments'] ) && is_array( $data['comments'] ) ) {
				foreach ( $data['comments'] as $comment ) {
					if ( ! is_array( $comment ) ) {
						continue;
					}
					$norm = ee_combo_normalize_comment( $comment, $feed_title, $source_url );
					if ( $norm ) {
						$feed['comments'][] = $norm;
					}
					if ( count( $feed['comments'] ) >= 30 ) {
						break;
					}
				}
			}

			if ( isset( $data['tags'] ) && is_array( $data['tags'] ) ) {
				foreach ( $data['tags'] as $tag ) {
					$norm = ee_combo_normalize_tag( $tag );
					if ( $norm ) {
						$feed['tags'][] = $norm;
					}
					if ( count( $feed['tags'] ) >= 60 ) {
						break;
					}
				}
			}
		}

		foreach ( $raw_items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$norm = ee_combo_normalize_item( $item, $feed_title, $home, $source_url );
			if ( $norm ) {
				$feed['items'][] = $norm;
			}
			if ( count( $feed['items'] ) >= 30 ) {
				break;
			}
		}

		if ( ! $feed['tags'] ) {
			$feed['tags'] = ee_combo_tags_from_items( $feed['items'] );
		}

		return $feed;
	}
}

if ( ! function_exists( 'ee_combo_items_from_xml' ) ) {
	/**
	 * Normalize an RSS 2.0 or Atom document.
	 *
	 * @param string $xml_string Raw XML.
	 * @param string $source_url Feed URL.
	 * @return array
	 */
	function ee_combo_items_from_xml( $xml_string, $source_url ) {
		$feed = ee_combo_empty_feed();
		if ( ! function_exists( 'simplexml_load_string' ) ) {
			return $feed;
		}

		$previous = libxml_use_internal_errors( true );
		$xml      = simplexml_load_string( $xml_string, 'SimpleXMLElement', LIBXML_NOCDATA );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( ! $xml ) {
			return $feed;
		}

		$channel = ee_combo_xml_first( $xml, 'channel' );
		$entries = ee_combo_xml_children( $xml, 'entry' );
		if ( $channel ) {
			$feed_title    = ee_combo_plain( ee_combo_xml_text( $channel, 'title' ), 80, false );
			$home          = ee_combo_clean_url( ee_combo_xml_text( $channel, 'link' ) );
			$feed['title'] = $feed_title;
			$feed['home']  = $home;
			foreach ( ee_combo_xml_children( $channel, 'item' ) as $node ) {
				$norm = ee_combo_item_from_rss( $node, $feed_title, $home, $source_url );
				if ( $norm ) {
					$feed['items'][] = $norm;
				}
				if ( count( $feed['items'] ) >= 30 ) {
					break;
				}
			}
		} elseif ( $entries ) {
			$feed_title    = ee_combo_plain( ee_combo_xml_text( $xml, 'title' ), 80, false );
			$home          = ee_combo_atom_link( $xml );
			$feed['title'] = $feed_title;
			$feed['home']  = $home;
			foreach ( $entries as $node ) {
				$norm = ee_combo_item_from_atom( $node, $feed_title, $home, $source_url );
				if ( $norm ) {
					$feed['items'][] = $norm;
				}
				if ( count( $feed['items'] ) >= 30 ) {
					break;
				}
			}
		}

		$feed['tags'] = ee_combo_tags_from_items( $feed['items'] );
		return $feed;
	}
}

if ( ! function_exists( 'ee_combo_xml_children' ) ) {
	/**
	 * Child elements, including a default Atom namespace.
	 *
	 * @param SimpleXMLElement $xml  Parent.
	 * @param string           $name Element name.
	 * @return array
	 */
	function ee_combo_xml_children( $xml, $name ) {
		$nodes = array();
		if ( isset( $xml->{$name} ) ) {
			foreach ( $xml->{$name} as $node ) {
				$nodes[] = $node;
			}
		}
		if ( $nodes ) {
			return $nodes;
		}
		$namespaces = array(
			'http://www.w3.org/2005/Atom',
			'http://purl.org/rss/1.0/',
		);
		foreach ( $namespaces as $namespace ) {
			$children = $xml->children( $namespace );
			if ( ! isset( $children->{$name} ) ) {
				continue;
			}
			foreach ( $children->{$name} as $node ) {
				$nodes[] = $node;
			}
			if ( $nodes ) {
				return $nodes;
			}
		}
		return $nodes;
	}
}

if ( ! function_exists( 'ee_combo_xml_first' ) ) {
	/**
	 * First matching child, or null.
	 *
	 * @param SimpleXMLElement $xml  Parent.
	 * @param string           $name Element name.
	 * @return SimpleXMLElement|null
	 */
	function ee_combo_xml_first( $xml, $name ) {
		$nodes = ee_combo_xml_children( $xml, $name );
		return $nodes ? $nodes[0] : null;
	}
}

if ( ! function_exists( 'ee_combo_xml_text' ) ) {
	/**
	 * Text of the first matching child.
	 *
	 * @param SimpleXMLElement $xml  Parent.
	 * @param string           $name Element name.
	 * @return string
	 */
	function ee_combo_xml_text( $xml, $name ) {
		$node = ee_combo_xml_first( $xml, $name );
		return $node ? (string) $node : '';
	}
}

if ( ! function_exists( 'ee_combo_item_from_rss' ) ) {
	/**
	 * Map one RSS item.
	 *
	 * @param SimpleXMLElement $node        Item node.
	 * @param string           $feed_title  Feed title.
	 * @param string           $home        Feed home URL.
	 * @param string           $source_url  Feed URL.
	 * @return array|null
	 */
	function ee_combo_item_from_rss( $node, $feed_title, $home, $source_url ) {
		$excerpt = '';
		if ( isset( $node->description ) ) {
			$excerpt = (string) $node->description;
		}
		$content = $node->children( 'http://purl.org/rss/1.0/modules/content/' );
		if ( '' === trim( strip_tags( $excerpt ) ) && $content && isset( $content->encoded ) ) {
			$excerpt = (string) $content->encoded;
		}

		$tags = array();
		if ( isset( $node->category ) ) {
			foreach ( $node->category as $category ) {
				$tags[] = (string) $category;
			}
		}

		return ee_combo_normalize_item(
			array(
				'title'   => isset( $node->title ) ? (string) $node->title : '',
				'url'     => isset( $node->link ) ? (string) $node->link : '',
				'date'    => isset( $node->pubDate ) ? (string) $node->pubDate : '',
				'excerpt' => $excerpt,
				'image'   => ee_combo_xml_image( $node ),
				'tags'    => $tags,
			),
			$feed_title,
			$home,
			$source_url
		);
	}
}

if ( ! function_exists( 'ee_combo_item_from_atom' ) ) {
	/**
	 * Map one Atom entry.
	 *
	 * @param SimpleXMLElement $node        Entry node.
	 * @param string           $feed_title  Feed title.
	 * @param string           $home        Feed home URL.
	 * @param string           $source_url  Feed URL.
	 * @return array|null
	 */
	function ee_combo_item_from_atom( $node, $feed_title, $home, $source_url ) {
		$excerpt = '';
		if ( isset( $node->summary ) ) {
			$excerpt = (string) $node->summary;
		} elseif ( isset( $node->content ) ) {
			$excerpt = (string) $node->content;
		}
		$date = '';
		if ( isset( $node->published ) ) {
			$date = (string) $node->published;
		} elseif ( isset( $node->updated ) ) {
			$date = (string) $node->updated;
		}
		$tags = array();
		if ( isset( $node->category ) ) {
			foreach ( $node->category as $category ) {
				$attrs = $category->attributes();
				if ( isset( $attrs['term'] ) ) {
					$tags[] = (string) $attrs['term'];
				}
			}
		}

		return ee_combo_normalize_item(
			array(
				'title'   => isset( $node->title ) ? (string) $node->title : '',
				'url'     => ee_combo_atom_link( $node ),
				'date'    => $date,
				'excerpt' => $excerpt,
				'image'   => ee_combo_xml_image( $node ),
				'tags'    => $tags,
			),
			$feed_title,
			$home,
			$source_url
		);
	}
}

if ( ! function_exists( 'ee_combo_atom_link' ) ) {
	/**
	 * Prefer the alternate link on an Atom node.
	 *
	 * @param SimpleXMLElement $node Node that may contain link elements.
	 * @return string
	 */
	function ee_combo_atom_link( $node ) {
		if ( ! isset( $node->link ) ) {
			return '';
		}
		$fallback = '';
		foreach ( $node->link as $link ) {
			$attrs = $link->attributes();
			if ( ! isset( $attrs['href'] ) ) {
				continue;
			}
			$href = (string) $attrs['href'];
			$rel  = isset( $attrs['rel'] ) ? (string) $attrs['rel'] : 'alternate';
			if ( 'alternate' === $rel || '' === $rel ) {
				return $href;
			}
			if ( '' === $fallback ) {
				$fallback = $href;
			}
		}
		return $fallback;
	}
}

if ( ! function_exists( 'ee_combo_xml_image' ) ) {
	/**
	 * Image URL from an RSS/Atom enclosure or Media RSS node.
	 *
	 * @param SimpleXMLElement $node Item or entry.
	 * @return string
	 */
	function ee_combo_xml_image( $node ) {
		if ( isset( $node->enclosure ) ) {
			$attrs = $node->enclosure->attributes();
			if ( isset( $attrs['url'] ) ) {
				$url = ee_combo_clean_url( (string) $attrs['url'] );
				if ( '' !== $url ) {
					return $url;
				}
			}
		}
		$media = $node->children( 'http://search.yahoo.com/mrss/' );
		if ( $media ) {
			if ( isset( $media->thumbnail ) ) {
				$attrs = $media->thumbnail->attributes();
				if ( isset( $attrs['url'] ) ) {
					$url = ee_combo_clean_url( (string) $attrs['url'] );
					if ( '' !== $url ) {
						return $url;
					}
				}
			}
			if ( isset( $media->content ) ) {
				$attrs = $media->content->attributes();
				if ( isset( $attrs['url'] ) ) {
					$url = ee_combo_clean_url( (string) $attrs['url'] );
					if ( '' !== $url ) {
						return $url;
					}
				}
			}
		}
		return '';
	}
}

if ( ! function_exists( 'ee_combo_normalize_item' ) ) {
	/**
	 * Clean one post-like record.
	 *
	 * @param array  $item       Raw item.
	 * @param string $feed_title Feed title.
	 * @param string $home       Feed home URL.
	 * @param string $source_url Feed URL.
	 * @return array|null
	 */
	function ee_combo_normalize_item( $item, $feed_title, $home, $source_url ) {
		$title = isset( $item['title'] ) ? ee_combo_plain( $item['title'], 300, false ) : '';
		$url   = '';
		if ( isset( $item['url'] ) ) {
			$url = ee_combo_clean_url( $item['url'] );
		}
		if ( '' === $url && isset( $item['link'] ) ) {
			$url = ee_combo_clean_url( $item['link'] );
		}
		if ( '' === $title || '' === $url ) {
			return null;
		}

		$date = '';
		if ( isset( $item['date'] ) ) {
			$date = $item['date'];
		} elseif ( isset( $item['published'] ) ) {
			$date = $item['published'];
		}

		$excerpt = '';
		if ( isset( $item['excerpt'] ) ) {
			$excerpt = ee_combo_plain( $item['excerpt'], 400, true );
		} elseif ( isset( $item['summary'] ) ) {
			$excerpt = ee_combo_plain( $item['summary'], 400, true );
		}

		$image = isset( $item['image'] ) ? ee_combo_clean_url( $item['image'] ) : '';
		$tags  = array();
		if ( isset( $item['tags'] ) && is_array( $item['tags'] ) ) {
			foreach ( $item['tags'] as $tag ) {
				if ( is_array( $tag ) && isset( $tag['name'] ) ) {
					$name = ee_combo_plain( $tag['name'], 40, false );
				} else {
					$name = ee_combo_plain( $tag, 40, false );
				}
				if ( '' !== $name ) {
					$tags[] = $name;
				}
				if ( count( $tags ) >= 20 ) {
					break;
				}
			}
		}

		$comments = 0;
		if ( isset( $item['comment_count'] ) ) {
			$comments = (int) $item['comment_count'];
		} elseif ( isset( $item['comments'] ) && ! is_array( $item['comments'] ) ) {
			$comments = (int) $item['comments'];
		}
		if ( $comments < 0 ) {
			$comments = 0;
		}

		$label_from = $home ? $home : $source_url;

		return array(
			'title'         => $title,
			'url'           => $url,
			'timestamp'     => ee_combo_timestamp( $date ),
			'excerpt'       => $excerpt,
			'image'         => $image,
			'tags'          => $tags,
			'comment_count' => $comments,
			'sticky'        => ! empty( $item['sticky'] ),
			'source'        => ee_combo_source_label(
				isset( $item['source'] ) ? $item['source'] : '',
				$feed_title,
				$url,
				$label_from
			),
		);
	}
}

if ( ! function_exists( 'ee_combo_normalize_comment' ) ) {
	/**
	 * Clean one comment record.
	 *
	 * @param array  $comment    Raw comment.
	 * @param string $feed_title Feed title.
	 * @param string $source_url Feed URL.
	 * @return array|null
	 */
	function ee_combo_normalize_comment( $comment, $feed_title, $source_url ) {
		$text = '';
		if ( isset( $comment['text'] ) ) {
			$text = ee_combo_plain( $comment['text'], 400, true );
		} elseif ( isset( $comment['excerpt'] ) ) {
			$text = ee_combo_plain( $comment['excerpt'], 400, true );
		}
		$author = isset( $comment['author'] ) ? ee_combo_plain( $comment['author'], 80, false ) : '';
		if ( '' === $text && '' === $author ) {
			return null;
		}
		$url = '';
		if ( isset( $comment['url'] ) ) {
			$url = ee_combo_clean_url( $comment['url'] );
		} elseif ( isset( $comment['post_url'] ) ) {
			$url = ee_combo_clean_url( $comment['post_url'] );
		}
		return array(
			'author'     => $author,
			'text'       => $text,
			'post_title' => isset( $comment['post_title'] ) ? ee_combo_plain( $comment['post_title'], 200, false ) : '',
			'url'        => $url,
			'timestamp'  => ee_combo_timestamp( isset( $comment['date'] ) ? $comment['date'] : '' ),
			'source'     => ee_combo_source_label(
				isset( $comment['source'] ) ? $comment['source'] : '',
				$feed_title,
				$url,
				$source_url
			),
		);
	}
}

if ( ! function_exists( 'ee_combo_normalize_tag' ) ) {
	/**
	 * Clean one tag record.
	 *
	 * @param mixed $tag Raw tag.
	 * @return array|null
	 */
	function ee_combo_normalize_tag( $tag ) {
		if ( is_string( $tag ) ) {
			$name = ee_combo_plain( $tag, 40, false );
			if ( '' === $name ) {
				return null;
			}
			return array(
				'name'  => $name,
				'url'   => '',
				'count' => 1,
			);
		}
		if ( ! is_array( $tag ) ) {
			return null;
		}
		$name = isset( $tag['name'] ) ? ee_combo_plain( $tag['name'], 40, false ) : '';
		if ( '' === $name ) {
			return null;
		}
		$count = isset( $tag['count'] ) ? (int) $tag['count'] : 1;
		if ( $count < 0 ) {
			$count = 0;
		}
		return array(
			'name'  => $name,
			'url'   => isset( $tag['url'] ) ? ee_combo_clean_url( $tag['url'] ) : '',
			'count' => $count,
		);
	}
}

if ( ! function_exists( 'ee_combo_tags_from_items' ) ) {
	/**
	 * Count tag names attached to items.
	 *
	 * @param array $items Normalized items.
	 * @return array
	 */
	function ee_combo_tags_from_items( $items ) {
		$map = array();
		foreach ( $items as $item ) {
			if ( empty( $item['tags'] ) || ! is_array( $item['tags'] ) ) {
				continue;
			}
			foreach ( $item['tags'] as $name ) {
				$key = strtolower( (string) $name );
				if ( '' === $key ) {
					continue;
				}
				if ( ! isset( $map[ $key ] ) ) {
					$map[ $key ] = array(
						'name'  => (string) $name,
						'url'   => '',
						'count' => 0,
					);
				}
				$map[ $key ]['count']++;
			}
		}
		return array_values( $map );
	}
}

if ( ! function_exists( 'ee_combo_source_label' ) ) {
	/**
	 * Short label for where an item came from.
	 *
	 * @param string $explicit   Item-level source.
	 * @param string $feed_title Feed title.
	 * @param string $item_url   Item URL.
	 * @param string $feed_url   Feed or home URL.
	 * @return string
	 */
	function ee_combo_source_label( $explicit, $feed_title, $item_url, $feed_url ) {
		$explicit = ee_combo_plain( $explicit, 32, false );
		if ( '' !== $explicit ) {
			return $explicit;
		}
		$feed_title = ee_combo_plain( $feed_title, 32, false );
		if ( '' !== $feed_title ) {
			return $feed_title;
		}
		$host = ee_combo_host_label( $item_url );
		if ( '' === $host ) {
			$host = ee_combo_host_label( $feed_url );
		}
		return $host;
	}
}

if ( ! function_exists( 'ee_combo_host_label' ) ) {
	/**
	 * Hostname without a leading www.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	function ee_combo_host_label( $url ) {
		$host = parse_url( (string) $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return '';
		}
		$host = strtolower( $host );
		if ( 0 === strpos( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		return $host;
	}
}

if ( ! function_exists( 'ee_combo_clean_url' ) ) {
	/**
	 * Allow only http and https URLs.
	 *
	 * @param mixed $url Raw URL.
	 * @return string
	 */
	function ee_combo_clean_url( $url ) {
		if ( ! is_string( $url ) && ! is_numeric( $url ) ) {
			return '';
		}
		$url = trim( (string) $url );
		if ( '' === $url || strlen( $url ) > 2048 ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		if ( preg_match( '/[\x00-\x20\x7F<>"\'\\\\]/', $url ) ) {
			return '';
		}
		return $url;
	}
}

if ( ! function_exists( 'ee_combo_plain' ) ) {
	/**
	 * Strip tags and collapse whitespace.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $limit    Maximum characters.
	 * @param bool  $ellipsis Append an ellipsis when truncated.
	 * @return string
	 */
	function ee_combo_plain( $value, $limit, $ellipsis ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return '';
		}
		$text  = preg_replace( '/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', (string) $value );
		$text  = is_string( $text ) ? $text : (string) $value;
		$text  = html_entity_decode( strip_tags( $text ), ENT_QUOTES, 'UTF-8' );
		$clean = preg_replace( '/\s+/u', ' ', $text );
		if ( ! is_string( $clean ) ) {
			$clean = preg_replace( '/\s+/', ' ', $text );
		}
		if ( ! is_string( $clean ) ) {
			return '';
		}
		return ee_combo_truncate( trim( $clean ), (int) $limit, $ellipsis );
	}
}

if ( ! function_exists( 'ee_combo_truncate' ) ) {
	/**
	 * Cut a string without requiring the mbstring extension.
	 *
	 * @param string $text     Text.
	 * @param int    $limit    Maximum characters.
	 * @param bool   $ellipsis Append an ellipsis when truncated.
	 * @return string
	 */
	function ee_combo_truncate( $text, $limit, $ellipsis ) {
		$text  = (string) $text;
		$limit = (int) $limit;
		if ( $limit < 1 || '' === $text ) {
			return '';
		}
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
		if ( $length <= $limit ) {
			return $text;
		}
		$cut = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $limit, 'UTF-8' ) : substr( $text, 0, $limit );
		$cut = rtrim( $cut );
		if ( $ellipsis ) {
			$cut .= '…';
		}
		return $cut;
	}
}

if ( ! function_exists( 'ee_combo_timestamp' ) ) {
	/**
	 * Parse an ISO-8601 date or Unix timestamp.
	 *
	 * @param mixed $value Raw date.
	 * @return int
	 */
	function ee_combo_timestamp( $value ) {
		if ( is_int( $value ) || ( is_string( $value ) && preg_match( '/^\d+$/', $value ) ) ) {
			$num = (int) $value;
			if ( $num > 1000000000000 ) {
				$num = (int) round( $num / 1000 );
			}
			return $num > 0 ? $num : 0;
		}
		$raw = trim( (string) $value );
		if ( '' === $raw ) {
			return 0;
		}
		$timestamp = strtotime( $raw );
		if ( false === $timestamp ) {
			return 0;
		}
		return (int) $timestamp;
	}
}

if ( ! function_exists( 'ee_combo_is_list' ) ) {
	/**
	 * True when the array is a 0-indexed list.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	function ee_combo_is_list( $value ) {
		if ( ! is_array( $value ) ) {
			return false;
		}
		$index = 0;
		foreach ( $value as $key => $unused ) {
			if ( $key !== $index ) {
				return false;
			}
			$index++;
		}
		return true;
	}
}
