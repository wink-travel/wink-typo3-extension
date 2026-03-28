<?php

declare(strict_types=1);

namespace WinkTravel\Wink\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\RequestFactory;
use WinkTravel\Wink\Service\WinkApiService;

#[CoversClass(WinkApiService::class)]
final class WinkApiServiceTest extends TestCase
{
    private MockObject&RequestFactory $requestFactory;
    private MockObject&CacheManager $cacheManager;
    private MockObject&FrontendInterface $cache;
    private MockObject&ExtensionConfiguration $extensionConfiguration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->requestFactory         = $this->createMock(RequestFactory::class);
        $this->cacheManager           = $this->createMock(CacheManager::class);
        $this->cache                  = $this->createMock(FrontendInterface::class);
        $this->extensionConfiguration = $this->createMock(ExtensionConfiguration::class);

        $this->cacheManager
            ->method('getCache')
            ->with('wink_api')
            ->willReturn($this->cache);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // getBearerToken
    // ─────────────────────────────────────────────────────────────────────────

    #[Test]
    public function getBearerTokenReturnsCachedTokenWithoutApiCall(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'production']);
        $this->cache->method('get')->willReturn('cached-token-xyz');

        $this->requestFactory->expects(self::never())->method('request');

        $service = $this->buildService();
        $token   = $service->getBearerToken();

        self::assertSame('cached-token-xyz', $token);
    }

    #[Test]
    public function getBearerTokenFetchesAndCachesNewTokenWhenCacheMisses(): void
    {
        $this->configureExtensionConfig(['clientId' => 'my-id', 'clientSecret' => 'my-secret', 'environment' => 'production']);

        // Cache miss
        $this->cache->method('get')->willReturn(false);

        $body     = $this->makeStream(json_encode(['access_token' => 'fresh-token-abc']));
        $response = $this->makeResponse(200, $body);

        $this->requestFactory
            ->expects(self::once())
            ->method('request')
            ->with(
                'https://api.wink.travel/oauth2/token',
                'POST',
                self::anything(),
            )
            ->willReturn($response);

        $this->cache
            ->expects(self::once())
            ->method('set')
            ->with(
                self::stringContains('wink_oauth_token'),
                'fresh-token-abc',
                [],
                3500,
            );

        $service = $this->buildService();
        $token   = $service->getBearerToken();

        self::assertSame('fresh-token-abc', $token);
    }

    #[Test]
    public function getBearerTokenUseStagingEndpointWhenEnvironmentIsStaging(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'staging']);
        $this->cache->method('get')->willReturn(false);

        $body     = $this->makeStream(json_encode(['access_token' => 'staging-token']));
        $response = $this->makeResponse(200, $body);

        $this->requestFactory
            ->expects(self::once())
            ->method('request')
            ->with(
                'https://staging-api.wink.travel/oauth2/token',
                'POST',
                self::anything(),
            )
            ->willReturn($response);

        $this->cache->method('set');

        $service = $this->buildService();
        $service->getBearerToken();
    }

    #[Test]
    public function getBearerTokenThrowsWhenCredentialsAreEmpty(): void
    {
        $this->configureExtensionConfig(['clientId' => '', 'clientSecret' => '', 'environment' => 'production']);
        $this->cache->method('get')->willReturn(false);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(1700000000);

        $service = $this->buildService();
        $service->getBearerToken();
    }

    #[Test]
    public function getBearerTokenThrowsWhenApiReturnsNon200(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'production']);
        $this->cache->method('get')->willReturn(false);

        $body     = $this->makeStream('{"error":"invalid_client"}');
        $response = $this->makeResponse(401, $body);

        $this->requestFactory->method('request')->willReturn($response);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(1700000002);

        $service = $this->buildService();
        $service->getBearerToken();
    }

    #[Test]
    public function getBearerTokenThrowsWhenAccessTokenMissingFromResponse(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'production']);
        $this->cache->method('get')->willReturn(false);

        $body     = $this->makeStream('{"token_type":"Bearer"}');
        $response = $this->makeResponse(200, $body);

        $this->requestFactory->method('request')->willReturn($response);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(1700000003);

        $service = $this->buildService();
        $service->getBearerToken();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // getInventoryLayouts
    // ─────────────────────────────────────────────────────────────────────────

    #[Test]
    public function getInventoryLayoutsReturnsCachedDataWithoutApiCall(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'production']);

        $cachedLayouts = [['identifier' => 'GUEST_ROOM', 'name' => 'Guest Room', 'description' => '']];
        $this->cache->method('get')->willReturn($cachedLayouts);

        $this->requestFactory->expects(self::never())->method('request');

        $service  = $this->buildService();
        $layouts  = $service->getInventoryLayouts();

        self::assertSame($cachedLayouts, $layouts);
    }

    #[Test]
    public function getInventoryLayoutsFetchesAndNormalisesApiResponse(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'production']);

        // First call (cache miss for layouts), second call may be a token hit
        $this->cache
            ->method('get')
            ->willReturnOnConsecutiveCalls(
                'existing-token', // token cache hit
                false,            // layouts cache miss
            );

        $apiLayouts = [
            ['identifier' => 'GUEST_ROOM', 'name' => 'Guest Room', 'description' => 'Standard room'],
            ['identifier' => 'SPA', 'name' => 'Spa', 'description' => 'Wellness'],
        ];

        $body     = $this->makeStream(json_encode($apiLayouts));
        $response = $this->makeResponse(200, $body);

        $this->requestFactory
            ->expects(self::once())
            ->method('request')
            ->with(
                'https://api.wink.travel/api/reference/layouts',
                'GET',
                self::anything(),
            )
            ->willReturn($response);

        $this->cache->expects(self::once())->method('set')->with(
            self::stringContains('wink_inventory_layouts'),
            self::isArray(),
            [],
            3600,
        );

        $service  = $this->buildService();
        $layouts  = $service->getInventoryLayouts();

        self::assertCount(2, $layouts);
        self::assertSame('GUEST_ROOM', $layouts[0]['identifier']);
        self::assertSame('Guest Room', $layouts[0]['name']);
        self::assertSame('Standard room', $layouts[0]['description']);
    }

    #[Test]
    public function getInventoryLayoutsThrowsWhenApiReturnsNon200(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'production']);

        $this->cache
            ->method('get')
            ->willReturnOnConsecutiveCalls('token', false);

        $body     = $this->makeStream('Service Unavailable');
        $response = $this->makeResponse(503, $body);

        $this->requestFactory->method('request')->willReturn($response);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(1700000005);

        $service = $this->buildService();
        $service->getInventoryLayouts();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // flushCache
    // ─────────────────────────────────────────────────────────────────────────

    #[Test]
    public function flushCacheDelegatesFlushToCache(): void
    {
        $this->configureExtensionConfig(['clientId' => 'id', 'clientSecret' => 'secret', 'environment' => 'production']);
        $this->cache->expects(self::once())->method('flush');

        $service = $this->buildService();
        $service->flushCache();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /** @param array<string, string> $config */
    private function configureExtensionConfig(array $config): void
    {
        $this->extensionConfiguration
            ->method('get')
            ->with('wink')
            ->willReturn($config);
    }

    private function buildService(): WinkApiService
    {
        return new WinkApiService(
            $this->requestFactory,
            $this->cacheManager,
            new NullLogger(),
            $this->extensionConfiguration,
        );
    }

    private function makeStream(string $content): StreamInterface&MockObject
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('__toString')->willReturn($content);
        $stream->method('getContents')->willReturn($content);
        return $stream;
    }

    private function makeResponse(int $statusCode, StreamInterface $body): ResponseInterface&MockObject
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($statusCode);
        $response->method('getBody')->willReturn($body);
        return $response;
    }
}
