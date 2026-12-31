--------------------
HTML Optimizer
--------------------
Version: 1.0.0-pl
For MODX Revolution 3.x (PHP >= 8.2)
Based on: modx-pro/ModExtra3

--------------------
1. Purpose
--------------------
HTML Optimizer automatically processes the finished HTML of MODX 3 pages
on the OnWebPagePrerender event before it is sent to the visitor.

Its primary goal is image optimization and prevention of Layout Shift (CLS)
without changing templates, chunks or existing markup.

--------------------
2. Features
--------------------
* Detects dimensions of local raster images (getimagesize() + Fileinfo).
* Automatically adds width and height attributes.
* Native Lazy Load (loading="lazy") driven by CSS selectors with exclusions.
* Excludes important images from deferred loading.
* Lightweight inline SVG placeholders loaded via IntersectionObserver.
* Caches image metadata through the native MODX cache manager.
* Extensible HTML processing via CSS selectors.

--------------------
3. Requirements
--------------------
* MODX Revolution 3.0 or newer.
* PHP 8.2 or newer.
* PHP extensions: dom, libxml, simplexml, fileinfo.
* Composer dependencies (bundled in the package): voku/simple_html_dom ^5.1,
  symfony/css-selector ^7.4.
* For SVG placeholders: a browser with IntersectionObserver support.

--------------------
4. Installation
--------------------
Install the transport package htmloptimizer-1.0.0-pl.transport.zip
via "Packages" -> "Install Package" in the MODX Manager.

Building from source:
  cd Extras/HTMLOptimizer
  php _build/build.php

The package creates the namespace htmloptimizer, the HtmlOptimizer category,
the HtmlOptimizer plugin (OnWebPagePrerender event) and system settings
with the htmloptimizer_ prefix. No database tables are created.

--------------------
5. System settings
--------------------
Main:
  htmloptimizer_enabled            - enable the extra (default: yes)
  htmloptimizer_debug              - error logging (default: no)
  htmloptimizer_excluded_resources - comma-separated resource IDs to skip
  htmloptimizer_excluded_templates - comma-separated template IDs to skip
  htmloptimizer_excluded_contexts  - comma-separated context keys to skip

Images:
  htmloptimizer_images_enabled     - process img tags (default: yes)
  htmloptimizer_dimensions_enabled - add width/height (default: yes)
  htmloptimizer_lazyload_enabled   - Native Lazy Load (default: yes)
  htmloptimizer_lazyload_selector  - CSS selectors for lazy-loaded img
      default: .content img, .article-body img, .gallery img
  htmloptimizer_lazyload_exclude   - CSS selectors to exclude
      default: .no-lazy, .hero img
  htmloptimizer_placeholder_enabled - SVG placeholders (default: no)
  htmloptimizer_placeholder_color  - placeholder color (default: #eeeeee)

Cache:
  htmloptimizer_cache_enabled - cache image metadata (default: yes)
  htmloptimizer_cache_ttl     - cache TTL in seconds (default: 86400)

--------------------
6. Native Lazy Load
--------------------
The loading="lazy" attribute is added only to images matching
htmloptimizer_lazyload_selector and not matching the exclusions:
  .no-lazy, .hero img, img[data-no-optimize], img[fetchpriority="high"]
and the user-defined htmloptimizer_lazyload_exclude.

An existing loading attribute is never overwritten.
If the include selector is empty, Lazy Load is not applied.
The first viewport is not detected by image order, and fetchpriority="high"
is never added automatically.

--------------------
7. SVG Placeholder
--------------------
When htmloptimizer_placeholder_enabled is on, eligible images receive a
compact inline SVG with the same aspect ratio in src, while the original
URL is preserved in data-src.

A single file assets/components/htmloptimizer/js/placeholder.js is injected
(only if at least one image was processed). It uses IntersectionObserver and
swaps src back to the original when the image approaches the viewport.
On load failure the placeholder stays and the element receives the
data-ho-placeholder-error attribute.

Native Lazy Load and SVG Placeholder are mutually exclusive per image.
In v1 placeholders skip <picture>, images with srcset/sizes, unknown
dimensions, images with an existing loading or data-src attribute.

--------------------
8. Dimensions detection
--------------------
Only local images inside the site root are processed.
The URL is decoded, stripped of query/fragment, matched against base_url
and validated with realpath() for membership in the allowed directory.
MIME is checked via Fileinfo, dimensions via getimagesize().
SVG and external/CDN URLs are skipped; no network requests are made.

Existing valid width and height are never overwritten.
If only one dimension is present, the other is never guessed.
For srcset and <picture> all candidates are checked for the same aspect
ratio; on mismatch dimensions are not assigned.

Metadata (width, height, mime, type) is cached in the native MODX cache.
The cache key accounts for path, file size and modification time (mtime).

--------------------
9. Limitations
--------------------
* Manager and connector requests are not processed.
* Non-HTML responses (JSON, XML, RSS, binary) are not processed.
* Malformed or fragmented markup is normalized by the HTML parser
  (full HTML documents keep their whitespace, comments, scripts and styles).
* External images and CDN URLs are never downloaded.
* SVG images are not measured.
* No per-image database queries are performed.