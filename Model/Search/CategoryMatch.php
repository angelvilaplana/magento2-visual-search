<?php

declare(strict_types=1);

namespace AngelVilaplana\VisualSearch\Model\Search;

/**
 * Category recognized in an image, with the probability of the recognition.
 */
class CategoryMatch
{
    /**
     * @param int[] $categoryIds
     * @param float $probability
     */
    public function __construct(
        private readonly array $categoryIds,
        private readonly float $probability
    ) {
    }

    /**
     * Get the IDs of the categories sharing the recognized name.
     *
     * @return int[]
     */
    public function getCategoryIds(): array
    {
        return $this->categoryIds;
    }

    /**
     * Get the probability of the recognition, between 0 and 1.
     *
     * @return float
     */
    public function getProbability(): float
    {
        return $this->probability;
    }
}
