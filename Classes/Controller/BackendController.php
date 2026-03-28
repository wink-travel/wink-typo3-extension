<?php

declare(strict_types=1);

namespace WinkTravel\Wink\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Fluid\View\StandaloneView;
use WinkTravel\Wink\Service\WinkApiService;

/**
 * BackendController
 *
 * Provides the "Wink Travel" backend module where integrators can:
 *   - Configure Client ID, Client Secret, and environment (production/staging)
 *   - Verify the credentials against the Wink OAuth2 endpoint
 *   - Browse the list of available inventory layouts
 *
 * The module is registered via the #[AsController] attribute (TYPO3 13 API).
 * Route registration for AJAX endpoints lives in Configuration/Backend/Routes.php.
 */
#[AsController]
final class BackendController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly WinkApiService $winkApiService,
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * Main module view — settings form + layout listing.
     */
    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $moduleTemplate = $this->moduleTemplateFactory->create($request);

        /** @var array<string, string> $config */
        $config = $this->extensionConfiguration->get('wink');

        $layouts     = [];
        $apiError    = null;
        $flashMessage = null;

        // Handle form submission (save settings)
        $parsedBody = $request->getParsedBody();
        if (
            is_array($parsedBody)
            && isset($parsedBody['wink_save'])
            && $request->getMethod() === 'POST'
        ) {
            $result = $this->saveSettings($parsedBody);
            if ($result['success']) {
                $moduleTemplate->addFlashMessage(
                    'Wink Travel settings saved successfully.',
                    'Settings saved',
                    ContextualFeedbackSeverity::OK,
                );
                // Re-read config after save
                $config = $this->extensionConfiguration->get('wink');
            } else {
                $moduleTemplate->addFlashMessage(
                    $result['message'],
                    'Error saving settings',
                    ContextualFeedbackSeverity::ERROR,
                );
            }
        }

        // Try to load layouts for the module overview
        if (!empty($config['clientId']) && !empty($config['clientSecret'])) {
            try {
                $layouts = $this->winkApiService->getInventoryLayouts();
            } catch (\RuntimeException $e) {
                $apiError = $e->getMessage();
                $this->logger->warning('BackendController: layout fetch failed', ['message' => $apiError]);
            }
        }

        $moduleTemplate->assignMultiple([
            'config'      => $config,
            'layouts'     => $layouts,
            'apiError'    => $apiError,
            'environments' => [
                'production' => 'Production (elements.wink.travel)',
                'staging'    => 'Staging (staging-elements.wink.travel)',
            ],
        ]);

        return $moduleTemplate->renderResponse('Backend/Index');
    }

    /**
     * AJAX route: return available inventory layouts as JSON.
     * Used by the FlexForm widget to populate the layout selector.
     */
    public function listLayoutsAction(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $layouts = $this->winkApiService->getInventoryLayouts();
            return new JsonResponse(['success' => true, 'data' => $layouts]);
        } catch (\RuntimeException $e) {
            $this->logger->error('BackendController: AJAX layout fetch failed', ['message' => $e->getMessage()]);
            return new JsonResponse(
                ['success' => false, 'error' => $e->getMessage()],
                503,
            );
        }
    }

    /**
     * AJAX route: verify credentials by attempting a token fetch.
     */
    public function verifyCredentialsAction(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $this->winkApiService->flushCache();
            $token = $this->winkApiService->getBearerToken();

            if ($token === '') {
                return new JsonResponse(
                    ['success' => false, 'error' => 'Token was empty — please check your credentials.'],
                    401,
                );
            }

            return new JsonResponse([
                'success' => true,
                'message' => 'Credentials verified successfully.',
            ]);
        } catch (\RuntimeException $e) {
            return new JsonResponse(
                ['success' => false, 'error' => $e->getMessage()],
                401,
            );
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Persist extension configuration changes.
     *
     * @param array<string, mixed> $postData
     * @return array{success: bool, message: string}
     */
    private function saveSettings(array $postData): array
    {
        $clientId     = trim((string)($postData['clientId'] ?? ''));
        $clientSecret = trim((string)($postData['clientSecret'] ?? ''));
        $environment  = in_array($postData['environment'] ?? '', ['production', 'staging'], true)
            ? $postData['environment']
            : 'production';

        try {
            $this->extensionConfiguration->set('wink', 'clientId', $clientId);
            $this->extensionConfiguration->set('wink', 'clientSecret', $clientSecret);
            $this->extensionConfiguration->set('wink', 'environment', $environment);

            // Flush cached tokens/layouts so they are re-fetched with new credentials
            $this->winkApiService->flushCache();

            return ['success' => true, 'message' => ''];
        } catch (\Throwable $e) {
            $this->logger->error('BackendController: could not save settings', ['exception' => $e->getMessage()]);
            return [
                'success' => false,
                'message' => 'Could not save settings: ' . $e->getMessage(),
            ];
        }
    }
}
