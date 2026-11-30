<?php
/**
 * Standalone checks for Combo Posts count rules, tags, and feed parsing.
 *
 * Run: php tests/run-tests.php
 */

$failures = 0;

function ee_test( $name, $cond, $detail = '' ) {
	global $failures;
	if ( $cond ) {
		echo "PASS  {$name}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$name}";
	if ( '' !== $detail ) {
		echo " — {$detail}";
	}
	echo "\n";
}

require_once dirname( __DIR__ ) . '/widgets/combo-posts/includes/select-posts.php';
require_once dirname( __DIR__ ) . '/widgets/combo-posts/includes/tags.php';
require_once dirname( __DIR__ ) . '/widgets/combo-posts/includes/feed-parse.php';

$regulars = array( 'r1', 'r2', 'r3', 'r4', 'r5', 'r6', 'r7', 'r8', 'r9', 'r10' );
$mixed    = ee_combo_limit_with_stickies( array( 's1', 's2' ), $regulars, 5 );
ee_test(
	'count 5 with 2 stickies is 2 sticky + 3 regular',
	$mixed === array( 's1', 's2', 'r1', 'r2', 'r3' ),
	implode( ',', $mixed )
);

$plain = ee_combo_limit_with_stickies( array(), $regulars, 5 );
ee_test( 'count 5 with no stickies is 5 regular', $plain === array( 'r1', 'r2', 'r3', 'r4', 'r5' ) );

$only_sticky = ee_combo_limit_with_stickies( array( 's1', 's2', 's3', 's4', 's5', 's6', 's7' ), $regulars, 5 );
ee_test(
	'more stickies than the count shows only the count',
	$only_sticky === array( 's1', 's2', 's3', 's4', 's5' )
);

$overlap = ee_combo_limit_with_stickies( array( 's1', 's2' ), array( 's1', 'r1', 'r2', 'r3', 'r4' ), 5 );
ee_test(
	'a sticky that also appears in the regular list is not repeated',
	$overlap === array( 's1', 's2', 'r1', 'r2', 'r3' ),
	implode( ',', $overlap )
);

ee_test( 'a non-positive count returns nothing', array() === ee_combo_limit_with_stickies( array( 's1' ), $regulars, 0 ) );
ee_test( 'short regular lists are not padded', array( 's1', 'r1' ) === ee_combo_limit_with_stickies( array( 's1' ), array( 'r1' ), 5 ) );

$by_url = ee_combo_limit_with_stickies(
	array(
		array( 'url' => 'https://example.com/sticky' ),
	),
	array(
		array( 'url' => 'https://example.com/sticky' ),
		array( 'url' => 'https://example.com/new' ),
	),
	5
);
ee_test( 'items are deduped by URL', 2 === count( $by_url ) && 'https://example.com/new' === $by_url[1]['url'] );

ee_test( 'equal tag counts share the middle step', 2 === ee_combo_tag_step( 4, 4, 4 ) );
ee_test( 'the most-used tag is the heaviest step', 3 === ee_combo_tag_step( 10, 1, 10 ) );
ee_test( 'the least-used tag is the lightest step', 1 === ee_combo_tag_step( 1, 1, 10 ) );
ee_test( 'a mid-range tag stays on the middle step', 2 === ee_combo_tag_step( 5, 1, 10 ) );

$merged = ee_combo_merge_tags(
	array(
		array(
			array( 'name' => 'Geology', 'url' => 'https://example.com/geology/', 'count' => 2 ),
			array( 'name' => 'River', 'url' => '', 'count' => 1 ),
		),
		array(
			array( 'name' => 'geology', 'url' => '', 'count' => 3 ),
			array( 'name' => 'Town', 'url' => 'https://example.com/town/', 'count' => 9 ),
		),
	),
	2,
	'count'
);
ee_test( 'tag merge caps the list and sorts by popularity', 2 === count( $merged ) && 'Town' === $merged[0]['name'] && 5 === $merged[1]['count'] );
ee_test( 'merged tags keep a URL from either source', 'https://example.com/geology/' === $merged[1]['url'] );
ee_test( 'the heaviest merged tag gets step 3', 3 === $merged[0]['step'] );

$by_name = ee_combo_merge_tags(
	array(
		array(
			array( 'name' => 'Zion', 'url' => '', 'count' => 1 ),
			array( 'name' => 'Kolob', 'url' => '', 'count' => 4 ),
		),
	),
	10,
	'name'
);
ee_test( 'name sort is alphabetical', 'Kolob' === $by_name[0]['name'] && 'Zion' === $by_name[1]['name'] );

$json = ee_combo_parse_feed_string(
	'{"title":"Gathered In","home":"https://pages.gatheredin.one","items":[{"title":"<script>alert(1)</script>Night sky","url":"https://pages.gatheredin.one/kolob/","date":"2026-11-20T02:00:00Z","excerpt":"Quiet.","image":"javascript:alert(1)","tags":["night"],"comment_count":2,"sticky":true}],"comments":[{"author":"Alex","text":"Lovely <b>light</b>.","post_title":"Night sky","post_url":"https://pages.gatheredin.one/kolob/","date":"2026-11-21T12:00:00Z"}],"tags":[{"name":"night","url":"https://pages.gatheredin.one/tags/night/","count":4}]}',
	'https://pages.gatheredin.one/feed.json'
);
ee_test( 'JSON feed keeps one item', 1 === count( $json['items'] ) );
ee_test( 'JSON titles drop tags', 'Night sky' === $json['items'][0]['title'] );
ee_test( 'script URLs are rejected', '' === $json['items'][0]['image'] );
ee_test( 'sticky flag survives parsing', true === $json['items'][0]['sticky'] );
ee_test( 'feed title becomes the source label', 'Gathered In' === $json['items'][0]['source'] );
ee_test( 'comments are kept and tags are stripped from the text', 1 === count( $json['comments'] ) && 'Lovely light.' === $json['comments'][0]['text'] );
ee_test( 'explicit tag list is used', 1 === count( $json['tags'] ) && 4 === $json['tags'][0]['count'] );

$bare = ee_combo_parse_feed_string(
	'[{"title":"One","url":"https://example.com/one","date":1700000000}]',
	'https://example.com/feed.json'
);
ee_test( 'a bare JSON array is a list of items', 1 === count( $bare['items'] ) && 1700000000 === $bare['items'][0]['timestamp'] );

ee_test( 'invalid JSON fails empty', array() === ee_combo_parse_feed_string( '{nope', 'https://example.com/feed.json' )['items'] );
ee_test( 'an empty body fails empty', array() === ee_combo_parse_feed_string( '   ', 'https://example.com/feed.json' )['items'] );

$rss  = ee_combo_parse_feed_string( file_get_contents( __DIR__ . '/fixtures/sample-rss.xml' ), 'https://tours.utahgeology.com/feed.xml' );
ee_test( 'RSS item title and link are read', 1 === count( $rss['items'] ) && 'Narrows day route' === $rss['items'][0]['title'] );
ee_test( 'RSS description is plain text', false === strpos( $rss['items'][0]['excerpt'], '<' ) && false !== strpos( $rss['items'][0]['excerpt'], 'river' ) );
ee_test( 'RSS media thumbnail is kept', 'https://tours.utahgeology.com/images/narrows.jpg' === $rss['items'][0]['image'] );
ee_test( 'RSS categories become tags', 2 === count( $rss['items'][0]['tags'] ) );

$atom = ee_combo_parse_feed_string( file_get_contents( __DIR__ . '/fixtures/sample-atom.xml' ), 'https://pages.zion-nation.com/feed.xml' );
ee_test( 'Atom entry is read', 1 === count( $atom['items'] ) && 'https://pages.zion-nation.com/saturday/' === $atom['items'][0]['url'] );
ee_test( 'Atom category becomes a tag', array( 'town' ) === $atom['items'][0]['tags'] );

if ( $failures > 0 ) {
	echo "\n{$failures} failed.\n";
	exit( 1 );
}

echo "\nAll PHP checks passed.\n";
exit( 0 );
