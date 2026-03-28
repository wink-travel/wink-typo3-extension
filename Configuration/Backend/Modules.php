<?php

declare(strict_types=1);

use WinkTravel\Wink\Controller\BackendController;

/**
 * TYPO3 13 backend module registration.
 *
 * This replaces the old ExtensionManagementUtility::addModule() / ext_tables.php
 * approach. The module is registered declaratively here and the controller is
 * annotated with #[AsController] to handle routing automatically.
 *
 * After adding or changing this file, flush the TYPO3 caches:
 *   vendor/bin/typo3 cache:flush
 */
return [
    'wink' => [
        'parent'       => 'tools',
        'position'     => ['after' => 'tools_extensionmanager'],
        'access'       => 'admin',
        'workspaces'   => 'live',
        'iconIdentifier' => 'wink-extension',
        'labels'       => 'LLL:EXT:wink/Resources/Private/Language/locallang_mod.xlf',
        'routes'       => [
            '_default' => [
                'target' => BackendController::class . '::indexAction',
            ],
        ],
    ],
];
