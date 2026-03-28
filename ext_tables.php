<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (): void {
    // Register backend module styles (loaded in backend context)
    ExtensionManagementUtility::addLLrefForTCAdescr(
        'tx_wink_domain_model_config',
        'EXT:wink/Resources/Private/Language/locallang_csh_txwink.xlf'
    );
})();
