--------------------
HTML Optimizer
--------------------
Версия: 1.0.0-pl
Для MODX Revolution 3.x (PHP >= 8.2)
Основа: modx-pro/ModExtra3

--------------------
1. Назначение
--------------------
HTML Optimizer автоматически обрабатывает готовый HTML страниц MODX 3
на событии OnWebPagePrerender перед отправкой посетителю.

Основная задача — оптимизация изображений и предотвращение Layout Shift (CLS)
без изменения шаблонов, чанков и существующей разметки сайта.

--------------------
2. Возможности
--------------------
* Определение размеров локальных растровых изображений (getimagesize + Fileinfo).
* Автоматическое добавление атрибутов width и height.
* Native Lazy Load (loading="lazy") по CSS-селекторам с исключениями.
* Исключение важных изображений из отложенной загрузки.
* Лёгкие inline SVG-заглушки с загрузкой оригинала через IntersectionObserver.
* Кэширование метаданных изображений через штатный кэш MODX.
* Возможность расширения обработки HTML через CSS-селекторы.

--------------------
3. Требования
--------------------
* MODX Revolution 3.0 и новее.
* PHP 8.2 и новее.
* Расширения PHP: dom, libxml, simplexml, fileinfo.
* Composer-зависимости (включены в пакет): voku/simple_html_dom ^5.1,
  symfony/css-selector ^7.4.
* Для SVG-заглушек: браузер с поддержкой IntersectionObserver.

--------------------
4. Установка
--------------------
Установите транспортный пакет htmloptimizer-1.0.0-pl.transport.zip
через «Пакеты» → «Установить пакет» в менеджере MODX.

При сборке из исходников:
  cd Extras/HTMLOptimizer
  php _build/build.php

Пакет создаёт namespace htmloptimizer, категорию HtmlOptimizer, плагин
HtmlOptimizer (событие OnWebPagePrerender) и системные настройки с префиксом
htmloptimizer_. Таблицы БД не создаются.

--------------------
5. Системные настройки
--------------------
Основные:
  htmloptimizer_enabled            — включение дополнения (по умолчанию: да)
  htmloptimizer_debug              — логирование ошибок (по умолчанию: нет)
  htmloptimizer_excluded_resources — ID исключённых ресурсов через запятую
  htmloptimizer_excluded_templates — ID исключённых шаблонов через запятую
  htmloptimizer_excluded_contexts  — ключи исключённых контекстов через запятую

Изображения:
  htmloptimizer_images_enabled    — обработка img (по умолчанию: да)
  htmloptimizer_dimensions_enabled — добавление width/height (по умолчанию: да)
  htmloptimizer_lazyload_enabled  — Native Lazy Load (по умолчанию: да)
  htmloptimizer_lazyload_selector — CSS-селекторы img для Lazy Load
      по умолчанию: .content img, .article-body img, .gallery img
  htmloptimizer_lazyload_exclude  — CSS-селекторы исключений
      по умолчанию: .no-lazy, .hero img
  htmloptimizer_placeholder_enabled — SVG-заглушки (по умолчанию: нет)
  htmloptimizer_placeholder_color — цвет заглушки (по умолчанию: #eeeeee)

Кэш:
  htmloptimizer_cache_enabled — кэширование метаданных (по умолчанию: да)
  htmloptimizer_cache_ttl     — TTL кэша в секундах (по умолчанию: 86400)

--------------------
6. Native Lazy Load
--------------------
Атрибут loading="lazy" добавляется только к изображениям, подходящим под
htmloptimizer_lazyload_selector и не попадающим под исключения:
  .no-lazy, .hero img, img[data-no-optimize], img[fetchpriority="high"]
и пользовательский htmloptimizer_lazyload_exclude.

Существующий атрибут loading никогда не перезаписывается.
Если селектор включения пуст, Lazy Load не применяется.
Первый экран не определяется по порядковому номеру изображения,
fetchpriority="high" не добавляется автоматически.

--------------------
7. SVG Placeholder
--------------------
При включении htmloptimizer_placeholder_enabled подходящие изображения получают
в src компактный inline SVG с тем же соотношением сторон, а исходный URL
сохраняется в data-src.

Подключается единственный файл assets/components/htmloptimizer/js/placeholder.js
(только если есть хотя бы одно обработанное изображение). Он использует
IntersectionObserver и подменяет src оригиналом при приближении к viewport.
При ошибке загрузки заглушка остаётся, элемент получает атрибут
data-ho-placeholder-error.

Native Lazy Load и SVG Placeholder взаимоисключающи для одного изображения.
В первой версии заглушки пропускают <picture>, изображения с srcset/sizes,
с неизвестными размерами, с уже заданным loading или data-src.

--------------------
8. Принцип определения размеров
--------------------
Обрабатываются только локальные изображения внутри корня сайта.
URL декодируется, очищается от query/fragment, сопоставляется с base_url
и проверяется через realpath() на принадлежность разрешённой директории.
MIME проверяется через Fileinfo, размеры — через getimagesize().
SVG и внешние URL/CDN пропускаются, сетевые запросы не выполняются.

Если у изображения уже корректно заданы width и height, они не меняются.
Если задан только один из размеров, второй не угадывается.
Для srcset и <picture> все кандидаты проверяются на одинаковое
соотношение сторон; при расхождении размеры не назначаются.

Метаданные (width, height, mime, type) кэшируются в штатном кэше MODX.
Ключ кэша учитывает путь, размер файла и время изменения (mtime).

--------------------
9. Ограничения
--------------------
* Manager и connector не обрабатываются.
* Не-HTML ответы (JSON, XML, RSS, бинарные) не обрабатываются.
* Некорректная или фрагментарная разметка нормализуется HTML-парсером
  (полные HTML-документы сохраняются без изменения пробелов, комментариев,
  скриптов и стилей).
* Внешние изображения и CDN не скачиваются.
* SVG не измеряются.
* Per-image заявки в БД не выполняются.
