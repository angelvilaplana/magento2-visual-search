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
                'searchUrl' => $this->getSearchUrl(),
                'maxFileSize' => $this->getMaxFileSize(),
                'maxImageSide' => $this->getMaxImageSide(),
                'photoStorageKeyPrefix' => $this->getPhotoStorageKeyPrefix(),
            ],
        ]);
    }

    /**
     * Get the URL the photo is uploaded to.
     *
     * @return string
     */
    public function getSearchUrl(): string
    {
        return $this->url->getUrl('visualsearch/search');
    }

    /**
     * Get the largest accepted upload in bytes, after resizing in the browser.
     *
     * @return int
     */
    public function getMaxFileSize(): int
    {
        return $this->config->getMaxUploadSize();
    }

    /**
     * Get the longest side in pixels the photo is resized to before upload.
     *
     * @return int
     */
    public function getMaxImageSide(): int
    {
        return self::MAX_IMAGE_SIDE;
    }

    /**
     * Get the session storage key prefix under which the photo thumbnail is kept for the result page.
     *
     * @return string
     */
    public function getPhotoStorageKeyPrefix(): string
    {
        return SearchPhoto::STORAGE_KEY_PREFIX;
    }
}
