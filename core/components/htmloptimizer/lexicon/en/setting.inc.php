<?php

$_lang['area_htmloptimizer_main'] = 'Main';
$_lang['area_htmloptimizer_images'] = 'Images';
$_lang['area_htmloptimizer_cache'] = 'Cache';

$_lang['setting_htmloptimizer_enabled'] = 'Enable HTML Optimizer';
$_lang['setting_htmloptimizer_enabled_desc'] = 'Enable or disable HTML processing before the page is sent to the visitor.';
$_lang['setting_htmloptimizer_debug'] = 'Debug logging';
$_lang['setting_htmloptimizer_debug_desc'] = 'Log processing errors to the MODX log. Recommended only during development.';
$_lang['setting_htmloptimizer_excluded_resources'] = 'Excluded resources';
$_lang['setting_htmloptimizer_excluded_resources_desc'] = 'Comma-separated resource IDs that should not be processed.';
$_lang['setting_htmloptimizer_excluded_templates'] = 'Excluded templates';
$_lang['setting_htmloptimizer_excluded_templates_desc'] = 'Comma-separated template IDs whose resources should not be processed.';
$_lang['setting_htmloptimizer_excluded_contexts'] = 'Excluded contexts';
$_lang['setting_htmloptimizer_excluded_contexts_desc'] = 'Comma-separated context keys that should not be processed (e.g. mgr, ru).';

$_lang['setting_htmloptimizer_images_enabled'] = 'Image processing';
$_lang['setting_htmloptimizer_images_enabled_desc'] = 'Enable processing of img tags: dimensions, Lazy Load and SVG placeholders.';
$_lang['setting_htmloptimizer_dimensions_enabled'] = 'Automatic dimensions';
$_lang['setting_htmloptimizer_dimensions_enabled_desc'] = 'Add width and height attributes for local images with known dimensions.';
$_lang['setting_htmloptimizer_lazyload_enabled'] = 'Native Lazy Load';
$_lang['setting_htmloptimizer_lazyload_enabled_desc'] = 'Add loading="lazy" to images matching the include selector.';
$_lang['setting_htmloptimizer_lazyload_selector'] = 'Lazy Load include selector';
$_lang['setting_htmloptimizer_lazyload_selector_desc'] = 'Comma-separated CSS selectors for img tags that should receive loading="lazy". Empty disables Lazy Load.';
$_lang['setting_htmloptimizer_lazyload_exclude'] = 'Lazy Load exclude selector';
$_lang['setting_htmloptimizer_lazyload_exclude_desc'] = 'Comma-separated CSS selectors for images that must not be deferred (e.g. .no-lazy, .hero img).';
$_lang['setting_htmloptimizer_placeholder_enabled'] = 'SVG placeholders';
$_lang['setting_htmloptimizer_placeholder_enabled_desc'] = 'Replace src with a lightweight inline SVG and load the original via IntersectionObserver. Disables Native Lazy Load for processed images.';
$_lang['setting_htmloptimizer_placeholder_color'] = 'Placeholder color';
$_lang['setting_htmloptimizer_placeholder_color_desc'] = 'Fill color of the SVG placeholder in #rrggbb or a CSS color name.';

$_lang['setting_htmloptimizer_cache_enabled'] = 'Cache dimensions';
$_lang['setting_htmloptimizer_cache_enabled_desc'] = 'Cache metadata of local images through the native MODX cache.';
$_lang['setting_htmloptimizer_cache_ttl'] = 'Cache TTL (seconds)';
$_lang['setting_htmloptimizer_cache_ttl_desc'] = 'TTL of cached image metadata. The cache key also includes file size and modification time.';

$_lang['setting_htmloptimizer_dry_run'] = 'Dry run (diagnostics)';
$_lang['setting_htmloptimizer_dry_run_desc'] = 'Analyze HTML and collect diagnostics without modifying the final HTML.';

$_lang['setting_htmloptimizer_diagnostics_enabled'] = 'Diagnostics';
$_lang['setting_htmloptimizer_diagnostics_enabled_desc'] = 'Collect processing metrics. Detailed mode is disabled by default.';

$_lang['setting_htmloptimizer_priority_enabled'] = 'Priority Loading';
$_lang['setting_htmloptimizer_priority_enabled_desc'] = 'Enable image loading priority management.';
$_lang['setting_htmloptimizer_priority_selector'] = 'High priority selector';
$_lang['setting_htmloptimizer_priority_selector_desc'] = 'CSS selectors for img tags that receive fetchpriority="high".';
$_lang['setting_htmloptimizer_eager_selector'] = 'Eager loading selector';
$_lang['setting_htmloptimizer_eager_selector_desc'] = 'CSS selectors for img tags that receive loading="eager".';
$_lang['setting_htmloptimizer_low_priority_selector'] = 'Low priority selector';
$_lang['setting_htmloptimizer_low_priority_selector_desc'] = 'CSS selectors for img tags that receive fetchpriority="low" (explicit only).';

$_lang['setting_htmloptimizer_iframe_enabled'] = 'Iframe processing';
$_lang['setting_htmloptimizer_iframe_enabled_desc'] = 'Enable iframe processing: Native Lazy Load and dimension checks.';
$_lang['setting_htmloptimizer_iframe_lazyload_enabled'] = 'Lazy Load for iframes';
$_lang['setting_htmloptimizer_iframe_lazyload_enabled_desc'] = 'Add loading="lazy" to eligible iframes.';
$_lang['setting_htmloptimizer_iframe_lazyload_selector'] = 'Iframe Lazy Load include selector';
$_lang['setting_htmloptimizer_iframe_lazyload_selector_desc'] = 'CSS selectors for iframes to lazy-load.';
$_lang['setting_htmloptimizer_iframe_lazyload_exclude'] = 'Iframe Lazy Load exclude selector';
$_lang['setting_htmloptimizer_iframe_lazyload_exclude_desc'] = 'CSS selectors for iframes that must not be deferred.';

$_lang['setting_htmloptimizer_media_enabled'] = 'Media processing';
$_lang['setting_htmloptimizer_media_enabled_desc'] = 'Enable width/height and poster checks for video.';

$_lang['setting_htmloptimizer_resource_hints_enabled'] = 'Resource Hints';
$_lang['setting_htmloptimizer_resource_hints_enabled_desc'] = 'Enable managed generation of preconnect/dns-prefetch/preload/prefetch.';
$_lang['setting_htmloptimizer_resource_hints'] = 'Resource Hints (JSON)';
$_lang['setting_htmloptimizer_resource_hints_desc'] = 'JSON array of objects: rel, href, as, type, crossorigin, etc.';

$_lang['setting_htmloptimizer_dynamic_enabled'] = 'Dynamic processing';
$_lang['setting_htmloptimizer_dynamic_enabled_desc'] = 'Inject a MutationObserver for dynamically added elements.';

$_lang['setting_htmloptimizer_blur_placeholder_enabled'] = 'Blur Placeholder';
$_lang['setting_htmloptimizer_blur_placeholder_enabled_desc'] = 'Generate a small blurred image placeholder (requires GD).';
$_lang['setting_htmloptimizer_blur_placeholder_size'] = 'Blur Placeholder size';
$_lang['setting_htmloptimizer_blur_placeholder_size_desc'] = 'Size (px) of the generated blurred placeholder.';

$_lang['setting_htmloptimizer_content_visibility_enabled'] = 'Content Visibility';
$_lang['setting_htmloptimizer_content_visibility_enabled_desc'] = 'Generate content-visibility CSS for specified sections.';
$_lang['setting_htmloptimizer_content_visibility_selector'] = 'Content Visibility selectors';
$_lang['setting_htmloptimizer_content_visibility_selector_desc'] = 'CSS selectors for sections to receive content-visibility: auto.';
$_lang['setting_htmloptimizer_content_visibility_intrinsic_size'] = 'contain-intrinsic-size';
$_lang['setting_htmloptimizer_content_visibility_intrinsic_size_desc'] = 'Value of contain-intrinsic-size (e.g. 0 500px).';

$_lang['setting_htmloptimizer_speculation_rules_enabled'] = 'Speculation Rules';
$_lang['setting_htmloptimizer_speculation_rules_enabled_desc'] = 'Enable the Speculation Rules API module (safe URLs only).';
$_lang['setting_htmloptimizer_speculation_rules'] = 'Speculation Rules (JSON)';
$_lang['setting_htmloptimizer_speculation_rules_desc'] = 'JSON rules for <script type="speculationrules">.';