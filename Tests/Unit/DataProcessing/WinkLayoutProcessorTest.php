<?php

declare(strict_types=1);

namespace WinkTravel\Wink\Tests\Unit\DataProcessing;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Service\FlexFormService;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use WinkTravel\Wink\DataProcessing\WinkLayoutProcessor;
use WinkTravel\Wink\Service\WinkApiService;

#[CoversClass(WinkLayoutProcessor::class)]
final class WinkLayoutProcessorTest extends TestCase
{
    private MockObject&WinkApiService $winkApiService;
    private MockObject&FlexFormService $flexFormService;
    private MockObject&ContentObjectRenderer $cObj;

    protected function setUp(): void
    {
        parent::setUp();

        $this->winkApiService = $this->createMock(WinkApiService::class);
        $this->flexFormService = $this->createMock(FlexFormService::class);
        $this->cObj = $this->createMock(ContentObjectRenderer::class);
    }

    #[Test]
    public function processReturnsWinkSettingsFromFlexFormData(): void
    {
        $flexFormXml = '<T3FlexForms>...</T3FlexForms>';

        $this->flexFormService
            ->method('convertFlexFormContentToArray')
            ->with($flexFormXml)
            ->willReturn([
                'settings' => [
                    'layoutType'         => 'GUEST_ROOM',
                    'inventoryId'        => 'inv-123',
                    'channelInventoryId' => 'chan-456',
                    'theme'              => 'dark',
                ],
            ]);

        $this->winkApiService->method('getInventoryLayouts')->willReturn([]);

        $this->cObj
            ->method('stdWrapValue')
            ->with('as', self::anything(), 'winkLayouts')
            ->willReturn('winkLayouts');

        $processedData = [
            'data' => ['pi_flexform' => $flexFormXml],
        ];

        $processor = $this->buildProcessor();
        $result    = $processor->process($this->cObj, [], [], $processedData);

        self::assertSame('GUEST_ROOM', $result['winkSettings']['layoutType']);
        self::assertSame('inv-123', $result['winkSettings']['inventoryId']);
        self::assertSame('chan-456', $result['winkSettings']['channelInventoryId']);
        self::assertSame('dark', $result['winkSettings']['theme']);
    }

    #[Test]
    public function processAssignsLayoutsUnderConfiguredVariableName(): void
    {
        $layouts = [
            ['identifier' => 'GUEST_ROOM', 'name' => 'Guest Room', 'description' => ''],
        ];

        $this->flexFormService
            ->method('convertFlexFormContentToArray')
            ->willReturn(['settings' => []]);

        $this->winkApiService
            ->method('getInventoryLayouts')
            ->willReturn($layouts);

        $this->cObj
            ->method('stdWrapValue')
            ->willReturn('myLayouts');

        $processor = $this->buildProcessor();
        $result    = $processor->process($this->cObj, [], [], ['data' => ['pi_flexform' => '<xml/>']]);

        self::assertArrayHasKey('myLayouts', $result);
        self::assertSame($layouts, $result['myLayouts']);
    }

    #[Test]
    public function processHandlesEmptyFlexFormGracefully(): void
    {
        $this->cObj
            ->method('stdWrapValue')
            ->willReturn('winkLayouts');

        $this->winkApiService->method('getInventoryLayouts')->willReturn([]);

        $processor = $this->buildProcessor();
        $result    = $processor->process($this->cObj, [], [], ['data' => ['pi_flexform' => '']]);

        self::assertSame('', $result['winkSettings']['layoutType']);
        self::assertSame('', $result['winkSettings']['inventoryId']);
        self::assertSame([], $result['winkLayouts']);
    }

    #[Test]
    public function processReturnsEmptyLayoutsWhenApiThrows(): void
    {
        $this->flexFormService
            ->method('convertFlexFormContentToArray')
            ->willReturn(['settings' => []]);

        $this->winkApiService
            ->method('getInventoryLayouts')
            ->willThrowException(new \RuntimeException('API unreachable', 1700000004));

        $this->cObj
            ->method('stdWrapValue')
            ->willReturn('winkLayouts');

        $processor = $this->buildProcessor();
        $result    = $processor->process($this->cObj, [], [], ['data' => ['pi_flexform' => '<xml/>']]);

        // Error is swallowed; layouts should be empty so the page still renders
        self::assertSame([], $result['winkLayouts']);
    }

    #[Test]
    public function processPreservesExistingProcessedDataKeys(): void
    {
        $this->flexFormService
            ->method('convertFlexFormContentToArray')
            ->willReturn(['settings' => []]);

        $this->winkApiService->method('getInventoryLayouts')->willReturn([]);

        $this->cObj
            ->method('stdWrapValue')
            ->willReturn('winkLayouts');

        $processedData = [
            'data'           => ['pi_flexform' => '<xml/>'],
            'existingKey'    => 'should be preserved',
            'anotherKey'     => 42,
        ];

        $processor = $this->buildProcessor();
        $result    = $processor->process($this->cObj, [], [], $processedData);

        self::assertSame('should be preserved', $result['existingKey']);
        self::assertSame(42, $result['anotherKey']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function buildProcessor(): WinkLayoutProcessor
    {
        return new WinkLayoutProcessor(
            $this->winkApiService,
            $this->flexFormService,
            new NullLogger(),
        );
    }
}
