<?php

$_lang['area_htmloptimizer_main'] = 'Основные';
$_lang['area_htmloptimizer_images'] = 'Изображения';
$_lang['area_htmloptimizer_cache'] = 'Кэш';

$_lang['setting_htmloptimizer_enabled'] = 'Включить HTML Optimizer';
$_lang['setting_htmloptimizer_enabled_desc'] = 'Включить или отключить обработку HTML перед отправкой страницы посетителю.';

$_lang['setting_htmloptimizer_debug'] = 'Отладочное логирование';
$_lang['setting_htmloptimizer_debug_desc'] = 'Записывать ошибки обработки в журнал MODX. Рекомендуется включать только при разработке.';

$_lang['setting_htmloptimizer_excluded_resources'] = 'Исключённые ресурсы';
$_lang['setting_htmloptimizer_excluded_resources_desc'] = 'ID ресурсов через запятую, которые не нужно обрабатывать.';

$_lang['setting_htmloptimizer_excluded_templates'] = 'Исключённые шаблоны';
$_lang['setting_htmloptimizer_excluded_templates_desc'] = 'ID шаблонов через запятую, ресурсы с которыми не нужно обрабатывать.';

$_lang['setting_htmloptimizer_excluded_contexts'] = 'Исключённые контексты';
$_lang['setting_htmloptimizer_excluded_contexts_desc'] = 'Ключи контекстов через запятую (например, mgr, ru), которые не нужно обрабатывать.';

$_lang['setting_htmloptimizer_images_enabled'] = 'Обработка изображений';
$_lang['setting_htmloptimizer_images_enabled_desc'] = 'Включить обработку тегов img: размеры, Lazy Load и SVG-заглушки.';

$_lang['setting_htmloptimizer_dimensions_enabled'] = 'Автоматические размеры';
$_lang['setting_htmloptimizer_dimensions_enabled_desc'] = 'Добавлять атрибуты width и height для локальных изображений с известными размерами.';

$_lang['setting_htmloptimizer_lazyload_enabled'] = 'Native Lazy Load';
$_lang['setting_htmloptimizer_lazyload_enabled_desc'] = 'Добавлять атрибут loading="lazy" изображениям, подходящим под селектор включения.';

$_lang['setting_htmloptimizer_lazyload_selector'] = 'Селектор включения Lazy Load';
$_lang['setting_htmloptimizer_lazyload_selector_desc'] = 'CSS-селекторы img через запятую, для которых добавлять loading="lazy". Если пусто, Lazy Load не применяется.';

$_lang['setting_htmloptimizer_lazyload_exclude'] = 'Селектор исключений Lazy Load';
$_lang['setting_htmloptimizer_lazyload_exclude_desc'] = 'CSS-селекторы через запятую для изображений, которые нельзя откладывать (например, .no-lazy, .hero img).';

$_lang['setting_htmloptimizer_placeholder_enabled'] = 'SVG-заглушки';
$_lang['setting_htmloptimizer_placeholder_enabled_desc'] = 'Подменять src лёгкой SVG-заглушкой с загрузкой оригинала через IntersectionObserver. Исключает Native Lazy Load для обработанных изображений.';

$_lang['setting_htmloptimizer_placeholder_color'] = 'Цвет заглушки';
$_lang['setting_htmloptimizer_placeholder_color_desc'] = 'Цвет заливки SVG-заглушки в формате #rrggbb или CSS-имени цвета.';

$_lang['setting_htmloptimizer_cache_enabled'] = 'Кэширование размеров';
$_lang['setting_htmloptimizer_cache_enabled_desc'] = 'Кэшировать размеры и MIME локальных изображений через штатный кэш MODX.';

$_lang['setting_htmloptimizer_cache_ttl'] = 'Время жизни кэша (секунд)';
$_lang['setting_htmloptimizer_cache_ttl_desc'] = 'TTL записей кэша метаданных изображений. Ключ кэша дополнительно учитывает размер и время изменения файла.';

$_lang['setting_htmloptimizer_dry_run'] = 'Режим диагностики (Dry Run)';
$_lang['setting_htmloptimizer_dry_run_desc'] = 'Анализировать HTML и собирать диагностику без изменения итогового HTML.';

$_lang['setting_htmloptimizer_diagnostics_enabled'] = 'Диагностика';
$_lang['setting_htmloptimizer_diagnostics_enabled_desc'] = 'Собирать метрики обработки. Подробный режим по умолчанию выключен.';
