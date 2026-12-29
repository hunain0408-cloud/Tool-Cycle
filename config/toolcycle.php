<?php

return [
    // Host name of the admin panel, e.g. admin.example.com. When empty, the panel is at /admin.
    'admin_domain' => env('ADMIN_DOMAIN'),

    // When true, an administrator also enters a code from their email to log in.
    'admin_two_factor' => env('ADMIN_TWO_FACTOR', false),

    // Accounts and sample data created by the database seeder.
    'admin_email' => env('ADMIN_EMAIL', 'admin@toolcycle.test'),
    'seed_password' => env('SEED_PASSWORD'),
    'seed_demo' => env('SEED_DEMO', true),

    // Shown on the site when set.
    'contact_email' => env('CONTACT_EMAIL'),

    // Bootstrap icon for each category.
    'category_icons' => [
        'power-tools' => 'lightning-charge', 'hand-tools' => 'hammer', 'electrical-tools' => 'plug', 'plumbing-tools' => 'droplet',
        'carpentry-tools' => 'nut', 'workshop-tools' => 'gear-wide-connected', 'gardening-tools' => 'flower1', 'measuring-tools' => 'rulers',
    ],

    // Icon choices shown in the admin category manager.
    'category_icon_choices' => [
        'tools' => 'General Tools',
        'lightning-charge' => 'Power Tools',
        'hammer' => 'Hand Tools',
        'plug' => 'Electrical Tools',
        'droplet' => 'Plumbing Tools',
        'nut' => 'Carpentry & Fasteners',
        'gear-wide-connected' => 'Workshop & Machinery',
        'flower1' => 'Gardening Tools',
        'rulers' => 'Measuring Tools',
        'wrench' => 'Wrenches & Automotive',
        'book' => 'School & Stationery Tools',
        'box-seam' => 'Tool Kits & Storage',
    ],

    'cities' => ['Karachi', 'Lahore', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Hyderabad', 'Multan', 'Peshawar', 'Quetta', 'Sialkot'],

    // Well-known temporary email providers that may not register.
    'blocked_email_domains' => [
        '10minutemail.com', 'dispostable.com', 'fakeinbox.com', 'getnada.com', 'grr.la', 'guerrillamail.com',
        'maildrop.cc', 'mailinator.com', 'mailnesia.com', 'mintemail.com', 'moakt.com', 'mohmal.com', 'mytemp.email',
        'sharklasers.com', 'temp-mail.io', 'temp-mail.org', 'tempail.com', 'tempmail.com', 'throwawaymail.com',
        'trashmail.com', 'yopmail.com',
    ],
];
