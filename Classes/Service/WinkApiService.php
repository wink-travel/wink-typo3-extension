<?php

declare(strict_types=1);

namespace WinkTravel\Wink\Service;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * WinkApiService
 *
 * Handles all communication with the Wink Travel REST API:
 *   - OAuth2 client-credentials token fetch (cached)
 *   - Inventory layout list retrieval (cached)
 *
 * Token and layout data are stored in the 'wink_api' cache bucket which
 * is registered in ext_localconf.php with a 1-hour TTL.
 */
final class WinkApiService
{
    private const TOKEN_CACHE_KEY = 'wink_oauth_token';
    private const LAYOUTS_CACHE_KEY = 'wink_inventory_layouts';

    private const OAUTH_ENDPOINT_PRODUCTION = 'https://api.wink.travel/oauth2/token';
    private const OAUTH_ENDPOINT_STAGING    = 'https://staging-api.wink.travel/oauth2/token';

    private const LAYOUTS_ENDPOINT_PRODUCTION = 'https://api.wink.travel/api/reference/layouts';
    private const LAYOUTS_ENDPOINT_STAGING    = 'https://staging-api.wink.travel/api/reference/layouts';

    private readonly FrontendInterface $cache;
    private readonly string $clientId;
    private readonly string $clientSecret;
    private readonly string $environment;

    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly CacheManager $cacheManager,
        private readonly LoggerInterface $logger,
        private readonly ExtensionConfiguration $extensionConfiguration,
    ) {
        /** @var array<string, string> $config */
        $config = $this->extensionConfiguration->get('wink');

        $this->clientId     = (string)($config['clientId'] ?? '');
        $this->clientSecret = (string)($config['clientSecret'] ?? '');
        $this->environment  = (string)($config['environment'] ?? 'production');
        $this->cache        = $this->cacheManager->getCache('wink_api');
    }

    /**
     * Return a valid Bearer token.
     * Fetches a new token only when the cached one is absent or expired.
     *
     * @throws \RuntimeException when credentials are not configured or the token endpoint returns an error.
     */
    public function getBearerToken(): string
    {
        $cacheKey = self::TOKEN_CACHE_KEY . '_' . md5($this->clientId);
        $cached   = $this->cache->get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $token = $this->fetchTokenFromApi();
        // Cache slightly shorter than actual TTL to avoid edge-case race with expiry
        $this->cache->set($cacheKey, $token, [], 3500);

        return $token;
    }

    /**
     * Return the list of available inventory layouts.
     * Result is cached for 1 hour to avoid hammering the API on every page render.
     *
     * @return list<array{identifier: string, name: string, description: string}>
     * @throws \RuntimeException on API error.
     */
    public function getInventoryLayouts(): array
    {
        $cacheKey = self::LAYOUTS_CACHE_KEY . '_' . $this->environment;
        $cached   = $this->cache->get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $layouts = $this->fetchLayoutsFromApi();
        $this->cache->set($cacheKey, $layouts, [], 3600);

        return $layouts;
    }

    /**
     * Flush all cached Wink API data (token + layouts).
     * Useful after credential changes in the backend module.
     */
    public function flushCache(): void
    {
        $this->cache->flush();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function fetchTokenFromApi(): string
    {
        $this->assertCredentialsConfigured();

        $endpoint = $this->environment === 'staging'
            ? self::OAUTH_ENDPOINT_STAGING
            : self::OAUTH_ENDPOINT_PRODUCTION;

        $this->logger->debug('WinkApiService: fetching OAuth2 token', [
            'endpoint'    => $endpoint,
            'environment' => $this->environment,
        ]);

        try {
            $response = $this->requestFactory->request(
                $endpoint,
                'POST',
                [
                    'form_params' => [
                        'grant_type'    => 'client_credentials',
                        'client_id'     => $this->clientId,
                        'client_secret' => $this->clientSecret,
                    ],
                    'headers' => [
                        'Accept'       => 'application/json',
                        'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                ]
            );
        } catch (\Throwable $e) {
            $this->logger->error('WinkApiService: token request failed', ['exception' => $e->getMessage()]);
            throw new \RuntimeException(
                'Wink Travel: could not reach the OAuth2 token endpoint. ' . $e->getMessage(),
                1700000001,
                $e,
            );
        }

        $statusCode = $response->getStatusCode();
        $body       = (string)$response->getBody();

        if ($statusCode !== 200) {
            $this->logger->error('WinkApiService: token endpoint returned non-200', [
                'status' => $statusCode,
                'body'   => $body,
            ]);
            throw new \RuntimeException(
                sprintf('Wink Travel: OAuth2 token endpoint returned HTTP %d.', $statusCode),
                1700000002,
            );
        }

        /** @var array{access_token?: string, token_type?: string} $data */
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        if (empty($data['access_token'])) {
            throw new \RuntimeException(
                'Wink Travel: OAuth2 response did not contain an access_token.',
                1700000003,
            );
        }

        return (string)$data['access_token'];
    }

    /**
     * @return list<array{identifier: string, name: string, description: string}>
     */
    private function fetchLayoutsFromApi(): array
    {
        $endpoint = $this->environment === 'staging'
            ? self::LAYOUTS_ENDPOINT_STAGING
            : self::LAYOUTS_ENDPOINT_PRODUCTION;

        $this->logger->debug('WinkApiService: fetching inventory layouts', [
            'endpoint'    => $endpoint,
            'environment' => $this->environment,
        ]);

        try {
            $token    = $this->getBearerToken();
            $response = $this->requestFactory->request(
                $endpoint,
                'GET',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token,
                        'Accept'        => 'application/json',
                    ],
                ]
            );
        } catch (\Throwable $e) {
            $this->logger->error('WinkApiService: layouts request failed', ['exception' => $e->getMessage()]);
            throw new \RuntimeException(
                'Wink Travel: could not retrieve inventory layouts. ' . $e->getMessage(),
                1700000004,
                $e,
            );
        }

        $statusCode = $response->getStatusCode();
        $body       = (string)$response->getBody();

        if ($statusCode !== 200) {
            $this->logger->error('WinkApiService: layouts endpoint returned non-200', [
                'status' => $statusCode,
                'body'   => $body,
            ]);
            throw new \RuntimeException(
                sprintf('Wink Travel: layouts endpoint returned HTTP %d.', $statusCode),
                1700000005,
            );
        }

        /** @var list<array<string, string>> $data */
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new \RuntimeException(
                'Wink Travel: layouts response was not a JSON array.',
                1700000006,
            );
        }

        return array_map(
            static fn(array $item): array => [
                'identifier'  => (string)($item['identifier'] ?? $item['id'] ?? ''),
                'name'        => (string)($item['name'] ?? ''),
                'description' => (string)($item['description'] ?? ''),
            ],
            $data,
        );
    }

    private function assertCredentialsConfigured(): void
    {
        if ($this->clientId === '' || $this->clientSecret === '') {
            throw new \RuntimeException(
                'Wink Travel: client ID and client secret must be configured in the extension settings '
                . '(Admin Tools → Settings → Extension Configuration → wink).',
                1700000000,
            );
        }
    }
}
