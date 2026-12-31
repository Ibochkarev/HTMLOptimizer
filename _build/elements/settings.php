<?php

return [
    'enabled' => [
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'htmloptimizer_main',
    ],
    'debug' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_main',
    ],
    'excluded_resources' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_main',
    ],
    'excluded_templates' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_main',
    ],
    'excluded_contexts' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_main',
    ],

    'images_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'htmloptimizer_images',
    ],
    'dimensions_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'htmloptimizer_images',
    ],
    'lazyload_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'htmloptimizer_images',
    ],
    'lazyload_selector' => [
        'xtype' => 'textfield',
        'value' => '.content img, .article-body img, .gallery img',
        'area' => 'htmloptimizer_images',
    ],
    'lazyload_exclude' => [
        'xtype' => 'textfield',
        'value' => '.no-lazy, .hero img',
        'area' => 'htmloptimizer_images',
    ],
    'placeholder_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_images',
    ],
    'placeholder_color' => [
        'xtype' => 'textfield',
        'value' => '#eeeeee',
        'area' => 'htmloptimizer_images',
    ],

    'cache_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'htmloptimizer_cache',
    ],
    'cache_ttl' => [
        'xtype' => 'numberfield',
        'value' => 86400,
        'area' => 'htmloptimizer_cache',
    ],

    'dry_run' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_main',
    ],
    'diagnostics_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_main',
    ],
];
