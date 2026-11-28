<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

use AngelVilaplana\VisualSearch\Model\EnabledStores;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Computes the label embeddings before the first search, so no shopper waits for them.
 */
class LabelCacheWarmer
{
    /**
     * @param EnabledStores $enabledStores
     * @param CategoryClassifier $categoryClassifier
     * @param OutOfCatalogDetector $outOfCatalogDetector
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly EnabledStores $enabledStores,
        private readonly CategoryClassifier $categoryClassifier,
        private readonly OutOfCatalogDetector $outOfCatalogDetector,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Warm up the label embeddings of every store where visual search is enabled.
     *
     * @return void
     */
    public function execute(): void
    {
        foreach ($this->enabledStores->getIds() as $storeId) {
            try {
                $this->categoryClassifier->warmUp($storeId);
                $this->outOfCatalogDetector->warmUp($storeId);
            } catch (LocalizedException $exception) {
                $this->logger->warning(
                    'Visual search could not warm up the label embeddings.',
                    ['store_id' => $storeId, 'exception' => $exception]
                );
            }
        }
    }
}
