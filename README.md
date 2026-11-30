# Enfold Extras

A small WordPress plugin by **Lance Weaver** for the [Enfold theme](https://kriesi.at/themes/enfold/). It still rotates the header logo, and it can also place a Book a Tour box and a Combo Posts list in the sidebar.

The plugin folder and main file are still `enfold-rotating-header-logo`, so an existing install updates in place. Settings stay in the database.

Repo: https://github.com/lance-weaver/Enfold-rotating-header-logo

## What it includes

- **Rotating logo** — the original behavior, unchanged. Settings → Enfold Extras still picks 2–5 images, and the visitor’s browser swaps one into `.logo.avia-standard-logo img` on each page view. That swap is client-side, so full-page caching still serves the same HTML.
- **Book a Tour** — a classic widget, the `[book_a_tour]` shortcode, and a Book a Tour block.
- **Combo Posts** — a replacement for Enfold’s Combo widget (popular, recent, comments, tags), plus a standalone embed for static HTML sites.

Each widget can be switched off under **Settings → Enfold Extras**. Turning a widget off removes it from Appearance → Widgets. Its shortcode or block then renders nothing. Logo rotation does not depend on those switches.

## Rotating logo

- Pick 2–5 images from the Media Library.
- The Plugins list has a Settings link next to Activate/Deactivate.
- Responsive `srcset`, `sizes`, `width`, `height`, and `alt` come from each image’s attachment data.
- If fewer than 2 logos are selected, or if building the list throws, the plugin enqueues nothing. Enfold’s own logo stays as it is. The settings page shows Active or Inactive, and a front-end error is shown there with a Dismiss button.

Because the swap happens after the page loads, the configured Enfold logo can flash briefly before the random one replaces it. That is the tradeoff that keeps the swap working behind a full-page cache.

## Book a Tour

The box is meant for an Enfold sidebar (utahgeology.com and the same theme elsewhere). Every part of it is configurable:

| Field | Default |
| --- | --- |
| Image | none |
| Image description | the text stored on the attachment |
| Title | Book a Tour |
| Short text | empty |
| Price | empty |
| Duration | empty |
| Button text | Book a Tour |
| Button URL | `https://tours.utahgeology.com/` |
| FareHarbor Book Now URL | empty |
| Tours | none |
| Color scheme | Light |

Price and duration are shown on one line, for example `From $79 · 6 hours`. Leave either one blank and only the other is shown.

If the FareHarbor field has a URL, the main button goes there instead of the button URL. Paste the booking-page link only. The widget does not load FareHarbor’s script, and it does not call any third-party service.

Tours are optional. Each row is a name, a link, and an optional price and duration. The main button stays under the list. In the widget form, use **Add tour**. In the shortcode, separate tours with semicolons and fields with pipes:

```
[book_a_tour title="Book a Tour" text="Small groups in the canyon." price="From $79" duration="Half day or full day" image="123" tours="Zion Narrows|https://tours.utahgeology.com/narrows/|$189|6 hours; Canyon Overlook|https://tours.utahgeology.com/overlook/|$79|2 hours"]
```

`image` is a Media Library attachment ID. `image_url` can be used instead when the picture is not in the library. `theme` is `light`, `dark`, or `auto`.

The block is **Book a Tour** in the widget category. The editor preview is the same PHP markup as the widget and the shortcode.

The stylesheet is self-contained, uses the theme font, and is sized for a narrow sidebar. The button and tour rows are real links with visible keyboard focus. There is no external JavaScript.

## Combo Posts

Appearance → Widgets → **Combo Posts**. Tabs: Popular, Recent, Comments, Tags. Any tab can be hidden. The color scheme is Light, Dark, or Match the visitor’s system. Light matches a typical Enfold sidebar. Dark is a full second palette, not a faint gray shift. Auto follows `prefers-color-scheme`.

### The count includes sticky posts

**Number of entries is the total.** On Recent, sticky posts are pinned first and use up slots.

If the number is 5 and two posts are sticky, the list is those two pinned posts plus the three newest other posts. It is not two extra posts on top of five.

Enfold’s Combo widget uses a normal post query, and WordPress prepends stickies without reducing `posts_per_page`. This widget does not. Popular is also capped at the same number. Stickies are not forced to the top of Popular; that tab is ordered by comment count. Comments use the same number. Tags have their own maximum.

### Tag cloud

Tags are pills. Size and weight move in three small steps, so a popular tag is not a giant and a rare tag is not tiny. Set the maximum (default 24) and sort by popularity or name.

### Feeds from static sites

The widget can read one or more public `http` or `https` feeds, one URL per line. RSS, Atom, and the JSON format below are all accepted. Results are stored in transients (default 60 minutes, minimum 5). A feed that fails, times out, or returns junk is skipped. The WordPress lists still render.

Turn on **Merge feeds into Recent, comments, and tags** to mix those items into Recent by date, after the pinned stickies, and to fold their comments and tags into those tabs. When a row comes from another site, and the list actually mixes sources, a small source label is shown. The label is the feed title when it has one, otherwise the hostname (`pages.gatheredin.one`, `pages.zion-nation.com`, `tours.utahgeology.com`).

Feed requests use `wp_safe_remote_get`, so private and local addresses are not requested. Nothing is sent to an analytics service.

While this plugin is active, public post JSON from `/wp-json/wp/v2/posts` includes an `ee_combo` object with `comment_count`, `sticky`, and tag names. That is what the static embed uses to sort a WordPress site’s popular posts. It exposes only counts and names that are already public.

### JSON feed

```json
{
  "title": "Gathered In",
  "home": "https://pages.gatheredin.one",
  "items": [
    {
      "title": "Night sky above the Kolob terrace",
      "url": "https://pages.gatheredin.one/kolob-night/",
      "date": "2026-11-20T02:00:00Z",
      "excerpt": "A short walk away from the lamps.",
      "image": "https://pages.gatheredin.one/images/kolob.jpg",
      "tags": ["night", "kolob"],
      "comment_count": 2,
      "sticky": false
    }
  ],
  "comments": [
    {
      "author": "Mara",
      "text": "Thank you for the plain version.",
      "post_title": "Night sky above the Kolob terrace",
      "post_url": "https://pages.gatheredin.one/kolob-night/",
      "date": "2026-11-21T12:00:00Z"
    }
  ],
  "tags": [
    { "name": "kolob", "url": "https://pages.gatheredin.one/tags/kolob/", "count": 3 }
  ]
}
```

A bare JSON array of items is also accepted. `date` may be ISO-8601 or a Unix timestamp. `sticky: true` pins the item on Recent, and it still counts toward the total. If `tags` is omitted, tag counts are taken from the items. `title` on the feed becomes the source label.

`widgets/combo-posts/static/generate-feed.js` builds that file from a folder of HTML pages. It reads the `<h1>` or `<title>`, a canonical URL, the description (or the first paragraph), `og:image`, repeatable `article:tag` meta, and `article:published_time` or `<time datetime>`. Skip a page with `<meta name="ee-feed" content="skip">` or `noindex`.

```
node widgets/combo-posts/static/generate-feed.js \
  --dir ./posts \
  --out ./feed.json \
  --site "Gathered In" \
  --home https://pages.gatheredin.one
```

Serve `feed.json` from the same host as the page, or from a host that sends CORS headers for the page’s origin. No account or external service is required.

### Static embed

`widgets/combo-posts/static/combo-posts.js` and `combo-posts.css` have no dependencies. On a plain HTML page:

```html
<link rel="stylesheet" href="combo-posts.css">
<div class="ee-combo"
     data-count="5"
     data-tabs="recent,popular,comments,tags"
     data-tag-count="24"
     data-tag-sort="count"
     data-theme="light"
     data-feeds="https://pages.gatheredin.one/feed.json, https://tours.utahgeology.com/feed.json"
     data-wp="https://utahgeology.com"></div>
<script src="combo-posts.js"></script>
```

- `data-count` is the total, including pinned posts.
- `data-tabs` chooses and orders tabs.
- `data-tag-sort` is `count` or `name`.
- `data-theme` is `light`, `dark`, or `auto`.
- `data-feeds` is one or more JSON, RSS, or Atom URLs, separated by spaces or commas.
- `data-wp` is optional. The script reads `/wp-json/wp/v2/posts` (sticky and not), `/wp-json/wp/v2/comments`, and `/wp-json/wp/v2/tags`. Sticky posts from that API are pinned on Recent and count toward `data-count`.

A feed that fails is skipped. If every request fails, the box says it could not load posts.

Open the demo over HTTP, not `file://`, so `fetch` can read the sample JSON. From the plugin directory run `php -S 127.0.0.1:8766` and visit `http://127.0.0.1:8766/widgets/combo-posts/static/demo.html`. Serve the plugin root so the booking card can load its stylesheet; the combo script and stylesheet themselves have no other files they depend on. The page shows the booking box and the combo widget in a sidebar, plus a dark-theme copy. The sample feeds stand in for pages.gatheredin.one, tours.utahgeology.com, and pages.zion-nation.com.

Tabs are buttons. Arrow keys, Home, and End move between them. Thumbnails are decorative because the post title is the link text.

## Requirements

- WordPress 5.8 or newer, PHP 7.4 or newer.
- The rotating logo looks for Enfold’s standard markup: `<span class="logo avia-standard-logo">`.
- At least two Media Library images before the logo starts rotating.
- The widgets do not require Enfold. They are styled to sit in an Enfold sidebar.

## Installation

1. Download this repository as a ZIP. The plugin file can sit at the top of the ZIP or inside one folder. WordPress accepts either.
2. Plugins → Add New → Upload Plugin → Install Now → Activate.
3. Settings → Enfold Extras, or the Settings link on the Plugins row.
4. Choose at least two logos and save.
5. The two widgets are on by default. Place them under Appearance → Widgets, or turn them off on the settings screen.

Reload the front of the site a few times (a private window avoids a cached copy of the page itself) to see the logo change.

## Updating the logo set

Settings → Enfold Extras. Change any slot, use Remove to clear one, and save.

## Updating the plugin

The main file is still `enfold-rotating-header-logo.php`, and the settings page slug is still `enfold-rotating-header-logo`. Replacing the plugin files keeps the saved logos and the new widget settings.

### Option A: Git Updater

The plugin header still has:

```
GitHub Plugin URI: lance-weaver/Enfold-rotating-header-logo
GitHub Branch: master
```

Install [Git Updater](https://github.com/afragen/git-updater). To ship a release, bump `Version` in `enfold-rotating-header-logo.php`, push to `master`, and publish a matching tag such as `v1.2`.

### Option B: Upload a new ZIP

Plugins → Add New → Upload Plugin. WordPress offers **Replace current with uploaded**. That replaces files only. Options live in `wp_options`.

## Development checks

```
php -l enfold-rotating-header-logo.php
php tests/run-tests.php
php tests/render-book-tour.php
node tests/js-logic.test.js
```

`tests/run-tests.php` checks the sticky total (2 stickies and a count of 5 returns 2 + 3), the tag steps, and JSON, RSS, and Atom parsing. No database is required.

## Uninstalling

Deactivating or deleting the plugin stops the logo swap immediately. Enfold’s own logo, from Enfold Theme Options, is left as it was. The plugin does not change those theme settings. Saved options remain in the database until you delete them.

## License

GPLv2 or later.
