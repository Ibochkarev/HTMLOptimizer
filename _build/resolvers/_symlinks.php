<?php

/** @var xPDOTransport $transport */
/** @var array $options */
/** @var modX $modx */
if ($transport->xpdo) {
    $modx = $transport->xpdo;

    $dev = MODX_BASE_PATH . 'Extras/HtmlOptimizer/';
    /** @var xPDOCacheManager $cache */
    $cache = $modx->getCacheManager();
    if (file_exists($dev) && $cache) {
        if (!is_link($dev . 'assets/components/htmloptimizer')) {
            $cache->deleteTree(
                $dev . 'assets/components/htmloptimizer/',
                ['deleteTop' => true, 'skipDirs' => false, 'extensions' => []]
            );
            symlink(MODX_ASSETS_PATH . 'components/htmloptimizer/', $dev . 'assets/components/htmloptimizer');
        }
        if (!is_link($dev . 'core/components/htmloptimizer')) {
            $cache->deleteTree(
                $dev . 'core/components/htmloptimizer/',
                ['deleteTop' => true, 'skipDirs' => false, 'extensions' => []]
            );
            symlink(MODX_CORE_PATH . 'components/htmloptimizer/', $dev . 'core/components/htmloptimizer');
        }
    }
}

return true;
