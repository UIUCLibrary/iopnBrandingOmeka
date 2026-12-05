<?php
namespace IopnBranding;

use IopnBranding\Service\BrandingFactory;
use IopnBranding\Service\CampusFooterFactory;
use IopnBranding\Service\SettingsFactory;

return [
    'view_manager' => [
        'template_path_stack' => [
            __DIR__ . '/../view',
        ],
    ],
    'view_helpers' => [
        'factories' => [
            'branding' => BrandingFactory::class,
        ],
    ],
    'service_manager' => [
        'factories' => [
            Settings::class => SettingsFactory::class,
            CampusFooter::class => CampusFooterFactory::class,
        ],
    ],
];
