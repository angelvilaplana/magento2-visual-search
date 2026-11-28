<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model;

use AngelVilaplana\VisualSearch\Api\EmbeddingProviderInterface;
use AngelVilaplana\VisualSearch\Api\VisualSearchInterface;
use AngelVilaplana\VisualSearch\Model\Image\ImageEncoder;
use AngelVilaplana\VisualSearch\Model\Search\CategoryClassifier;
use AngelVilaplana\VisualSearch\Model\Search\OutOfCatalogDetector;
use AngelVilaplana\VisualSearch\Model\Search\ResultSelector;
use AngelVilaplana\VisualSearch\Model\Search\VectorSearch;

/**
 * Searches products similar to an image.
 *
 * When the category of the image is recognized, only products of that category are shown, plus any product whose
 * image is nearly identical to the photo (e.g. a screenshot of the product page), which protects against a wrong
 * recognition. Results far from the best match are left out instead of filling the page with unrelated products.
 */
class VisualSearch implements VisualSearchInterface
{
    /**
     * @param ImageEncoder $imageEncoder
     * @param EmbeddingProviderInterface $embeddingProvider
     * @param OutOfCatalogDetector $outOfCatalogDetector
     * @param CategoryClassifier $categoryClassifier
     * @param VectorSearch $vectorSearch
     * @param ResultSelector $resultSelector
     * @param Config $config
     */
    public function __construct(
        private readonly ImageEncoder $imageEncoder,
        private readonly EmbeddingProviderInterface $embeddingProvider,
        private readonly OutOfCatalogDetector $outOfCatalogDetector,
        private readonly CategoryClassifier $categoryClassifier,
        private readonly VectorSearch $vectorSearch,
        private readonly ResultSelector $resultSelector,
        private readonly Config $config
    ) {
    }

    /**
     * @inheritdoc
     */
    public function search(string $imagePath, int $storeId): array
    {
        [$vector] = $this->embeddingProvider->embedImages([$this->imageEncoder->encode($imagePath)]);

        if ($this->outOfCatalogDetector->isOutOfCatalog($vector, $storeId)) {
            return [];
        }

        $limit = $this->config->getResultLimit($storeId);
        $categoryMatch = $this->categoryClassifier->classify($vector, $storeId);

        if ($categoryMatch === null) {
            $similarities = $this->vectorSearch->search($vector, $storeId, $limit);
        } else {
            $nearIdentical = $this->config->getNearIdenticalSimilarity($storeId);
            $similarities = $this->vectorSearch->search($vector, $storeId, $limit, $categoryMatch->getCategoryIds())
                + array_filter(
                    $this->vectorSearch->search($vector, $storeId, $limit),
                    static fn (float $similarity): bool => $similarity >= $nearIdentical
                );
        }

        return $this->resultSelector->select($similarities, $limit, $this->config->getRelevanceMargin($storeId));
    }
}
