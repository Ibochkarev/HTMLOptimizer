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

    'priority_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_images',
    ],
    'priority_selector' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_images',
    ],
    'eager_selector' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_images',
    ],
    'low_priority_selector' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_images',
    ],

    'iframe_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_images',
    ],
    'iframe_lazyload_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'htmloptimizer_images',
    ],
    'iframe_lazyload_selector' => [
        'xtype' => 'textfield',
        'value' => 'iframe',
        'area' => 'htmloptimizer_images',
    ],
    'iframe_lazyload_exclude' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_images',
    ],

    'media_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_images',
    ],

    'resource_hints_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_main',
    ],
    'resource_hints' => [
        'xtype' => 'textarea',
        'value' => '',
        'area' => 'htmloptimizer_main',
    ],

    'dynamic_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_main',
    ],

    'blur_placeholder_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_images',
    ],
    'blur_placeholder_size' => [
        'xtype' => 'numberfield',
        'value' => 16,
        'area' => 'htmloptimizer_images',
    ],

    'content_visibility_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_main',
    ],
    'content_visibility_selector' => [
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'htmloptimizer_main',
    ],
    'content_visibility_intrinsic_size' => [
        'xtype' => 'textfield',
        'value' => '0 500px',
        'area' => 'htmloptimizer_main',
    ],

    'speculation_rules_enabled' => [
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'htmloptimizer_main',
    ],
    'speculation_rules' => [
        'xtype' => 'textarea',
        'value' => '',
        'area' => 'htmloptimizer_main',
    ],
];
