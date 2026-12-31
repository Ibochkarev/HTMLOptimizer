<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/components/htmloptimizer/vendor/autoload.php';
require_once __DIR__ . '/../vendor/autoload.php';

if (!class_exists(\MODX\Revolution\modX::class)) {
    require_once __DIR__ . '/Stubs/Modx.php';
}
