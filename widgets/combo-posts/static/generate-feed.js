#!/usr/bin/env node
/**
 * Build a Combo Posts JSON feed from a folder of static HTML pages.
 *
 * No dependencies. Each HTML file can declare:
 *
 *   <title>…</title>                         or the first <h1>
 *   <link rel="canonical" href="https://…">
 *   <meta name="description" content="…">
 *   <meta property="og:image" content="https://…">
 *   <meta property="article:tag" content="geology">   (repeatable)
 *   <meta property="article:published_time" content="2026-11-20T15:00:00Z">
 *   <time datetime="2026-11-20T15:00:00Z">
 *
 * Skip a file with <meta name="ee-feed" content="skip"> or a robots noindex.
 * index.html files are included when they look like a post (canonical, time, or h1).
 *
 * Usage:
 *   node generate-feed.js --dir ./posts --out ./feed.json \
 *     --site "Gathered In" --home https://pages.gatheredin.one
 *
 * The written file matches the feed documented in the plugin README:
 * { title, home, items: [{ title, url, date, excerpt, image, tags }] }.
 */
'use strict';

var fs = require('fs');
var path = require('path');

function arg(name, fallback) {
	var index = process.argv.indexOf('--' + name);
	if (index === -1 || !process.argv[index + 1]) {
		return fallback;
	}
	return process.argv[index + 1];
}

function usage() {
	console.error('Usage: node generate-feed.js --dir <folder> --out <feed.json> [--site "Name"] [--home https://example.com]');
}

function decode(text) {
	return String(text || '')
		.replace(/&nbsp;/gi, ' ')
		.replace(/&amp;/gi, '&')
		.replace(/&lt;/gi, '<')
		.replace(/&gt;/gi, '>')
		.replace(/&quot;/gi, '"')
		.replace(/&#0?39;|&apos;/gi, "'");
}

function strip(html) {
	return decode(
		String(html || '')
			.replace(/<script[\s\S]*?<\/script>/gi, ' ')
			.replace(/<style[\s\S]*?<\/style>/gi, ' ')
			.replace(/<[^>]+>/g, ' ')
	).replace(/\s+/g, ' ').trim();
}

function attr(tag, name) {
	var match = tag.match(new RegExp(name + '=["\']([^"\']*)["\']', 'i'));
	return match ? decode(match[1]) : '';
}

function metaAll(html, key) {
	var re = new RegExp('<meta\\b[^>]*(?:name|property)=["\']' + key + '["\'][^>]*>', 'gi');
	var found = [];
	var match;
	while ((match = re.exec(html))) {
		var content = attr(match[0], 'content');
		if (content) {
			found.push(content);
		}
	}
	return found;
}

function metaOne(html, key) {
	var all = metaAll(html, key);
	return all.length ? all[0] : '';
}

function tagText(html, tag) {
	var match = html.match(new RegExp('<' + tag + '\\b[^>]*>([\\s\\S]*?)</' + tag + '>', 'i'));
	return match ? strip(match[1]) : '';
}

function walk(dir, files) {
	fs.readdirSync(dir, { withFileTypes: true }).forEach(function (entry) {
		if (entry.name.charAt(0) === '.' || entry.name === 'node_modules') {
			return;
		}
		var full = path.join(dir, entry.name);
		if (entry.isDirectory()) {
			walk(full, files);
			return;
		}
		if (/\.html?$/i.test(entry.name)) {
			files.push(full);
		}
	});
}

function toIso(value, fallbackMs) {
	var ms = Date.parse(value || '');
	if (isNaN(ms)) {
		ms = fallbackMs;
	}
	if (!ms || isNaN(ms)) {
		return '';
	}
	return new Date(ms).toISOString();
}

function pageToItem(file, root, home) {
	var html = fs.readFileSync(file, 'utf8');
	if (/<meta\b[^>]*name=["']ee-feed["'][^>]*content=["']skip["']/i.test(html)) {
		return null;
	}
	var robots = metaOne(html, 'robots').toLowerCase();
	if (robots.indexOf('noindex') !== -1) {
		return null;
	}

	var canonical = '';
	var link = html.match(/<link\b[^>]*rel=["']canonical["'][^>]*>/i);
	if (link) {
		canonical = attr(link[0], 'href');
	}
	var title = tagText(html, 'h1') || tagText(html, 'title');
	var time = html.match(/<time\b[^>]*datetime=["']([^"']+)["']/i);
	var published = metaOne(html, 'article:published_time') || (time ? time[1] : '');
	var looksLikePost = !!(canonical || published || tagText(html, 'h1'));
	if (!looksLikePost || !title) {
		return null;
	}

	var rel = path.relative(root, file).split(path.sep).join('/');
	var url = canonical;
	if (!url && home) {
		var webPath = rel.replace(/index\.html?$/i, '');
		url = home.replace(/\/$/, '') + '/' + webPath;
	}
	if (!/^https?:\/\//i.test(url || '')) {
		return null;
	}

	var excerpt = metaOne(html, 'description');
	if (!excerpt) {
		var paragraph = html.match(/<p\b[^>]*>([\s\S]*?)<\/p>/i);
		excerpt = paragraph ? strip(paragraph[1]) : '';
	}

	var stat = fs.statSync(file);
	return {
		title: title,
		url: url,
		date: toIso(published, stat.mtimeMs),
		excerpt: excerpt,
		image: metaOne(html, 'og:image'),
		tags: metaAll(html, 'article:tag')
	};
}

function main() {
	var dir = arg('dir', '');
	var out = arg('out', '');
	if (!dir || !out) {
		usage();
		process.exit(1);
	}
	var root = path.resolve(dir);
	if (!fs.existsSync(root) || !fs.statSync(root).isDirectory()) {
		console.error('Not a directory: ' + root);
		process.exit(1);
	}

	var files = [];
	walk(root, files);
	var items = [];
	files.forEach(function (file) {
		var item = pageToItem(file, root, arg('home', ''));
		if (item) {
			items.push(item);
		}
	});
	items.sort(function (a, b) {
		return String(b.date).localeCompare(String(a.date));
	});

	var feed = {
		title: arg('site', path.basename(root)),
		home: arg('home', ''),
		items: items
	};
	fs.writeFileSync(out, JSON.stringify(feed, null, 2) + '\n', 'utf8');
	console.error('Wrote ' + items.length + ' item' + (items.length === 1 ? '' : 's') + ' to ' + out);
}

main();
