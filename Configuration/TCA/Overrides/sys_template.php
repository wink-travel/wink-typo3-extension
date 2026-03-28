<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

// Add static TypoScript template to the template selector in the backend
ExtensionManagementUtility::addStaticFile(
    'wink',
    'Configuration/TypoScript',
    'Wink Travel Web Components',
);
