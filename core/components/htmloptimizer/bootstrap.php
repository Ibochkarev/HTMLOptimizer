<?php

declare(strict_types=1);

/**
 * @var \MODX\Revolution\modX $modx
 * @var array $namespace
 */

$autoload = $namespace['path'] . 'vendor/autoload.php';
if (is_readable($autoload)) {
    require_once $autoload;
}

if (!isset($modx->services) || !class_exists(\HtmlOptimizer\HtmlOptimizer::class)) {
    return;
}

if (!$modx->services->has('HtmlOptimizer')) {
    $modx->services->add('HtmlOptimizer', function () use ($modx) {
        return new \HtmlOptimizer\HtmlOptimizer($modx);
    });
}
