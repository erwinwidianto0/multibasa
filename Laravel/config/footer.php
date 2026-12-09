<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Storefront Site Footer Navigation Configuration
    |--------------------------------------------------------------------------
    |
    | Single source of truth for storefront footer links so labels, routes, and
    | external standards links stay consistent across every public page without
    | accidental duplicate destinations.
    |
    */
    'product_links' => [
        ['route' => 'home', 'label' => 'nav.home'],
        ['route' => 'features', 'label' => 'footer.tech_features'],
        ['route' => 'pricing', 'label' => 'footer.license_plans'],
        [
            'config_url' => 'services.multibasa.wp_org_url',
            'fallback_url' => 'https://wordpress.org/plugins/multibasa/',
            'label' => 'footer.download_free',
            'external' => true,
        ],
        ['route' => 'pricing', 'fragment' => 'agency', 'label' => 'footer.agency_lifetime'],
    ],

    'guide_links' => [
        ['slug' => 'quickstart-instalasi', 'fallback_route' => 'docs', 'fallback_fragment' => null, 'label' => 'footer.quickstart'],
        ['slug' => 'byok-konfigurasi-ai', 'fallback_route' => 'features', 'fallback_fragment' => 'ai-translation', 'label' => 'footer.byok_setup'],
        ['slug' => 'seo-hreflang-sitemaps', 'fallback_route' => 'features', 'fallback_fragment' => 'multilingual-seo', 'label' => 'footer.seo_rtl'],
        ['slug' => 'gettext-theme-plugin', 'fallback_route' => 'features', 'fallback_fragment' => 'theme-plugin-translation', 'label' => 'footer.gettext_compile'],
    ],

    'legal_links' => [
        ['route' => 'privacy', 'label' => 'footer.privacy_policy', 'external' => false],
        ['route' => 'terms', 'label' => 'footer.terms_of_service', 'external' => false],
        [
            'url' => 'https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/',
            'label' => 'footer.wp_compliance',
            'external' => true,
        ],
    ],
];
