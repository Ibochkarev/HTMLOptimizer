# HTML Optimizer for MODX 3 — Fix Image CLS, Native Lazy Load & SVG Placeholders

[![MODX 3](https://img.shields.io/badge/MODX-3.x-0b5b8a?logo=modx&logoColor=white)](https://modx.com/)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.2-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![Version](https://img.shields.io/badge/version-1.1.1--pl-brightgreen)](https://github.com/Ibochkarev/HTMLOptimizer/releases)
[![License: GPL--2.0](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](core/components/htmloptimizer/docs/license.txt)
[![Built with ModExtra3](https://img.shields.io/badge/built%20with-ModExtra3-orange)](https://github.com/modx-pro/ModExtra3)
[![Core Web Vitals](https://img.shields.io/badge/Core%20Web%20Vitals-CLS%20%2B%20LCP-28a745)](https://web.dev/articles/cls)
[![PRs Welcome](https://img.shields.io/badge/PRs-welcome-brightgreen.svg)](CONTRIBUTING.md)

**HTML Optimizer** is a lightweight MODX Revolution 3 extra that processes the finished HTML on `OnWebPagePrerender` and fixes image-related **Cumulative Layout Shift (CLS)** automatically — without editing templates, chunks, or existing markup.

It detects the intrinsic dimensions of local images, adds `width` and `height`, applies **native `loading="lazy"`** with CSS-based exclusions, and can replace image sources with tiny inline **SVG placeholders** loaded via `IntersectionObserver`.

> Built directly on the official [`modx-pro/ModExtra3`](https://github.com/modx-pro/ModExtra3) template: standard transport package builder, namespace bootstrap, system settings, and plugin registration. No custom installer, no database tables.

---

## Why HTML Optimizer?

- **Zero template changes** — install the package and your pages start reserving image space.
- **Better Core Web Vitals** — `width`/`height` eliminate layout shift; lazy loading reduces initial payload; critical images stay eager.
- **Safe by default** — only local raster images inside the site root are read; external URLs, CDN, SVG, `srcset`/`<picture>` with mixed ratios are skipped.
- **Fast** — early exits, no DOM parsing when nothing to optimize, no network requests, and dimensions cached through the native MODX cache manager.
- **Extensible** — CSS-selector driven processing designed for additional HTML handlers.

## Table of Contents

1. [Features](#features)
2. [How It Works](#how-it-works)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Configuration](#configuration)
6. [Native Lazy Load](#native-lazy-load)
7. [SVG Placeholders](#svg-placeholders)
8. [Image Dimensions & Caching](#image-dimensions--caching)
9. [Before & After HTML](#before--after-html)
10. [Compatibility & Limitations](#compatibility--limitations)
11. [Development & Testing](#development--testing)
12. [Contributing](#contributing)
13. [License](#license)

---

## Features

| Feature | Description |
| --- | --- |
| **Automatic `width` & `height`** | Reads local JPEG, PNG, GIF, WebP, BMP and AVIF (if supported by PHP) with `getimagesize()` and reserves the exact aspect ratio to prevent CLS. |
| **Native Lazy Load** | Adds `loading="lazy"` to images matched by a configurable CSS selector; never overwrites existing `loading` attributes. |
| **Critical image protection** | Excludes `.no-lazy`, `.hero img`, `img[data-no-optimize]`, `img[fetchpriority="high"]`, and any custom exclude selector. |
| **Lightweight SVG placeholders** | Generates a ~100-byte inline `data:image/svg+xml` placeholder with the same aspect ratio; original URL moves to `data-src` and is loaded by `IntersectionObserver`. |
| **Mutually exclusive modes** | An image never gets both `loading="lazy"` and a `data-src` placeholder. |
| **Native MODX cache** | Caches `width`, `height`, MIME type and image type; cache keys include file path, size and `mtime`. No extra DB tables. |
| **Safe local path resolution** | `base_url`, relative and absolute same-site URLs, query strings and URL-encoded names are resolved with `realpath()` and checked against the site root. |
| **Priority loading management** | Optional `fetchpriority` and `loading="eager"` assignment via CSS selectors (`priority_selector`, `eager_selector`, `low_priority_selector`). |
| **Iframe processing** | Optional lazy load and dimension checks for `<iframe>` elements via configurable selectors. |
| **Media (video) checks** | Optional width/height and poster checks for `<video>` elements. |
| **Resource Hints** | Managed generation of `preconnect`, `dns-prefetch`, `preload` and `prefetch` tags from JSON config. |
| **Dynamic content support** | Optional `MutationObserver` module for elements added after initial render. |
| **Blur placeholders** | Optional tiny blurred JPEG placeholders via GD, as an alternative to SVG placeholders. |
| **Content visibility** | Optional injection of `content-visibility: auto` CSS for matched containers. |
| **Speculation rules** | Optional injection of speculation rules for prefetch/prerender. |
| **Dry run & diagnostics** | Analyze HTML and collect processing metrics without modifying the final output. |

## How It Works

1. MODX fires `OnWebPagePrerender` after the resource output is rendered (including cached pages).
2. The thin plugin calls the `HtmlOptimizer` service registered in the MODX container by `bootstrap.php`.
3. The service checks `enabled`, context, content type, resource/template/context exclusions, active handlers and whether the HTML contains `<img>`.
4. `HtmlParser` (a wrapper around [`voku/simple_html_dom`](https://github.com/voku/simple_html_dom)) parses the HTML once and exposes CSS-selector queries.
5. `ImageOptimizer` runs dimensions, placeholder and lazy-load handlers for each eligible `<img>`, using `ImageDimensions`, `CacheManager` and `PlaceholderGenerator`.
6. The modified HTML is written back to `$modx->resource->_output`. On any error, the original HTML is returned untouched.

## Requirements

| Requirement | Version |
| --- | --- |
| MODX Revolution | **3.0+** |
| PHP | **>= 8.2** |
| PHP extensions | `dom`, `libxml`, `simplexml`, `fileinfo` |
| Composer dependencies | `voku/simple_html_dom` ^5.1, `symfony/css-selector` ^7.4 (locked in `composer.lock`) |
| Browser (placeholder mode) | `IntersectionObserver` support |

## Installation

### From MODX Manager (recommended)

1. Download the transport package ZIP from [Releases](https://github.com/Ibochkarev/HTMLOptimizer/releases) (or build it locally — see below).
2. In **Manager → Packages → Install Package**, upload `htmloptimizer-1.0.0-pl.transport.zip`.
3. After installation, check **System → System Settings → HTML Optimizer** and enable the features you need.

### Build from source

Place the checkout in `MODX_BASE_PATH/Extras/HTMLOptimizer/` (next to `core/`, `assets/`, `manager/`), then run:

```bash
cd Extras/HTMLOptimizer
php _build/build.php
```

`php _build/build.php?download=1` builds the ZIP and triggers the download. The build uses the stock `ModExtra3` generator in `_build/build.php`; set `'install' => false` in `_build/config.inc.php` if you only want the ZIP without auto-installing.

Production Composer dependencies are committed in `core/components/htmloptimizer/vendor/` and included automatically by the ModExtra3 file resolver.

## Configuration

All settings live in the `htmloptimizer` namespace with the `htmloptimizer_` prefix.

### Main

| Setting | Type | Default | Description |
| --- | --- | --- | --- |
| `htmloptimizer_enabled` | boolean | `true` | Master switch for HTML processing. |
| `htmloptimizer_debug` | boolean | `false` | Log processing errors to the MODX log. |
| `htmloptimizer_excluded_resources` | text | `''` | Comma-separated resource IDs to skip. |
| `htmloptimizer_excluded_templates` | text | `''` | Comma-separated template IDs to skip. |
| `htmloptimizer_excluded_contexts` | text | `''` | Comma-separated context keys to skip (e.g. `mgr, ru`). |

### Images

| Setting | Type | Default | Description |
| --- | --- | --- | --- |
| `htmloptimizer_images_enabled` | boolean | `true` | Enable `<img>` processing. |
| `htmloptimizer_dimensions_enabled` | boolean | `true` | Add `width` and `height` from local image files. |
| `htmloptimizer_lazyload_enabled` | boolean | `true` | Enable native `loading="lazy"`. |
| `htmloptimizer_lazyload_selector` | text | `.content img, .article-body img, .gallery img` | CSS selectors for images eligible for lazy load. Empty value disables lazy load. |
| `htmloptimizer_lazyload_exclude` | text | `.no-lazy, .hero img` | CSS selectors excluded from lazy load and placeholders. |
| `htmloptimizer_placeholder_enabled` | boolean | `false` | Enable inline SVG placeholders with `IntersectionObserver`. |
| `htmloptimizer_placeholder_color` | text | `#eeeeee` | SVG placeholder background color. |

### Cache

| Setting | Type | Default | Description |
| --- | --- | --- | --- |
| `htmloptimizer_cache_enabled` | boolean | `true` | Cache image metadata via MODX cache manager. |
| `htmloptimizer_cache_ttl` | number | `86400` | Cache TTL in seconds. Keys also include file size and `mtime`, so changed files never use stale dimensions. |
| `htmloptimizer_dry_run` | boolean | `false` | Analyze HTML and collect diagnostics without modifying the final HTML. |
| `htmloptimizer_diagnostics_enabled` | boolean | `false` | Collect processing metrics (disabled by default). |
| `htmloptimizer_priority_enabled` | boolean | `false` | Enable image loading priority management. |
| `htmloptimizer_priority_selector` | text | `''` | CSS selectors for img tags receiving `fetchpriority="high"`. |
| `htmloptimizer_eager_selector` | text | `''` | CSS selectors for img tags receiving `loading="eager"`. |
| `htmloptimizer_low_priority_selector` | text | `''` | CSS selectors for img tags receiving `fetchpriority="low"` (explicit only). |
| `htmloptimizer_iframe_enabled` | boolean | `false` | Enable iframe processing (lazy load + dimension checks). |
| `htmloptimizer_iframe_lazyload_enabled` | boolean | `true` | Add `loading="lazy"` to eligible iframes. |
| `htmloptimizer_iframe_lazyload_selector` | text | `iframe` | CSS selectors for iframes to lazy-load. |
| `htmloptimizer_iframe_lazyload_exclude` | text | `''` | CSS selectors for iframes that must not be deferred. |
| `htmloptimizer_media_enabled` | boolean | `false` | Enable video width/height and poster checks. |
| `htmloptimizer_resource_hints_enabled` | boolean | `false` | Enable managed Resource Hints generation. |
| `htmloptimizer_resource_hints` | textarea | `''` | JSON array of hint objects (rel, href, as, type, crossorigin, media). |
| `htmloptimizer_dynamic_enabled` | boolean | `false` | Inject a MutationObserver for dynamically added elements. |
| `htmloptimizer_blur_placeholder_enabled` | boolean | `false` | Enable blurred JPEG placeholders instead of (or in addition to) SVG ones. |
| `htmloptimizer_blur_placeholder_size` | number | `16` | Width of the blurred placeholder thumbnail in pixels. |
| `htmloptimizer_content_visibility_enabled` | boolean | `false` | Inject `content-visibility: auto` CSS for matched containers. |
| `htmloptimizer_content_visibility_selector` | text | `''` | CSS selectors for containers receiving `content-visibility`. |
| `htmloptimizer_content_visibility_intrinsic_size` | text | `0 500px` | Intrinsic size hint for `content-visibility` containers. |
| `htmloptimizer_speculation_rules_enabled` | boolean | `false` | Inject speculation rules for prefetch/prerender. |
| `htmloptimizer_speculation_rules` | textarea | `''` | JSON speculation rules object. |

## Native Lazy Load

`loading="lazy"` is applied only to images matching `htmloptimizer_lazyload_selector` and not matching `htmloptimizer_lazyload_exclude`, `.no-lazy`, `.hero img`, `img[data-no-optimize]`, or `img[fetchpriority="high"]`.

- Existing `loading` values (for example `loading="eager"`) are never overwritten.
- No automatic `fetchpriority="high"` is injected, and no "first N images" heuristic is used.
- When `htmloptimizer_lazyload_selector` is empty, lazy load is not applied to any image.

## SVG Placeholders

When `htmloptimizer_placeholder_enabled` is on, eligible images receive a tiny inline SVG with the same aspect ratio:

- The original `src` is preserved in `data-src`.
- `src` becomes `data:image/svg+xml,...`.
- `assets/components/htmloptimizer/js/placeholder.js` is injected once, only if at least one image received a placeholder.
- `IntersectionObserver` swaps `data-src` back into `src` shortly before the image enters the viewport and removes the `data-src` marker to prevent repeated initialization.
- If the real image fails to load, the SVG placeholder remains and `data-ho-placeholder-error` is set on the element.

To avoid breaking art direction or responsive sources, v1 skips `<picture>`, images with `srcset`/`sizes`, images with unknown dimensions, images with an existing `loading` attribute, and images with custom lazy-load attributes such as `data-src`.

## Image Dimensions & Caching

- Only **local** images under the site root are inspected. URLs are decoded, stripped of query/fragment, resolved against `base_url` and validated with `realpath()` to block directory traversal and symlink escapes.
- MIME type is verified with PHP Fileinfo and cross-checked with `getimagesize()`. SVG and external/CDN images are skipped; no remote requests are made.
- Existing valid `width` + `height` are never overwritten; a single existing dimension is never used to guess the other.
- All candidate URLs from `srcset` and `<picture><source>` are checked for consistent aspect ratios; if any candidate is unknown or has a different ratio, dimensions are not assigned.
- Metadata (`width`, `height`, `mime`, `type`) is cached in the MODX cache manager under a key containing the resolved path, file size and `mtime`.

## Before & After HTML

**Dimensions + native lazy load**

```html
<!-- Before -->
<div class="content">
    <img src="/assets/images/photo.jpg" alt="Фото">
</div>

<!-- After -->
<div class="content">
    <img src="/assets/images/photo.jpg" alt="Фото" width="1920" height="1280" loading="lazy">
</div>
```

**SVG placeholder**

```html
<!-- Before -->
<div class="content">
    <img src="/assets/images/photo.jpg" alt="Фото">
</div>

<!-- After -->
<div class="content">
    <img src="data:image/svg+xml,%3Csvg..." data-src="/assets/images/photo.jpg"
         data-ho-placeholder="1" width="1920" height="1280" alt="Фото">
</div>
```

## Compatibility & Limitations

Tested target: MODX 3.2, PHP 8.2+. Designed for Fenom templates, MiniShop3 and pThumb output; verify on your own theme before production rollout.

Known v1 limitations:

- Full-document HTML is preserved (whitespace, comments, scripts and styles), but broken/fragmented markup is normalized into a well-formed DOM by the HTML parser.
- External images, CDN URLs, SVG sources and `data:` URIs are never downloaded or measured.
- Placeholder mode intentionally skips `<picture>`, `srcset`/`sizes`, unknown dimensions, existing `loading` and custom `data-src` loaders.
- Manager and connector requests are never processed.

See [docs/readme.txt](core/components/htmloptimizer/docs/readme.txt) for the packaged user manual.

## Development & Testing

```bash
# Install production dependencies (locked)
cd core/components/htmloptimizer && composer install --no-dev

# Build transport package
php _build/build.php

# Run unit tests
composer test
```

The project follows the ModExtra3 layout: `_build/elements/settings.php`, `_build/elements/plugins.php`, `core/components/htmloptimizer/bootstrap.php`, `core/components/htmloptimizer/src/`.

## Contributing

Issues and pull requests are welcome. Please use the repository labels (`bug`, `enhancement`, `performance`, `compatibility`, `documentation`) and include a minimal HTML reproduction for parser or image issues.

## License

[GPL-2.0-or-later](core/components/htmloptimizer/docs/license.txt). Built on [ModExtra3](https://github.com/modx-pro/ModExtra3) by modx-pro.
