<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\ViewModel;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class SearchForm implements ArgumentInterface
{
    private const COMPONENT = 'AngelVilaplana_VisualSearch/js/visual-search';
    private const MAX_IMAGE_SIDE = 1024;

    /**
     * @param UrlInterface $url
     * @param Json $json
     * @param Config $config
     */
    public function __construct(
        private readonly UrlInterface $url,
        private readonly Json $json,
        private readonly Config $config
    ) {
    }

    /**
     * Get the data-mage-init configuration of the search form component.
     *
     * @return string
     */
    public function getMageInit(): string
    {
        return (string) $this->json->serialize([
            self::COMPONENT => [
                'searchUrl' => $this->url->getUrl('visualsearch/search'),
                'maxFileSize' => $this->config->getMaxUploadSize(),
                'maxImageSide' => self::MAX_IMAGE_SIDE,
                'photoStorageKeyPrefix' => SearchPhoto::STORAGE_KEY_PREFIX,
            ],
        ]);
    }
}
