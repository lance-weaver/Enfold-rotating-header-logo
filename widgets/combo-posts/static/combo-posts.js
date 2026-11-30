/**
 * Combo Posts static embed.
 *
 * Renders the same tabbed widget as the WordPress plugin from JSON, RSS, or
 * Atom feed URLs, and optionally from a WordPress REST API.
 * No libraries. Tab behavior matches widgets/combo-posts/assets/tabs.js.
 *
 *   <link rel="stylesheet" href="combo-posts.css">
 *   <div class="ee-combo"
 *        data-count="5"
 *        data-tabs="recent,popular,comments,tags"
 *        data-tag-count="24"
 *        data-tag-sort="count"
 *        data-theme="light"
 *        data-feeds="https://pages.gatheredin.one/feed.json"></div>
 *   <script src="combo-posts.js"></script>
 *
 * data-wp="https://example.com" also reads /wp-json/wp/v2/posts, comments, and tags.
 * Sticky posts from that API are pinned on Recent and count toward data-count.
 */
(function (root) {
	'use strict';

	var sequence = 0;

	function limitWithStickies(stickies, regulars, limit, keyFn) {
		limit = parseInt(limit, 10);
		if (!limit || limit < 1) {
			return [];
		}
		if (typeof keyFn !== 'function') {
			keyFn = defaultKey;
		}
		var chosen = [];
		var seen = {};
		var buckets = [stickies || [], regulars || []];
		for (var b = 0; b < buckets.length; b++) {
			var bucket = buckets[b];
			for (var i = 0; i < bucket.length; i++) {
				if (chosen.length >= limit) {
					return chosen;
				}
				var item = bucket[i];
				var id = String(keyFn(item) || '');
				if (id && seen[id]) {
					continue;
				}
				if (id) {
					seen[id] = true;
				}
				chosen.push(item);
			}
		}
		return chosen;
	}

	function defaultKey(item) {
		if (item && typeof item === 'object') {
			if (item.url) {
				return String(item.url);
			}
			if (item.id) {
				return String(item.id);
			}
		}
		return String(item);
	}

	function tagStep(count, min, max) {
		count = parseInt(count, 10) || 0;
		min = parseInt(min, 10) || 0;
		max = parseInt(max, 10) || 0;
		if (max <= min) {
			return 2;
		}
		var ratio = (count - min) / (max - min);
		if (ratio >= 0.75) {
			return 3;
		}
		if (ratio >= 0.4) {
			return 2;
		}
		return 1;
	}

	function assignTagSteps(tags) {
		if (!tags.length) {
			return [];
		}
		var min = tags[0].count;
		var max = tags[0].count;
		tags.forEach(function (tag) {
			if (tag.count < min) {
				min = tag.count;
			}
			if (tag.count > max) {
				max = tag.count;
			}
		});
		return tags.map(function (tag) {
			var copy = clone(tag);
			copy.step = tagStep(tag.count, min, max);
			return copy;
		});
	}

	function mergeTags(groups, max, sort) {
		var map = {};
		(groups || []).forEach(function (tags) {
			(tags || []).forEach(function (tag) {
				if (!tag || !tag.name) {
					return;
				}
				var key = String(tag.name).toLowerCase();
				if (!map[key]) {
					map[key] = { name: String(tag.name), url: tag.url || '', count: 0 };
				}
				map[key].count += parseInt(tag.count, 10) || 0;
				if (!map[key].url && tag.url) {
					map[key].url = tag.url;
				}
			});
		});
		var tags = Object.keys(map).map(function (key) {
			return map[key];
		});
		tags.sort(function (a, b) {
			if (sort === 'name') {
				return a.name.localeCompare(b.name);
			}
			if (a.count === b.count) {
				return a.name.localeCompare(b.name);
			}
			return b.count - a.count;
		});
		max = parseInt(max, 10) || 24;
		if (max < 1) {
			max = 1;
		}
		if (max > 80) {
			max = 80;
		}
		return assignTagSteps(tags.slice(0, max));
	}

	function clone(obj) {
		var copy = {};
		Object.keys(obj).forEach(function (key) {
			copy[key] = obj[key];
		});
		return copy;
	}

	function emptyFeed() {
		return { items: [], comments: [], tags: [], title: '', home: '' };
	}

	function cleanUrl(url) {
		url = String(url || '').trim();
		if (!url || url.length > 2048) {
			return '';
		}
		if (!/^https?:\/\//i.test(url)) {
			return '';
		}
		if (/[\u0000-\u0020\u007F<>"'\\]/.test(url)) {
			return '';
		}
		return url;
	}

	function cleanFetchUrl(url) {
		var absolute = cleanUrl(url);
		if (absolute) {
			return absolute;
		}
		url = String(url || '').trim();
		if (!url || url.indexOf('..') !== -1 || url.indexOf('\\') !== -1 || url.indexOf('//') === 0) {
			return '';
		}
		if (/^[a-z0-9._~/-]+$/i.test(url)) {
			return url;
		}
		return '';
	}

	function cleanImage(url) {
		var absolute = cleanUrl(url);
		if (absolute) {
			return absolute;
		}
		url = String(url || '').trim();
		if (!url || url.indexOf('..') !== -1 || url.charAt(0) === '/' || url.indexOf('\\') !== -1) {
			return '';
		}
		if (/^[a-z0-9._~/-]+\.(?:svg|png|jpe?g|webp|gif)$/i.test(url)) {
			return url;
		}
		return '';
	}

	function stripHtml(value) {
		return decode(String(value || '')
			.replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/gi, ' ')
			.replace(/<[^>]*>/g, ' ')).replace(/\s+/g, ' ').trim();
	}

	function decode(text) {
		return text
			.replace(/&nbsp;/gi, ' ')
			.replace(/&amp;/gi, '&')
			.replace(/&lt;/gi, '<')
			.replace(/&gt;/gi, '>')
			.replace(/&quot;/gi, '"')
			.replace(/&#0?39;|&apos;/gi, "'");
	}

	function truncate(text, limit) {
		text = String(text || '');
		if (text.length <= limit) {
			return text;
		}
		return text.slice(0, limit).replace(/\s+\S*$/, '').trim();
	}

	function plain(value, limit) {
		return truncate(stripHtml(value), limit);
	}

	function timestamp(value) {
		if (typeof value === 'number' || /^\d+$/.test(String(value || ''))) {
			var num = parseInt(value, 10);
			if (num > 1000000000000) {
				num = Math.round(num / 1000);
			}
			return num > 0 ? num : 0;
		}
		var raw = String(value || '').trim();
		if (!raw) {
			return 0;
		}
		var ms = Date.parse(raw);
		if (isNaN(ms)) {
			return 0;
		}
		return Math.floor(ms / 1000);
	}

	function hostLabel(url) {
		var match = String(url || '').match(/^https?:\/\/([^/]+)/i);
		if (!match) {
			return '';
		}
		var host = match[1].toLowerCase();
		if (host.indexOf('www.') === 0) {
			host = host.slice(4);
		}
		return host;
	}

	function sourceLabel(explicit, feedTitle, itemUrl, feedUrl) {
		explicit = plain(explicit, 32);
		if (explicit) {
			return explicit;
		}
		feedTitle = plain(feedTitle, 32);
		if (feedTitle) {
			return feedTitle;
		}
		return hostLabel(itemUrl) || hostLabel(feedUrl);
	}

	function isList(value) {
		return Object.prototype.toString.call(value) === '[object Array]';
	}

	function normalizeItem(item, feedTitle, home, sourceUrl) {
		if (!item || typeof item !== 'object') {
			return null;
		}
		var title = plain(item.title, 300);
		var url = cleanUrl(item.url || item.link || '');
		if (!title || !url) {
			return null;
		}
		var tags = [];
		if (isList(item.tags)) {
			item.tags.forEach(function (tag) {
				if (tags.length >= 20) {
					return;
				}
				var name = plain(tag && tag.name ? tag.name : tag, 40);
				if (name) {
					tags.push(name);
				}
			});
		}
		var comments = parseInt(item.comment_count, 10);
		if (isNaN(comments)) {
			comments = (!isList(item.comments) && item.comments != null) ? parseInt(item.comments, 10) || 0 : 0;
		}
		if (comments < 0) {
			comments = 0;
		}
		return {
			title: title,
			url: url,
			timestamp: timestamp(item.date || item.published || ''),
			excerpt: plain(item.excerpt || item.summary || '', 400),
			image: cleanImage(item.image || ''),
			tags: tags,
			comment_count: comments,
			sticky: !!item.sticky,
			source: sourceLabel(item.source || '', feedTitle, url, home || sourceUrl)
		};
	}

	function tagsFromItems(items) {
		var map = {};
		items.forEach(function (item) {
			(item.tags || []).forEach(function (name) {
				var key = String(name).toLowerCase();
				if (!key) {
					return;
				}
				if (!map[key]) {
					map[key] = { name: name, url: '', count: 0 };
				}
				map[key].count++;
			});
		});
		return Object.keys(map).map(function (key) {
			return map[key];
		});
	}

	function itemsFromJson(data, sourceUrl) {
		var feed = emptyFeed();
		var feedTitle = '';
		var home = '';
		var rawItems = [];
		if (isList(data)) {
			rawItems = data;
		} else {
			feedTitle = plain(data.title || '', 80);
			home = cleanUrl(data.home || data.site_url || '');
			feed.title = feedTitle;
			feed.home = home;
			if (isList(data.items)) {
				rawItems = data.items;
			}
			if (isList(data.comments)) {
				data.comments.forEach(function (comment) {
					if (feed.comments.length >= 30 || !comment) {
						return;
					}
					var text = plain(comment.text || comment.excerpt || '', 400);
					var author = plain(comment.author || '', 80);
					if (!text && !author) {
						return;
					}
					var url = cleanUrl(comment.url || comment.post_url || '');
					feed.comments.push({
						author: author,
						text: text,
						post_title: plain(comment.post_title || '', 200),
						url: url,
						timestamp: timestamp(comment.date || ''),
						source: sourceLabel(comment.source || '', feedTitle, url, sourceUrl)
					});
				});
			}
			if (isList(data.tags)) {
				data.tags.forEach(function (tag) {
					if (feed.tags.length >= 60) {
						return;
					}
					var norm = normalizeTag(tag);
					if (norm) {
						feed.tags.push(norm);
					}
				});
			}
		}
		rawItems.forEach(function (item) {
			if (feed.items.length >= 30) {
				return;
			}
			var norm = normalizeItem(item, feedTitle, home, sourceUrl);
			if (norm) {
				feed.items.push(norm);
			}
		});
		if (!feed.tags.length) {
			feed.tags = tagsFromItems(feed.items);
		}
		return feed;
	}

	function normalizeTag(tag) {
		if (typeof tag === 'string') {
			var name = plain(tag, 40);
			return name ? { name: name, url: '', count: 1 } : null;
		}
		if (!tag || !tag.name) {
			return null;
		}
		var label = plain(tag.name, 40);
		if (!label) {
			return null;
		}
		var count = parseInt(tag.count, 10);
		if (isNaN(count) || count < 0) {
			count = 1;
		}
		return { name: label, url: cleanUrl(tag.url || ''), count: count };
	}

	function textOf(node) {
		return node && node.textContent ? node.textContent : '';
	}

	function atomLink(node) {
		if (!node || !node.querySelectorAll) {
			return '';
		}
		var links = node.querySelectorAll(':scope > link, link');
		var fallback = '';
		for (var i = 0; i < links.length; i++) {
			if (links[i].parentNode !== node) {
				continue;
			}
			var href = links[i].getAttribute('href') || '';
			var rel = links[i].getAttribute('rel') || 'alternate';
			if (rel === 'alternate' || rel === '') {
				return href;
			}
			if (!fallback) {
				fallback = href;
			}
		}
		return fallback;
	}

	function xmlImage(node) {
		var enclosure = node.querySelector('enclosure');
		if (enclosure && enclosure.getAttribute('url')) {
			var enclosed = cleanUrl(enclosure.getAttribute('url'));
			if (enclosed) {
				return enclosed;
			}
		}
		var thumb = node.querySelector('thumbnail');
		if (thumb && thumb.getAttribute('url')) {
			return cleanUrl(thumb.getAttribute('url'));
		}
		var content = node.getElementsByTagName('content');
		for (var i = 0; i < content.length; i++) {
			if (content[i].parentNode === node && content[i].getAttribute('url')) {
				return cleanUrl(content[i].getAttribute('url'));
			}
		}
		return '';
	}

	function itemsFromXml(text, sourceUrl) {
		if (typeof DOMParser !== 'function') {
			return emptyFeed();
		}
		var doc = new DOMParser().parseFromString(text, 'text/xml');
		if (!doc || doc.querySelector('parsererror')) {
			return emptyFeed();
		}
		var feed = emptyFeed();
		var channel = doc.querySelector('channel');
		if (channel) {
			var title = plain(textOf(channel.querySelector('title')), 80);
			var home = cleanUrl(textOf(channel.querySelector('link')));
			feed.title = title;
			feed.home = home;
			var nodes = channel.querySelectorAll('item');
			for (var i = 0; i < nodes.length && feed.items.length < 30; i++) {
				var node = nodes[i];
				var tags = [];
				var cats = node.querySelectorAll('category');
				for (var c = 0; c < cats.length; c++) {
					if (cats[c].parentNode === node) {
						tags.push(textOf(cats[c]));
					}
				}
				var norm = normalizeItem({
					title: textOf(node.querySelector('title')),
					url: textOf(node.querySelector('link')),
					date: textOf(node.querySelector('pubDate')),
					excerpt: textOf(node.querySelector('description')),
					image: xmlImage(node),
					tags: tags
				}, title, home, sourceUrl);
				if (norm) {
					feed.items.push(norm);
				}
			}
		} else if (doc.querySelector('entry')) {
			var root = doc.documentElement;
			var feedTitle = plain(textOf(root.querySelector('title')), 80);
			var feedHome = cleanUrl(atomLink(root));
			feed.title = feedTitle;
			feed.home = feedHome;
			var entries = doc.querySelectorAll('entry');
			for (var e = 0; e < entries.length && feed.items.length < 30; e++) {
				var entry = entries[e];
				var entryTags = [];
				var categories = entry.querySelectorAll('category');
				for (var k = 0; k < categories.length; k++) {
					if (categories[k].parentNode === entry && categories[k].getAttribute('term')) {
						entryTags.push(categories[k].getAttribute('term'));
					}
				}
				var date = textOf(entry.querySelector('published')) || textOf(entry.querySelector('updated'));
				var summary = textOf(entry.querySelector('summary')) || textOf(entry.querySelector('content'));
				var item = normalizeItem({
					title: textOf(entry.querySelector('title')),
					url: atomLink(entry),
					date: date,
					excerpt: summary,
					image: xmlImage(entry),
					tags: entryTags
				}, feedTitle, feedHome, sourceUrl);
				if (item) {
					feed.items.push(item);
				}
			}
		}
		feed.tags = tagsFromItems(feed.items);
		return feed;
	}

	function parseFeed(text, sourceUrl) {
		text = String(text || '').replace(/^\uFEFF/, '').trim();
		if (!text) {
			return emptyFeed();
		}
		var first = text.charAt(0);
		if (first === '{' || first === '[') {
			try {
				return itemsFromJson(JSON.parse(text), sourceUrl);
			} catch (error) {
				return emptyFeed();
			}
		}
		if (first === '<') {
			return itemsFromXml(text, sourceUrl);
		}
		return emptyFeed();
	}

	function byDateDesc(a, b) {
		var at = a.timestamp || 0;
		var bt = b.timestamp || 0;
		if (at === bt) {
			return String(a.title || '').localeCompare(String(b.title || ''));
		}
		return bt - at;
	}

	function byComments(a, b) {
		var ac = a.comment_count || 0;
		var bc = b.comment_count || 0;
		if (ac === bc) {
			return byDateDesc(a, b);
		}
		return bc - ac;
	}

	function applySources(items) {
		var seen = {};
		var count = 0;
		items.forEach(function (item) {
			if (item.source && !seen[item.source]) {
				seen[item.source] = true;
				count++;
			}
		});
		var show = count > 1;
		return items.map(function (item) {
			var copy = clone(item);
			copy.show_source = !!(show && item.source);
			return copy;
		});
	}

	function esc(text) {
		return String(text == null ? '' : text)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function formatDate(ts) {
		if (!ts) {
			return '';
		}
		try {
			return new Date(ts * 1000).toLocaleDateString(undefined, {
				year: 'numeric',
				month: 'short',
				day: 'numeric'
			});
		} catch (error) {
			return '';
		}
	}

	function iso(ts) {
		try {
			return new Date(ts * 1000).toISOString();
		} catch (error) {
			return '';
		}
	}

	function metaHtml(item) {
		var bits = [];
		if (item.sticky) {
			bits.push('<span class="ee-combo__pin">Pinned</span>');
		}
		if (item.timestamp) {
			bits.push('<time datetime="' + esc(iso(item.timestamp)) + '">' + esc(formatDate(item.timestamp)) + '</time>');
		}
		if (item.show_source && item.source) {
			bits.push('<span class="ee-combo__source">' + esc(item.source) + '</span>');
		}
		return bits.length ? '<span class="ee-combo__meta">' + bits.join(' ') + '</span>' : '';
	}

	function postsHtml(items, emptyText) {
		if (!items.length) {
			return '<p class="ee-combo__empty">' + esc(emptyText) + '</p>';
		}
		var html = '<ol class="ee-combo__list">';
		items.forEach(function (item) {
			if (!item.url) {
				return;
			}
			html += '<li class="ee-combo__item"><a class="ee-combo__link" href="' + esc(item.url) + '">';
			if (item.image) {
				html += '<img class="ee-combo__thumb" src="' + esc(item.image) + '" alt="" width="56" height="56" loading="lazy" decoding="async">';
			}
			html += '<span class="ee-combo__copy"><span class="ee-combo__headline">' + esc(item.title) + '</span>';
			html += metaHtml(item);
			html += '</span></a></li>';
		});
		html += '</ol>';
		return html;
	}

	function commentsHtml(items) {
		if (!items.length) {
			return '<p class="ee-combo__empty">No comments yet.</p>';
		}
		var html = '<ol class="ee-combo__list">';
		items.forEach(function (item) {
			var headline = item.post_title
				? ((item.author || 'Someone') + ' on ' + item.post_title)
				: (item.author || 'Comment');
			var inner = '<span class="ee-combo__copy"><span class="ee-combo__headline">' + esc(headline) + '</span>';
			if (item.text) {
				inner += '<span class="ee-combo__excerpt">' + esc(item.text) + '</span>';
			}
			inner += metaHtml(item) + '</span>';
			html += '<li class="ee-combo__item">';
			html += item.url
				? '<a class="ee-combo__link" href="' + esc(item.url) + '">' + inner + '</a>'
				: '<div class="ee-combo__link">' + inner + '</div>';
			html += '</li>';
		});
		html += '</ol>';
		return html;
	}

	function tagsHtml(tags) {
		if (!tags.length) {
			return '<p class="ee-combo__empty">No tags yet.</p>';
		}
		var html = '<div class="ee-combo__tags">';
		tags.forEach(function (tag) {
			var step = tag.step >= 1 && tag.step <= 3 ? tag.step : 2;
			var label = tag.count > 0 ? (tag.name + ', ' + tag.count + ' posts') : tag.name;
			if (tag.url) {
				html += '<a class="ee-tag ee-tag--' + step + '" href="' + esc(tag.url) + '" aria-label="' + esc(label) + '">' + esc(tag.name) + '</a>';
			} else {
				html += '<span class="ee-tag ee-tag--' + step + '">' + esc(tag.name) + '</span>';
			}
		});
		html += '</div>';
		return html;
	}

	function renderShell(tabs, theme, title) {
		sequence += 1;
		var base = 'ee-combo-s' + sequence;
		var keys = Object.keys(tabs);
		var first = keys[0];
		var multi = keys.length > 1;
		var html = '';
		if (title) {
			html += '<h3 class="ee-combo__title">' + esc(title) + '</h3>';
		}
		if (multi) {
			html += '<div class="ee-combo__tabs" role="tablist" aria-label="Posts">';
			keys.forEach(function (key) {
				var selected = key === first;
				html += '<button type="button" class="ee-combo__tab" role="tab" id="' + base + '-tab-' + key + '" aria-controls="' + base + '-panel-' + key + '" aria-selected="' + (selected ? 'true' : 'false') + '" tabindex="' + (selected ? '0' : '-1') + '">' + esc(tabs[key].label) + '</button>';
			});
			html += '</div>';
		}
		keys.forEach(function (key) {
			var selected = key === first;
			html += '<div class="ee-combo__panel"';
			if (multi) {
				html += ' role="tabpanel" id="' + base + '-panel-' + key + '" aria-labelledby="' + base + '-tab-' + key + '"';
				if (!selected) {
					html += ' hidden';
				}
			}
			html += '>' + tabs[key].html + '</div>';
		});
		return html;
	}

	function fetchText(url) {
		var controller = (typeof AbortController === 'function') ? new AbortController() : null;
		var timer = controller ? setTimeout(function () { controller.abort(); }, 8000) : null;
		return fetch(url, {
			method: 'GET',
			credentials: 'omit',
			headers: { Accept: 'application/json, application/rss+xml, application/atom+xml, text/xml, */*' },
			signal: controller ? controller.signal : undefined
		}).then(function (res) {
			if (timer) {
				clearTimeout(timer);
			}
			if (!res.ok) {
				throw new Error('status');
			}
			return res.text();
		}).then(function (text) {
			return { ok: true, text: text };
		}).catch(function () {
			if (timer) {
				clearTimeout(timer);
			}
			return { ok: false, text: '' };
		});
	}

	function fromWpPost(post, source, sticky) {
		if (!post || !post.link || !post.title) {
			return null;
		}
		var title = plain(post.title.rendered || '', 300);
		var url = cleanUrl(post.link);
		if (!title || !url) {
			return null;
		}
		var image = '';
		var media = post._embedded && post._embedded['wp:featuredmedia'] && post._embedded['wp:featuredmedia'][0];
		if (media) {
			if (media.media_details && media.media_details.sizes && media.media_details.sizes.thumbnail) {
				image = media.media_details.sizes.thumbnail.source_url || '';
			}
			if (!image) {
				image = media.source_url || '';
			}
		}
		var tags = (post.ee_combo && isList(post.ee_combo.tags)) ? post.ee_combo.tags : [];
		var comments = (post.ee_combo && post.ee_combo.comment_count != null) ? parseInt(post.ee_combo.comment_count, 10) || 0 : 0;
		return {
			title: title,
			url: url,
			timestamp: timestamp(post.date_gmt || post.date || ''),
			excerpt: post.excerpt ? plain(post.excerpt.rendered || '', 400) : '',
			image: cleanUrl(image),
			tags: tags.map(function (tag) { return plain(tag, 40); }).filter(Boolean),
			comment_count: comments,
			sticky: sticky || !!(post.ee_combo && post.ee_combo.sticky),
			source: source || ''
		};
	}

	function fromWpComment(comment, source) {
		if (!comment) {
			return null;
		}
		var postTitle = '';
		var up = comment._embedded && comment._embedded.up && comment._embedded.up[0];
		if (up && up.title && up.title.rendered) {
			postTitle = plain(up.title.rendered, 200);
		}
		var text = comment.content ? plain(comment.content.rendered || '', 400) : '';
		var author = plain(comment.author_name || '', 80);
		if (!text && !author) {
			return null;
		}
		return {
			author: author,
			text: text,
			post_title: postTitle,
			url: cleanUrl(comment.link || ''),
			timestamp: timestamp(comment.date_gmt || comment.date || ''),
			source: source || ''
		};
	}

	function fromWpTag(tag) {
		if (!tag || !tag.name) {
			return null;
		}
		return {
			name: plain(tag.name, 40),
			url: cleanUrl(tag.link || ''),
			count: parseInt(tag.count, 10) || 0
		};
	}

	function loadWp(origin, count, tagCount) {
		var root = String(origin || '').replace(/\/+$/, '');
		var safe = cleanUrl(root);
		if (!safe) {
			return Promise.resolve({ ok: false, stickies: [], items: [], comments: [], tags: [], source: '' });
		}
		var label = hostLabel(safe);
		var per = Math.min(20, Math.max(count, 10));
		return Promise.all([
			fetchText(safe + '/wp-json/wp/v2/posts?sticky=true&per_page=' + encodeURIComponent(count) + '&_embed=1'),
			fetchText(safe + '/wp-json/wp/v2/posts?sticky=false&per_page=' + encodeURIComponent(per) + '&_embed=1'),
			fetchText(safe + '/wp-json/wp/v2/comments?per_page=' + encodeURIComponent(count) + '&_embed=1'),
			fetchText(safe + '/wp-json/wp/v2/tags?per_page=' + encodeURIComponent(tagCount) + '&orderby=count&order=desc')
		]).then(function (parts) {
			function json(part) {
				if (!part.ok) {
					return [];
				}
				try {
					var data = JSON.parse(part.text);
					return isList(data) ? data : [];
				} catch (error) {
					return [];
				}
			}
			return {
				ok: parts.some(function (part) { return part.ok; }),
				stickies: json(parts[0]).map(function (post) { return fromWpPost(post, label, true); }).filter(Boolean),
				items: json(parts[1]).map(function (post) { return fromWpPost(post, label, false); }).filter(Boolean),
				comments: json(parts[2]).map(function (comment) { return fromWpComment(comment, label); }).filter(Boolean),
				tags: json(parts[3]).map(fromWpTag).filter(Boolean),
				source: label
			};
		});
	}

	function buildModel(feeds, wp, options) {
		var stickies = (wp.stickies || []).slice();
		var regulars = (wp.items || []).slice();
		var allItems = stickies.concat(regulars);
		var comments = (wp.comments || []).slice();
		var tagGroups = [wp.tags || []];

		feeds.forEach(function (feed) {
			(feed.items || []).forEach(function (item) {
				allItems.push(item);
				if (item.sticky) {
					stickies.push(item);
				} else {
					regulars.push(item);
				}
			});
			comments = comments.concat(feed.comments || []);
			tagGroups.push(feed.tags || []);
		});

		stickies.sort(byDateDesc);
		regulars.sort(byDateDesc);
		var recent = applySources(limitWithStickies(stickies, regulars, options.count));

		var seen = {};
		var popularPool = [];
		allItems.forEach(function (item) {
			if (!item || !item.url || seen[item.url]) {
				return;
			}
			seen[item.url] = true;
			popularPool.push(item);
		});
		popularPool.sort(byComments);
		var popular = applySources(popularPool.slice(0, options.count));

		comments.sort(byDateDesc);
		comments = applySources(comments.slice(0, options.count));

		var tags = mergeTags(tagGroups, options.tagCount, options.tagSort);
		return { recent: recent, popular: popular, comments: comments, tags: tags };
	}

	function wantedTabs(value) {
		var allowed = { popular: 'Popular', recent: 'Recent', comments: 'Comments', tags: 'Tags' };
		var names = String(value || 'popular,recent,comments,tags').split(/[\s,]+/).filter(Boolean);
		var tabs = [];
		names.forEach(function (name) {
			if (allowed[name] && tabs.indexOf(name) === -1) {
				tabs.push(name);
			}
		});
		return tabs.length ? tabs : ['popular', 'recent', 'comments', 'tags'];
	}

	function mount(node) {
		var feeds = String(node.getAttribute('data-feeds') || '').split(/[\s,]+/).map(cleanFetchUrl).filter(Boolean).slice(0, 8);
		var wpOrigin = cleanUrl(node.getAttribute('data-wp') || '');
		if (!feeds.length && !wpOrigin) {
			return;
		}
		var count = parseInt(node.getAttribute('data-count') || '5', 10);
		if (!count || count < 1) {
			count = 5;
		}
		if (count > 20) {
			count = 20;
		}
		var tagCount = parseInt(node.getAttribute('data-tag-count') || '24', 10);
		if (!tagCount || tagCount < 1) {
			tagCount = 24;
		}
		var tagSort = node.getAttribute('data-tag-sort') === 'name' ? 'name' : 'count';
		var theme = node.getAttribute('data-theme') || 'auto';
		if (theme !== 'light' && theme !== 'dark' && theme !== 'auto') {
			theme = 'auto';
		}
		var title = node.getAttribute('data-title') || '';
		var tabNames = wantedTabs(node.getAttribute('data-tabs'));

		node.setAttribute('data-theme', theme);
		node.setAttribute('aria-busy', 'true');
		node.innerHTML = '<p class="ee-combo__empty">Loading…</p>';

		var feedPromises = feeds.map(function (url) {
			return fetchText(url).then(function (result) {
				if (!result.ok) {
					return { ok: false, feed: emptyFeed() };
				}
				return { ok: true, feed: parseFeed(result.text, url) };
			});
		});
		var wpPromise = wpOrigin
			? loadWp(wpOrigin, count, tagCount)
			: Promise.resolve({ ok: false, stickies: [], items: [], comments: [], tags: [], source: '' });

		Promise.all([Promise.all(feedPromises), wpPromise]).then(function (results) {
			var loadedFeeds = results[0];
			var wp = results[1];
			var anyOk = wp.ok || loadedFeeds.some(function (entry) { return entry.ok; });
			var model = buildModel(loadedFeeds.map(function (entry) { return entry.feed; }), wp, {
				count: count,
				tagCount: tagCount,
				tagSort: tagSort
			});
			var tabs = {};
			tabNames.forEach(function (name) {
				var labels = { popular: 'Popular', recent: 'Recent', comments: 'Comments', tags: 'Tags' };
				var html;
				if (!anyOk) {
					html = '<p class="ee-combo__empty">Couldn’t load posts.</p>';
				} else if (name === 'comments') {
					html = commentsHtml(model.comments);
				} else if (name === 'tags') {
					html = tagsHtml(model.tags);
				} else if (name === 'popular') {
					html = postsHtml(model.popular, 'No posts yet.');
				} else {
					html = postsHtml(model.recent, 'No posts yet.');
				}
				tabs[name] = { label: labels[name], html: html };
			});
			node.innerHTML = renderShell(tabs, theme, title);
			node.setAttribute('aria-busy', 'false');
		}).catch(function () {
			node.innerHTML = '<p class="ee-combo__empty">Couldn’t load posts.</p>';
			node.setAttribute('aria-busy', 'false');
		});
	}

	function selectTab(tab) {
		var list = tab.closest('[role="tablist"]');
		var widget = list ? list.closest('.ee-combo') : null;
		if (!widget) {
			return;
		}
		var tabs = Array.prototype.slice.call(widget.querySelectorAll('[role="tab"]'));
		tabs.forEach(function (el) {
			var on = el === tab;
			el.setAttribute('aria-selected', on ? 'true' : 'false');
			el.tabIndex = on ? 0 : -1;
			var panel = document.getElementById(el.getAttribute('aria-controls'));
			if (!panel) {
				return;
			}
			if (on) {
				panel.removeAttribute('hidden');
			} else {
				panel.setAttribute('hidden', '');
			}
		});
	}

	function bindTabs() {
		if (!document || document.documentElement.getAttribute('data-ee-combo-tabs')) {
			return;
		}
		document.documentElement.setAttribute('data-ee-combo-tabs', '1');
		document.addEventListener('click', function (event) {
			var tab = event.target && event.target.closest ? event.target.closest('.ee-combo [role="tab"]') : null;
			if (tab) {
				selectTab(tab);
			}
		});
		document.addEventListener('keydown', function (event) {
			var tab = event.target && event.target.closest ? event.target.closest('.ee-combo [role="tab"]') : null;
			if (!tab) {
				return;
			}
			var keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
			if (keys.indexOf(event.key) === -1) {
				return;
			}
			var list = tab.closest('[role="tablist"]');
			var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
			var index = tabs.indexOf(tab);
			if (event.key === 'ArrowLeft') {
				index = (index - 1 + tabs.length) % tabs.length;
			} else if (event.key === 'ArrowRight') {
				index = (index + 1) % tabs.length;
			} else if (event.key === 'Home') {
				index = 0;
			} else if (event.key === 'End') {
				index = tabs.length - 1;
			}
			event.preventDefault();
			tabs[index].focus();
			selectTab(tabs[index]);
		});
	}

	function boot() {
		if (typeof document === 'undefined') {
			return;
		}
		bindTabs();
		var nodes = document.querySelectorAll('.ee-combo');
		Array.prototype.forEach.call(nodes, function (node) {
			if (node.getAttribute('data-ee-static') === '0') {
				return;
			}
			if (node.querySelector('.ee-combo__panel')) {
				return;
			}
			mount(node);
		});
	}

	var api = {
		limitWithStickies: limitWithStickies,
		tagStep: tagStep,
		mergeTags: mergeTags,
		parseFeed: parseFeed,
		cleanUrl: cleanUrl,
		boot: boot
	};

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = api;
	}
	root.EEComboPosts = api;

	if (typeof document !== 'undefined') {
		if (document.readyState !== 'loading') {
			boot();
		} else {
			document.addEventListener('DOMContentLoaded', boot);
		}
	}
})(typeof window !== 'undefined' ? window : this);
