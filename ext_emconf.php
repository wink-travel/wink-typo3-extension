<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Wink Travel Web Components',
    'description' => 'Integrates Wink Travel web components (elements.wink.travel) into TYPO3 sites. Provides content elements for booking, search, account, itinerary, cart, and lookup widgets.',
    'category' => 'plugin',
    'author' => 'Wink Travel',
    'author_email' => 'dev@wink.travel',
    'author_company' => 'Wink Travel',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.0.0-13.99.99',
            'php' => '8.2.0-0.0.0',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
