<?php

declare(strict_types=1);

namespace WinkTravel\Wink\DataProcessing;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Service\FlexFormService;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use WinkTravel\Wink\Service\WinkApiService;

/**
 * WinkLayoutProcessor
 *
 * A TYPO3 DataProcessor that:
 *   1. Parses the wink_content FlexForm data into a structured array.
 *   2. Optionally fetches the list of available inventory layouts from the
 *      Wink API (so Fluid templates can render a human-readable layout name).
 *
 * TypoScript configuration example:
 *
 *   dataProcessing {
 *       10 = WinkTravel\Wink\DataProcessing\WinkLayoutProcessor
 *       10 {
 *           as = winkLayouts
 *       }
 *   }
 */
final class WinkLayoutProcessor implements DataProcessorInterface
{
    public function __construct(
        private readonly WinkApiService $winkApiService,
        private readonly FlexFormService $flexFormService,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData,
    ): array {
        $variableName = $cObj->stdWrapValue('as', $processorConfiguration, 'winkLayouts');

        // ── 1. Parse FlexForm settings ────────────────────────────────────────
        $flexFormData = [];
        $rawFlexForm  = $processedData['data']['pi_flexform'] ?? '';

        if (is_string($rawFlexForm) && $rawFlexForm !== '') {
            $parsed = $this->flexFormService->convertFlexFormContentToArray($rawFlexForm);
            $flexFormData = $parsed['settings'] ?? [];
        }

        $processedData['winkSettings'] = [
            'layoutType'        => (string)($flexFormData['layoutType'] ?? ''),
            'inventoryId'       => (string)($flexFormData['inventoryId'] ?? ''),
            'channelInventoryId' => (string)($flexFormData['channelInventoryId'] ?? ''),
            'theme'             => (string)($flexFormData['theme'] ?? ''),
        ];

        // ── 2. Fetch layout list (best-effort; silently fail on API errors) ────
        $layouts = [];
        try {
            $layouts = $this->winkApiService->getInventoryLayouts();
        } catch (\RuntimeException $e) {
            $this->logger->warning(
                'WinkLayoutProcessor: could not load inventory layouts from API',
                ['message' => $e->getMessage()],
            );
        }

        $processedData[$variableName] = $layouts;

        return $processedData;
    }
}
