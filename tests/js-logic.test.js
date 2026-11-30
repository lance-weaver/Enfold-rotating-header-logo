'use strict';

var assert = require('assert');
var combo = require('../widgets/combo-posts/static/combo-posts.js');

var regulars = ['r1', 'r2', 'r3', 'r4', 'r5', 'r6', 'r7', 'r8', 'r9', 'r10'];
assert.deepStrictEqual(
	combo.limitWithStickies(['s1', 's2'], regulars, 5),
	['s1', 's2', 'r1', 'r2', 'r3']
);
assert.deepStrictEqual(combo.limitWithStickies([], regulars, 5), ['r1', 'r2', 'r3', 'r4', 'r5']);
assert.deepStrictEqual(
	combo.limitWithStickies(['s1', 's2', 's3', 's4', 's5', 's6', 's7'], regulars, 5),
	['s1', 's2', 's3', 's4', 's5']
);
assert.deepStrictEqual(
	combo.limitWithStickies(['s1', 's2'], ['s1', 'r1', 'r2', 'r3', 'r4'], 5),
	['s1', 's2', 'r1', 'r2', 'r3']
);
assert.deepStrictEqual(combo.limitWithStickies(['s1'], regulars, 0), []);

assert.strictEqual(combo.tagStep(4, 4, 4), 2);
assert.strictEqual(combo.tagStep(10, 1, 10), 3);
assert.strictEqual(combo.tagStep(1, 1, 10), 1);

var feed = combo.parseFeed(JSON.stringify({
	title: 'Gathered In',
	home: 'https://pages.gatheredin.one',
	items: [{
		title: '<script>x</script>Night sky',
		url: 'javascript:alert(1)',
		date: '2026-11-20T02:00:00Z'
	}, {
		title: 'Real post',
		url: 'https://pages.gatheredin.one/real/',
		date: '2026-11-01T00:00:00Z',
		sticky: true,
		image: 'media/kolob.svg'
	}]
}), 'https://pages.gatheredin.one/feed.json');

assert.strictEqual(feed.items.length, 1);
assert.strictEqual(feed.items[0].title, 'Real post');
assert.strictEqual(feed.items[0].sticky, true);
assert.strictEqual(feed.items[0].image, 'media/kolob.svg');
assert.strictEqual(feed.items[0].source, 'Gathered In');
assert.strictEqual(combo.cleanUrl('javascript:alert(1)'), '');

console.log('JS logic checks passed.');
