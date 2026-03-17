<?php

// Central sidebar configuration used by sidebar + role permissions.
// Add new menu items here to automatically appear in permissions.
$sidebarMenu = [
    [
        'type' => 'group',
        'label' => 'Dashboards',
        'icon' => 'ti ti-smart-home',
        'children' => [
            [
                'label' => 'Dashboard',
                'url' => 'dashboard.php',
                'key' => 'dashboard'
            ],
        ]
    ],
    [
        'type' => 'group',
        'label' => 'Home Page',
        'icon' => 'ti ti-home',
        'children' => [
            [
                'label' => 'Hero Section',
                'url' => 'manage-hero-list.php',
                'alt_urls' => ['manage-hero-form.php'],
                'key' => 'hero_section'
            ],
            [
                'label' => 'Discover Excellence',
                'url' => 'manage-counting-section-list.php',
                'alt_urls' => ['manage-counting-section-form.php'],
                'key' => 'counting_section'
            ],
            [
                'label' => 'Growth Through Innovation',
                'url' => 'manage-mission-vision-list.php',
                'alt_urls' => ['manage-mission-vision-form.php'],
                'key' => 'mission_vision'
            ],
            [
                'label' => 'Our Services',
                'url' => 'manage-services-list.php',
                'alt_urls' => ['manage-services-form.php'],
                'key' => 'services'
            ],
            [
                'label' => 'Our Products',
                'url' => 'manage-products-list.php',
                'alt_urls' => ['manage-products-form.php'],
                'key' => 'products'
            ],
            [
                'label' => 'Testimonials',
                'url' => 'manage-testimonials-list.php',
                'alt_urls' => ['manage-testimonials-form.php'],
                'key' => 'testimonials'
            ],
            [
                'label' => 'Manage Blog',
                'url' => 'manage-blog-list.php',
                'alt_urls' => ['manage-blog-form.php'],
                'key' => 'blog'
            ],
            [
                'label' => 'Manage Blog Details',
                'url' => 'manage-blog-details-list.php',
                'alt_urls' => ['manage-blog-details-form.php'],
                'key' => 'blog_details'
            ],
            [
                'label' => 'Manage Product Details',
                'url' => 'manage-products-details-list.php',
                'alt_urls' => ['manage-products-details-form.php'],
                'key' => 'product_details'
            ],
            [
                'label' => 'Manage CRM Details',
                'url' => 'manage-sub-product-details-list.php',
                'alt_urls' => ['manage-sub-product-details-form.php'],
                'key' => 'crm_details'
            ],
        ]
    ],
    [
        'type' => 'group',
        'label' => 'About Us',
        'icon' => 'ti ti-layout-sidebar',
        'children' => [
            [
                'label' => 'Manage Accordion',
                'url' => 'manage-about-accordion-list.php',
                'alt_urls' => ['manage-about-accordion-form.php'],
                'key' => 'about_accordion'
            ],
        ]
    ],
    [
        'type' => 'group',
        'label' => 'Portfolio',
        'icon' => 'ti ti-briefcase',
        'children' => [
            [
                'label' => 'Manage Portfolio Category',
                'url' => 'manage-portfolio-category-list.php',
                'alt_urls' => ['manage-portfolio-category-form.php'],
                'key' => 'portfolio_category',
                'icon' => 'ti ti-briefcase',
                'i18n' => 'Manage Portfolio Category'
            ],
            [
                'label' => 'Manage Portfolio',
                'url' => 'manage-portfolio-list.php',
                'alt_urls' => ['manage-portfolio-form.php'],
                'key' => 'portfolio',
                'icon' => 'ti ti-briefcase',
                'i18n' => 'Manage Portfolio'
            ],
            [
                'label' => 'Manage Portfolio Technical Skill',
                'url' => 'manage-technical-skill-list.php',
                'alt_urls' => ['manage-technical-skill-form.php'],
                'key' => 'portfolio_tech_skill',
                'icon' => 'ti ti-briefcase',
                'i18n' => 'Manage Portfolio Technical Skill'
            ],
            [
                'label' => 'Manage Portfolio Details',
                'url' => 'manage-portfolio-details-list.php',
                'alt_urls' => ['manage-portfolio-details-form.php'],
                'key' => 'portfolio_details',
                'icon' => 'ti ti-briefcase',
                'i18n' => 'Manage Portfolio Details'
            ],
        ]
    ],
    [
        'type' => 'group',
        'label' => 'Manage Team',
        'icon' => 'ti ti-users',
        'children' => [
            [
                'label' => 'Our Team',
                'url' => 'manage-team-list.php',
                'alt_urls' => ['manage-team-form.php'],
                'key' => 'team'
            ],
            [
                'label' => 'Our Team Benefits',
                'url' => 'manage-team-benefits-list.php',
                'alt_urls' => ['manage-team-benefits-form.php'],
                'key' => 'team_benefits'
            ],
        ]
    ],
    [
        'type' => 'group',
        'label' => 'Role and Permission',
        'icon' => 'ti ti-lock',
        'children' => [
            [
                'label' => 'Users',
                'url' => 'manage-user-list.php',
                'alt_urls' => ['manage-user-form.php'],
                'key' => 'users'
            ],
            [
                'label' => 'Roles',
                'url' => 'manage-role-list.php',
                'alt_urls' => ['manage-role-form.php', 'manage-role-permission.php'],
                'key' => 'roles'
            ],
         
        ]
    ],
    [
        'type' => 'item',
        'label' => 'Manage Career',
        'icon' => 'ti ti-building-community',
        'url' => 'manage-career-list.php',
        'alt_urls' => ['manage-career-form.php'],
        'key' => 'career',
        'i18n' => 'Manage Career'
    ],
    [
        'type' => 'item',
        'label' => 'Manage Reviews',
        'icon' => 'ti ti ti-star',
        'url' => 'manage-reviews-list.php',
        'alt_urls' => ['manage-reviews-form.php'],
        'key' => 'reviews',
        'i18n' => 'Manage Reviews'
    ],
    [
        'type' => 'item',
        'label' => 'Manage Inquiry',
        'icon' => 'ti ti-message-question',
        'url' => 'manage-inquiry-list.php',
        'alt_urls' => [],
        'key' => 'inquiry',
        'i18n' => 'Manage Inquiry'
    ],
    [
        'type' => 'item',
        'label' => 'Manage Project Inquiry',
        'icon' => 'ti ti-message-plus',
        'url' => 'manage-project-inquiry-list.php',
        'alt_urls' => [],
        'key' => 'project_inquiry',
        'i18n' => 'Manage Project Inquiry'
    ],
    [
        'type' => 'item',
        'label' => 'Manage Subscribers',
        'icon' => 'ti ti-mail',
        'url' => 'manage-subscribers-list.php',
        'alt_urls' => [],
        'key' => 'subscribers',
        'i18n' => 'Manage Subscribers'
    ],

];
