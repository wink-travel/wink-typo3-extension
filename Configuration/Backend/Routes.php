<?php

declare(strict_types=1);

use WinkTravel\Wink\Controller\BackendController;

/**
 * Backend module route definitions for the Wink Travel extension.
 *
 * TYPO3 13 uses attribute-based module registration via PHP attributes
 * in the controller class (see BackendController.php). This file registers
 * any additional AJAX or standalone routes that are not covered by the
 * module registration attributes.
 */
return [
    // AJAX route: fetch available inventory layouts from Wink API (used in FlexForm JS)
    'wink_layouts_ajax' => [
        'path' => '/wink/layouts',
        'target' => BackendController::class . '::listLayoutsAction',
    ],

    // AJAX route: verify API credentials entered in the backend module
    'wink_verify_credentials' => [
        'path' => '/wink/verify-credentials',
        'target' => BackendController::class . '::verifyCredentialsAction',
    ],
];
