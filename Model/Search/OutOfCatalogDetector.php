<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

use AngelVilaplana\VisualSearch\Model\Config;
use Magento\Framework\Exception\LocalizedException;

/**
 * Detects photos of products the store does not sell, so no unrelated results are shown.
 *
 * The photo is classified among the store categories and generic product types. It is out of catalog when it is
 * clearly a generic product type that none of its nearest catalog products is recognized as. Comparing with the
 * neighbors keeps synonyms safe: a "shoes" photo in a store with a "Footwear" category has shoe neighbors.
 */
class OutOfCatalogDetector
{
    private const NEIGHBORS = 3;
    private const NEIGHBOR_TOP_LABELS = 3;
    private const MIN_GENERIC_PROBABILITY = 0.5;

    /**
     * @param CategoryLabels $categoryLabels
     * @param LabelScorer $labelScorer
     * @param VectorSearch $vectorSearch
     * @param Config $config
     * @param string[] $genericLabels
     */
    public function __construct(
        private readonly CategoryLabels $categoryLabels,
        private readonly LabelScorer $labelScorer,
        private readonly VectorSearch $vectorSearch,
        private readonly Config $config,
        private readonly array $genericLabels = []
    ) {
    }

    /**
     * Check whether the image shows a product type that is not in the catalog.
     *
     * @param float[] $imageVector
     * @param int $storeId
     * @return bool
     * @throws LocalizedException
     */
    public function isOutOfCatalog(array $imageVector, int $storeId): bool
    {
        if (!$this->config->isOutOfCatalogDetectionEnabled($storeId)) {
            return false;
        }

        [$storeLabels, $genericLabels] = $this->getLabels($storeId);
        if ($genericLabels === []) {
            return false;
        }

        $labels = array_merge($storeLabels, $genericLabels);
        $probabilities = $this->labelScorer->getProbabilities($imageVector, $labels);
        $bestLabel = $labels[$this->getBestIndex($probabilities)];
        $genericProbability = array_sum(array_slice($probabilities, count($storeLabels)));

        if (!in_array($bestLabel, $genericLabels, true) || $genericProbability < self::MIN_GENERIC_PROBABILITY) {
            return false;
        }

        foreach ($this->vectorSearch->getNearestVectors($imageVector, $storeId, self::NEIGHBORS) as $neighbor) {
            if (in_array($bestLabel, $this->getTopLabels($neighbor, $labels), true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compute the label embeddings used to detect products the store does not sell.
     *
     * @param int $storeId
     * @return void
     * @throws LocalizedException
     */
    public function warmUp(int $storeId): void
    {
        [$storeLabels, $genericLabels] = $this->getLabels($storeId);
        if ($this->config->isOutOfCatalogDetectionEnabled($storeId) && $genericLabels !== []) {
            $this->labelScorer->warmUp(array_merge($storeLabels, $genericLabels));
        }
    }

    /**
     * Get the store category names and the generic labels that are not already store category names.
     *
     * @param int $storeId
     * @return array{0: string[], 1: string[]}
     * @throws LocalizedException
     */
    private function getLabels(int $storeId): array
    {
        $storeLabels = $this->categoryLabels->getNames($storeId);
        $storeNames = array_map('mb_strtolower', $storeLabels);
        $genericLabels = array_values(array_filter(
            $this->genericLabels,
            static fn (string $label): bool => !in_array(mb_strtolower($label), $storeNames, true)
        ));

        return [$storeLabels, $genericLabels];
    }

    /**
     * Get the labels a catalog image is most recognized as.
     *
     * @param float[] $vector
     * @param string[] $labels
     * @return string[]
     * @throws LocalizedException
     */
    private function getTopLabels(array $vector, array $labels): array
    {
        $probabilities = $this->labelScorer->getProbabilities($vector, $labels);
        arsort($probabilities);

        return array_map(
            static fn (int $index): string => $labels[$index],
            array_slice(array_keys($probabilities), 0, self::NEIGHBOR_TOP_LABELS)
        );
    }

    /**
     * Get the index of the highest probability.
     *
     * @param float[] $probabilities
     * @return int
     */
    private function getBestIndex(array $probabilities): int
    {
        return (int) array_search(max($probabilities), $probabilities, true);
    }
}
