<?php

declare(strict_types=1);

namespace WinkTravel\Wink\Tests\Functional\Frontend;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * WinkContentRenderingTest
 *
 * Functional tests that boot a full TYPO3 environment and assert that
 * the Wink content element templates render the correct custom-element
 * HTML tags when given a page with the appropriate tt_content records.
 *
 * These tests use the TYPO3 Testing Framework's FunctionalTestCase which
 * spins up a real SQLite/MySQL database and renders pages via the frontend
 * request pipeline.
 */
#[CoversNothing]
final class WinkContentRenderingTest extends FunctionalTestCase
{
    /**
     * Extensions to load in the test environment.
     * @var list<string>
     */
    protected array $testExtensionsToLoad = ['wink'];

    /**
     * Path to the test site configuration fixtures.
     * Fixture files live in Tests/Functional/Fixtures/.
     * @var list<string>
     */
    protected array $pathsToProvideInTestInstance = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(__DIR__ . '/../Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/../Fixtures/tt_content_wink.csv');
        $this->setUpFrontendRootPage(
            1,
            [
                'EXT:wink/Configuration/TypoScript/constants.typoscript',
                'EXT:wink/Configuration/TypoScript/setup.typoscript',
                __DIR__ . '/../Fixtures/TypoScript/setup.typoscript',
            ]
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // wink-content-loader
    // ─────────────────────────────────────────────────────────────────────────

    #[Test]
    public function winkContentLoaderTagIsRenderedWithLayoutAndId(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=1&type=0')
        );

        $body = (string)$response->getBody();

        self::assertStringContainsString('<wink-content-loader', $body);
        self::assertStringContainsString('layout="GUEST_ROOM"', $body);
        self::assertStringContainsString('id="inv-test-123"', $body);
    }

    #[Test]
    public function winkContentLoaderRendersThemeAttributeWhenSet(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=1&type=0')
        );

        $body = (string)$response->getBody();
        self::assertStringContainsString('theme="dark"', $body);
    }

    #[Test]
    public function winkContentLoaderIsNotRenderedWhenInventoryIdMissing(): void
    {
        // Page 2 has a wink_content element without inventoryId
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=2&type=0')
        );

        $body = (string)$response->getBody();
        self::assertStringNotContainsString('<wink-content-loader', $body);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Button-style elements
    // ─────────────────────────────────────────────────────────────────────────

    #[Test]
    public function winkLookupTagIsRendered(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=3&type=0')
        );

        self::assertStringContainsString('<wink-lookup>', (string)$response->getBody());
    }

    #[Test]
    public function winkSearchButtonTagIsRendered(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=4&type=0')
        );

        self::assertStringContainsString('<wink-search-button>', (string)$response->getBody());
    }

    #[Test]
    public function winkAccountButtonTagIsRendered(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=5&type=0')
        );

        self::assertStringContainsString('<wink-account-button>', (string)$response->getBody());
    }

    #[Test]
    public function winkItineraryButtonTagIsRendered(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=6&type=0')
        );

        self::assertStringContainsString('<wink-itinerary-button>', (string)$response->getBody());
    }

    #[Test]
    public function winkShoppingCartButtonTagIsRendered(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=7&type=0')
        );

        self::assertStringContainsString('<wink-shopping-cart-button>', (string)$response->getBody());
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CDN asset injection
    // ─────────────────────────────────────────────────────────────────────────

    #[Test]
    public function cdnStylesheetIsInjectedInHead(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=1&type=0')
        );

        $body = (string)$response->getBody();
        self::assertMatchesRegularExpression(
            '#<link[^>]+href="https://elements\.wink\.travel/wink-elements\.css"#',
            $body,
        );
    }

    #[Test]
    public function cdnScriptIsInjectedInFooter(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=1&type=0')
        );

        $body = (string)$response->getBody();
        self::assertMatchesRegularExpression(
            '#<script[^>]+src="https://elements\.wink\.travel/wink-elements\.esm\.js"#',
            $body,
        );
    }

    #[Test]
    public function winkAppLoaderTagIsInjectedInFooter(): void
    {
        $response = $this->executeFrontendSubRequest(
            $this->createFrontendRequest('/?id=1&type=0')
        );

        self::assertStringContainsString('<wink-app-loader', (string)$response->getBody());
    }
}
