<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\Exception\LocalizedException;

/**
 * Recognizes which store category an image belongs to.
 */
class CategoryClassifier
{
    private const MIN_LABELS = 2;

    /**
     * @param CategoryLabels $categoryLabels
     * @param LabelScorer $labelScorer
     * @param Config $config
     */
    public function __construct(
        private readonly CategoryLabels $categoryLabels,
        private readonly LabelScorer $labelScorer,
        private readonly Config $config
    ) {
    }

    /**
     * Compute the label embeddings used to recognize the categories of the store.
     *
     * @param int $storeId
     * @return void
     * @throws LocalizedException
     */
    public function warmUp(int $storeId): void
    {
        if ($this->config->isCategoryRecognitionEnabled($storeId)) {
            $this->labelScorer->warmUp($this->categoryLabels->getNames($storeId));
        }
    }

    /**
     * Get the category recognized in the image, or null when none is clear enough.
     *
     * @param float[] $imageVector
     * @param int $storeId
     * @return CategoryMatch|null
     * @throws LocalizedException
     */
    public function classify(array $imageVector, int $storeId): ?CategoryMatch
    {
        if (!$this->config->isCategoryRecognitionEnabled($storeId)) {
            return null;
        }

        $labels = $this->categoryLabels->getLabels($storeId);
        if (count($labels) < self::MIN_LABELS) {
            return null;
        }

        $probabilities = $this->labelScorer->getProbabilities($imageVector, $this->categoryLabels->getNames($storeId));
        arsort($probabilities);
        $bestIndex = (int) array_key_first($probabilities);

        if ($probabilities[$bestIndex] < $this->config->getRecognitionThreshold($storeId)) {
            return null;
        }

        return new CategoryMatch(array_values($labels)[$bestIndex], $probabilities[$bestIndex]);
    }
}
