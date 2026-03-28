<?php

declare(strict_types=1);

use WinkTravel\Wink\Controller\FrontendController;
use TYPO3\CMS\Core\Cache\Backend\FileBackend;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

(static function (): void {
    // Register frontend plugins for each content element type
    ExtensionUtility::configurePlugin(
        'Wink',
        'WinkContent',
        [FrontendController::class => 'content'],
        [],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,
    );

    ExtensionUtility::configurePlugin(
        'Wink',
        'WinkLookup',
        [FrontendController::class => 'lookup'],
        [],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,
    );

    ExtensionUtility::configurePlugin(
        'Wink',
        'WinkSearch',
        [FrontendController::class => 'search'],
        [],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,
    );

    ExtensionUtility::configurePlugin(
        'Wink',
        'WinkAccount',
        [FrontendController::class => 'account'],
        [],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,
    );

    ExtensionUtility::configurePlugin(
        'Wink',
        'WinkItinerary',
        [FrontendController::class => 'itinerary'],
        [],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,
    );

    ExtensionUtility::configurePlugin(
        'Wink',
        'WinkCart',
        [FrontendController::class => 'cart'],
        [],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,
    );

    // Register SVG icons
    $iconRegistry = GeneralUtility::makeInstance(IconRegistry::class);
    $iconRegistry->registerIcon(
        'wink-extension',
        SvgIconProvider::class,
        ['source' => 'EXT:wink/Resources/Public/Icons/Extension.svg'],
    );
    $iconRegistry->registerIcon(
        'wink-content',
        SvgIconProvider::class,
        ['source' => 'EXT:wink/Resources/Public/Icons/wink-content.svg'],
    );
    $iconRegistry->registerIcon(
        'wink-lookup',
        SvgIconProvider::class,
        ['source' => 'EXT:wink/Resources/Public/Icons/wink-lookup.svg'],
    );
    $iconRegistry->registerIcon(
        'wink-search',
        SvgIconProvider::class,
        ['source' => 'EXT:wink/Resources/Public/Icons/wink-search.svg'],
    );
    $iconRegistry->registerIcon(
        'wink-account',
        SvgIconProvider::class,
        ['source' => 'EXT:wink/Resources/Public/Icons/wink-account.svg'],
    );
    $iconRegistry->registerIcon(
        'wink-itinerary',
        SvgIconProvider::class,
        ['source' => 'EXT:wink/Resources/Public/Icons/wink-itinerary.svg'],
    );
    $iconRegistry->registerIcon(
        'wink-cart',
        SvgIconProvider::class,
        ['source' => 'EXT:wink/Resources/Public/Icons/wink-cart.svg'],
    );

    // Register caching configuration for Wink API responses
    if (!isset($GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['wink_api'])) {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['wink_api'] = [
            'frontend' => VariableFrontend::class,
            'backend' => FileBackend::class,
            'options' => [
                'defaultLifetime' => 3600,
            ],
            'groups' => ['pages', 'all'],
        ];
    }
})();
