<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

// ─────────────────────────────────────────────────────────────────────────────
// wink_content — <wink-content-loader layout="..." id="...">
// ─────────────────────────────────────────────────────────────────────────────
ExtensionUtility::registerPlugin(
    'Wink',
    'WinkContent',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_content.title',
    'EXT:wink/Resources/Public/Icons/wink-content.svg',
    'special',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_content.description',
);

// ─────────────────────────────────────────────────────────────────────────────
// wink_lookup — <wink-lookup>
// ─────────────────────────────────────────────────────────────────────────────
ExtensionUtility::registerPlugin(
    'Wink',
    'WinkLookup',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_lookup.title',
    'EXT:wink/Resources/Public/Icons/wink-lookup.svg',
    'special',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_lookup.description',
);

// ─────────────────────────────────────────────────────────────────────────────
// wink_search — <wink-search-button>
// ─────────────────────────────────────────────────────────────────────────────
ExtensionUtility::registerPlugin(
    'Wink',
    'WinkSearch',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_search.title',
    'EXT:wink/Resources/Public/Icons/wink-search.svg',
    'special',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_search.description',
);

// ─────────────────────────────────────────────────────────────────────────────
// wink_account — <wink-account-button>
// ─────────────────────────────────────────────────────────────────────────────
ExtensionUtility::registerPlugin(
    'Wink',
    'WinkAccount',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_account.title',
    'EXT:wink/Resources/Public/Icons/wink-account.svg',
    'special',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_account.description',
);

// ─────────────────────────────────────────────────────────────────────────────
// wink_itinerary — <wink-itinerary-button>
// ─────────────────────────────────────────────────────────────────────────────
ExtensionUtility::registerPlugin(
    'Wink',
    'WinkItinerary',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_itinerary.title',
    'EXT:wink/Resources/Public/Icons/wink-itinerary.svg',
    'special',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_itinerary.description',
);

// ─────────────────────────────────────────────────────────────────────────────
// wink_cart — <wink-shopping-cart-button>
// ─────────────────────────────────────────────────────────────────────────────
ExtensionUtility::registerPlugin(
    'Wink',
    'WinkCart',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_cart.title',
    'EXT:wink/Resources/Public/Icons/wink-cart.svg',
    'special',
    'LLL:EXT:wink/Resources/Private/Language/locallang_db.xlf:tt_content.wink_cart.description',
);

// ─────────────────────────────────────────────────────────────────────────────
// FlexForm for wink_content (layout type + inventory ID selector)
// ─────────────────────────────────────────────────────────────────────────────
ExtensionManagementUtility::addPiFlexFormValue(
    '*',
    'FILE:EXT:wink/Configuration/FlexForms/WinkContent.xml',
    'wink_WinkContent',
);

// Add FlexForm field to the content element showitem list
$GLOBALS['TCA']['tt_content']['types']['wink_WinkContent']['showitem'] =
    '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,'
    . '--palette--;;general,'
    . '--palette--;;headers,'
    . 'pi_flexform,'
    . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:appearance,'
    . '--palette--;;frames,'
    . '--palette--;;appearanceLinks,'
    . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,'
    . '--palette--;;hidden,'
    . '--palette--;;access';

// Minimal showitem for button-style elements (no extra fields needed)
foreach (['wink_WinkLookup', 'wink_WinkSearch', 'wink_WinkAccount', 'wink_WinkItinerary', 'wink_WinkCart'] as $type) {
    $GLOBALS['TCA']['tt_content']['types'][$type]['showitem'] =
        '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,'
        . '--palette--;;general,'
        . '--palette--;;headers,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:appearance,'
        . '--palette--;;frames,'
        . '--palette--;;appearanceLinks,'
        . '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,'
        . '--palette--;;hidden,'
        . '--palette--;;access';
}
