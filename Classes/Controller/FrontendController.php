<?php

declare(strict_types=1);

namespace WinkTravel\Wink\Controller;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * FrontendController
 *
 * Renders the six Wink Travel web-component content elements via Fluid.
 * Each action simply hands the plugin settings off to the matching
 * Fluid template — the heavy lifting (CDN injection, OAuth2, etc.) is
 * done elsewhere so this controller stays intentionally thin.
 *
 * Template path resolution is handled by the Extbase view configuration
 * set up in ext_localconf.php / TypoScript.
 */
final class FrontendController extends ActionController
{
    /**
     * Renders <wink-content-loader layout="..." id="...">.
     * FlexForm settings (layoutType, inventoryId, theme, channelInventoryId)
     * are already available in the template via {settings.*}.
     */
    public function contentAction(): ResponseInterface
    {
        // Settings are injected from FlexForm via Extbase's settings injection —
        // no additional view assignment needed unless we want to enrich the data.
        return $this->htmlResponse();
    }

    /**
     * Renders <wink-lookup>.
     */
    public function lookupAction(): ResponseInterface
    {
        return $this->htmlResponse();
    }

    /**
     * Renders <wink-search-button>.
     */
    public function searchAction(): ResponseInterface
    {
        return $this->htmlResponse();
    }

    /**
     * Renders <wink-account-button>.
     */
    public function accountAction(): ResponseInterface
    {
        return $this->htmlResponse();
    }

    /**
     * Renders <wink-itinerary-button>.
     */
    public function itineraryAction(): ResponseInterface
    {
        return $this->htmlResponse();
    }

    /**
     * Renders <wink-shopping-cart-button>.
     */
    public function cartAction(): ResponseInterface
    {
        return $this->htmlResponse();
    }
}
