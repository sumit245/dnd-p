<?php
/** Site-wide copy as shipped. Admin > Menus & shared text stores changes in cms_global_blocks. */
declare(strict_types=1);

const CMS_SHARED_DEFAULTS = [
    'menus' => [
        'header' => [
            ['label' => 'Home', 'url' => '/#home', 'key' => 'home'],
            ['label' => 'About', 'url' => '/#about', 'key' => 'about'],
            ['label' => 'Services', 'url' => '/#services', 'key' => 'services'],
            ['label' => 'Portfolio', 'url' => '/portfolio', 'key' => 'portfolio'],
            ['label' => 'Blog', 'url' => '/blog/', 'key' => 'blog'],
        ],
        'mobile' => [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Services', 'url' => '/#services'],
            ['label' => 'Portfolio', 'url' => '/portfolio'],
            ['label' => 'Blog', 'url' => '/blog/'],
            ['label' => 'About', 'url' => '/#about'],
        ],
        'cta_label' => 'Scope Your Project',
        'cta_url' => '/#ai-brief',
        'footer_text' => 'Custom ERP, CRM, dashboards, portals, and mobile apps for growing businesses that need clearer operations and long-term technical support.',
        'footer_tagline' => 'Fast · Mobile‑first · Privacy‑respecting',
        'footer' => [
            ['title' => 'Services', 'links' => [
                ['label' => 'ERP & CRM', 'url' => '/services/erp-development/'],
                ['label' => 'Manufacturing ERP', 'url' => '/services/manufacturing-erp/'],
                ['label' => 'HMS, TMS & PMS', 'url' => '/services/industry-systems/'],
                ['label' => 'E‑commerce & Portals', 'url' => '/services/ecommerce/'],
                ['label' => 'Dashboards & Analytics', 'url' => '/services/data-analytics/'],
                ['label' => 'Web & Mobile Apps', 'url' => '/services/web-mobile-apps/'],
                ['label' => 'IoT & Embedded', 'url' => '/services/iot-embedded/'],
            ]],
            ['title' => 'Solutions', 'links' => [
                ['label' => 'ERP Platform', 'url' => '/services/erp-development/'],
                ['label' => 'Manufacturing ERP', 'url' => '/services/manufacturing-erp/'],
                ['label' => 'CRM Platform', 'url' => '/services/erp-development/'],
                ['label' => 'TMS', 'url' => '/services/industry-systems/'],
                ['label' => 'HMS', 'url' => '/services/hospital-management-system/'],
                ['label' => 'Hotel PMS', 'url' => '/services/industry-systems/'],
                ['label' => 'Business Dashboards', 'url' => '/services/data-analytics/'],
            ]],
            ['title' => 'Company', 'links' => [
                ['label' => 'About Us', 'url' => '/#about'],
                ['label' => 'Portfolio', 'url' => '/portfolio'],
                ['label' => 'Case Studies', 'url' => '/#case-studies'],
                ['label' => 'Blog', 'url' => '/blog/'],
                ['label' => 'FAQ', 'url' => '/#faq'],
            ]],
        ],
    ],
    'consent' => [
        'title' => 'Cookies & analytics',
        'text' => 'We use cookies and Google Tag Manager to understand site usage and improve our services. You can accept analytics cookies or continue with essential cookies only.',
        'reject' => 'Essential only',
        'accept' => 'Accept analytics',
    ],
    'blog_cta' => [
        'heading' => 'Turn this idea into a working business system',
        'text' => 'Explore ERP/CRM implementation, industry systems, demos, or generate a quick project estimate.',
        'button1' => 'ERP/CRM Services',
        'url1' => '/services/erp-development/',
        'button2' => 'Get Estimate',
        'url2' => '/#ai-brief',
    ],
    'demo_cta' => [
        'heading' => "See How This Can Work\nFor Your Business",
        'text' => "Every business is different. Book a free 20-minute walkthrough and we'll map our solution exactly to your workflow.",
        'button' => 'Talk to a Product Expert →',
        'button_hms' => 'Book a hospital walkthrough →',
        'note' => 'No commitment. Most clients decide after one call.',
    ],
    'hms_walkthrough' => [
        'heading' => 'Book a walkthrough for your hospital',
        'text' => 'Tell us which workflows you want to see, such as appointments, billing or pharmacy. We’ll email you to arrange a walkthrough. Please don’t include patient information.',
        'button' => 'Request walkthrough',
    ],
];
