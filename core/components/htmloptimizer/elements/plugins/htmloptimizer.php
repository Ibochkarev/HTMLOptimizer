<?php

declare(strict_types=1);

/** @var \MODX\Revolution\modX $modx */

if (($modx->event->name ?? '') !== 'OnWebPagePrerender') {
    return;
}

if (!isset($modx->services) || !$modx->services->has('HtmlOptimizer') || !isset($modx->resource)) {
    return;
}

$output = &$modx->resource->_output;

if (!is_string($output) || $output === '') {
    return;
}

/** @var \HtmlOptimizer\HtmlOptimizer $htmlOptimizer */
$htmlOptimizer = $modx->services->get('HtmlOptimizer');
$output = $htmlOptimizer->process($output);