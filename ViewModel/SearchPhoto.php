<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\ViewModel;

use AngelVilaplana\VisualSearch\Controller\Result\Index as ResultController;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Shows the shopper photo on the result page. The photo never leaves the browser: it is kept in session storage.
 */
class SearchPhoto implements ArgumentInterface
{
    public const STORAGE_KEY_PREFIX = 'visual-search-photo:';

    private const COMPONENT = 'AngelVilaplana_VisualSearch/js/visual-search-photo';

    /**
     * @param RequestInterface $request
     * @param Json $json
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly Json $json
    ) {
    }

    /**
     * Get the data-mage-init configuration of the photo component.
     *
     * @return string
     */
    public function getMageInit(): string
    {
        return (string) $this->json->serialize([
            self::COMPONENT => [
                'storageKey' => $this->getStorageKey(),
            ],
        ]);
    }

    /**
     * Get the session storage key of the photo searched for the current result token.
     *
     * @return string
     */
    public function getStorageKey(): string
    {
        return self::STORAGE_KEY_PREFIX . $this->request->getParam(ResultController::TOKEN_PARAM);
    }
}
